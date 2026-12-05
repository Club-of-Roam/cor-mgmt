<?php

declare(strict_types=1);

namespace Cor\Mgmt\Infrastructure\WordPress\Schema;

/** Narrow engine conversion for core tables needed by participant transactions. */
final class CoreEngine
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return array{table:string,key:string,option:string} */
    private function target(string $kind): array
    {
        return match ($kind) {
            'users' => ['table' => $this->db->wpdb->users, 'key' => 'ID', 'option' => 'cor_mgmt_engine_users'],
            'usermeta' => ['table' => $this->db->wpdb->usermeta, 'key' => 'umeta_id', 'option' => 'cor_mgmt_engine_usermeta'],
            'options' => ['table' => $this->db->wpdb->options, 'key' => 'option_id', 'option' => 'cor_mgmt_engine_options'],
            default => throw new \RuntimeException('unsupported_core_engine_target'),
        };
    }

    /** @return array{engine:string,count:int,content:string,schema:string} */
    public function report(string $kind): array
    {
        $target = $this->target($kind);
        $metadata = (new Inspector($this->db))->metadata($target['table']);
        $engine = $metadata['table']['ENGINE'] ?? '';
        if (!in_array($engine, ['MyISAM', 'InnoDB'], true)) {
            throw new \RuntimeException('unsupported_core_engine');
        }
        unset($metadata['table']['ENGINE']);
        foreach ($metadata['indexes'] as &$index) {
            unset($index['Cardinality']);
        }
        unset($index);
        $schema = hash('sha256', json_encode($metadata, JSON_THROW_ON_ERROR));
        $hash = hash_init('sha256');
        $cursor = $count = 0;
        $where = $kind === 'options' ? $this->db->prepare(' AND option_name<>%s', $target['option']) : '';
        do {
            $rows = $this->db->rows($this->db->prepare('SELECT * FROM %i WHERE %i>%d', $target['table'], $target['key'], $cursor) . $where . $this->db->prepare(' ORDER BY %i LIMIT 100', $target['key']));
            foreach ($rows as $row) {
                $cursor = (int) $row[$target['key']];
                hash_update($hash, serialize($row));
                ++$count;
            }
        } while (count($rows) === 100);
        $expected = (int) $this->db->scalar($this->db->prepare('SELECT COUNT(*) FROM %i WHERE 1=1', $target['table']) . $where);
        if ($count !== $expected) {
            throw new \RuntimeException('core_storage_changed');
        }
        return ['engine' => $engine, 'count' => $count, 'content' => hash_final($hash), 'schema' => $schema];
    }

    public function convert(string $kind, bool $backup, bool $stopped): void
    {
        if (!$backup || !$stopped) {
            throw new \RuntimeException('maintenance_prerequisites');
        }
        $target = $this->target($kind);
        $this->db->locked(function () use ($kind, $target): void {
            // Create the checkpoint first; its single bookkeeping row is outside the options content digest.
            if ($this->db->option($target['option']) === null) {
                $this->db->setOption($target['option'], '{"state":"new"}');
            }
            $state = json_decode($this->db->option($target['option']) ?? '', true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($state) || !in_array($state['state'] ?? '', ['new', 'verifying', 'complete'], true)) {
                throw new \RuntimeException('core_storage_review_required');
            }
            $before = $this->report($kind);
            if ($state['state'] === 'verifying') {
                if (($state['count'] ?? null) !== $before['count'] || ($state['content'] ?? '') !== $before['content'] || ($state['schema'] ?? '') !== $before['schema']) {
                    throw new \RuntimeException('core_storage_review_required');
                }
            } else {
                $state = ['state' => 'verifying'] + $before;
                $this->db->setOption($target['option'], json_encode($state, JSON_THROW_ON_ERROR));
            }
            if ($before['engine'] === 'MyISAM') {
                $this->db->assertLock();
                $this->db->execute($this->db->prepare('ALTER TABLE %i ENGINE=InnoDB', $target['table']));
            }
            $after = $this->report($kind);
            if ($after['engine'] !== 'InnoDB' || $after['content'] !== $state['content'] || $after['schema'] !== $state['schema'] || $after['count'] !== $state['count']) {
                throw new \RuntimeException('core_storage_review_required');
            }
            $state['state'] = 'complete';
            $this->db->setOption($target['option'], json_encode($state, JSON_THROW_ON_ERROR));
        });
    }
}
