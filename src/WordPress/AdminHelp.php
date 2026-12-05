<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

/** Contextual WordPress help with a short introduction on every plugin screen. */
final class AdminHelp
{
    /** @return array{string,string,string}|null */
    public static function content(string $page): ?array
    {
        $common = __('Use the filters to narrow the list, open a record to review it, then save your changes. Availability depends on your permissions and the event phase. Archived event data cannot be edited.', 'h3-mgmt');
        return match ($page) {
            'h3-mgmt-races' => [__('Events / Races', 'h3-mgmt'), __('Manage event settings, participation phases, feature switches and the event pages here.', 'h3-mgmt'), __('Create an event first, review its default information and messages, then configure its pages. Opening registration, closing registration and starting the race change which actions are available. Archiving freezes the verified event record.', 'h3-mgmt')],
            'h3-mgmt-routes', 'h3-mgmt-stages' => [__('Routes and stages', 'h3-mgmt'), __('Select an event before reviewing its routes and destinations.', 'h3-mgmt'), $common . ' ' . __('Routes with assigned teams and stages with recorded results cannot simply be deleted. Capacity warnings preserve existing assignments.', 'h3-mgmt')],
            'h3-mgmt-teams', 'h3-mgmt-participants' => [__('Teams and participants', 'h3-mgmt'), __('Review team membership and participant requirements for the selected event.', 'h3-mgmt'), $common . ' ' . __('Payment and waiver confirmation are organizer actions. Undoing confirmation can make a team incomplete and release its route before the race starts. Selecting rows alone does not perform an action.', 'h3-mgmt')],
            'h3-mgmt-emails' => [__('Manual emails and campaigns', 'h3-mgmt'), __('Preview your recipients and message, create a campaign, then open the campaign to prepare and release it.', 'h3-mgmt'), __('Preview does not send anything. Creating a campaign records the recipients and content. Prepare messages next, then explicitly release delivery. Server delivery must also be enabled. Pausing stops subsequent steps; it cannot recall messages already accepted by the mail server.', 'h3-mgmt')],
            'cor-mgmt-responses' => [__('Event autoresponses', 'h3-mgmt'), __('Choose an event, message type and language to edit its automatic notification template.', 'h3-mgmt'), __('New events receive editable defaults. Copying another event is an explicit action; review the preview and replacement choice first. Saving a template changes future message preparation, not existing queue snapshots.', 'h3-mgmt')],
            'cor-mgmt-mail-queue' => [__('Event mail queue', 'h3-mgmt'), __('Inspect prepared event messages and control their delivery.', 'h3-mgmt'), __('A pending message has not been sent. A blocked message needs its reported prerequisite resolved and explicit preparation. Review recipients and content before enabling event delivery or sending. Server delivery is a separate prerequisite. Do not retry an uncertain transport result until you have checked whether it was sent.', 'h3-mgmt')],
            'cor-mgmt-exchange' => [__('HitchMate XChange', 'h3-mgmt'), __('Moderate the global notice board, including older and publicly hidden entries.', 'h3-mgmt'), __('The public board shows entries from the current calendar year by existing accounts without a team in the active event. An account can still edit its own latest message when those public filters hide it. This administration list also includes older entries. Empty text deletes a message; the audit trail is retained. No automatic cleanup is configured.', 'h3-mgmt')],
            'cor-mgmt-system' => [__('System status', 'h3-mgmt'), __('Review installation requirements and storage reports before using a conversion action.', 'h3-mgmt'), __('Read-only review does not change data. A backup confirmation means you have created and tested a suitable backup; it does not create one. Stop all relevant writers before conversion, including external scripts. Review the verification result before reopening access.', 'h3-mgmt')],
            'cor-mgmt-archives' => [__('Archives and storage transition', 'h3-mgmt'), __('Review frozen event snapshots and controlled storage transitions.', 'h3-mgmt'), __('Copying, verification and publication are distinct steps. An archive is published only after verification. Preserve originals and recovery information. A sealed archive is read-only and cannot be reopened through ordinary event settings.', 'h3-mgmt')],
            'cor-mgmt-ticker', 'cor-mgmt-maintenance' => [__('Web ticker', 'h3-mgmt'), __('Review ticker messages, media and event access.', 'h3-mgmt'), __('Select the intended event before moderation. Archived content is read-only. Historical import is a controlled one-time operation, not a way to refresh live messages. SMS and MMS entry points are retired.', 'h3-mgmt')],
            'h3-mgmt-statistics' => [__('Statistics', 'h3-mgmt'), __('Review the statistics for the selected event.', 'h3-mgmt'), __('Statistics are read-only summaries. Filter by event and compare the selected scope before interpreting totals; historical data is not recalculated by opening this page.', 'h3-mgmt')],
            'cor-mgmt-communication-report' => [__('Communication storage report', 'h3-mgmt'), __('Review retained communication records and storage totals.', 'h3-mgmt'), __('This report does not send, delete or anonymize messages. Retention and cleanup require an explicit policy and separate action.', 'h3-mgmt')],
            'h3-mgmt-sponsors', 'h3-mgmt-sponsors-betterplace', 'h3-mgmt-sponsors-debit', 'h3-mgmt-sponsors-paypal', 'cor-mgmt-donations' => [__('Donations', 'h3-mgmt'), __('Review donors, public profiles and pending donation verification.', 'h3-mgmt'), __('New donations use the configured Betterplace workflow. Opening a payment page or returning to the site is not payment confirmation. Historical payment methods and records remain available for review. Profile changes do not confirm payment.', 'h3-mgmt')],
            AdminNavigation::SLUG => [__('cor-mgmt Tools', 'h3-mgmt'), __('Choose a tool for moderation, statistics, storage or archives.', 'h3-mgmt'), __('Email tools remain under Emails. Event configuration and event page setup remain under Events / Races. Only tools allowed by your permissions are listed.', 'h3-mgmt')],
            default => null,
        };
    }

    public static function register(): void
    {
        add_action('current_screen', static function (\WP_Screen $screen): void {
            $page = is_string($_GET['page'] ?? null) ? sanitize_key($_GET['page']) : '';
            $content = self::content($page);
            if ($content === null) {
                return;
            }
            $screen->add_help_tab(['id' => 'cor-mgmt-guide', 'title' => $content[0], 'content' => '<p>' . esc_html($content[1]) . '</p><p>' . esc_html($content[2]) . '</p>']);
            $screen->set_help_sidebar('<p><strong>' . esc_html__('Before saving', 'h3-mgmt') . '</strong></p><p>' . esc_html__('Check the selected event and record. Review the success or error notice after each action. Reload to verify saved changes.', 'h3-mgmt') . '</p>');
            add_action('admin_notices', static function () use ($content): void {
                echo '<div class="notice notice-info cor-mgmt-page-help"><p>' . esc_html($content[1]) . ' ' . esc_html__('Open Help above for instructions.', 'h3-mgmt') . '</p></div>';
            });
        });
    }
}
