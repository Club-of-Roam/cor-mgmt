<?php

declare(strict_types=1);

namespace Cor\Mgmt\Tests\Integration {

use Cor\Mgmt\WordPress\AdminHelp;
use Cor\Mgmt\WordPress\ExchangeBoundary;
use PHPUnit\Framework\TestCase;

final class UiRegressionTest extends TestCase
{
    public function testInternalAssistantRequiresAdminNonceAndSeparateActivationConsent(): void
    {
        $saved = [$_POST, $_SERVER['REQUEST_METHOD'] ?? null, get_current_user_id()];
        $state = get_option('cor_mgmt_internal_upgrade');
        $id = wp_insert_user(['user_login' => 'synthetic_upgrade_boundary', 'user_email' => 'upgrade-boundary@example.invalid', 'user_pass' => 'synthetic', 'role' => 'administrator']);
        try {
            $_SERVER['REQUEST_METHOD'] = 'POST'; wp_set_current_user($id);
            $_POST = ['upgrade_operation' => 'activate', 'cor_mgmt_nonce' => 'invalid'];
            foreach ([['admin', 'internal_upgrade_forbidden'], ['guest', 'internal_upgrade_forbidden'], ['valid', 'internal_upgrade_activation_confirmation']] as [$actor, $reason]) {
                wp_set_current_user($actor === 'guest' ? 0 : $id);
                if ($actor === 'valid') { $_POST['cor_mgmt_nonce'] = wp_create_nonce('cor-mgmt-internal-upgrade'); }
                try { \Cor\Mgmt\WordPress\UpgradeAssistant::submit(); self::fail('Expected rejection'); }
                catch (\RuntimeException $error) { self::assertSame($reason, $error->getMessage()); }
            }
            self::assertSame($state, get_option('cor_mgmt_internal_upgrade'));
        } finally {
            wp_delete_user($id); [$_POST, $_SERVER['REQUEST_METHOD'], $user] = $saved; wp_set_current_user($user);
        }
    }
    public function testPublicTeamFiltersAndAnswersRemainReadOnly(): void
    {
        global $wpdb;
        $get = $_GET;
        $wpdb->query('START TRANSACTION');
        try {
            $wpdb->insert($wpdb->prefix . 'h3_mgmt_races', ['id' => 880393, 'name' => 'Public teams fixture', 'setting' => '{"status":1}', 'information_text' => '{"4en":"Travel style","12en":"By hitchhiking"}']);
            foreach ([880394 => 'Alpha team', 880395 => 'Beta team'] as $id => $name) {
                $wpdb->insert($wpdb->prefix . 'h3_mgmt_teams', ['id' => $id, 'race_id' => 880393, 'team_name' => $name, 'complete' => 1, 'meta_4' => '1', 'team_pic' => 'wp-content/uploads/synthetic-ui.jpg']);
            }
            wp_salt('nonce');
            $writes = [];
            $capture = static function (string $sql) use (&$writes): string {
                if (preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE|ALTER|CREATE|DROP|TRUNCATE)\b/i', $sql)) { $writes[] = $sql; }
                return $sql;
            };
            add_filter('query', $capture);
            try {
                $_GET = ['team_search' => 'beta', 'team_sort' => 'points'];
                $html = (new \Cor\Mgmt\WordPress\PublicTeams(880393))->render();
                self::assertStringContainsString('Beta team</a>', $html);
                self::assertStringNotContainsString('Alpha team</a>', $html);
                $_GET = ['team_search' => 'no match'];
                self::assertStringContainsString('No teams match these filters.', (new \Cor\Mgmt\WordPress\PublicTeams(880393))->render());
                $_GET = ['id' => '880394'];
                $html = (new \Cor\Mgmt\WordPress\PublicTeams(880393))->render();
                self::assertStringContainsString('By hitchhiking', $html);
                self::assertStringContainsString('src="' . esc_url(site_url('/wp-content/uploads/synthetic-ui.jpg')) . '"', $html);
                self::assertStringNotContainsString('<p>1</p>', $html);
            } finally { remove_filter('query', $capture); }
            self::assertSame([], $writes);
        } finally {
            $wpdb->query('ROLLBACK'); wp_cache_flush(); $_GET = $get;
        }
    }

    public function testNativeTickerHooksSurviveTheFinalShortcodeFilterWithoutUnsafeAttributes(): void
    {
        $tag = 'h3-ui-regression';
        $renderer = new \H3_MGMT_UiRegression();
        add_shortcode($tag, [$renderer, 'render']);
        try {
            $html = do_shortcode('[' . $tag . ']');
            foreach (['data-ticker-location', 'data-error=', 'data-ticker-location-status', 'data-ticker-map', 'data-center=', 'data-points=', 'data-ticker-video=', 'data-ticker-position=', '<noscript>'] as $hook) {
                self::assertStringContainsString($hook, $html);
            }
            self::assertStringNotContainsString('onclick=', $html);
            self::assertStringNotContainsString('data-arbitrary=', $html);
            self::assertStringNotContainsString('<script', $html);
        } finally {
            remove_shortcode($tag);
        }
    }

