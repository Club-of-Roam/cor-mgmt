<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Infrastructure\WordPress\Schema\ArchiveSchema;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;

/** Routine event closure stays in the event editor; snapshot steps remain bounded and resumable. */
final class EventArchive
{
    public static function register(): void
    {
        add_action('wp_ajax_cor_mgmt_event_archive', static function (): void {
            try {
                wp_send_json_success(self::submit());
            } catch (\Throwable $error) {
                Services::get()->logger->error('event_archive_rejected', $error);
                wp_send_json_error(['message' => __('Archiving stopped. Reload this event and review its status before continuing. Existing data is retained.', 'h3-mgmt')], 409);
            }
        });
        add_action('admin_enqueue_scripts', static function (): void {
            if (($_GET['page'] ?? '') === 'h3-mgmt-races') {
                wp_enqueue_script('cor-mgmt-event-archive', plugins_url('js/cor-mgmt-event-archive.js', dirname(__DIR__, 2) . '/h3-management.php'), [], '1', true);
            }
        });
    }

    /** @return array<string,string|null> */
    private static function current(int $race): array
    {
        global $wpdb;
        $db = new Database($wpdb);
        if (!ArchiveSchema::ready($db)) {
            throw new \RuntimeException('archive_setup_required');
        }
        $run = $db->rows($db->prepare("SELECT * FROM %i WHERE race_id=%d AND state<>'abandoned' ORDER BY created_at DESC,snapshot_id DESC LIMIT 1", $db->table('cor_mgmt_archive_runs'), $race))[0] ?? [];
        return ($run['state'] ?? '') === 'sealed' && ArchiveBoundary::archive()->published($race) === '' ? [] : $run;
    }

    /** @return array{state:string,copied:int,total:int,done:bool,message:string,needs_review:bool} */
    public static function submit(): array
    {
        $race = TeamBoundary::number(TeamBoundary::value('archive_race', '0'));
        if ($race < 1 || !current_user_can('manage_options') || !\H3_MGMT_Security::can_object('races', 'edit', $race) || !\H3_MGMT_Security::post('cor-mgmt-event-archive-' . $race) || TeamBoundary::value('archive_confirm') !== '1') {
            throw new \RuntimeException('archive_confirmation_required');
        }
        $archive = ArchiveBoundary::archive();
        $run = self::current($race);
        if (!$run) {
            if (!hash_equals(EventAdmin::editor()->revision('race', $race), TeamBoundary::value('archive_revision'))) {
                throw new \RuntimeException('stale_record');
            }
            $run = $archive->run($archive->start($race, get_current_user_id(), 'completion'));
        }
        if (($run['mode'] ?? '') !== 'completion') {
            throw new \RuntimeException('archive_mode_conflict');
        }
        $id = $run['snapshot_id'] ?? '';
        $before = $archive->mediaReport($id);
        if ($run['state'] === 'ready' && ($before['unavailable'] === 0 || TeamBoundary::value('archive_publish') === '1')) {
            $archive->complete($id);
            $run = $archive->run($id);
        } elseif (!in_array($run['state'], ['ready', 'sealed'], true)) {
            $run = $archive->step($id);
        }
        $plan = json_decode($run['plan'] ?? '{}', true, 512, JSON_THROW_ON_ERROR);
        $total = 0;
        foreach (is_array($plan) ? $plan : [] as $definition) {
            $total += (int) $definition['count'];
        }
        $done = $run['state'] === 'sealed';
        $media = $archive->mediaReport($id);
        /* translators: 1: copied records, 2: total records. */
        $message = $done ? __('Event archived successfully. Its verified snapshot is now read-only.', 'h3-mgmt') : sprintf(__('Archiving: %1$d of %2$d records copied. Verification follows before publication.', 'h3-mgmt'), (int) ($run['copied'] ?? 0), $total);
        $review = $run['state'] === 'ready' && $media['unavailable'] > 0;
        if ($review) {
            $message = __('Verification complete. Review the unavailable image report and confirm publication with fallback images.', 'h3-mgmt');
        }
        $message .= ' ' . self::mediaSummary($id, $review);
        return ['state' => $run['state'] ?? '', 'copied' => (int) ($run['copied'] ?? 0), 'total' => $total, 'done' => $done, 'message' => $message, 'needs_review' => $review];
    }

