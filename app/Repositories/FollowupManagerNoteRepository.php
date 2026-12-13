<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Manager/supervisor notes attached to sales follow-ups. Each note is addressed
 * to the follow-up operator and stays "open" until they acknowledge it.
 */
final class FollowupManagerNoteRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    /** @return array<int, array<string, mixed>> */
    public function forFollowup(int $followupId): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT n.*, a.name AS author_name, d.name AS done_by_name
                   FROM followup_manager_notes n
                   LEFT JOIN users a ON a.id = n.author_id
                   LEFT JOIN users d ON d.id = n.done_by
                  WHERE n.followup_id = :followup_id
                  ORDER BY n.status = \'open\' DESC, n.created_at DESC'
            );
            $stmt->execute(['followup_id' => $followupId]);

            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param array<string, mixed> $followup
     */
    public function create(array $followup, int $authorId, string $body): ?int
    {
        $now = \current_datetime();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO followup_manager_notes
                    (followup_id, customer_id, operator_id, author_id, body, status, created_at, updated_at)
                 VALUES
                    (:followup_id, :customer_id, :operator_id, :author_id, :body, \'open\', :created_at, :updated_at)'
            );
            $stmt->execute([
                'followup_id' => (int) $followup['id'],
                'customer_id' => isset($followup['customer_id']) ? (int) $followup['customer_id'] : null,
                'operator_id' => isset($followup['operator_id']) ? (int) $followup['operator_id'] : null,
                'author_id' => $authorId,
                'body' => $body,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $this->pdo->lastInsertId();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM followup_manager_notes WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        } catch (\Throwable) {
            return null;
        }
    }

    public function markDone(int $id, int $userId, string $response): bool
    {
        try {
            // Native prepared statements cannot reuse one named parameter twice,
            // so the timestamp gets two placeholders.
            $stmt = $this->pdo->prepare(
                "UPDATE followup_manager_notes
                    SET status = 'done', response = :response, done_by = :done_by, done_at = :done_at,
                        seen_at = COALESCE(seen_at, :seen_fallback), updated_at = :updated_at
                  WHERE id = :id"
            );
            $now = \current_datetime();
            $stmt->execute([
                'response' => $response === '' ? null : $response,
                'done_by' => $userId,
                'done_at' => $now,
                'seen_fallback' => $now,
                'updated_at' => $now,
                'id' => $id,
            ]);

            return $stmt->rowCount() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function markSeenForFollowup(int $followupId, int $userId): void
    {
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE followup_manager_notes
                    SET seen_at = :seen_at
                  WHERE followup_id = :followup_id AND status = 'open' AND seen_at IS NULL AND operator_id = :user_id"
            );
            $stmt->execute(['seen_at' => \current_datetime(), 'followup_id' => $followupId, 'user_id' => $userId]);
        } catch (\Throwable) {
        }
    }

    public function delete(int $id): void
    {
        try {
            $this->pdo->prepare('DELETE FROM followup_manager_notes WHERE id = :id')->execute(['id' => $id]);
        } catch (\Throwable) {
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function openForUser(int $userId, bool $isAdmin, int $limit = 200): array
    {
        try {
            $sql = "SELECT n.*, a.name AS author_name,
                           f.customer_id, f.followup_date, f.sales_status, f.operator_id,
                           c.first_name, c.last_name, c.phone_number
                      FROM followup_manager_notes n
                      LEFT JOIN users a ON a.id = n.author_id
                      LEFT JOIN customer_followups f ON f.id = n.followup_id
                      LEFT JOIN customers c ON c.id = f.customer_id
                     WHERE n.status = 'open'";
            $params = [];
            if (!$isAdmin) {
                $sql .= ' AND n.operator_id = :user_id';
                $params['user_id'] = $userId;
            }
            $sql .= ' ORDER BY n.created_at DESC LIMIT ' . max(1, $limit);
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function countOpen(int $userId, bool $isAdmin): int
    {
        try {
            $sql = "SELECT COUNT(*) FROM followup_manager_notes WHERE status = 'open'";
            $params = [];
            if (!$isAdmin) {
                $sql .= ' AND operator_id = :user_id';
                $params['user_id'] = $userId;
            }
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Recent notes for the dashboard: open notes for the current user, or the
     * notes they wrote when they are a supervisor.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentForUser(int $userId, bool $isAdmin, int $limit = 5): array
    {
        return array_slice($this->openForUser($userId, $isAdmin, max(1, $limit)), 0, $limit);
    }
}