    public function testExchangePresentationPreservesUnicodeAndStoredTime(): void
    {
        self::assertSame('2026-12-04 19:23', ExchangeBoundary::time('2026-12-04 19:23:27'));
        self::assertSame('Unknown', ExchangeBoundary::time('Unknown'));
        self::assertSame('A B', ExchangeBoundary::preview("A\n  B"));
        self::assertSame(str_repeat('ä', 50) . '…', ExchangeBoundary::preview(str_repeat('ä', 51)));
        self::assertSame('Safe text', ExchangeBoundary::preview('<strong>Safe</strong> text'));
        self::assertStringContainsString('Deleted account', ExchangeBoundary::author(987654321));
    }

    public function testEveryPluginAdminPageHasSpecificHelp(): void
    {
        foreach (['h3-mgmt-races', 'h3-mgmt-routes', 'h3-mgmt-stages', 'h3-mgmt-teams', 'h3-mgmt-participants', 'h3-mgmt-emails', 'cor-mgmt-responses', 'cor-mgmt-mail-queue', 'cor-mgmt-exchange', 'cor-mgmt-system', 'cor-mgmt-archives', 'cor-mgmt-ticker', 'cor-mgmt-maintenance', 'h3-mgmt-statistics', 'cor-mgmt-communication-report', 'cor-mgmt-donations', 'cor-mgmt-tools'] as $page) {
            $help = AdminHelp::content($page);
            self::assertNotNull($help, $page);
            self::assertNotEmpty($help[1]);
            self::assertNotEmpty($help[2]);
        }
        self::assertNull(AdminHelp::content('unrelated-plugin'));
    }

    public function testToolMenusPreserveCapabilitiesBookmarksAndEmailSeparation(): void
    {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        $savedMenuHook = isset($GLOBALS['wp_filter']['admin_menu']) ? clone $GLOBALS['wp_filter']['admin_menu'] : null;
        foreach ($GLOBALS['wp_filter']['admin_menu']->callbacks ?? [] as $priority => $callbacks) {
            foreach ($callbacks as $callback) {
                $function = $callback['function'];
                if (is_array($function) && is_object($function[0]) && get_class($function[0]) === 'H3_MGMT_Admin' && $function[1] === 'display_admin_menu') {
                    remove_action('admin_menu', $function, $priority);
                }
            }
        }
        $keys = ['menu', 'submenu', 'admin_page_hooks', '_registered_pages', '_parent_pages', '_wp_submenu_nopriv'];
        $saved = [];
        foreach ($keys as $key) { $saved[$key] = $GLOBALS[$key] ?? null; $GLOBALS[$key] = []; }
        $GLOBALS['admin_page_hooks']['tools.php'] = 'tools';
        $legacySaved = [];
        foreach (['admin', 'admin_emails', 'admin_races', 'admin_sponsors', 'admin_teams', 'admin_statistics'] as $name) {
            $legacySaved['h3_mgmt_' . $name] = $GLOBALS['h3_mgmt_' . $name] ?? null;
            $class = 'H3_MGMT_' . str_replace(' ', '_', ucwords(str_replace('_', ' ', $name)));
            require_once dirname(__DIR__, 2) . '/admin/class-h3-mgmt-' . str_replace('_', '-', $name) . '.php';
            $GLOBALS['h3_mgmt_' . $name] = new $class();
        }
        $legacyAdmin = $GLOBALS['h3_mgmt_admin'];
        $oldUser = get_current_user_id();
        $id = wp_insert_user(['user_login' => 'synthetic_ui_menu_admin', 'user_email' => 'ui-menu@example.invalid', 'user_pass' => 'synthetic', 'role' => 'administrator']);
        try {
            wp_set_current_user($id);
            do_action('admin_menu');
            $roots = array_column($GLOBALS['menu'], 2);
            self::assertContains('h3-mgmt-emails', $roots);
            self::assertContains('cor-mgmt-tools', $roots);
            self::assertNotContains('h3-mgmt-statistics', $roots);
            $tools = array_column($GLOBALS['submenu']['cor-mgmt-tools'], 2);
            foreach (['cor-mgmt-system', 'cor-mgmt-exchange', 'cor-mgmt-ticker', 'cor-mgmt-archives', 'h3-mgmt-statistics'] as $slug) { self::assertContains($slug, $tools); }
            $mail = array_column($GLOBALS['submenu']['h3-mgmt-emails'], 2);
            self::assertContains('cor-mgmt-mail-queue', $mail);
            self::assertContains('cor-mgmt-responses', $mail);
            self::assertNotContains('cor-mgmt-exchange', $mail);
            self::assertArrayHasKey('tools_page_cor-mgmt-system', $GLOBALS['_registered_pages']);
            self::assertArrayHasKey('cor-mgmt-tools_page_cor-mgmt-system', $GLOBALS['_registered_pages']);
        } finally {
            wp_delete_user($id); wp_set_current_user($oldUser);
            foreach ($saved as $key => $value) { $GLOBALS[$key] = $value; }
            remove_action('admin_menu', [$legacyAdmin, 'display_admin_menu'], 5);
            if ($savedMenuHook !== null) { $GLOBALS['wp_filter']['admin_menu'] = $savedMenuHook; }
            foreach ($legacySaved as $key => $value) { $GLOBALS[$key] = $value; }
        }
    }

