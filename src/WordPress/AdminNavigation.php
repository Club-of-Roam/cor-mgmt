<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

/** Shared tool navigation; retained management-page hooks keep existing bookmarks usable. */
final class AdminNavigation
{
    public const SLUG = 'cor-mgmt-tools';

    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            foreach (['manage_options', 'h3_mgmt_edit_races', 'h3_mgmt_edit_own_races', 'h3-mgmt-view-statistics'] as $capability) {
                if (current_user_can($capability)) {
                    add_menu_page(__('cor-mgmt Tools', 'h3-mgmt'), __('cor-mgmt Tools', 'h3-mgmt'), $capability, self::SLUG, [self::class, 'page'], 'dashicons-admin-tools', 2.41);
                    break;
                }
            }
        }, 6);
        add_action('admin_menu', static function (): void {
            global $h3_mgmt_admin_statistics;
            remove_menu_page('h3-mgmt-statistics');
            $callback = [$h3_mgmt_admin_statistics, 'statistics'];
            if (is_callable($callback)) {
                add_submenu_page(self::SLUG, __('Statistics', 'h3-mgmt'), __('Statistics', 'h3-mgmt'), 'h3-mgmt-view-statistics', 'h3-mgmt-statistics', $callback);
            }
        }, 20);
        add_filter('parent_file', static function (string $parent): string {
            $page = is_string($_GET['page'] ?? null) ? sanitize_key($_GET['page']) : '';
            return in_array($page, self::tools(), true) ? self::SLUG : $parent;
        });
        AdminHelp::register();
    }

    /** @return list<string> */
    public static function tools(): array
    {
        return [self::SLUG, 'cor-mgmt-system', 'cor-mgmt-archives', 'cor-mgmt-exchange', 'cor-mgmt-ticker', 'cor-mgmt-maintenance', 'h3-mgmt-statistics'];
    }

    public static function managementPage(string $title, string $label, string $capability, string $slug, callable $callback): void
    {
        add_management_page($title, $label, $capability, $slug, $callback);
        remove_submenu_page('tools.php', $slug);
        add_submenu_page(self::SLUG, $title, $label, $capability, $slug, $callback);
    }

    public static function page(): void
    {
        global $submenu;
        echo '<div class="wrap"><h1>' . esc_html__('cor-mgmt Tools', 'h3-mgmt') . '</h1><p>' . esc_html__('Choose a tool below. Event settings and page setup remain in Events / Races; email templates and campaigns remain in Emails.', 'h3-mgmt') . '</p><ul>';
        foreach ($submenu[self::SLUG] ?? [] as $item) {
            if ($item[2] !== self::SLUG && current_user_can($item[1])) {
                echo '<li><a href="' . esc_url(add_query_arg('page', $item[2], admin_url('admin.php'))) . '">' . esc_html(wp_strip_all_tags($item[0])) . '</a></li>';
            }
        }
        echo '</ul></div>';
    }
}
