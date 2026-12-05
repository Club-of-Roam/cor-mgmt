<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Application\Communication\CommunicationException;
use Cor\Mgmt\Domain\AutoResponseTemplate;
use Cor\Mgmt\Infrastructure\WordPress\ResponseTemplates;
use Cor\Mgmt\Infrastructure\WordPress\Schema\CommunicationSchema;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;

/** Event template configuration; saving and copying never dispatch mail. */
final class CommunicationAdmin
{
    public static function register(): void
    {
        add_action('admin_enqueue_scripts', static function (): void {
            if (($_GET['page'] ?? '') === 'cor-mgmt-responses') {
                wp_enqueue_script('cor-mgmt-responses', plugins_url('js/cor-mgmt-responses.js', dirname(__DIR__, 2) . '/h3-management.php'), [], '1.1', true);
                wp_enqueue_style('cor-mgmt-responses', plugins_url('css/cor-mgmt-responses.css', dirname(__DIR__, 2) . '/h3-management.php'), [], '1.1');
            }
        });
        add_action('admin_menu', static function (): void {
            add_submenu_page('h3-mgmt-emails', __('Event autoresponses', 'h3-mgmt'), __('Event autoresponses', 'h3-mgmt'), 'h3_mgmt_edit_autoresponses', 'cor-mgmt-responses', [self::class, 'page']);
        });
    }
    public static function label(string $action): string
    {
        return match ($action) {
            'team-creation' => __('Team created', 'h3-mgmt'),
            'invitation' => __('Team invitation', 'h3-mgmt'),
            'invitation-accepted-inviter' => __('Invitation accepted: team notification', 'h3-mgmt'),
            'invitation-accepted-invitee' => __('Invitation accepted: participant confirmation', 'h3-mgmt'),
            'package-paid' => __('Participation fee received', 'h3-mgmt'),
            'waiver-reached' => __('Liability waiver received', 'h3-mgmt'),
            'package-paid-revoked' => __('Participation fee confirmation withdrawn', 'h3-mgmt'),
            'waiver-revoked' => __('Liability waiver confirmation withdrawn', 'h3-mgmt'),
            'registration-closed-recoverable' => __('Registration closed: remaining requirements', 'h3-mgmt'),
            'registration-closed-incomplete' => __('Registration closed: membership incomplete', 'h3-mgmt'),
            'race-start-ready' => __('Race started: registered team', 'h3-mgmt'),
            'race-start-route-missing' => __('Race started: starting route needs review', 'h3-mgmt'),
            'race-start-incomplete' => __('Race started: registration incomplete', 'h3-mgmt'),
            'new-sponsor' => __('New TeamSponsor', 'h3-mgmt'),
            'new-owner' => __('New TeamOwner', 'h3-mgmt'),
            'publishable' => __('Team ready for route selection', 'h3-mgmt'),
            'paypal-please-owner' => __('Historical PayPal request: TeamOwner', 'h3-mgmt'),
            'paypal-please-sponsor' => __('Historical PayPal request: TeamSponsor', 'h3-mgmt'),
            'paypal-thanks' => __('Historical PayPal confirmation', 'h3-mgmt'),
            'debit-thanks-owner' => __('Historical direct debit confirmation: TeamOwner', 'h3-mgmt'),
            'debit-thanks-sponsor' => __('Historical direct debit confirmation: TeamSponsor', 'h3-mgmt'),
            default => __('Unknown notification', 'h3-mgmt'),
        };
    }
    public static function manager(): ResponseTemplates
    {
        global $wpdb;
        return new ResponseTemplates(new Database($wpdb), Services::get()->clock, static fn (int $race, int $actor, string $operation): bool => $actor === get_current_user_id() && current_user_can('h3_mgmt_edit_autoresponses') && ($operation === 'legacy' ? current_user_can('manage_options') : \H3_MGMT_Security::can_object('races', $operation, $race)));
    }
    /** @return array<string,string> */
    public static function submit(): array
    {
        if (!\H3_MGMT_Security::post('cor-mgmt-responses')) {
            throw new CommunicationException('invalid_nonce');
        }
        $race = TeamBoundary::number(TeamBoundary::value('race_id', '0'));
        $actor = get_current_user_id();
        $action = TeamBoundary::value('response_operation');
        if ($action === 'save') {
            $template = new AutoResponseTemplate(TeamBoundary::value('template_action'), TeamBoundary::value('language'), isset($_POST['enabled']), TeamBoundary::value('subject'), TeamBoundary::value('message'));
            return self::manager()->save($race, $actor, $template, TeamBoundary::value('revision'));
        }
        if ($action === 'defaults') {
            return self::manager()->addDefaults($race, $actor, TeamBoundary::value('revision'));
        }
        if ($action === 'transfer') {
            $source = TeamBoundary::number(TeamBoundary::value('source_id', '0'));
            if ($source < 1) {
                throw new CommunicationException('invalid_source');
            }
            return self::manager()->transfer($race, $source, $actor, TeamBoundary::value('fingerprint'), TeamBoundary::value('replace_existing') === '1');
        }
        throw new CommunicationException('invalid_operation');
    }
    public static function page(): void
    {
        if (!current_user_can('h3_mgmt_edit_autoresponses')) {
            echo '<p>' . esc_html__('You are not allowed to manage autoresponses.', 'h3-mgmt') . '</p>';
            return;
        }
        echo '<div class="wrap cor-response-page" data-unsaved-warning="' . esc_attr__('You have unsaved template changes. Discard them and continue?', 'h3-mgmt') . '"><h1>' . esc_html__('Event autoresponses', 'h3-mgmt') . '</h1><p class="notice notice-warning">' . esc_html__('These event templates now control queued team notifications. Saving, previewing and copying sends no email; review and release messages separately in the event mail queue.', 'h3-mgmt') . '</p>';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            try {
                self::submit();
                echo '<p role="status">' . esc_html__('Configuration saved. No email was sent.', 'h3-mgmt') . '</p>';
            } catch (\Throwable $error) {
                Services::get()->logger->error('communication_config_failed', $error);
                echo '<p role="alert">' . esc_html__('The change was rejected. Reload the selected event and preview the source again. Check permissions, archive status, template contents and placeholders.', 'h3-mgmt') . '</p>';
            }
        }
        global $wpdb;
        $db = new Database($wpdb);
        if (!CommunicationSchema::ready($db) || !$db->exists($db->table('h3_mgmt_races'))) {
            echo '<p>' . esc_html__('Set up communication storage in system status before preparing event templates.', 'h3-mgmt') . '</p></div>';
            return;
        }
        $race = \H3_MGMT_Security::id($_GET['race_id'] ?? 0);
        echo '<form method="get"><input type="hidden" name="page" value="cor-mgmt-responses"><label>' . esc_html__('Event', 'h3-mgmt') . ' <select name="race_id"><option value="0">' . esc_html__('Choose an event', 'h3-mgmt') . '</option>';
        foreach ($db->rows($db->prepare('SELECT id,name FROM %i ORDER BY id DESC', $db->table('h3_mgmt_races'))) as $event) {
            if (\H3_MGMT_Security::can_object('races', 'view', (int) $event['id'])) {
                echo '<option value="' . esc_attr($event['id'] ?? '') . '"' . selected((int) $event['id'], $race, false) . '>' . esc_html(($event['name'] ?? '') . ' (#' . ($event['id'] ?? '') . ')') . '</option>';
            }
        }
        echo '</select></label> <button class="button" type="submit">' . esc_html__('Open', 'h3-mgmt') . '</button></form>';
        if ($race) {
            try {
                self::event($race, $db);
            } catch (\Throwable $error) {
                Services::get()->logger->error('communication_config_read_failed', $error);
                echo '<p>' . esc_html__('This event is unavailable or communication storage needs setup in system status.', 'h3-mgmt') . '</p>';
            }
        }
        echo '</div>';
    }
    private static function fields(int $race): string
    {
        return \H3_MGMT_Security::nonce('cor-mgmt-responses') . '<input type="hidden" name="race_id" value="' . esc_attr((string) $race) . '">';
    }
    private static function event(int $race, Database $db): void
    {
        $context = self::manager()->context($race, get_current_user_id());
        $action = isset($_GET['template_action']) && is_string($_GET['template_action']) ? $_GET['template_action'] : 'team-creation';
        $language = isset($_GET['language']) && is_string($_GET['language']) ? AutoResponseTemplate::language($_GET['language']) : 'en';
        AutoResponseTemplate::key($action, $language);
        if (in_array($action, AutoResponseTemplate::HISTORICAL_ACTIONS, true)) {
            $action = 'team-creation';
        }
        echo '<h2>' . esc_html($context['race']['name'] ?? '') . '</h2><form method="get" class="cor-response-selector"><input type="hidden" name="page" value="cor-mgmt-responses"><input type="hidden" name="race_id" value="' . esc_attr((string) $race) . '"><label>' . esc_html__('Action', 'h3-mgmt') . ' <select name="template_action">';
        foreach (AutoResponseTemplate::editableActions() as $choice) {
            echo '<option value="' . esc_attr($choice) . '"' . selected($choice, $action, false) . '>' . esc_html(self::label($choice)) . '</option>';
        }
        echo '</select></label> <label>' . esc_html__('Language', 'h3-mgmt') . ' ' . self::languageSelect($language, $context['templates']) . '</label> <button class="button" data-response-open type="submit">' . esc_html__('Open template', 'h3-mgmt') . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- languageSelect returns a select with individually escaped options.
        echo '<p class="cor-response-loading" data-response-loading role="status" aria-live="polite" hidden><span class="cor-response-spinner" aria-hidden="true"></span><strong>' . esc_html__('Loading, please wait…', 'h3-mgmt') . '</strong></p>';
        $template = self::manager()->resolve($race, $action, $language);
        echo '<form method="post" class="cor-response-editor">' . self::fields($race) . '<input type="hidden" name="revision" value="' . esc_attr($context['revision']) . '"><input type="hidden" name="response_operation" value="save"><input type="hidden" name="template_action" value="' . esc_attr($action) . '"><input type="hidden" name="language" value="' . esc_attr($language) . '"><fieldset' . ($context['writable'] ? '' : ' disabled') . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native nonce and fields.
        echo '<p><label><input type="checkbox" name="enabled"' . checked($template->enabled ?? false, true, false) . '>' . esc_html__('Enable for this event', 'h3-mgmt') . '</label></p><p><label>' . esc_html__('Subject', 'h3-mgmt') . '<br><input class="large-text" name="subject" value="' . esc_attr($template->subject ?? '') . '"></label></p><p><label>' . esc_html__('Message', 'h3-mgmt') . '<br><textarea class="large-text" name="message" rows="12">' . esc_textarea($template->message ?? '') . '</textarea></label></p><p>' . esc_html__('Available placeholders', 'h3-mgmt') . ': ' . esc_html(implode(', ', array_map(static fn (string $key): string => '%' . $key . '%', AutoResponseTemplate::FIELDS))) . '</p><button class="button button-primary" type="submit">' . esc_html__('Save event template', 'h3-mgmt') . '</button></fieldset></form>';
        echo '<h3>' . esc_html__('Stored templates for this event', 'h3-mgmt') . '</h3><ul>';
        foreach ($context['templates'] as $row) {
            if (in_array($row['action'], AutoResponseTemplate::HISTORICAL_ACTIONS, true)) {
                continue;
            }
            $url = add_query_arg(['page' => 'cor-mgmt-responses','race_id' => $race,'template_action' => $row['action'],'language' => $row['language']], admin_url('admin.php'));
            echo '<li><a href="' . esc_url($url) . '">' . esc_html(self::label($row['action'] ?? '') . ' / ' . ($row['language'] ?? '')) . '</a> — ' . esc_html($row['enabled'] === '1' ? __('Enabled', 'h3-mgmt') : __('Disabled', 'h3-mgmt')) . '</li>';
        }
        echo '</ul>';
        if ($context['writable']) {
            echo '<form method="post">' . self::fields($race) . '<input type="hidden" name="revision" value="' . esc_attr($context['revision']) . '"><p>' . esc_html__('New events start with German and English participation messages. Add missing defaults here without changing existing templates. No email is sent.', 'h3-mgmt') . '</p><button class="button" name="response_operation" value="defaults" type="submit">' . esc_html__('Add missing default templates', 'h3-mgmt') . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native nonce and fields.
            self::copyPreview($race, $db);
        }
        echo '<h3>' . esc_html__('Recent configuration changes', 'h3-mgmt') . '</h3><ul>';
        foreach ($db->rows($db->prepare("SELECT id,actor_id,created_at,kind FROM %i WHERE race_id=%d AND kind IN ('template_saved','templates_copied') ORDER BY id DESC LIMIT 10", $db->table('cor_mgmt_communication_history'), $race)) as $history) {
            echo '<li>' . esc_html(($history['id'] ?? '') . ' · ' . ($history['kind'] ?? '') . ' · ' . ($history['actor_id'] ?? '') . ' · ' . gmdate('Y-m-d H:i:s', (int) $history['created_at']) . ' UTC') . '</li>';
        }
        echo '</ul>';
    }
    /** @param list<array<string,string|null>> $templates */
    private static function languageSelect(string $selected, array $templates): string
    {
        $languages = ['en' => 'English', 'de' => 'Deutsch'];
        foreach (array_merge([$selected], array_column($templates, 'language'), get_available_languages()) as $language) {
            if (!is_string($language)) {
                continue;
            }
            $language = AutoResponseTemplate::language($language);
            $languages[$language] ??= match (strtok($language, '_')) {
                'de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'es' => 'Español',
                'it' => 'Italiano', 'nl' => 'Nederlands', 'pl' => 'Polski', default => $language,
            } . ' (' . $language . ')';
        }
        $html = '<select name="language">';
        foreach ($languages as $code => $name) {
            $html .= '<option value="' . esc_attr($code) . '"' . selected($selected, $code, false) . '>' . esc_html($name) . '</option>';
        }
        return $html . '</select>';
    }
    private static function copyPreview(int $race, Database $db): void
    {
        echo '<h3>' . esc_html__('Copy templates from another event', 'h3-mgmt') . '</h3><form method="get"><input type="hidden" name="page" value="cor-mgmt-responses"><input type="hidden" name="race_id" value="' . esc_attr((string) $race) . '"><label>' . esc_html__('Source', 'h3-mgmt') . ' <select name="source_id">';
        $replace = ($_GET['replace_existing'] ?? '') === '1';
        $selectedSource = \H3_MGMT_Security::id($_GET['source_id'] ?? 0);
        echo '<option value="">' . esc_html__('Choose an event', 'h3-mgmt') . '</option>';
        foreach ($db->rows($db->prepare('SELECT id,name FROM %i WHERE id<>%d ORDER BY id DESC', $db->table('h3_mgmt_races'), $race)) as $source) {
            if (\H3_MGMT_Security::can_object('races', 'view', (int) $source['id'])) {
                echo '<option value="' . esc_attr($source['id'] ?? '') . '"' . selected((int) $source['id'], $selectedSource, false) . '>' . esc_html(($source['name'] ?? '') . ' (#' . ($source['id'] ?? '') . ')') . '</option>';
            }
        }
        echo '</select></label> <label><input type="checkbox" name="replace_existing" value="1"' . checked($replace, true, false) . '>' . esc_html__('Replace matching templates after preview', 'h3-mgmt') . '</label> <button class="button" type="submit">' . esc_html__('Preview copy', 'h3-mgmt') . '</button></form>';
        if (!isset($_GET['source_id']) || !is_string($_GET['source_id'])) {
            return;
        }
        $source = \H3_MGMT_Security::id($_GET['source_id']);
        if ($source < 1) {
            return;
        }
        $preview = self::manager()->previewTransfer($race, $source, get_current_user_id(), $replace);
        echo '<table class="widefat striped"><thead><tr><th>' . esc_html__('Action / language', 'h3-mgmt') . '</th><th>' . esc_html__('Result', 'h3-mgmt') . '</th><th>' . esc_html__('Subject and message', 'h3-mgmt') . '</th></tr></thead><tbody>';
        foreach ($preview['rows'] as $row) {
            echo '<tr><td>' . esc_html(self::label($row['action']) . ' / ' . $row['language']) . '</td><td>' . esc_html($row['status'] === 'create' ? __('Create independent copy', 'h3-mgmt') : ($row['status'] === 'replace' ? __('Replace existing event template', 'h3-mgmt') : __('Keep existing event template', 'h3-mgmt'))) . '</td><td><strong>' . esc_html($row['subject']) . '</strong><pre>' . esc_html($row['message']) . '</pre></td></tr>';
        }
        echo '</tbody></table>';
        if ($preview['issues']) {
            echo '<p role="alert">' . esc_html__('Source review required. Duplicate, incomplete or invalid templates block this copy. Original content remains unchanged.', 'h3-mgmt') . '</p><ul>';
            foreach ($preview['issues'] as $issue) {
                echo '<li>' . esc_html($issue) . '</li>';
            }
            echo '</ul>';
        } elseif ($preview['rows']) {
            echo '<form method="post">' . self::fields($race) . '<input type="hidden" name="replace_existing" value="' . esc_attr($replace ? '1' : '0') . '"><input type="hidden" name="source_id" value="' . esc_attr((string) $source) . '"><input type="hidden" name="fingerprint" value="' . esc_attr($preview['fingerprint']) . '"><button name="response_operation" value="transfer" class="button" type="submit">' . esc_html($replace ? __('Confirm replacement and copy', 'h3-mgmt') : __('Copy missing templates to this event', 'h3-mgmt')) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native nonce and fields.
        }
    }
}
