<?php

declare(strict_types=1);

namespace Cor\Mgmt\Tests\Integration;

use Cor\Mgmt\Infrastructure\WordPress\Schema\CoreEngine;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Cutover;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Installer;
use Cor\Mgmt\Infrastructure\WordPress\Schema\InternalUpgrade;
use Cor\Mgmt\WordPress\Services;
use PHPUnit\Framework\TestCase;

final class InternalUpgradeTest extends TestCase
{
    private Database $db;
    private InternalUpgrade $upgrade;

    protected function setUp(): void
    {
        $connection = new \wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
        $connection->set_prefix('cortest_upgrade_' . bin2hex(random_bytes(4)) . '_');
        $this->db = new Database($connection);
        $this->db->execute($this->db->prepare('CREATE TABLE %i (option_id bigint unsigned AUTO_INCREMENT PRIMARY KEY,option_name varchar(191) NOT NULL UNIQUE,option_value longtext NOT NULL,autoload varchar(20) NOT NULL) ENGINE=InnoDB', $connection->options));
        $this->db->execute($this->db->prepare('CREATE TABLE %i (ID bigint unsigned AUTO_INCREMENT PRIMARY KEY,user_login varchar(60) NOT NULL,user_email varchar(100) NOT NULL,display_name varchar(250) NOT NULL,user_nicename varchar(50) NOT NULL) ENGINE=MyISAM', $connection->users));
        $this->db->execute($this->db->prepare('CREATE TABLE %i (umeta_id bigint unsigned AUTO_INCREMENT PRIMARY KEY,user_id bigint unsigned NOT NULL,meta_key varchar(255),meta_value longtext) ENGINE=MyISAM', $connection->usermeta));
        (new Installer($this->db))->fresh();
        $connection->insert($this->db->table('h3_mgmt_races'), ['id' => 91, 'name' => 'Synthetic historical event', 'setting' => '{"status":3}']);
        $connection->insert($this->db->table('h3_mgmt_races'), ['id' => 92, 'name' => 'Synthetic current event', 'setting' => '{"status":1}']);
        $connection->insert($this->db->table('h3_mgmt_teams'), ['id' => 42, 'race_id' => 91, 'team_name' => 'Synthetic historical team', 'total_points' => 678]);
        $this->db->execute($this->db->prepare('ALTER TABLE %i ENGINE=MyISAM', $this->db->table('h3_mgmt_xchange')));
        $this->upgrade = new InternalUpgrade($this->db, Services::get()->clock, Services::get()->random);
    }

    protected function tearDown(): void
    {
        $prefix = $this->db->wpdb->prefix;
        if (!preg_match('/^cortest_upgrade_[a-f0-9]{8}_$/D', $prefix)) {
            throw new \RuntimeException('Unsafe synthetic cleanup');
        }
        foreach ($this->db->wpdb->get_col($this->db->prepare('SHOW TABLES LIKE %s', $this->db->wpdb->esc_like($prefix) . '%')) as $table) {
            $this->db->execute($this->db->prepare('DROP TABLE %i', $table));
        }
        $this->db->wpdb->close();
        wp_cache_flush();
    }

    private function rejects(string $reason, callable $call): void
    {
        try { $call(); self::fail('Expected ' . $reason); } catch (\RuntimeException $error) { self::assertSame($reason, $error->getMessage()); }
    }

    public function testFreshInstallationAndUnconfirmedPreparationCannotStart(): void
    {
        $fingerprint = $this->upgrade->review()['fingerprint'];
        $this->rejects('internal_upgrade_prerequisites', fn () => $this->upgrade->start($fingerprint, 1, true, true));
        $this->db->execute($this->db->prepare('DELETE FROM %i WHERE option_name=%s', $this->db->wpdb->options, 'cor_mgmt_fresh_install'));
        $this->rejects('internal_upgrade_prerequisites', fn () => $this->upgrade->start($fingerprint, 1, false, true));
        $this->rejects('internal_upgrade_prerequisites', fn () => $this->upgrade->start($fingerprint, 1, true, false));
        self::assertNull($this->upgrade->state());
        self::assertFalse(InternalUpgrade::blocks($this->db));
        $this->rejects('preflight_changed', fn () => $this->upgrade->start(str_repeat('0', 64), 1, true, true));
    }

