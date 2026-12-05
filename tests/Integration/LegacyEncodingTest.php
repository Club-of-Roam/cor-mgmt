<?php

declare(strict_types=1);

namespace Cor\Mgmt\Tests\Integration;

use Cor\Mgmt\Application\Events\EventException;
use Cor\Mgmt\Application\Teams\ParticipationException;
use Cor\Mgmt\Infrastructure\WordPress\LegacyEventStore;
use Cor\Mgmt\Infrastructure\WordPress\ParticipationRepository;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;
use PHPUnit\Framework\TestCase;

/** Old text encodings must not turn a current snapshot into a false concurrent-edit error. */
final class LegacyEncodingTest extends TestCase
{
    private Database $db;

    protected function setUp(): void
    {
        $connection = new \wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
        $connection->set_prefix('cortest_encoding_' . bin2hex(random_bytes(4)) . '_');
        $this->db = new Database($connection);
        $this->db->execute($this->db->prepare('CREATE TABLE %i (option_id bigint unsigned AUTO_INCREMENT PRIMARY KEY,option_name varchar(191) NOT NULL UNIQUE,option_value longtext NOT NULL,autoload varchar(20) NOT NULL) ENGINE=InnoDB', $connection->options));
        foreach (['h3_mgmt_races', 'h3_mgmt_teams'] as $suffix) {
            $this->db->execute($this->db->prepare('CREATE TABLE %i (id int unsigned PRIMARY KEY,name varchar(100) NOT NULL,description text NOT NULL,opaque varbinary(20) NOT NULL,optional_text varchar(30) NULL,amount decimal(10,2) NOT NULL) ENGINE=InnoDB DEFAULT CHARACTER SET latin1 COLLATE latin1_swedish_ci', $this->db->table($suffix)));
            $this->db->execute($this->db->prepare("INSERT INTO %i VALUES (7,%s,%s,X'00FF41',NULL,12.50)", $this->db->table($suffix), 'Küstenstraße', 'Grüße aus Köln'));
        }
    }

    protected function tearDown(): void
    {
        if (!preg_match('/^cortest_encoding_[a-f0-9]{8}_$/D', $this->db->wpdb->prefix)) {
            throw new \RuntimeException('Unsafe synthetic cleanup');
        }
        foreach (['h3_mgmt_races', 'h3_mgmt_teams'] as $suffix) {
            $this->db->execute($this->db->prepare('DROP TABLE %i', $this->db->table($suffix)));
        }
        $this->db->execute($this->db->prepare('DROP TABLE %i', $this->db->wpdb->options));
        $this->db->wpdb->close();
    }

    public function testParticipantWriterPreservesLatin1TextBinaryFieldsAndConcurrentEditProtection(): void
    {
        $store = new ParticipationRepository($this->db);
        $old = $store->find('team', 7);
        $this->db->locked(fn () => $store->update('team', $old, ['description' => 'Neue Grüße aus Lübeck']));
        $current = $store->find('team', 7);
        self::assertSame('Neue Grüße aus Lübeck', $current['description']);
        self::assertSame('Küstenstraße', $current['name']);
        self::assertSame('00ff41', bin2hex($current['opaque']));
        self::assertNull($current['optional_text']);
        self::assertSame('12.50', $current['amount']);
        $this->db->execute($this->db->prepare('UPDATE %i SET description=%s WHERE id=7', $this->db->table('h3_mgmt_teams'), 'neue Grüße aus Lübeck'));
        try {
            $this->db->locked(fn () => $store->update('team', $current, ['name' => 'Overwrite']));
            self::fail('A case-only concurrent edit must not be overwritten.');
        } catch (ParticipationException $error) {
            self::assertSame('stale_record', $error->reason);
        }
        self::assertSame('Küstenstraße', $store->find('team', 7)['name']);
    }

    public function testEventWriterEditsAndDeletesLatin1RowsWithoutChangingTheStoredEncoding(): void
    {
        $store = new LegacyEventStore($this->db);
        $old = $store->find('race', 7);
        $this->db->locked(fn () => $store->write('race', $old, ['description' => 'Grüße aus München']));
        $current = $store->find('race', 7);
        self::assertSame('Grüße aus München', $current['description']);
        self::assertSame('00ff41', bin2hex($current['opaque']));
        self::assertSame('4772FCDF6520617573204DFC6E6368656E', $this->db->scalar($this->db->prepare('SELECT HEX(description) FROM %i WHERE id=7', $this->db->table('h3_mgmt_races'))));
        $this->db->execute($this->db->prepare('UPDATE %i SET name=%s WHERE id=7', $this->db->table('h3_mgmt_races'), 'küstenstraße'));
        try {
            $this->db->locked(fn () => $store->remove('race', $current));
            self::fail('Deleting an outdated snapshot must fail.');
        } catch (EventException $error) {
            self::assertSame('stale_record', $error->reason);
        }
        $fresh = $store->find('race', 7);
        $this->db->locked(fn () => $store->remove('race', $fresh));
        self::assertSame([], $store->find('race', 7));
    }
}