    public function testArchiveCapturesOnlyTheKnownBundledImageAndRejectsBadReferences(): void
    {
        $media = new \Cor\Mgmt\Infrastructure\WordPress\ArchiveMedia();
        $plugin = dirname(__DIR__, 2) . '/h3-management.php';
        $url = plugins_url('img/team-profile-pic.png', $plugin);
        $first = $media->capture($url);
        self::assertSame('copied', $first['state']);
        self::assertSame($first, $media->capture($url));
        self::assertSame(hash_file('sha256', dirname(__DIR__, 2) . '/img/team-profile-pic.png'), $first['file_hash']);
        foreach ([plugins_url('img/backend-icons/icon-races_32.png', $plugin), plugins_url('h3-management.php', $plugin), 'https://unrelated.invalid' . parse_url($url, PHP_URL_PATH), $url . '/../team-profile-pic.png'] as $bad) {
            self::assertSame('unavailable', $media->capture($bad)['state']);
        }
        $uploads = wp_upload_dir();
        $path = $uploads['basedir'] . '/synthetic-empty-archive.png';
        file_put_contents($path, '');
        try { self::assertSame('unavailable', $media->capture($uploads['baseurl'] . '/synthetic-empty-archive.png')['state']); self::assertSame(0, filesize($path)); }
        finally { unlink($path); }
    }

    public function testImageSelectionsKeepHistoryButRequireARealLibraryImageForChanges(): void
    {
        $site = static fn (): string => 'https://images.example.invalid/subdirectory';
        add_filter('site_url', $site);
        try {
            self::assertSame('https://images.example.invalid/subdirectory/wp-content/uploads/old.png', \Cor\Mgmt\Infrastructure\WordPress\ImageReference::url('/wp-content/uploads/old.png'));
            self::assertSame('https://images.example.invalid/subdirectory/wp-content/uploads/old.png', \Cor\Mgmt\Infrastructure\WordPress\ImageReference::url('/subdirectory/wp-content/uploads/old.png'));
            self::assertSame('https://other.invalid/image.png', \Cor\Mgmt\Infrastructure\WordPress\ImageReference::url('https://other.invalid/image.png'));
        } finally { remove_filter('site_url', $site); }
        $oldUser = get_current_user_id();
        $id = wp_insert_user(['user_login' => 'synthetic_ui_media_admin', 'user_email' => 'ui-media@example.invalid', 'user_pass' => 'synthetic', 'role' => 'administrator']);
        $attachment = 0;
        try {
            wp_set_current_user($id);
            self::assertSame('https://historical.invalid/picture.png', \Cor\Mgmt\Infrastructure\WordPress\ImageReference::selection('https://historical.invalid/picture.png', 'https://historical.invalid/picture.png'));
            $upload = wp_upload_bits('synthetic-library.png', null, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
            self::assertFalse($upload['error']);
            $attachment = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_status' => 'inherit', 'post_title' => 'Synthetic library image'], $upload['file']);
            $url = wp_get_attachment_url($attachment);
            self::assertSame($url, \Cor\Mgmt\Infrastructure\WordPress\ImageReference::selection($url));
            wp_set_current_user(0);
            try { \Cor\Mgmt\Infrastructure\WordPress\ImageReference::selection($url); self::fail('Library selection requires permission'); }
            catch (\RuntimeException $error) { self::assertSame('invalid_image_reference', $error->getMessage()); }
        } finally {
            if ($attachment) { wp_delete_attachment($attachment, true); }
            wp_delete_user($id); wp_set_current_user($oldUser);
        }
    }

}

}

namespace {
    final class H3_MGMT_UiRegression
    {
        public function render(): string
        {
            return '<form><button data-ticker-location data-error="Unavailable" onclick="alert(1)" data-arbitrary="bad">Locate</button><p data-ticker-location-status role="status"></p></form><div data-center="1,2" data-points="[]"><button data-ticker-map>Map</button></div><button data-ticker-video="abcdefghijk">Video</button><button data-ticker-position="1,2">Location</button><noscript>Fallback</noscript><script>alert(1)</script>';
        }
    }
}