    private static function mediaSummary(string $id, bool $areas): string
    {
        $archive = ArchiveBoundary::archive();
        $media = $archive->mediaReport($id);
        if ($media['unavailable'] === 0) {
            return '';
        }
        /* translators: %d: number of unavailable source images. */
        $message = sprintf(__('Unavailable source images: %d. The archive uses a fallback for these references.', 'h3-mgmt'), $media['unavailable']);
        if ($areas) {
            $message .= ' ' . __('Affected records', 'h3-mgmt') . ':';
            foreach ($archive->unavailableMediaAreas($id) as $kind => $count) {
                $label = match ($kind) {
                    'team' => __('Teams', 'h3-mgmt'), 'route' => __('Routes', 'h3-mgmt'), 'race' => __('Event', 'h3-mgmt'),
                    'sponsor' => __('Supporters', 'h3-mgmt'), 'usermeta' => __('Participant profiles', 'h3-mgmt'),
                    default => __('Ticker or other records', 'h3-mgmt'),
                };
                $message .= ' ' . $label . ': ' . $count . '.';
            }
        }
        return $message;
    }

    public static function render(int $race): void
    {
        if ($race < 1 || !current_user_can('manage_options') || !\H3_MGMT_Security::can_object('races', 'edit', $race)) {
            return;
        }
        try {
            $archive = ArchiveBoundary::archive();
            $run = self::current($race);
            $phase = \H3_MGMT_Security::phase($race);
            if ($phase !== 3 && !$run) {
                return;
            }
            echo '<section id="cor-event-archive"><h2>' . esc_html__('Archive event', 'h3-mgmt') . '</h2>';
            if (($run['state'] ?? '') === 'sealed') {
                echo '<div class="notice notice-success"><p>' . esc_html__('This event has a verified, read-only archive.', 'h3-mgmt') . '</p></div></section>';
                return;
            }
            if (($_POST['cor_archive_operation'] ?? '') === 'step') {
                $result = self::submit();
                echo '<div class="notice ' . ($result['done'] ? 'notice-success' : 'notice-info') . '"><p role="status">' . esc_html($result['message']) . '</p></div>';
                if ($result['done']) {
                    echo '</section>';
                    return;
                }
                $run = self::current($race);
            }
            echo '<p>' . esc_html__('Archiving freezes this event, its participants, results and ticker. Editing is blocked while the snapshot is copied and verified. Originals are retained. Unavailable source pictures are reported and shown with a fallback; they are not repaired. Keep this page open until completion. An interrupted run can be continued here.', 'h3-mgmt') . '</p><form method="post" data-cor-event-archive data-url="' . esc_url(admin_url('admin-ajax.php')) . '">';
            wp_nonce_field('cor-mgmt-event-archive-' . $race, 'cor_mgmt_nonce', false);
            echo '<input type="hidden" name="action" value="cor_mgmt_event_archive"><input type="hidden" name="cor_archive_operation" value="step"><input type="hidden" name="archive_race" value="' . esc_attr((string) $race) . '"><input type="hidden" name="archive_revision" value="' . esc_attr(EventAdmin::editor()->revision('race', $race)) . '"><p><label><input type="checkbox" name="archive_confirm" value="1" required> ' . esc_html__('I want to freeze and archive this event. I understand that ordinary editing will no longer be possible.', 'h3-mgmt') . '</label></p>';
            $review = ($run['state'] ?? '') === 'ready' && $archive->mediaReport($run['snapshot_id'] ?? '')['unavailable'] > 0;
            if ($review && empty($result)) {
                echo '<p role="status">' . esc_html(self::mediaSummary($run['snapshot_id'] ?? '', true)) . '</p>';
            }
            echo '<p data-cor-archive-review' . ($review ? '' : ' hidden') . '><label><input type="checkbox" name="archive_publish" value="1"' . ($review ? ' required' : '') . '> ' . esc_html__('I reviewed the unavailable image report and want to publish this verified archive with fallback images.', 'h3-mgmt') . '</label></p><button class="button" type="submit">' . esc_html($run ? __('Continue archiving', 'h3-mgmt') : __('Archive this event', 'h3-mgmt')) . '</button><p class="notice inline" hidden data-cor-archive-status role="status" aria-live="polite"></p></form></section>';
        } catch (\Throwable $error) {
            Services::get()->logger->error('event_archive_view_failed', $error);
            echo '<p role="alert">' . esc_html__('Archiving requires a setup or status review. Open System status for the storage report. Existing data is retained.', 'h3-mgmt') . '</p>';
        }
    }
}
