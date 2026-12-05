<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Domain\Scoring;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;

/** Shared table presentation; historical totals remain the recorded totals. */
final class PublicRanking
{
    public static function register(): void
    {
        add_filter('pre_do_shortcode_tag', static function (mixed $output, string $tag, array|string $attributes): mixed {
            if ($output !== false || $tag !== 'h3-ranking-table') {
                return $output;
            }
            $args = is_array($attributes) ? $attributes : [];
            global $h3_mgmt_races;
            $race = ($args['race'] ?? '1') === 'active' ? (int) $h3_mgmt_races->get_active_race() : \H3_MGMT_Security::id($args['race'] ?? 1);
            try {
                return self::render($race, $args);
            } catch (\Throwable $error) {
                Services::get()->logger->error('public_ranking_failed', $error);
                return '<p>' . esc_html__('Results are currently unavailable. Please contact the organizers.', 'h3-mgmt') . '</p>';
            }
        }, 6, 3);
    }

    /**
     * @param list<array<string,string|null>> $teams
     * @return array<int,int>
     */
    public static function positions(array $teams, bool $modern): array
    {
        usort($teams, static fn (array $a, array $b): int => (int) $b['total_points'] <=> (int) $a['total_points'] ?: (int) $a['id'] <=> (int) $b['id']);
        $previous = $modern ? null : 999;
        $position = 0;
        $skip = 1;
        $out = [];
        foreach ($teams as $team) {
            $points = (int) $team['total_points'];
            if ($previous === null || $previous > $points) {
                $position += $skip;
                $skip = 1;
            } else {
                ++$skip;
            }
            $previous = $points;
            $out[(int) $team['id']] = $position;
        }
        return $out;
    }

