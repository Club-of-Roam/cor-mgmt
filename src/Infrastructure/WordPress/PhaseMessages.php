<?php

declare(strict_types=1);

namespace Cor\Mgmt\Infrastructure\WordPress;

use Cor\Mgmt\Application\Contracts\Clock;
use Cor\Mgmt\Domain\MailRequest;
use Cor\Mgmt\Domain\TeamPolicy;
use Cor\Mgmt\Infrastructure\WordPress\Schema\CommunicationSchema;
use Cor\Mgmt\Infrastructure\WordPress\Schema\Database;
use Cor\Mgmt\WordPress\TeamPortal;

/** Freeze the first effective deadline/start audience; preparation remains an explicit operator action. */
final class PhaseMessages
{
    public function __construct(private readonly Database $db, private readonly Clock $clock)
    {
    }

    /** @return array{id:int,recipients:list<array<string,mixed>>}|null */
    public function audience(int $race, int $phase): ?array
    {
        $row = $this->db->rows($this->db->prepare("SELECT id,payload FROM %i WHERE race_id=%d AND kind='phase_audience' AND JSON_UNQUOTE(JSON_EXTRACT(CONVERT(payload USING utf8mb4),'$.phase'))=%s ORDER BY id LIMIT 1", $this->db->table('cor_mgmt_communication_history'), $race, (string) $phase))[0] ?? [];
        if (!$row) {
            return null;
        }
        $data = json_decode($row['payload'] ?? '', true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_array($data['recipients'] ?? null)) {
            throw new \RuntimeException('phase_audience_requires_review');
        }
        if (!array_is_list($data['recipients'])) {
            throw new \RuntimeException('phase_audience_requires_review');
        }
        $recipients = [];
        foreach ($data['recipients'] as $entry) {
            if (!is_array($entry) || !is_int($entry['user'] ?? null) || !is_string($entry['recipient'] ?? null) || !is_string($entry['language'] ?? null) || !is_string($entry['action'] ?? null) || !is_array($entry['values'] ?? null)) {
                throw new \RuntimeException('phase_audience_requires_review');
            }
            $values = [];
            foreach ($entry['values'] as $key => $value) {
                if (!is_string($key) || !is_string($value)) {
                    throw new \RuntimeException('phase_audience_requires_review');
                }
                $values[$key] = $value;
            }
            new MailRequest($race, 'phase:validation', $entry['action'], $entry['recipient'], $entry['language'], $values);
            $recipients[] = ['user' => $entry['user'], 'recipient' => $entry['recipient'], 'language' => $entry['language'], 'action' => $entry['action'], 'values' => $values];
        }
        return ['id' => (int) $row['id'], 'recipients' => $recipients];
    }

