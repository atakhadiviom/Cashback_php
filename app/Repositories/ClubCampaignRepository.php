<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ClubCampaignRepository
{
    public const REPEATS = [
        'once' => 'یک‌بار',
        'weekly' => 'هر هفته',
        'monthly' => 'هر ماه',
    ];

    public const STATUSES = [
        'scheduled' => 'زمان‌بندی‌شده',
        'planned' => 'در صف ارسال',
        'sent' => 'ارسال‌شده',
        'canceled' => 'لغو‌شده',
    ];

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    /** @return array<int, array<string, mixed>> */
    public function all(int $limit = 200): array
    {
        try {
            $stmt = $this->pdo->query(
                'SELECT c.*,
                        (SELECT COUNT(*) FROM club_reminders r
                          WHERE r.dedupe_key LIKE CONCAT(\'campaign:\', c.id, \':%\') AND r.status = \'sent\') AS sent_count,
                        (SELECT COUNT(*) FROM club_reminders r
                          WHERE r.dedupe_key LIKE CONCAT(\'campaign:\', c.id, \':%\') AND r.status = \'pending\') AS pending_count
                   FROM club_campaigns c
                  ORDER BY c.scheduled_at DESC, c.id DESC
                  LIMIT ' . max(1, $limit)
            );

            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT c.*,
                        (SELECT COUNT(*) FROM club_reminders r
                          WHERE r.dedupe_key LIKE CONCAT(\'campaign:\', c.id, \':%\') AND r.status = \'sent\') AS sent_count,
                        (SELECT COUNT(*) FROM club_reminders r
                          WHERE r.dedupe_key LIKE CONCAT(\'campaign:\', c.id, \':%\') AND r.status = \'pending\') AS pending_count
                   FROM club_campaigns c WHERE c.id = :id LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): ?int
    {
        $now = \current_datetime();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO club_campaigns
                    (title, message, discount_code, scheduled_at, repeat_rule, filters, status, created_by, created_at, updated_at)
                 VALUES
                    (:title, :message, :discount_code, :scheduled_at, :repeat_rule, :filters, :status, :created_by, :created_at, :updated_at)'
            );
            $stmt->execute([
                'title' => (string) $data['title'],
                'message' => (string) $data['message'],
                'discount_code' => $data['discount_code'] ?? null,
                'scheduled_at' => (string) $data['scheduled_at'],
                'repeat_rule' => (string) $data['repeat_rule'],
                'filters' => $data['filters'] ?? null,
                'status' => 'scheduled',
                'created_by' => $data['created_by'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $this->pdo->lastInsertId();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $fields = [];
        $params = ['id' => $id, 'updated_at' => \current_datetime()];
        foreach (['title', 'message', 'discount_code', 'scheduled_at', 'repeat_rule', 'filters', 'status', 'recipients_count', 'planned_count', 'last_planned_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = $field . ' = :' . $field;
                $params[$field] = $data[$field];
            }
        }
        if ($fields === []) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE club_campaigns SET ' . implode(', ', $fields) . ', updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute($params);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM club_campaigns WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function dueNow(int $limit = 20): array
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM club_campaigns
                  WHERE status = 'scheduled' AND scheduled_at <= :now
                  ORDER BY scheduled_at ASC, id ASC
                  LIMIT " . max(1, $limit)
            );
            $stmt->execute(['now' => \current_datetime()]);

            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function markPlanned(int $id, int $recipients, int $planned, ?string $nextAt): void
    {
        $status = $nextAt === null ? 'planned' : 'scheduled';
        $stmt = $this->pdo->prepare(
            'UPDATE club_campaigns
                SET status = :status, recipients_count = :recipients, planned_count = planned_count + :planned,
                    last_planned_at = :last_planned_at, scheduled_at = COALESCE(:scheduled_at, scheduled_at), updated_at = :updated_at
              WHERE id = :id'
        );
        $stmt->execute([
            'status' => $status,
            'recipients' => $recipients,
            'planned' => $planned,
            'last_planned_at' => \current_datetime(),
            'scheduled_at' => $nextAt,
            'updated_at' => \current_datetime(),
            'id' => $id,
        ]);
    }

    /**
     * Campaigns whose queue is drained become "sent".
     */
    public function closeFinished(): int
    {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE club_campaigns
                    SET status = 'sent', updated_at = :updated_at
                  WHERE status = 'planned'
                    AND NOT EXISTS (SELECT 1 FROM club_reminders r
                                     WHERE r.dedupe_key LIKE CONCAT('campaign:', club_campaigns.id, ':%')
                                       AND r.status = 'pending')"
            );
            $stmt->execute(['updated_at' => \current_datetime()]);

            return $stmt->rowCount();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function cancel(int $id): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE club_campaigns SET status = 'canceled', updated_at = :updated_at WHERE id = :id"
        );
        $stmt->execute(['updated_at' => \current_datetime(), 'id' => $id]);
    }
}