    public function testCoreConversionRequiresConfirmationsAndPreservesValuesAndIndexes(): void
    {
        $this->db->wpdb->insert($this->db->wpdb->users, ['ID' => 27, 'user_login' => 'synthetic', 'user_email' => 'synthetic@example.invalid', 'display_name' => 'Synthetic Ä', 'user_nicename' => 'synthetic']);
        $engine = new CoreEngine($this->db);
        $before = $engine->report('users');
        $this->rejects('maintenance_prerequisites', fn () => $engine->convert('users', true, false));
        $engine->convert('users', true, true);
        $after = $engine->report('users');
        self::assertSame('InnoDB', $after['engine']);
        foreach (['count', 'content', 'schema'] as $field) {
            self::assertSame($before[$field], $after[$field]);
        }
        $this->rejects('unsupported_core_engine_target', fn () => $engine->convert('unrelated_table', true, true));
    }

    public function testGuidedTransitionResumesLocksWritersAndRequiresSeparateActivation(): void
    {
        $this->db->execute($this->db->prepare('DELETE FROM %i WHERE option_name=%s', $this->db->wpdb->options, 'cor_mgmt_fresh_install'));
        $this->db->execute($this->db->prepare('UPDATE %i SET team_pic=%s WHERE id=42', $this->db->table('h3_mgmt_teams'), 'wp-content/uploads/synthetic-upgrade-missing.jpg'));
        $review = $this->upgrade->review();
        self::assertSame(1, $review['archives']);
        $this->upgrade->start($review['fingerprint'], 1, true, true);
        self::assertTrue(InternalUpgrade::blocks($this->db));
        $this->rejects('maintenance_in_progress', fn () => $this->db->locked(static fn (): bool => true));
        $this->rejects('maintenance_prerequisites', fn () => $this->upgrade->advance(true, false));
        for ($step = 0; $step < 300; ++$step) {
            // A new instance on every request verifies the durable checkpoint rather than in-memory state.
            $manager = new InternalUpgrade($this->db, Services::get()->clock, Services::get()->random);
            $state = $manager->advance(true, true);
            if ($state['stage'] === 'activation') { break; }
        }
        self::assertSame('activation', $state['stage']);
        $report = $manager->report();
        self::assertSame(['options' => 'InnoDB', 'users' => 'InnoDB', 'usermeta' => 'InnoDB'], $report['core']);
        self::assertSame('InnoDB', $report['exchange']);
        self::assertSame('native', $report['ticker']);
        self::assertSame('verified', $report['shadow']);
        self::assertSame('ready', $report['storage']);
        self::assertSame(1, $report['archives']);
        self::assertSame(0, $report['copied_images']);
        self::assertSame(1, $report['unavailable_images']);
        self::assertSame($state, $manager->state());
        self::assertSame('3', json_decode($this->db->scalar($this->db->prepare('SELECT setting FROM %i WHERE id=91', $this->db->table('h3_mgmt_races'))), true)['status'] . '');
        self::assertTrue(InternalUpgrade::blocks($this->db));
        self::assertSame('activation', $this->upgrade->advance(true, true)['stage']);
        self::assertSame('complete', $this->upgrade->advance(true, true, true)['stage']);
        self::assertSame('active', $this->upgrade->report()['storage']);
        self::assertFalse(InternalUpgrade::blocks($this->db));
        self::assertTrue((new Cutover($this->db, Services::get()->clock, Services::get()->random))->runtimeReady());
        self::assertSame('678', $this->db->scalar($this->db->prepare('SELECT total_points FROM %i WHERE id=42', $this->db->table('h3_mgmt_teams'))));
        self::assertSame('4', json_decode($this->db->scalar($this->db->prepare('SELECT setting FROM %i WHERE id=91', $this->db->table('h3_mgmt_races'))), true)['status'] . '');
        foreach (['options', 'users', 'usermeta'] as $kind) {
            self::assertSame('InnoDB', (new CoreEngine($this->db))->report($kind)['engine']);
        }
        $this->rejects('internal_upgrade_already_started', fn () => $this->upgrade->start($review['fingerprint'], 1, true, true));
        $this->rejects('internal_upgrade_not_resumable', fn () => $this->upgrade->advance(true, true));
    }
}