    /** @param array<string,mixed> $args */
    public static function render(int $race, array $args): string
    {
        global $wpdb;
        $db = new Database($wpdb);
        $archive = ArchiveBoundary::archive();
        $snapshot = $archive->published($race);
        if ($snapshot !== '') {
            $event = $archive->row($snapshot, 'race', $race);
            $teams = $archive->all($snapshot, 'team');
            $routes = $archive->all($snapshot, 'route');
            $stages = $archive->all($snapshot, 'stage');
            $results = $archive->all($snapshot, 'cor_mgmt_results');
            $modern = $archive->all($snapshot, 'cor_mgmt_scoring_profiles') !== [];
            $members = $archive->all($snapshot, 'teammate');
            $users = array_column($archive->all($snapshot, 'user'), null, 'ID');
            $meta = $archive->all($snapshot, 'usermeta');
        } else {
            $event = $db->rows($db->prepare('SELECT * FROM %i WHERE id=%d', $db->table('h3_mgmt_races'), $race))[0] ?? [];
            $settings = json_decode($event['setting'] ?? '{}', true);
            if ((int) ($settings['status'] ?? -1) === 4) {
                return '<p>' . esc_html__('The verified archive view is unavailable. Please contact the organizers.', 'h3-mgmt') . '</p>';
            }
            $teams = $db->rows($db->prepare('SELECT * FROM %i WHERE race_id=%d', $db->table('h3_mgmt_teams'), $race));
            $routes = $db->rows($db->prepare('SELECT * FROM %i WHERE race_id=%d', $db->table('h3_mgmt_routes'), $race));
            $stages = $db->rows($db->prepare('SELECT * FROM %i WHERE race_id=%d', $db->table('h3_mgmt_stages'), $race));
            $results = $db->rows($db->prepare('SELECT * FROM %i WHERE race_id=%d', $db->table('cor_mgmt_results'), $race));
            $modern = $db->scalar($db->prepare('SELECT race_id FROM %i WHERE race_id=%d', $db->table('cor_mgmt_scoring_profiles'), $race)) !== null;
            $members = $db->rows($db->prepare('SELECT m.* FROM %i m JOIN %i t ON t.id=m.team_id WHERE t.race_id=%d', $db->table('h3_mgmt_teammates'), $db->table('h3_mgmt_teams'), $race));
            $users = array_column($db->rows($db->prepare('SELECT ID,display_name FROM %i WHERE ID IN (SELECT m.user_id FROM %i m JOIN %i t ON t.id=m.team_id WHERE t.race_id=%d)', $wpdb->users, $db->table('h3_mgmt_teammates'), $db->table('h3_mgmt_teams'), $race)), null, 'ID');
            $meta = $db->rows($db->prepare("SELECT user_id,meta_key,meta_value FROM %i WHERE meta_key='first_name' AND user_id IN (SELECT m.user_id FROM %i m JOIN %i t ON t.id=m.team_id WHERE t.race_id=%d)", $wpdb->usermeta, $db->table('h3_mgmt_teammates'), $db->table('h3_mgmt_teams'), $race));
        }
        $settings = json_decode($event['setting'] ?? '{}', true);
        if ((int) ($settings['status'] ?? -1) < 3) {
            $texts = json_decode($event['information_text'] ?? '{}', true);
            $value = is_array($texts) ? ($texts['26' . substr(determine_locale(), 0, 2)] ?? '') : '';
            return '<p>' . (is_string($value) && trim(wp_strip_all_tags($value)) !== '' ? wp_kses_post($value) : esc_html__('The race has not started yet. Results will appear here after the start.', 'h3-mgmt')) . '</p>';
        }
        $routes = array_column($routes, null, 'id');
        $route = \H3_MGMT_Security::id($_GET['ranking_route'] ?? $args['route'] ?? 0);
        if (!isset($routes[$route])) {
            $route = 0;
        }
        $stages = array_column($stages, null, 'id');
        $numbers = $modern ? [] : array_fill_keys(range(1, 6), true);
        foreach ($stages as $stage) {
            if ((int) $stage['number'] > 0 && (!$route || (int) $stage['route_id'] === $route)) {
                $numbers[(int) $stage['number']] = true;
            }
        }
        ksort($numbers, SORT_NUMERIC);
        $details = $totals = [];
        foreach ($results as $result) {
            $number = (int) ($stages[$result['stage_id'] ?? '']['number'] ?? 0);
            $details[(int) $result['team_id']][$number] = $result;
            $totals[(int) $result['team_id']] = ($totals[(int) $result['team_id']] ?? 0) + (int) $result['points'];
        }
        $teams = array_values(array_filter($teams, static fn (array $team): bool => ($team['complete'] ?? '0') === '1' && ($snapshot !== '' || isset($routes[(int) $team['route_id']]))));
        foreach ($teams as &$team) {
            if ($modern && $snapshot === '') {
                $team['total_points'] = (string) ($totals[(int) $team['id']] ?? 0);
            }
        }
        unset($team);
        if ($teams === []) {
            return '<p>' . esc_html__('No results are available yet.', 'h3-mgmt') . '</p>';
        }
        $ranks = self::positions($teams, $modern);
        $perRoute = [];
        $groups = [];
        foreach ($teams as $team) {
            $groups[(int) $team['route_id']][] = $team;
        }
        foreach ($groups as $group) {
            $perRoute += self::positions($group, $modern);
        }
        usort($teams, static fn (array $a, array $b): int => (int) $b['total_points'] <=> (int) $a['total_points'] ?: (int) $a['id'] <=> (int) $b['id']);
        $firstNames = [];
        foreach ($meta as $row) {
            if ($row['meta_key'] === 'first_name') {
                $firstNames[$row['user_id'] ?? ''] = $row['meta_value'];
            }
        }
        $names = [];
        foreach ($members as $member) {
            $user = $member['user_id'] ?? '';
            $names[(int) ($member['team_id'] ?? 0)][] = trim($firstNames[$user] ?? '') ?: ($users[$user]['display_name'] ?? __('Former participant', 'h3-mgmt'));
        }
        $showStages = (string) ($args['show_stages'] ?? '1') !== '0';
        $html = $snapshot !== '' ? '<p class="cor-archive-notice">' . esc_html__('Race archive — frozen results and content', 'h3-mgmt') . '</p>' : '';
        if ((string) ($args['show_nav'] ?? '1') !== '0') {
            $html .= '<nav class="cor-ranking-routes" aria-label="' . esc_attr__('Ranking routes', 'h3-mgmt') . '"><ul><li><a' . ($route === 0 ? ' aria-current="page"' : '') . ' href="' . esc_url(remove_query_arg('ranking_route')) . '">' . esc_html__('All routes', 'h3-mgmt') . '</a></li>';
            foreach ($routes as $id => $row) {
                $html .= '<li><a' . ($route === (int) $id ? ' aria-current="page"' : '') . ' href="' . esc_url(add_query_arg('ranking_route', $id)) . '">' . esc_html($row['name'] ?? '') . '</a></li>';
            }
            $html .= '</ul></nav>';
        }
        $html .= '<p class="cor-ranking-scroll-hint">' . esc_html__('Scroll sideways to see every stage.', 'h3-mgmt') . '</p><div class="cor-ranking-scroll" tabindex="0" role="region" aria-label="' . esc_attr__('Results and Rankings', 'h3-mgmt') . '"><table class="cor-ranking ranking padded-table"><caption>' . esc_html($route ? ($routes[$route]['name'] ?? '') : ($event['name'] ?? '')) . '</caption><thead><tr>';
        foreach ([__('Team', 'h3-mgmt'), __('Total rank', 'h3-mgmt'), __('Route rank', 'h3-mgmt'), __('Total points', 'h3-mgmt')] as $label) {
            $html .= '<th scope="col">' . esc_html($label) . '</th>';
        }
        if ($showStages) {
            foreach ($numbers as $number => $_) {
                /* translators: %d: stage number. */
                $html .= '<th scope="col">' . esc_html(sprintf(__('Stage %d', 'h3-mgmt'), $number)) . '</th>';
            }
        }
        $html .= '</tr></thead><tbody>';
        $shown = 0;
        $top = max(0, (int) ($args['top'] ?? 0));
        foreach ($teams as $team) {
            if (($route && (int) $team['route_id'] !== $route) || ($top && $shown >= $top)) {
                continue;
            }
            ++$shown;
            $id = (int) $team['id'];
            $url = SitePages::link($race, 'teams', ['id' => $id]);
            $name = esc_html($team['team_name'] ?? '');
            $html .= '<tr><th scope="row">' . ($url !== '' ? '<a href="' . esc_url($url) . '">' . $name . '</a>' : $name) . '<br><small>' . esc_html(implode(' & ', $names[$id] ?? [])) . '</small></th><td>' . esc_html((string) $ranks[$id]) . '</td><td>' . esc_html((string) $perRoute[$id]) . '</td><td>' . esc_html($team['total_points'] ?? '0') . '</td>';
            if ($showStages) {
                foreach ($numbers as $number => $_) {
                    $entry = $details[$id][$number] ?? [];
                    $placing = (int) ($modern ? ($entry['rank_value'] ?? 0) : ($team['rank_stage_' . $number] ?? 0));
                    $base = Scoring::PLACEMENTS[$placing] ?? ($modern ? 0 : $placing);
                    $extra = $modern ? (int) ($entry['points'] ?? 0) - $base : (int) ($team['extra_stage_' . $number] ?? 0) + ((int) ($team['amount_extra_stage_' . $number] ?? 0) === 1 ? (int) ($settings['extra_point_amount'] ?? 0) : 0) + (int) ($team['vary_extra_stage_' . $number] ?? 0);
                    $text = $placing === 99 && (!$modern || ResultFrontend::isDisqualified($entry)) ? ($modern ? __('Disqualified', 'h3-mgmt') : 'disq.') : (string) $base;
                    $html .= '<td>' . esc_html($text . ($extra ? ' (+' . $extra . ')' : '')) . '</td>';
                }
            }
            $html .= '</tr>';
        }
        if (!$shown) {
            $html .= '<tr><td colspan="' . esc_attr((string) (4 + ($showStages ? count($numbers) : 0))) . '">' . esc_html__('No results are available yet.', 'h3-mgmt') . '</td></tr>';
        }
        return $html . '</tbody></table></div>';
    }
}
