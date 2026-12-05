<?php

declare(strict_types=1);

namespace Cor\Mgmt\Infrastructure\WordPress\Schema;

use Cor\Mgmt\Application\Contracts\Clock;
use Cor\Mgmt\Application\Contracts\RandomSource;
use Cor\Mgmt\Infrastructure\WordPress\Archive;
use Cor\Mgmt\Infrastructure\WordPress\TickerImport;

/** One internal 1.x transition. No execution from activation, readers or cron. */
final class InternalUpgrade
{
    public const OPTION = 'cor_mgmt_internal_upgrade';
    private static bool $executing = false;
    private const MODULES = ['participation', 'results', 'donations', 'communication', 'mailQueue', 'broadcasts', 'exchange', 'ticker', 'archive'];

    public function __construct(private readonly Database $db, private readonly Clock $clock, private readonly RandomSource $random)
    {
    }

    /** @return array<string,mixed>|null */
    public function state(): ?array
    {
        $raw = $this->db->option(self::OPTION);
        if ($raw === null) {
            return null;
        }
        $state = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($state) || ($state['version'] ?? '') !== '1' || !in_array($state['stage'] ?? '', ['modules', 'core', 'exchange', 'ticker', 'archives', 'shadow', 'live', 'activation', 'complete'], true)) {
            throw new \RuntimeException('internal_upgrade_state_invalid');
        }
        return $state;
    }

    public static function blocks(Database $db): bool
    {
        if (self::$executing) {
            return false;
        }
        $raw = $db->option(self::OPTION);
        if ($raw === null) {
            return false;
        }
        $state = json_decode($raw, true);
        return !is_array($state) || ($state['version'] ?? '') !== '1' || ($state['stage'] ?? '') !== 'complete';
    }

    /** @return array{fingerprint:string,issues:list<string>,archives:int,core:array<string,string>} */
    public function review(): array
    {
        if (!str_contains(strtolower($this->db->scalar('SELECT VERSION()') ?? ''), 'mariadb')) {
            throw new \RuntimeException('internal_upgrade_database_not_verified');
        }
        $report = (new Preflight($this->db))->run();
        $core = [];
        foreach (['options', 'users', 'usermeta'] as $kind) {
            $core[$kind] = (new CoreEngine($this->db))->report($kind)['engine'];
        }
        $active = (new Cutover($this->db, $this->clock, $this->random))->state();
        return ['fingerprint' => $report->fingerprint(), 'issues' => $report->issues, 'archives' => ($active['state'] ?? '') === 'active' ? 0 : count($report->archiveIds), 'core' => $core];
    }

    /** Read checkpoint metadata without copying data, recalculating points or exposing participant records.
     * @return array{core:array<string,string>,exchange:string,ticker:string,verified:int,archives:int,copied_images:int,unavailable_images:int,shadow:string,storage:string}
     */
    public function report(): array
    {
        $state = $this->state();
        if (!in_array($state['stage'] ?? '', ['activation', 'complete'], true)) {
            throw new \RuntimeException('internal_upgrade_report_not_ready');
        }
        $core = [];
        foreach (['options', 'users', 'usermeta'] as $kind) {
            $core[$kind] = (new Inspector($this->db))->metadata($this->db->wpdb->{$kind})['table']['ENGINE'] ?? '';
        }
        $live = (new Cutover($this->db, $this->clock, $this->random))->state();
        $copied = $unavailable = 0;
        $archives = is_array($live['archives'] ?? null) ? $live['archives'] : [];
        $archive = new Archive($this->db, $this->clock, $this->random);
        foreach ($archives as $snapshot) {
            if (!is_string($snapshot)) {
                throw new \RuntimeException('internal_upgrade_state_invalid');
            }
            $media = $archive->mediaReport($snapshot);
            $copied += $media['copied'];
            $unavailable += $media['unavailable'];
        }
        $ticker = (new TickerImport($this->db))->status();
        $shadow = is_string($live['shadow'] ?? null) ? (new Runner($this->db, $this->clock, $this->random))->status($live['shadow'])['state'] : '';
        return ['core' => $core, 'exchange' => (new Inspector($this->db))->metadata($this->db->table('h3_mgmt_xchange'))['table']['ENGINE'] ?? '',
            'ticker' => $ticker['state'], 'verified' => $ticker['verified'], 'archives' => count($archives), 'copied_images' => $copied,
            'unavailable_images' => $unavailable, 'shadow' => $shadow, 'storage' => (string) ($live['state'] ?? '')];
    }

    /** @param array<string,mixed> $state */
    private function save(array $state): void
    {
        $state['updated_at'] = $this->clock->now();
        $this->db->setOption(self::OPTION, json_encode($state, JSON_THROW_ON_ERROR));
    }

    public function start(string $fingerprint, int $actor, bool $backup, bool $externalStopped): void
    {
        if (!$backup || !$externalStopped || $actor < 1 || $this->db->option('cor_mgmt_fresh_install') !== null) {
            throw new \RuntimeException('internal_upgrade_prerequisites');
        }
        $this->db->locked(function () use ($fingerprint, $actor): void {
            if ($this->state() !== null) {
                throw new \RuntimeException('internal_upgrade_already_started');
            }
            $report = $this->review();
            if (!hash_equals($report['fingerprint'], $fingerprint)) {
                throw new \RuntimeException('preflight_changed');
            }
            foreach ($report['issues'] as $issue) {
                if (str_starts_with($issue, 'missing_legacy_columns:') || str_starts_with($issue, 'unmapped_race_phase:') || $issue === 'wordpress_user_references_not_checked') {
                    throw new \RuntimeException('internal_upgrade_source_requires_review');
                }
            }
            $this->save(['version' => '1', 'stage' => 'modules', 'index' => 0, 'actor' => $actor, 'started_at' => $this->clock->now(), 'backup_confirmed' => true, 'external_stopped' => true, 'initial_fingerprint' => $fingerprint]);
        });
    }

    /** @return array<string,mixed> */
    public function advance(bool $backup, bool $externalStopped, bool $activate = false): array
    {
        if (!$backup || !$externalStopped) {
            throw new \RuntimeException('maintenance_prerequisites');
        }
        $name = 'cor_upgrade_' . substr(hash('sha256', ($this->db->scalar('SELECT DATABASE()') ?? '') . $this->db->wpdb->prefix), 0, 40);
        if ($this->db->scalar($this->db->prepare('SELECT GET_LOCK(%s,0)', $name)) !== '1') {
            throw new \RuntimeException('internal_upgrade_busy');
        }
        self::$executing = true;
        try {
            $state = $this->state();
            if ($state === null || $state['stage'] === 'complete') {
                throw new \RuntimeException('internal_upgrade_not_resumable');
            }
            $stage = $state['stage'];
            if ($stage === 'modules') {
                $index = (int) ($state['index'] ?? 0);
                if (isset(self::MODULES[$index])) {
                    $method = self::MODULES[$index];
                    (new Installer($this->db))->{$method}();
                    $state['index'] = $index + 1;
                } else {
                    $state['stage'] = 'core';
                    $state['index'] = 0;
                }
            } elseif ($stage === 'core') {
                $kind = ['options', 'users', 'usermeta'][(int) ($state['index'] ?? 0)] ?? '';
                if ($kind !== '') {
                    (new CoreEngine($this->db))->convert($kind, $backup, $externalStopped);
                    $state['index'] = (int) $state['index'] + 1;
                } else {
                    $state['stage'] = 'exchange';
                }
            } elseif ($stage === 'exchange') {
                $storage = new ExchangeStorage($this->db);
                $storage->convert($storage->report()['fingerprint'], $backup, $externalStopped);
                $state['stage'] = 'ticker';
            } elseif ($stage === 'ticker') {
                $ticker = new TickerImport($this->db);
                if ($ticker->status()['state'] === 'pending') {
                    $ticker->start($externalStopped);
                } elseif ($ticker->status()['state'] !== 'native') {
                    $ticker->step();
                } else {
                    $existing = (new Cutover($this->db, $this->clock, $this->random))->state();
                    $state['stage'] = ($existing['state'] ?? '') === 'active' ? 'live' : 'archives';
                    $state['archive_ids'] = (new Preflight($this->db))->run()->archiveIds;
                    $state['index'] = 0;
                }
            } elseif ($stage === 'archives') {
                $race = $state['archive_ids'][(int) ($state['index'] ?? 0)] ?? null;
                if ($race === null) {
                    $state['stage'] = 'shadow';
                } else {
                    $archive = new Archive($this->db, $this->clock, $this->random);
                    $id = $archive->start((int) $race, (int) $state['actor'], 'migration');
                    $run = $archive->run($id);
                    if (in_array($run['state'], ['ready', 'sealed'], true)) {
                        $state['index'] = (int) $state['index'] + 1;
                    } else {
                        $archive->step($id);
                    }
                }
            } elseif ($stage === 'shadow') {
                $runner = new Runner($this->db, $this->clock, $this->random);
                $id = $runner->start((new Preflight($this->db))->run()->fingerprint());
                $state['shadow'] = $id;
                if ($runner->status($id)['state'] === 'verified') {
                    $state['stage'] = 'live';
                } else {
                    $runner->step($id, 100);
                }
            } elseif ($stage === 'live') {
                $cutover = new Cutover($this->db, $this->clock, $this->random);
                $live = $cutover->state();
                if ($live === null || in_array($live['state'], ['abandoned', 'rolled_back'], true)) {
                    $cutover->start((string) $state['shadow'], (new Preflight($this->db))->run()->fingerprint(), (int) $state['actor']);
                } elseif ($live['state'] === 'ready') {
                    $state['stage'] = 'activation';
                } elseif (in_array($live['state'], ['switching', 'reverting'], true)) {
                    $cutover->recover();
                } elseif ($live['state'] === 'active') {
                    $state['stage'] = 'complete';
                } else {
                    $cutover->step();
                }
            } elseif ($stage === 'activation' && $activate) {
                $cutover = new Cutover($this->db, $this->clock, $this->random);
                $live = $cutover->state();
                if (in_array($live['state'] ?? '', ['switching', 'reverting'], true)) {
                    $cutover->recover();
                } elseif (($live['state'] ?? '') !== 'active') {
                    $cutover->activate();
                }
                if (!$cutover->runtimeReady()) {
                    throw new \RuntimeException('internal_upgrade_activation_requires_review');
                }
                $state['stage'] = 'complete';
                $state['completed_at'] = $this->clock->now();
            }
            if ($state['stage'] === 'complete') {
                foreach (['options', 'users', 'usermeta'] as $kind) {
                    if ((new CoreEngine($this->db))->report($kind)['engine'] !== 'InnoDB') {
                        throw new \RuntimeException('internal_upgrade_core_storage_requires_review');
                    }
                }
                $state['completed_at'] = $this->clock->now();
            }
            $this->save($state);
            return $state;
        } finally {
            self::$executing = false;
            $this->db->scalar($this->db->prepare('SELECT RELEASE_LOCK(%s)', $name));
        }
    }
}
