<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

final class AdminAssets
{
    public static function register(): void
    {
        add_action('admin_enqueue_scripts', static function (): void {
            $page = is_string($_GET['page'] ?? null) ? sanitize_key($_GET['page']) : '';
            if (AdminHelp::content($page) === null) {
                return;
            }
            $plugin = dirname(__DIR__, 2) . '/h3-management.php';
            wp_enqueue_style('cor-mgmt-admin-ui', plugins_url('css/cor-mgmt-admin-ui.css', $plugin), ['wp-color-picker'], '2');
            wp_enqueue_script('cor-mgmt-admin-ui', plugins_url('js/cor-mgmt-admin-ui.js', $plugin), ['jquery', 'wp-color-picker'], '1', true);
            if (current_user_can('upload_files')) {
                wp_enqueue_media();
            }
        });
        add_action('wp_enqueue_scripts', static function (): void {
            wp_enqueue_style('cor-mgmt-ui', plugins_url('css/cor-mgmt-ui.css', dirname(__DIR__, 2) . '/h3-management.php'), [], '2');
        });
    }
}
