<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Infrastructure\WordPress\PhaseMessages;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;

final class PhaseMessageAdmin
{
    public static function render(int $race): void
    {
        if (!current_user_can('h3_mgmt_send_emails') || !\H3_MGMT_Security::can_object('races', 'edit', $race) || \H3_MGMT_Security::archived($race)) {
            return;
        }
        global $wpdb;
        $manager = new PhaseMessages(new Database($wpdb), Services::get()->clock);
        foreach ([2 => __('Registration closed notifications', 'h3-mgmt'), 3 => __('Race start notifications', 'h3-mgmt')] as $phase => $label) {
            if ($manager->audience($race, $phase) === null) {
                continue;
            }
            echo '<details class="cor-phase-messages"><summary>' . esc_html($label) . '</summary><p>' . esc_html__('Recipients and participation status were recorded at the first phase transition. Review the current event templates below before preparing messages. Reopening or restarting the event does not automatically create another mailing.', 'h3-mgmt') . '</p>';
            try {
                if (($_POST['phase_prepare'] ?? '') === (string) $phase) {
                    if (!\H3_MGMT_Security::post('cor-mgmt-phase-mail-' . $race) || TeamBoundary::value('phase_confirm') !== '1' || TeamBoundary::number(TeamBoundary::value('race_id')) !== $race) {
                        throw new \RuntimeException('phase_mail_confirmation_required');
                    }
                    $count = $manager->prepare($race, $phase, TeamBoundary::value('phase_fingerprint'));
                    /* translators: %d: messages prepared in this step. */
                    echo '<div class="notice notice-success"><p role="status">' . esc_html(sprintf(__('Prepared %d messages without sending. Repeating this step continues the next batch without duplicating existing messages.', 'h3-mgmt'), $count)) . '</p></div>';
                }
                $preview = $manager->preview($race, $phase);
                /* translators: %d: captured recipient count. */
                echo '<p>' . esc_html(sprintf(__('Recorded recipients: %d', 'h3-mgmt'), $preview['count'])) . '</p>';
                foreach ($preview['issues'] as $issue) {
                    echo '<p role="alert">' . esc_html__('A required event/language template is missing or disabled. Review Event autoresponses before preparing this mailing.', 'h3-mgmt') . ' <code>' . esc_html($issue) . '</code></p>';
                }
                foreach (array_slice($preview['rows'], 0, 20) as $row) {
                    echo '<details><summary>' . esc_html($row['recipient'] . ' · ' . CommunicationAdmin::label($row['action'])) . '</summary><h4>' . esc_html($row['subject']) . '</h4><pre style="white-space:pre-wrap">' . esc_html($row['message']) . '</pre></details>';
                }
                echo '<p>' . esc_html__('The first 20 messages are shown. Each preparation step queues at most 100. Actual delivery still requires the existing event and server release.', 'h3-mgmt') . '</p>';
                if (!$preview['issues'] && $preview['count'] > 0) {
                    echo '<form method="post">';
                    wp_nonce_field('cor-mgmt-phase-mail-' . $race, 'cor_mgmt_nonce', false);
                    echo '<input type="hidden" name="race_id" value="' . esc_attr((string) $race) . '"><input type="hidden" name="phase_prepare" value="' . esc_attr((string) $phase) . '"><input type="hidden" name="phase_fingerprint" value="' . esc_attr($preview['fingerprint']) . '"><p><label><input type="checkbox" name="phase_confirm" value="1" required> ' . esc_html__('I reviewed the recipients, templates and phase context and authorize queue preparation without sending.', 'h3-mgmt') . '</label></p><button class="button" type="submit">' . esc_html__('Prepare next 100 phase messages', 'h3-mgmt') . '</button></form>';
                }
            } catch (\Throwable $error) {
                Services::get()->logger->error('phase_mail_preparation_rejected', $error);
                echo '<p role="alert">' . esc_html__('Phase messages could not be prepared. Reload and review permissions, templates and the preview before retrying.', 'h3-mgmt') . '</p>';
            }
            echo '</details>';
        }
    }
}
