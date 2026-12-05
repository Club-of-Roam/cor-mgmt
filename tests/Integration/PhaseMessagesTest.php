<?php

declare(strict_types=1);

namespace Cor\Mgmt\Tests\Integration;

use Cor\Mgmt\Infrastructure\WordPress\PhaseMessages;
use Cor\Mgmt\Infrastructure\WordPress\ResponseTemplates;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;
use Cor\Mgmt\WordPress\EventAdmin;
use Cor\Mgmt\WordPress\PhaseMessageAdmin;
use Cor\Mgmt\WordPress\Services;
use PHPUnit\Framework\TestCase;

final class PhaseMessagesTest extends TestCase
{
    private Database $db;
    private int $admin;
    private array $users = [];
    private array $saved;

    protected function setUp(): void
    {
        global $wpdb;
        $this->db = new Database($wpdb);
        $this->saved = [$_POST, $_GET, $_SERVER];
        $_POST = $_GET = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $wpdb->query('START TRANSACTION');
        wp_cache_flush();
        $this->admin = wp_insert_user(['user_login' => 'phase_admin', 'user_email' => 'phase-admin@example.invalid', 'user_pass' => 'synthetic', 'role' => 'administrator']);
        foreach (range(1, 7) as $number) {
            $this->users[$number] = wp_insert_user(['user_login' => 'phase_person_' . $number, 'user_email' => 'phase-' . $number . '@example.invalid', 'user_pass' => 'synthetic', 'first_name' => 'Person ' . $number, 'last_name' => 'Synthetic', 'role' => 'subscriber']);
        }
        $wpdb->insert($wpdb->prefix . 'h3_mgmt_races', ['id' => 881010, 'name' => 'Synthetic phase event', 'setting' => '{"status":1,"num_teammember_min":2,"num_teammember":3,"startingpoint":1,"dis_fee":0,"dis_waiver":1,"dis_shirt_size":1,"dis_mobile_inf":1}']);
        $wpdb->insert($wpdb->prefix . 'h3_mgmt_routes', ['id' => 881011, 'race_id' => 881010, 'name' => 'Synthetic phase route', 'max_teams' => 10]);
        foreach ([881012 => [0, 0, [1, 2]], 881013 => [0, 0, [3]], 881014 => [1, 881011, [4, 5]], 881015 => [1, 0, [6, 7]]] as $id => [$complete, $route, $members]) {
            $wpdb->insert($wpdb->prefix . 'h3_mgmt_teams', ['id' => $id, 'race_id' => 881010, 'team_name' => 'Team ' . $id, 'complete' => $complete, 'route_id' => $route]);
            foreach ($members as $person) {
                $wpdb->insert($wpdb->prefix . 'h3_mgmt_teammates', ['team_id' => $id, 'user_id' => $this->users[$person], 'paid' => $person === 1 ? 0 : 1, 'waiver' => 1, 'language' => $person % 2 ? 'en' : 'de']);
            }
        }
        wp_set_current_user($this->admin);
        $templates = new ResponseTemplates($this->db, Services::get()->clock, static fn (): bool => true);
        $templates->addDefaults(881010, $this->admin, $templates->context(881010, $this->admin)['revision']);
        $GLOBALS['cor_test_mail'] = [];
    }

    protected function tearDown(): void
    {
        $this->db->execute('ROLLBACK');
        wp_cache_flush();
        wp_set_current_user(0);
        [$_POST, $_GET, $_SERVER] = $this->saved;
        self::assertSame([], $GLOBALS['cor_test_mail']);
        self::assertSame('', $this->db->wpdb->last_error);
    }

    private function phase(int $phase): void
    {
        $editor = EventAdmin::editor();
        $editor->save('race', 881010, ['status' => (string) $phase], $editor->revision('race', 881010));
    }

    private function manager(): PhaseMessages
    {
        return new PhaseMessages($this->db, Services::get()->clock);
    }

