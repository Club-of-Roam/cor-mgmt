<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Application\Migration\MigrationException;
use Cor\Mgmt\Domain\InstallationStatus;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Installer;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Preflight;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Runner;
use Throwable;

/** Protected, explicit administration; normal requests never start schema work. */
final class SchemaTools
{
    public static function register(): void
    {
        add_action('wp_ajax_cor_mgmt_schema', [self::class,'request']);
        add_action('admin_enqueue_scripts', static function (string $hook): void {
            if (in_array($hook, ['tools_page_cor-mgmt-system', 'cor-mgmt-tools_page_cor-mgmt-system'], true)) {
                wp_enqueue_script('cor-mgmt-schema', plugins_url('js/h3-mgmt-schema.js', dirname(__DIR__, 2) . '/h3-management.php'), [], '1.3', true);
            }
        });
    }
    public static function request(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_send_json_error(['code' => 'post_required'], 405);
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['code' => 'forbidden'], 403);
        }
        $nonce = $_POST['nonce'] ?? null;
        if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'cor-mgmt-schema')) {
            wp_send_json_error(['code' => 'invalid_nonce'], 403);
        }
        if (Lifecycle::prerequisiteErrors()) {
            wp_send_json_error(['code' => 'requirements'], 400);
        }
        $operation = $_POST['operation'] ?? null;
        if (!is_string($operation) || !in_array($operation, ['install','participation-setup','results-setup','donation-setup','communication-setup','mail-queue-setup','broadcast-setup','exchange-setup','exchange-review','exchange-convert','archive-setup','donation-audit','preflight','start','step','abandon'], true)) {
            wp_send_json_error(['code' => 'invalid_operation'], 400);
        }
        if (in_array($operation, ['start','step','exchange-convert'], true) && (($_POST['backup'] ?? '') !== '1' || ($_POST['quiesced'] ?? '') !== '1')) {
            wp_send_json_error(['code' => 'maintenance_prerequisites'], 400);
        }
        global $wpdb;
        $suppressed = $wpdb->suppress_errors(true);
        try {
            $db = new Database($wpdb);
            $runtime = Services::get();
            $upgrade = (new \Cor\Mgmt\Infrastructure\WordPress\Schema\InternalUpgrade($db, $runtime->clock, $runtime->random))->state();
            if (in_array($operation, ['start', 'step'], true) && ($upgrade['stage'] ?? '') === 'complete') {
                throw new MigrationException('internal_upgrade_complete');
            }
            $runner = new Runner($db, $runtime->clock, $runtime->random);
            if ($operation === 'install') {
                (new Installer($db))->fresh();
                $data = ['reload' => true];
            } elseif ($operation === 'participation-setup') {
                (new Installer($db))->participation();
                $data = ['reload' => true];
            } elseif ($operation === 'results-setup') {
                (new Installer($db))->results();
                $data = ['reload' => true];
            } elseif ($operation === 'donation-setup') {
                (new Installer($db))->donations();
                $data = ['reload' => true];
            } elseif ($operation === 'communication-setup') {
                (new Installer($db))->communication();
                $data = ['reload' => true];
            } elseif ($operation === 'mail-queue-setup') {
                (new Installer($db))->mailQueue();
                $data = ['reload' => true];
            } elseif ($operation === 'broadcast-setup') {
                (new Installer($db))->broadcasts();
                $data = ['reload' => true];
            } elseif ($operation === 'exchange-setup') {
                (new Installer($db))->exchange();
                $data = ['reload' => true];
            } elseif ($operation === 'exchange-review' || $operation === 'exchange-convert') {
                $storage = new \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeStorage($db);
                $fingerprint = $_POST['exchange_fingerprint'] ?? '';
                $report = $operation === 'exchange-review' ? $storage->report()
                    : $storage->convert(is_string($fingerprint) ? wp_unslash($fingerprint) : '', ($_POST['backup'] ?? '') === '1', ($_POST['quiesced'] ?? '') === '1');
                $data = ['exchange_fingerprint' => $report['fingerprint'], 'engine' => $report['engine'], 'count' => $report['count'], 'reload' => $operation === 'exchange-convert'];
            } elseif ($operation === 'archive-setup') {
                (new Installer($db))->archive();
                $data = ['reload' => true];
            } elseif ($operation === 'donation-audit') {
                $data = \Cor\Mgmt\Infrastructure\WordPress\DonationAudit::report($db);
            } elseif ($operation === 'preflight') {
                $report = (new Preflight($db))->run();
                $tables = [];
                foreach ($report->tables as $name => $table) {
                    $tables[$name] = ['count' => $table['count'],'hash' => $table['hash']];
                }
                $data = ['fingerprint' => $report->fingerprint(),'tables' => $tables,'issues' => $report->issues,'archive_count' => count($report->archiveIds)];
            } elseif ($operation === 'start') {
                $fingerprint = $_POST['fingerprint'] ?? null;
                if (!is_string($fingerprint) || !preg_match('/^[a-f0-9]{64}$/D', $fingerprint)) {
                    throw new MigrationException('invalid_fingerprint');
                }
                $data = $runner->status($runner->start($fingerprint));
            } else {
                $id = $_POST['run_id'] ?? null;
                if (!is_string($id)) {
                    throw new MigrationException('invalid_run_id');
                }
                if ($operation === 'abandon') {
                    $runner->abandon($id);
                    $data = ['reload' => true];
                } else {
                    $data = $runner->step($id, 100);
                }
            }
        } catch (Throwable $error) {
            $code = $error instanceof MigrationException ? $error->getMessage() : 'schema_operation_failed';
            if (!preg_match('/^[a-z_]{1,64}$/D', $code)) {
                $code = 'schema_operation_failed';
            }
            $wpdb->suppress_errors($suppressed);
            wp_send_json_error(['code' => $code], 400);
        }
        $wpdb->suppress_errors($suppressed);
        wp_send_json_success($data);
    }
    public static function render(InstallationStatus $status): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $db = new Database($wpdb);
        $run = null;
        try {
            $runtime = Services::get();
            $run = (new Runner($db, $runtime->clock, $runtime->random))->current();
        } catch (MigrationException) {
        /* Unrecognized target storage is reported by explicit preflight. */
        }
        echo '<section id="cor-mgmt-schema" data-url="' . esc_url(admin_url('admin-ajax.php')) . '" data-nonce="' . esc_attr(wp_create_nonce('cor-mgmt-schema')) . '" data-busy-text="' . esc_attr__('Please wait, processing...', 'h3-mgmt') . '" data-reload-text="' . esc_attr__('Processing complete. Reloading the page...', 'h3-mgmt') . '" data-complete-text="' . esc_attr__('Processing complete.', 'h3-mgmt') . '" data-error-text="' . esc_attr__('Processing failed. Please review the message below.', 'h3-mgmt') . '">';
        echo '<div data-progress role="status" aria-live="polite" hidden><p><span data-spinner class="spinner" style="display:none;float:none;vertical-align:middle;margin:0 8px 0 0" aria-hidden="true" hidden></span><strong data-progress-text></strong></p></div>';
        if ($status === InstallationStatus::Ready && !\Cor\Mgmt\Infrastructure\WordPress\Schema\ParticipationSchema::ready($db)) {
            echo '<p><button type="button" class="button button-primary" data-operation="participation-setup">' . esc_html__('Set up team and invitation storage', 'h3-mgmt') . '</button></p>';
        }
        if ($status === InstallationStatus::Ready && !\Cor\Mgmt\Infrastructure\WordPress\Schema\ResultsSchema::ready($db)) {
            echo '<p><button type="button" class="button button-primary" data-operation="results-setup">' . esc_html__('Set up result storage', 'h3-mgmt') . '</button></p>';
        }
        if ($status === InstallationStatus::Ready && !\Cor\Mgmt\Infrastructure\WordPress\Schema\DonationSchema::ready($db)) {
            echo '<p><button type="button" class="button button-primary" data-operation="donation-setup">' . esc_html__('Set up donation storage', 'h3-mgmt') . '</button></p>';
        }
        if ($status === InstallationStatus::Ready && !\Cor\Mgmt\Infrastructure\WordPress\Schema\CommunicationSchema::ready($db)) {
            echo '<p><button type="button" class="button button-primary" data-operation="communication-setup">' . esc_html__('Set up event autoresponse storage', 'h3-mgmt') . '</button></p>';
        }
        if ($status === InstallationStatus::Ready && !\Cor\Mgmt\Infrastructure\WordPress\Schema\MailQueueSchema::ready($db)) {
            echo '<p><button type="button" class="button button-primary" data-operation="mail-queue-setup">' . esc_html__('Set up mail queue storage', 'h3-mgmt') . '</button></p>';
        }
        foreach (['broadcast-setup' => \Cor\Mgmt\Infrastructure\WordPress\Schema\BroadcastSchema::ready($db), 'exchange-setup' => \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeSchema::ready($db)] as $operation => $ready) {
            if ($status === InstallationStatus::Ready && !$ready) {
                echo '<p><button type="button" class="button button-primary" data-operation="' . esc_attr($operation) . '">' . esc_html($operation === 'broadcast-setup' ? __('Set up manual mail storage', 'h3-mgmt') : __('Set up exchange audit storage', 'h3-mgmt')) . '</button></p>';
            }
        }
        if ($status === InstallationStatus::Ready) {
            if (!\Cor\Mgmt\Infrastructure\WordPress\Schema\ArchiveSchema::ready($db)) {
                echo '<p><button type="button" class="button button-primary" data-operation="archive-setup">' . esc_html__('Set up archive storage', 'h3-mgmt') . '</button></p>';
                echo '<p>' . esc_html__('Creates archive storage only. No race is frozen, no historical data is copied and no active tables are switched.', 'h3-mgmt') . '</p>';
            }
            echo '<p><button type="button" class="button" data-operation="donation-audit">' . esc_html__('Review donation storage (read only)', 'h3-mgmt') . '</button></p>';
        }
        echo '<h2>' . esc_html__('Database setup and migration', 'h3-mgmt') . '</h2>';
        if ($status === InstallationStatus::Ready && $db->exists($db->table('h3_mgmt_xchange'))) {
            $engine = $db->scalar($db->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $db->table('h3_mgmt_xchange')));
            $pending = (new \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeStorage($db))->pending();
            echo '<h3>' . esc_html__('HitchMate XChange storage', 'h3-mgmt') . '</h3>';
            if ($engine === 'InnoDB' && !$pending) {
                echo '<div class="notice notice-success inline" role="status"><p>' . esc_html__('Exchange storage uses InnoDB. No conversion is required.', 'h3-mgmt') . '</p></div>';
            } else {
                echo '<p>' . esc_html__('Saving exchange messages is blocked until storage is converted and verified. First review the table. Before conversion, confirm a restorable database backup and stop all writers using the confirmations below. Conversion changes only the exchange table engine; messages, IDs, timestamps and indexes are compared afterwards. An interrupted conversion can be reviewed and verified again.', 'h3-mgmt') . '</p>';
                echo '<p><button type="button" class="button" data-operation="exchange-review">' . esc_html__('Review exchange storage (read only)', 'h3-mgmt') . '</button> <button type="button" class="button" data-operation="exchange-convert">' . esc_html__('Convert exchange storage to InnoDB and verify', 'h3-mgmt') . '</button></p>';
            }
        }
        echo '<p>' . esc_html__('Migration prepares a separate verified copy and retains current data. Active storage switching and frozen race archives are managed separately in the archive tools.', 'h3-mgmt') . '</p>';
        echo '<p><a class="button" href="' . esc_url(admin_url('tools.php?page=cor-mgmt-archives')) . '">' . esc_html__('Open archive and storage transition tools', 'h3-mgmt') . '</a></p>';
        if ($status === InstallationStatus::Fresh || (new Installer($db))->pendingFresh()) {
            echo '<p><button type="button" class="button button-primary" data-operation="install">' . esc_html__('Set up plugin tables', 'h3-mgmt') . '</button></p>';
        } elseif ($status === InstallationStatus::Ready) {
            echo '<p><label><input type="checkbox" data-backup> ' . esc_html__('A restorable backup is available.', 'h3-mgmt') . '</label></p>';
            echo '<p><label><input type="checkbox" data-quiesced> ' . esc_html__('Source writes, background jobs and external writers are stopped for the complete copy and verification.', 'h3-mgmt') . '</label></p>';
            $upgrade = json_decode($db->option(\Cor\Mgmt\Infrastructure\WordPress\Schema\InternalUpgrade::OPTION) ?? '{}', true);
            if ($db->option('cor_mgmt_fresh_install') === null && ($upgrade['stage'] ?? '') !== 'complete') {
                echo '<details><summary>' . esc_html__('Advanced migration comparison and recovery', 'h3-mgmt') . '</summary><p>' . esc_html__('Use the guided internal transition above for the regular one-time upgrade. These individual controls are retained for diagnosis and recovery.', 'h3-mgmt') . '</p><p><button type="button" class="button" data-operation="preflight">' . esc_html__('Check existing data', 'h3-mgmt') . '</button></p>';
                echo '<p><button type="button" class="button" data-operation="start">' . esc_html__('Prepare migration copy', 'h3-mgmt') . '</button></p>';
                if ($run !== null) {
                    echo '<p><button type="button" class="button" data-operation="step" data-run="' . esc_attr($run) . '">' . esc_html__('Resume existing copy', 'h3-mgmt') . '</button> ';
                    echo '<button type="button" class="button" data-operation="abandon" data-run="' . esc_attr($run) . '">' . esc_html__('Close this run and retain its data', 'h3-mgmt') . '</button></p>';
                }
                echo '</details>';
            }
        }
        echo '<pre role="status" aria-live="polite" data-report></pre></section>';
    }
}
