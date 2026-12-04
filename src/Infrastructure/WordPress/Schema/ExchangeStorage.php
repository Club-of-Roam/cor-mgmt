<?php

declare(strict_types=1);

namespace Cor\Mgmt\Infrastructure\WordPress\Schema;

use Cor\Mgmt\Application\Migration\MigrationException;

/** Explicit maintenance with a verification checkpoint across nontransactional DDL. */
final class ExchangeStorage
{
    private const OPTION = 'cor_mgmt_exchange_engine';

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array{engine:string,count:int,content:string,schema:string,fingerprint:string} */
    public function report(): array
    {
        $table = $this->db->table('h3_mgmt_xchange');
        $metadata = (new Inspector($this->db))->metadata($table);
        $engine = $metadata['table']['ENGINE'] ?? '';
        if (!in_array($engine, ['MyISAM', 'InnoDB'], true)) {
            throw new MigrationException('unsupported_exchange_engine');
        }
        $auto = $this->db->scalar($this->db->prepare('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table));
        unset($metadata['table']['ENGINE']);
        foreach ($metadata['indexes'] as &$index) {
            unset($index['Cardinality']);
        }
        unset($index);
        $schema = hash('sha256', json_encode([$metadata, $auto], JSON_THROW_ON_ERROR));
        $hash = hash_init('sha256');
        $cursor = 0;
        $count = 0;
        do {
            $rows = $this->db->rows($this->db->prepare('SELECT * FROM %i WHERE id>%d ORDER BY id LIMIT 100', $table, $cursor));
            foreach ($rows as $row) {
                $cursor = (int) ($row['id'] ?? 0);
                hash_update($hash, serialize($row));
                $count++;
            }
        } while (count($rows) === 100);
        if ($count !== (int) $this->db->scalar($this->db->prepare('SELECT COUNT(*) FROM %i', $table))) {
            throw new MigrationException('exchange_storage_changed');
        }
        $content = hash_final($hash);
        $fingerprint = hash('sha256', json_encode([$engine, $count, $content, $schema], JSON_THROW_ON_ERROR));
        return compact('engine', 'count', 'content', 'schema', 'fingerprint');
    }

    public function pending(): bool
    {
        $raw = $this->db->option(self::OPTION);
        if ($raw === null) {
            return false;
        }
        $state = json_decode($raw, true);
        return !is_array($state) || ($state['state'] ?? '') !== 'complete';
    }

    /** @return array{engine:string,count:int,content:string,schema:string,fingerprint:string} */
    public function convert(string $fingerprint, bool $backupConfirmed, bool $writersStopped): array
    {
        if (!$backupConfirmed || !$writersStopped) {
            throw new MigrationException('maintenance_prerequisites');
        }
        return $this->db->locked(function () use ($fingerprint): array {
            if (!ExchangeSchema::ready($this->db)) {
                throw new MigrationException('exchange_setup_required');
            }
            $before = $this->report();
            if (!hash_equals($before['fingerprint'], $fingerprint)) {
                throw new MigrationException('exchange_storage_changed');
            }
            $raw = $this->db->option(self::OPTION);
            $state = $raw === null ? null : json_decode($raw, true);
            if ($raw !== null && (!is_array($state) || !in_array($state['state'] ?? '', ['complete', 'verifying'], true))) {
                throw new MigrationException('exchange_storage_review_required');
            }
            if (is_array($state) && $state['state'] === 'verifying') {
                if (($state['content'] ?? '') !== $before['content'] || ($state['schema'] ?? '') !== $before['schema'] || ($state['count'] ?? null) !== $before['count']) {
                    throw new MigrationException('exchange_storage_review_required');
                }
            } else {
                $state = ['state' => 'verifying', 'content' => $before['content'], 'schema' => $before['schema'], 'count' => $before['count']];
                $this->db->setOption(self::OPTION, json_encode($state, JSON_THROW_ON_ERROR));
            }
            $this->db->assertLock();
            if ($before['engine'] === 'MyISAM') {
                $this->db->execute($this->db->prepare('ALTER TABLE %i ENGINE=InnoDB', $this->db->table('h3_mgmt_xchange')));
            }
            $after = $this->report();
            $this->db->assertLock();
            if ($after['engine'] !== 'InnoDB' || $after['content'] !== $state['content'] || $after['schema'] !== $state['schema'] || $after['count'] !== $state['count']) {
                throw new MigrationException('exchange_storage_review_required');
            }
            $state['state'] = 'complete';
            $this->db->setOption(self::OPTION, json_encode($state, JSON_THROW_ON_ERROR));
            return $after;
        });
    }
}