    public function testClosingFreezesTheTwoIncompleteGroupsWithoutEnqueuingOrSending(): void
    {
        $this->phase(2);
        $audience = $this->manager()->audience(881010, 2);
        self::assertCount(3, $audience['recipients']);
        self::assertSame(['registration-closed-recoverable', 'registration-closed-recoverable', 'registration-closed-incomplete'], array_column($audience['recipients'], 'action'));
        self::assertStringContainsString('Participation fee', $audience['recipients'][0]['values']['requirements']);
        self::assertSame('', $audience['recipients'][1]['values']['requirements']);
        self::assertStringNotContainsString('Person 2', json_encode($audience['recipients'][0]['values']));
        self::assertSame('0', $this->db->scalar($this->db->prepare('SELECT COUNT(*) FROM %i WHERE race_id=881010', $this->db->table('cor_mgmt_mail_queue'))));
        $this->phase(1);
        $this->phase(2);
        self::assertSame($audience, $this->manager()->audience(881010, 2));
    }

    public function testPreparationUsesReviewedTemplatesAndDoesNotDuplicate(): void
    {
        $this->phase(2);
        $preview = $this->manager()->preview(881010, 2);
        self::assertSame([], $preview['issues']);
        self::assertSame(3, $this->manager()->prepare(881010, 2, $preview['fingerprint']));
        self::assertSame(0, $this->manager()->prepare(881010, 2, $preview['fingerprint']));
        $rows = $this->db->rows($this->db->prepare('SELECT * FROM %i WHERE race_id=881010 ORDER BY id', $this->db->table('cor_mgmt_mail_queue')));
        self::assertCount(3, $rows);
        self::assertSame(['pending', 'pending', 'pending'], array_column($rows, 'status'));
        self::assertSame(['0', '0', '0'], array_column($rows, 'attempts'));
        self::assertStringNotContainsString('%requirements%', $rows[0]['message']);
    }

    public function testQueuePageImmediatelyShowsPreparedRowsAndTheirCurrentRevision(): void
    {
        $this->phase(2);
        $preview = $this->manager()->preview(881010, 2);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['race_id' => '881010', 'phase_prepare' => '2', 'phase_confirm' => '1', 'phase_fingerprint' => $preview['fingerprint'], 'cor_mgmt_nonce' => wp_create_nonce('cor-mgmt-phase-mail-881010')];
        ob_start();
        try { \Cor\Mgmt\WordPress\MailQueueAdmin::page(); $html = (string) ob_get_contents(); } finally { ob_end_clean(); }
        self::assertStringContainsString('Prepared 3 messages', $html);
        self::assertStringNotContainsString('No messages for this event.', $html);
        $context = \Cor\Mgmt\WordPress\MailQueueAdmin::manager()->context(881010, $this->admin);
        self::assertCount(3, $context['rows']);
        self::assertStringContainsString('name="revision" value="' . esc_attr($context['revision']) . '"', $html);
    }

    public function testStartDistinguishesRegisteredMissingRouteAndIncompleteTeams(): void
    {
        $this->phase(2);
        $this->phase(3);
        $audience = $this->manager()->audience(881010, 3);
        $counts = array_count_values(array_column($audience['recipients'], 'action'));
        self::assertSame(3, $counts['race-start-incomplete']);
        self::assertSame(2, $counts['race-start-ready']);
        self::assertSame(2, $counts['race-start-route-missing']);
        $this->phase(2);
        $this->phase(3);
        self::assertSame($audience, $this->manager()->audience(881010, 3));
    }

    public function testChangedPreviewAndMissingTemplateDoNotQueueMessages(): void
    {
        $this->phase(2);
        $preview = $this->manager()->preview(881010, 2);
        $this->db->execute($this->db->prepare("UPDATE %i SET subject='Changed reviewed content' WHERE race_id=881010 AND action='registration-closed-recoverable'", $this->db->table('cor_mgmt_response_templates')));
        try {
            $this->manager()->prepare(881010, 2, $preview['fingerprint']);
            self::fail('A stale preview must reject');
        } catch (\RuntimeException $error) {
            self::assertSame('phase_preview_changed', $error->getMessage());
        }
        $this->db->execute($this->db->prepare("DELETE FROM %i WHERE race_id=881010 AND action='registration-closed-incomplete'", $this->db->table('cor_mgmt_response_templates')));
        self::assertNotEmpty($this->manager()->preview(881010, 2)['issues']);
        self::assertSame('0', $this->db->scalar($this->db->prepare('SELECT COUNT(*) FROM %i WHERE race_id=881010', $this->db->table('cor_mgmt_mail_queue'))));
        wp_set_current_user($this->users[1]);
        ob_start(); PhaseMessageAdmin::render(881010); $html = ob_get_clean();
        self::assertSame('', $html);
    }
}
