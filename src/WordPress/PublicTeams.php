<?php

declare(strict_types=1);

namespace Cor\Mgmt\WordPress;

use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;

/** One public team presentation with mutually exclusive live and sealed readers. */
final class PublicTeams
{
    /** @var array<string,list<array<string,string|null>>> */
    private array $rows = [];
    private string $snapshot;
    private bool $modern;

    public function __construct(private readonly int $race)
    {
        $archive = ArchiveBoundary::archive();
        $this->snapshot = $archive->published($race);
        if ($this->snapshot !== '') {
            $this->modern = $archive->all($this->snapshot, 'cor_mgmt_scoring_profiles') !== [];
            foreach (['race', 'route', 'team', 'teammate', 'user', 'usermeta', 'sponsor'] as $kind) {
                $this->rows[$kind] = $archive->all($this->snapshot, $kind);
            }
            $amounts = array_column($archive->all($this->snapshot, 'cor_mgmt_donations'), null, 'sponsor_id');
            foreach ($this->rows['sponsor'] as &$supporter) {
                $amount = $amounts[$supporter['id'] ?? ''] ?? [];
                if (($amount['state'] ?? '') === 'confirmed' && isset($amount['amount_minor'])) {
                    $supporter['donation'] = (new \Cor\Mgmt\Domain\EuroAmount((int) $amount['amount_minor']))->format();
                }
            }
            unset($supporter);
            return;
        }
        global $wpdb;
        $db = new Database($wpdb);
        $event = $db->rows($db->prepare('SELECT setting FROM %i WHERE id=%d', $db->table('h3_mgmt_races'), $race))[0] ?? [];
        $settings = json_decode($event['setting'] ?? '{}', true);
        if ((int) ($settings['status'] ?? -1) === 4) {
            throw new \RuntimeException('verified_archive_required');
        }
        $this->modern = $db->scalar($db->prepare('SELECT race_id FROM %i WHERE race_id=%d', $db->table('cor_mgmt_scoring_profiles'), $race)) !== null;
        foreach (['race', 'route', 'team', 'sponsor'] as $kind) {
            $this->rows[$kind] = $db->rows($db->prepare('SELECT * FROM %i WHERE %i=%d', $db->table('h3_mgmt_' . $kind . 's'), $kind === 'race' ? 'id' : 'race_id', $race));
        }
        $this->rows['teammate'] = $db->rows($db->prepare('SELECT m.* FROM %i m JOIN %i t ON t.id=m.team_id WHERE t.race_id=%d', $db->table('h3_mgmt_teammates'), $db->table('h3_mgmt_teams'), $race));
        $ids = array_values(array_unique(array_map('intval', array_column($this->rows['teammate'], 'user_id'))));
        $this->rows['user'] = $this->rows['usermeta'] = [];
        if ($ids) {
            $this->rows['user'] = $db->rows($db->prepare('SELECT ID,display_name FROM %i WHERE ID IN (SELECT m.user_id FROM %i m JOIN %i t ON t.id=m.team_id WHERE t.race_id=%d)', $wpdb->users, $db->table('h3_mgmt_teammates'), $db->table('h3_mgmt_teams'), $race));
            $this->rows['usermeta'] = $db->rows($db->prepare("SELECT user_id,meta_key,meta_value FROM %i WHERE meta_key IN ('first_name','city','birthday') AND user_id IN (SELECT m.user_id FROM %i m JOIN %i t ON t.id=m.team_id WHERE t.race_id=%d)", $wpdb->usermeta, $db->table('h3_mgmt_teammates'), $db->table('h3_mgmt_teams'), $race));
        }
        $this->rows['sponsor'] = DonationFrontend::overlay($this->rows['sponsor']);
    }

