<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;
use Cor\Mgmt\Infrastructure\WordPress\Schema\InternalUpgrade;

final class UpgradeAssistant
{
    public static function manager(): InternalUpgrade
    {
        global $wpdb;
        return new InternalUpgrade(new Database($wpdb), Services::get()->clock, Services::get()->random);
    }

    public static function register(): void
    {
        add_action('wp_ajax_cor_mgmt_internal_upgrade', static function (): void {
            try {
                wp_send_json_success(self::submit());
            } catch (\Throwable $error) {
                Services::get()->logger->error('internal_upgrade_stopped', $error);
                wp_send_json_error(['message' => __('The transition stopped. Keep external writers paused, reload System status and review the checkpoint before resuming. No automatic retry or rollback was started.', 'h3-mgmt')], 409);
            }
        });
        add_action('admin_enqueue_scripts', static function (): void {
            if (($_GET['page'] ?? '') === 'cor-mgmt-system') {
                wp_enqueue_script('cor-mgmt-upgrade', plugins_url('js/cor-mgmt-upgrade.js', dirname(__DIR__, 2) . '/h3-management.php'), [], '2', true);
            }
        });
    }

    /** @return array{stage:string,message:string,done:bool,fingerprint?:string,issues?:list<string>,details?:list<string>} */
    public static function submit(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !current_user_can('manage_options') || !wp_verify_nonce(TeamBoundary::value('cor_mgmt_nonce'), 'cor-mgmt-internal-upgrade')) {
            throw new \RuntimeException('internal_upgrade_forbidden');
        }
        $operation = TeamBoundary::value('upgrade_operation');
        $manager = self::manager();
        if ($operation === 'review') {
            $review = $manager->review();
            /* translators: %d: historical events requiring an archive snapshot. */
            return ['stage' => 'review', 'message' => sprintf(__('Preflight complete. Historical events to freeze: %d. Review all findings before starting.', 'h3-mgmt'), $review['archives']), 'fingerprint' => $review['fingerprint'], 'issues' => $review['issues'], 'done' => true];
        }
        $backup = TeamBoundary::value('upgrade_backup') === '1';
        $stopped = TeamBoundary::value('upgrade_stopped') === '1';
        if ($operation === 'start') {
            $manager->start(TeamBoundary::value('upgrade_fingerprint'), get_current_user_id(), $backup, $stopped);
            $stage = 'modules';
        } elseif (in_array($operation, ['advance', 'activate'], true)) {
            if ($operation === 'activate' && TeamBoundary::value('upgrade_activate') !== '1') {
                throw new \RuntimeException('internal_upgrade_activation_confirmation');
            }
            $state = $manager->advance($backup, $stopped, $operation === 'activate');
            $stage = (string) $state['stage'];
        } else {
            throw new \RuntimeException('invalid_upgrade_operation');
        }
        $result = ['stage' => $stage, 'message' => self::label($stage), 'done' => in_array($stage, ['activation', 'complete'], true)];
        if ($result['done']) {
            $result['details'] = self::details($manager);
        }
        return $result;
    }

    /** @return list<string> */
    private static function details(InternalUpgrade $manager): array
    {
        $report = $manager->report();
        return [
            /* translators: 1: options engine, 2: users engine, 3: usermeta engine. */
            sprintf(__('WordPress core tables: options %1$s; users %2$s; usermeta %3$s.', 'h3-mgmt'), $report['core']['options'], $report['core']['users'], $report['core']['usermeta']),
            /* translators: %s: database storage engine. */
            sprintf(__('Notice board storage: %s.', 'h3-mgmt'), $report['exchange']),
            /* translators: 1: ticker storage state, 2: verified historical rows. */
            sprintf(__('Ticker storage: %1$s. Independently verified historical rows: %2$d.', 'h3-mgmt'), $report['ticker'], $report['verified']),
            /* translators: 1: archived events, 2: copied images, 3: unavailable images. */
            sprintf(__('Historical events: %1$d. Copied images: %2$d. Unavailable images: %3$d. Missing originals cannot be restored by migration; their references are retained and the archive shows a fallback.', 'h3-mgmt'), $report['archives'], $report['copied_images'], $report['unavailable_images']),
            /* translators: 1: comparison state, 2: active storage state. */
            sprintf(__('Historical comparison: %1$s. New active storage: %2$s. Original tables and saved results are retained.', 'h3-mgmt'), $report['shadow'], $report['storage']),
        ];
    }

    /** @param list<string> $items */
    private static function listItems(array $items): void
    {
        echo '<ul>';
        foreach ($items as $item) {
            echo '<li>' . esc_html($item) . '</li>';
        }
        echo '</ul>';
    }

    private static function label(string $stage): string
    {
        return match ($stage) {
            'modules' => __('Setting up and checking module storage.', 'h3-mgmt'),
            'core' => __('Checking and converting the core tables required for participant transactions.', 'h3-mgmt'),
            'exchange' => __('Converting and verifying notice board storage.', 'h3-mgmt'),
            'ticker' => __('Copying and independently verifying historical ticker data.', 'h3-mgmt'),
            'archives' => __('Freezing historical started events without recalculating their results.', 'h3-mgmt'),
            'shadow' => __('Preparing and verifying the complete historical comparison copy.', 'h3-mgmt'),
            'live' => __('Preparing and verifying the new active tables. Original tables are retained.', 'h3-mgmt'),
            'activation' => __('Preparation is verified. Review the report and explicitly activate the new storage below. Writers remain paused.', 'h3-mgmt'),
            'complete' => __('The internal transition is complete. Verified storage is active; the report and original tables are retained. The assistant cannot be started again.', 'h3-mgmt'),
            default => __('Review the transition prerequisites before starting.', 'h3-mgmt'),
        };
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $db = new Database($wpdb);
        if ($db->option('cor_mgmt_fresh_install') !== null) {
            return;
        }
        try {
            $manager = self::manager();
            $state = $manager->state();
            $stage = (string) ($state['stage'] ?? 'review');
            echo '<section id="cor-internal-upgrade"><h2>' . esc_html__('One-time internal transition to cor-mgmt 2.0', 'h3-mgmt') . '</h2>';
            if ($stage === 'complete') {
                echo '<details><summary>' . esc_html__('Completed transition report', 'h3-mgmt') . '</summary><p>' . esc_html(self::label($stage)) . '</p>';
                self::listItems(self::details($manager));
                echo '<details><summary>' . esc_html__('Technical checkpoint', 'h3-mgmt') . '</summary><pre>' . esc_html(wp_json_encode($state, JSON_PRETTY_PRINT) ?: '') . '</pre></details></details></section>';
                return;
            }
            echo '<p>' . esc_html__('This assistant is only for the existing internal installation. First create a full database and media backup outside the public web directory and verify restoration separately. Stop external writers, old plugin versions, scripts and scheduled jobs. The confirmations below do not create a backup or stop those services. The assistant locks cooperating cor-mgmt writers after start; WordPress, other plugins and external database access still require your maintenance window.', 'h3-mgmt') . '</p><p>' . esc_html(self::label($stage)) . '</p>';
            if (($_POST['upgrade_operation'] ?? '') !== '') {
                $result = self::submit();
                echo '<div class="notice ' . (!empty($result['issues']) ? 'notice-warning' : ($result['stage'] === 'complete' ? 'notice-success' : 'notice-info')) . '"><p role="status">' . esc_html($result['message']) . '</p>';
                self::listItems($result['issues'] ?? []);
                self::listItems($result['details'] ?? []);
                echo '</div>';
                $stage = $result['stage'];
                $state = $manager->state();
                if ($stage === 'complete') {
                    echo '</section>';
                    return;
                }
            }
            if ($stage === 'activation') {
                echo '<h3>' . esc_html__('Verification report before activation', 'h3-mgmt') . '</h3>';
                self::listItems(self::details($manager));
            }
            echo '<form method="post" data-cor-upgrade data-url="' . esc_url(admin_url('admin-ajax.php')) . '" data-stage="' . esc_attr($stage) . '">';
            wp_nonce_field('cor-mgmt-internal-upgrade', 'cor_mgmt_nonce', false);
            echo '<input type="hidden" name="action" value="cor_mgmt_internal_upgrade"><input type="hidden" name="upgrade_fingerprint" value="' . esc_attr($result['fingerprint'] ?? '') . '"><p><button class="button" type="submit" name="upgrade_operation" value="review" formnovalidate>' . esc_html__('Run read-only preflight', 'h3-mgmt') . '</button></p><p><label><input type="checkbox" name="upgrade_backup" value="1" required> ' . esc_html__('A complete current backup exists and restoration has been verified.', 'h3-mgmt') . '</label></p><p><label><input type="checkbox" name="upgrade_stopped" value="1" required> ' . esc_html__('All external writers and scheduled jobs remain stopped for the complete transition.', 'h3-mgmt') . '</label></p>';
            echo '<p><button class="button button-primary" type="submit" name="upgrade_operation" value="' . esc_attr($state === null ? 'start' : 'advance') . '" data-upgrade-run' . ($stage === 'activation' ? ' hidden' : '') . '>' . esc_html($state === null ? __('Start verified preparation', 'h3-mgmt') : __('Continue preparation', 'h3-mgmt')) . '</button></p><div data-upgrade-activation' . ($stage === 'activation' ? '' : ' hidden') . '><p><label><input type="checkbox" name="upgrade_activate" value="1"> ' . esc_html__('I reviewed the verification report and authorize activation of the new storage.', 'h3-mgmt') . '</label></p><button class="button button-primary" type="submit" name="upgrade_operation" value="activate">' . esc_html__('Activate verified storage', 'h3-mgmt') . '</button></div><div class="notice inline" hidden data-upgrade-status role="status" aria-live="polite"></div></form>';
            echo '<p>' . esc_html__('If interrupted, keep the maintenance window in place and continue here. Do not delete checkpoints or original tables. Recovery and rollback reports remain available in the archive and storage tools; an active transition can only advance through this assistant.', 'h3-mgmt') . '</p></section>';
        } catch (\Throwable $error) {
            Services::get()->logger->error('internal_upgrade_view_failed', $error);
            echo '<p role="alert">' . esc_html__('The internal transition needs review. Existing data and checkpoints are retained. Do not reopen writers until the checkpoint has been checked.', 'h3-mgmt') . '</p>';
        }
    }
}