    public function capture(int $race, int $phase, int $actor): void
    {
        if (!in_array($phase, [2, 3], true)) {
            return;
        }
        $this->db->assertLock();
        if ($this->db->scalar('SELECT @@in_transaction') !== '1' || !CommunicationSchema::ready($this->db)) {
            throw new \RuntimeException('phase_snapshot_storage_required');
        }
        if ($this->audience($race, $phase) !== null) {
            return;
        }
        $repo = new ParticipationRepository($this->db);
        $event = $repo->find('race', $race);
        $settings = \Cor\Mgmt\Application\Events\EventEditor::flatten($event);
        $recipients = [];
        foreach ($repo->related('team', 'race_id', (string) $race) as $team) {
            $members = $repo->related('teammate', 'team_id', (string) $team['id']);
            $profiles = [];
            foreach ($members as $member) {
                $profiles[(int) $member['user_id']] = $repo->profile((int) $member['user_id']);
            }
            $report = TeamPolicy::requirements($settings, $members, $profiles);
            if ($phase === 2 && ($team['complete'] ?? '0') === '1') {
                continue;
            }
            $route = $repo->find('route', (int) ($team['route_id'] ?? 0));
            $assigned = $route !== [] && (int) ($route['race_id'] ?? 0) === $race;
            $action = $phase === 2 ? ($report['size_met'] && $report['membership_valid'] ? 'registration-closed-recoverable' : 'registration-closed-incomplete') : (($team['complete'] ?? '0') === '1' ? ($assigned ? 'race-start-ready' : 'race-start-route-missing') : 'race-start-incomplete');
            foreach ($members as $member) {
                $user = (int) $member['user_id'];
                $account = $repo->find('user', $user);
                if (!$account) {
                    continue;
                }
                $language = str_starts_with($member['language'] ?? '', 'de') ? 'de' : 'en';
                $requirements = [];
                foreach ($report['members'] as $entry) {
                    if ($entry['user_id'] !== $user) {
                        continue;
                    }
                    foreach ($entry['requirements'] as $key => $met) {
                        if ($met) {
                            continue;
                        }
                        $requirements[] = match ($key) {
                            'paid' => $language === 'de' ? 'Teilnahmegebühr: Bestätigung durch die Organisation fehlt.' : 'Participation fee: organizer confirmation is missing.',
                            'waiver' => $language === 'de' ? 'Haftungsverzicht: Bestätigung durch die Organisation fehlt.' : 'Liability waiver: organizer confirmation is missing.',
                            'shirt_size' => $language === 'de' ? 'Wähle deine Shirtgröße in deinem Profil.' : 'Select your shirt size in your profile.',
                            default => $language === 'de' ? 'Vervollständige die zusätzlichen Angaben in deinem Profil.' : 'Complete the additional information in your profile.',
                        };
                    }
                }
                $values = ['name' => $profiles[$user]['first_name'] ?? '', 'team_name' => $team['team_name'] ?? '', 'event_name' => $event['name'] ?? '', 'link' => TeamPortal::url($race), 'requirements' => implode("\n", $requirements)];
                $recipients[] = ['user' => $user, 'recipient' => $account['user_email'] ?? '', 'language' => $member['language'] ?: 'und', 'action' => $action, 'values' => $values];
            }
        }
        $this->db->execute($this->db->prepare("INSERT INTO %i (race_id,actor_id,created_at,kind,payload) VALUES (%d,%d,%d,'phase_audience',%s)", $this->db->table('cor_mgmt_communication_history'), $race, $actor, $this->clock->now(), json_encode(['phase' => $phase, 'recipients' => $recipients], JSON_THROW_ON_ERROR)));
    }

    /** @return array{fingerprint:string,rows:list<array<string,mixed>>,issues:list<string>,count:int} */
    public function preview(int $race, int $phase): array
    {
        $audience = $this->audience($race, $phase);
        if ($audience === null) {
            throw new \RuntimeException('phase_audience_missing');
        }
        $templates = new ResponseTemplates($this->db, $this->clock, static fn (): bool => false);
        $rows = $issues = [];
        foreach ($audience['recipients'] as $recipient) {
            $template = $templates->resolve($race, $recipient['action'], $recipient['language']);
            if ($template === null || !$template->enabled) {
                $issues[] = 'missing_event_template:' . $recipient['action'] . ':' . $recipient['language'];
                continue;
            }
            $content = $template->render($recipient['values']);
            $rows[] = $recipient + $content;
        }
        return ['fingerprint' => hash('sha256', json_encode([$audience, $rows, $issues], JSON_THROW_ON_ERROR)), 'rows' => $rows, 'issues' => array_values(array_unique($issues)), 'count' => count($audience['recipients'])];
    }

    public function prepare(int $race, int $phase, string $fingerprint): int
    {
        $queue = new MailQueue($this->db, $this->clock);
        return $queue->controlled(function () use ($queue, $race, $phase, $fingerprint): int {
            $preview = $this->preview($race, $phase);
            if ($preview['issues'] || !hash_equals($preview['fingerprint'], $fingerprint)) {
                throw new \RuntimeException('phase_preview_changed');
            }
            $audience = $this->audience($race, $phase);
            $occurrence = 'phase:' . ($audience['id'] ?? 0);
            $count = 0;
            foreach ($preview['rows'] as $row) {
                $request = new MailRequest($race, $occurrence, $row['action'], $row['recipient'], $row['language'], $row['values']);
                if ($this->db->scalar($this->db->prepare('SELECT id FROM %i WHERE message_key=%s', $this->db->table('cor_mgmt_mail_queue'), $request->key())) !== null) {
                    continue;
                }
                $queue->enqueueWithinTransaction($request);
                if (++$count === 100) {
                    break;
                }
            }
            return $count;
        });
    }
}