    public static function register(): void
    {
        add_filter('pre_do_shortcode_tag', static function (mixed $output, string $tag, array|string $attributes): mixed {
            if ($output !== false || $tag !== 'h3-teams') {
                return $output;
            }
            $args = is_array($attributes) ? $attributes : [];
            global $h3_mgmt_races;
            $race = ($args['race'] ?? '0') === 'active' ? (int) $h3_mgmt_races->get_active_race() : \H3_MGMT_Security::id($args['race'] ?? $args['event'] ?? 0);
            try {
                return (new self($race))->render($args);
            } catch (\Throwable $error) {
                Services::get()->logger->error('public_team_view_failed', $error);
                return '<p>' . esc_html__('The team view is currently unavailable. Please contact the organizers.', 'h3-mgmt') . '</p>';
            }
        }, 6, 3);
    }

    /** @param array<string,mixed> $args */
    public function render(array $args = []): string
    {
        $event = $this->rows['race'][0] ?? [];
        $settings = json_decode($event['setting'] ?? '{}', true);
        if (!$event || !is_array($settings)) {
            return '<p>' . esc_html__('This event is unavailable.', 'h3-mgmt') . '</p>';
        }
        if ((int) ($settings['status'] ?? -1) === 0) {
            $texts = json_decode($event['information_text'] ?? '{}', true);
            $key = '25' . substr(determine_locale(), 0, 2);
            if (is_array($texts) && is_string($texts[$key] ?? null) && trim(wp_strip_all_tags($texts[$key])) !== '') {
                return '<div class="message">' . wp_kses_post($texts[$key]) . '</div>';
            }
            return '<p>' . esc_html__('Team registration has not opened yet. Teams will appear here once registration opens and they meet the participation requirements.', 'h3-mgmt') . '</p>';
        }
        $routes = array_column($this->rows['route'], null, 'id');
        $teams = array_values(array_filter($this->rows['team'], static fn (array $team): bool => ($team['complete'] ?? '0') === '1'));
        usort($teams, static fn (array $a, array $b): int => strnatcasecmp($a['team_name'] ?? '', $b['team_name'] ?? '') ?: (int) $a['id'] <=> (int) $b['id']);
        $selected = \H3_MGMT_Security::id($_GET['id'] ?? 0);
        $route = \H3_MGMT_Security::id($_GET['team_route'] ?? 0);
        $search = isset($_GET['team_search']) && is_string($_GET['team_search']) ? sanitize_text_field(wp_unslash($_GET['team_search'])) : '';
        $sort = isset($_GET['team_sort']) && in_array($_GET['team_sort'], ['name', 'points', 'route'], true) ? $_GET['team_sort'] : 'name';
        $team = array_values(array_filter($teams, static fn (array $row): bool => (int) $row['id'] === $selected))[0] ?? [];
        ob_start();
        echo '<section class="cor-public-teams"' . ($this->snapshot !== '' ? ' data-archive="' . esc_attr($this->snapshot) . '"' : '') . '>';
        if ($this->snapshot !== '') {
            echo '<p class="cor-archive-notice">' . esc_html__('Race archive — frozen results and content', 'h3-mgmt') . '</p>';
        }
        if ($selected && !$team) {
            echo '<p>' . esc_html__('This team is not available in this event.', 'h3-mgmt') . '</p>';
        } elseif ($team) {
            echo '<p><a href="' . esc_url(remove_query_arg('id')) . '">' . esc_html__('All teams', 'h3-mgmt') . '</a></p><article class="cor-team-profile"><h4>' . esc_html($team['team_name'] ?? '') . '</h4>';
            echo TickerBoundary::feed(['race' => $this->race, 'team' => (int) $team['id'], 'max' => 100], true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native map.
            echo '<div class="cor-team-profile-columns"><div class="cor-team-profile-main">';
            $this->image($team['team_pic'] ?? '', $team['team_name'] ?? '');
            echo $this->members((int) $team['id']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped public projection.
            echo '<p>' . esc_html($routes[$team['route_id'] ?? '']['name'] ?? __('No route assigned', 'h3-mgmt')) . '</p><p>' . esc_html__('Points', 'h3-mgmt') . ': ' . esc_html($team['total_points'] ?? '0') . '</p><div class="cor-team-description">' . wp_kses_post($team['description'] ?? '') . '</div>';
            if (!empty($routes[$team['route_id'] ?? '']['logo_url'])) {
                $this->image($routes[$team['route_id']]['logo_url'] ?? '', $routes[$team['route_id']]['name'] ?? '');
            }
            $eligible = array_values(array_filter($teams, static fn (array $entry): bool => isset($routes[$entry['route_id'] ?? ''])));
            $ranks = PublicRanking::positions($eligible, $this->modern);
            $routeRanks = PublicRanking::positions(array_values(array_filter($eligible, static fn (array $entry): bool => $entry['route_id'] === $team['route_id'])), $this->modern);
            echo '<p>' . esc_html__('Current Race Rank:', 'h3-mgmt') . ' ' . esc_html(isset($ranks[(int) $team['id']]) ? (string) $ranks[(int) $team['id']] : '—') . '<br>' . esc_html__('Current Route Rank:', 'h3-mgmt') . ' ' . esc_html(isset($routeRanks[(int) $team['id']]) ? (string) $routeRanks[(int) $team['id']] : '—') . '</p>';
            if (!empty($team['donation_goal'])) {
                echo '<p>' . esc_html__('Donation goal', 'h3-mgmt') . ': ' . esc_html((string) \Cor\Mgmt\Domain\DonationAmounts::whole($team['donation_goal'])) . ' €</p>';
            }
            $this->questions($team, $settings, $event);
            echo '<h4>' . esc_html__('Ticker messages', 'h3-mgmt') . '</h4>';
            echo TickerBoundary::feed(['race' => $this->race, 'team' => (int) $team['id'], 'max' => max(1, min(100, (int) ($args['max'] ?? 10)))]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native feed, including frozen reader.
            echo '</div><aside class="cor-team-support">';
            $this->donors($team, $settings);
            echo '</aside></div></article>';
        } else {
            echo '<form method="get" class="cor-team-filters">';
            foreach ($_GET as $key => $value) {
                if (is_string($key) && is_string($value) && !in_array($key, ['id', 'team_route', 'team_search', 'team_sort'], true)) {
                    echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr(wp_unslash($value)) . '">';
                }
            }
            echo '<label>' . esc_html__('Route', 'h3-mgmt') . ' <select name="team_route"><option value="0">' . esc_html__('All routes', 'h3-mgmt') . '</option>';
            foreach ($routes as $row) {
                echo '<option value="' . esc_attr($row['id'] ?? '') . '"' . selected($route, (int) $row['id'], false) . '>' . esc_html($row['name'] ?? '') . '</option>';
            }
            echo '</select></label><label>' . esc_html__('Search teams', 'h3-mgmt') . ' <input type="search" name="team_search" value="' . esc_attr($search) . '"></label><label>' . esc_html__('Sort by', 'h3-mgmt') . ' <select name="team_sort">';
            foreach (['name' => __('Team name', 'h3-mgmt'), 'points' => __('Points', 'h3-mgmt'), 'route' => __('Route', 'h3-mgmt')] as $value => $label) {
                echo '<option value="' . esc_attr($value) . '"' . selected($sort, $value, false) . '>' . esc_html($label) . '</option>';
            }
            echo '</select></label><button type="submit">' . esc_html__('Filter', 'h3-mgmt') . '</button><label>' . esc_html__('Jump to team profile', 'h3-mgmt') . ' <select name="id"><option value="0">' . esc_html__('Select team', 'h3-mgmt') . '</option>';
            foreach ($teams as $row) {
                echo '<option value="' . esc_attr($row['id'] ?? '') . '">' . esc_html($row['team_name'] ?? '') . '</option>';
            }
            echo '</select></label><button type="submit">' . esc_html__('Open team', 'h3-mgmt') . '</button></form><div class="cor-team-grid">';
            $visible = array_values(array_filter($teams, static fn (array $row): bool => (!$route || (int) ($row['route_id'] ?? 0) === $route) && ($search === '' || mb_stripos($row['team_name'] ?? '', $search) !== false)));
            usort($visible, static function (array $a, array $b) use ($sort, $routes): int {
                return match ($sort) {
                    'points' => (int) ($b['total_points'] ?? 0) <=> (int) ($a['total_points'] ?? 0),
                    'route' => strnatcasecmp($routes[$a['route_id'] ?? '']['name'] ?? '', $routes[$b['route_id'] ?? '']['name'] ?? ''),
                    default => 0,
                } ?: strnatcasecmp($a['team_name'] ?? '', $b['team_name'] ?? '') ?: (int) $a['id'] <=> (int) $b['id'];
            });
            foreach ($visible as $row) {
                echo '<article class="cor-team-card"><h4><a href="' . esc_url(add_query_arg('id', $row['id'] ?? '')) . '">' . esc_html($row['team_name'] ?? '') . '</a></h4>';
                $this->image($row['team_pic'] ?? '', $row['team_name'] ?? '');
                echo '<p class="cor-team-route">' . esc_html($routes[$row['route_id'] ?? '']['name'] ?? '') . '</p>';
                echo $this->members((int) $row['id']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped public projection.
                echo '</article>';
            }
            echo '</div>';
            if (!$teams) {
                echo '<p>' . esc_html__('No teams meet the participation requirements yet.', 'h3-mgmt') . '</p>';
            } elseif (!$visible) {
                echo '<p>' . esc_html__('No teams match these filters.', 'h3-mgmt') . '</p>';
            }
        }
        echo '</section>';
        return (string) ob_get_clean();
    }

    private function image(string $reference, string $alt): void
    {
        $url = $this->snapshot !== '' ? ArchiveBoundary::archive()->imageUrl($this->snapshot, $reference) : $reference;
        if ($this->snapshot === '') {
            $url = \Cor\Mgmt\Infrastructure\WordPress\ImageReference::url($url);
        }
        if ($url !== '') {
            echo '<img class="cor-team-image" src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" loading="lazy">';
        } else {
            echo '<div class="cor-team-image-placeholder" role="img" aria-label="' . esc_attr__('Team image unavailable', 'h3-mgmt') . '">' . esc_html__('Team', 'h3-mgmt') . '</div>';
        }
    }

    private function members(int $team): string
    {
        $users = array_column($this->rows['user'], null, 'ID');
        $meta = [];
        foreach ($this->rows['usermeta'] as $row) {
            $meta[$row['user_id'] ?? ''][$row['meta_key'] ?? ''] = $row['meta_value'];
        }
        $asOf = $this->snapshot !== '' ? (int) ArchiveBoundary::archive()->run($this->snapshot)['created_at'] : Services::get()->clock->now();
        $html = '<ul class="cor-team-members">';
        foreach ($this->rows['teammate'] as $member) {
            if ((int) $member['team_id'] !== $team) {
                continue;
            }
            $user = $member['user_id'] ?? '';
            $name = trim($meta[$user]['first_name'] ?? '') ?: ($users[$user]['display_name'] ?? __('Former participant', 'h3-mgmt'));
            $birthday = (int) ($meta[$user]['birthday'] ?? 0);
            $age = $birthday > 0 && $birthday <= $asOf ? ' (' . (new \DateTimeImmutable('@' . $birthday))->diff(new \DateTimeImmutable('@' . $asOf))->y . ')' : '';
            $city = trim($meta[$user]['city'] ?? '');
            $html .= '<li>' . esc_html($name . $age . ($city !== '' ? ' · ' . $city : '')) . '</li>';
        }
        return $html . '</ul>';
    }

    /**
     * @param array<string,string|null> $team
     * @param array<string,mixed> $settings
     * @param array<string,string|null> $event
     */
    private function questions(array $team, array $settings, array $event): void
    {
        $texts = json_decode($event['information_text'] ?? '{}', true);
        $language = substr(determine_locale(), 0, 2);
        foreach (range(1, 5) as $number) {
            if (!empty($settings['question_' . $number . '_invisible'])) {
                continue;
            }
            $label = is_array($texts) && is_string($texts[$number . $language] ?? null) ? $texts[$number . $language] : '';
            if (trim(wp_strip_all_tags($label)) !== '') {
                $answer = $team['meta_' . $number] ?? '';
                if ($number === 4 && in_array($answer, ['1', '2', '3', '4'], true)) {
                    $answer = $texts[((int) $answer + 11) . $language] ?? $answer;
                }
                echo '<h5>' . esc_html(wp_strip_all_tags($label)) . '</h5><p>' . nl2br(esc_html($answer)) . '</p>';
            }
        }
    }

    /**
     * @param array<string,string|null> $team
     * @param array<string,mixed> $settings
     */
    private function donors(array $team, array $settings): void
    {
        if (!empty($settings['show_donation_amount'])) {
            $total = new \Cor\Mgmt\Domain\EuroAmount(0);
            foreach ($this->rows['sponsor'] as $row) {
                if (($row['team_id'] ?? '') === $team['id'] && ($row['paid'] ?? '0') === '1' && ($row['type'] ?? '') !== 'structure') {
                    $total = $total->add(\Cor\Mgmt\Domain\EuroAmount::decimal($row['donation'] ?? '0'));
                }
            }
            echo '<p>' . esc_html__('Donations received', 'h3-mgmt') . ': ' . esc_html((string) \Cor\Mgmt\Domain\DonationAmounts::whole($total->format())) . ' €</p>';
        }
        foreach (['owner' => __('TeamOwner', 'h3-mgmt'), 'sponsor' => __('TeamSponsors', 'h3-mgmt')] as $type => $label) {
            if ($type === 'owner' && (string) ($settings['kind_of_donation_tool'] ?? '0') === '1') {
                continue;
            }
            echo '<section><h4>' . esc_html($label) . '</h4>';
            $found = false;
            foreach ($this->rows['sponsor'] as $row) {
                if (($row['team_id'] ?? '') !== $team['id'] || ($row['type'] ?? '') !== $type || ($row['paid'] ?? '0') !== '1' || ($row['var_show'] ?? '0') !== '1') {
                    continue;
                }
                $found = true;
                $name = $row['display_name'] ?: ($row['name'] ?? '');
                $link = esc_url($row['owner_link'] ?? '', ['https', 'http']);
                echo '<p>' . ($link !== '' ? '<a href="' . esc_url($link) . '" rel="noopener noreferrer">' . esc_html($name) . '</a>' : esc_html($name)) . '</p>';
                if (!empty($row['owner_pic'])) {
                    $this->image($row['owner_pic'], $row['display_name'] ?? '');
                }
                echo '<p>' . nl2br(esc_html($row['message'] ?? '')) . '</p>';
                if (!empty($settings['show_donation_amount'])) {
                    echo '<p>' . esc_html((string) \Cor\Mgmt\Domain\DonationAmounts::whole($row['donation'] ?? '0')) . ' €</p>';
                }
            }
            if (!$found) {
                echo '<p>' . esc_html__('No public supporters yet.', 'h3-mgmt') . '</p>';
            }
            if ($this->snapshot === '' && !empty($settings['donation'])) {
                try {
                    DonationSetup::validate($this->race, array_map(static fn (mixed $value): ?string => is_scalar($value) ? (string) $value : null, $settings));
                    $url = SitePages::link($this->race, 'donations', ['id' => (int) $team['id'], 'type' => $type]);
                } catch (\Cor\Mgmt\Application\Events\EventException) {
                    $url = '';
                }
                if ($url !== '') {
                    echo '<p><a class="button" href="' . esc_url($url) . '">' . esc_html__('Support this team', 'h3-mgmt') . '</a></p>';
                }
            }
            echo '</section>';
        }
    }
}
