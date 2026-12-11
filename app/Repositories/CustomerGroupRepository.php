<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class CustomerGroupRepository
{
    /** Common service categories, shown as suggestions in the group form. */
    public const CATEGORIES = [
        'کافه',
        'رستوران',
        'آرایشگاه',
        'ماساژ',
        'باشگاه ورزشی',
        'کلینیک',
        'خودرو',
        'فروشگاه',
        'سایر',
    ];

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        try {
            return $this->pdo->query(
                'SELECT g.*,
                        (SELECT COUNT(*) FROM customer_group_members m
                          JOIN customers c ON c.id = m.customer_id AND c.deleted_at IS NULL
                         WHERE m.group_id = g.id) AS members_count
                   FROM customer_groups g
                  ORDER BY g.is_active DESC, g.name ASC'
            )->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM customer_groups WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        } catch (\Throwable) {
            return null;
        }
    }

    public function exists(string $name, int $exceptId = 0): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM customer_groups WHERE name = :name AND id <> :id'
            );
            $stmt->execute(['name' => $name, 'id' => $exceptId]);

            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function create(string $name, ?string $category, ?string $description): ?int
    {
        $now = \current_datetime();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO customer_groups (name, category, description, is_active, created_at, updated_at)
                 VALUES (:name, :category, :description, 1, :created_at, :updated_at)'
            );
            $stmt->execute([
                'name' => $name,
                'category' => $category,
                'description' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $this->pdo->lastInsertId();
        } catch (\Throwable) {
            return null;
        }
    }

    public function update(int $id, string $name, ?string $category, ?string $description): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE customer_groups SET name = :name, category = :category, description = :description,
                    updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'updated_at' => \current_datetime(),
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM customer_group_members WHERE group_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM customer_groups WHERE id = :id')->execute(['id' => $id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function members(int $groupId, int $limit = 500): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT c.id, c.first_name, c.last_name, c.phone_number, c.wallet_balance, m.added_at
                   FROM customer_group_members m
                   JOIN customers c ON c.id = m.customer_id
                  WHERE m.group_id = :group_id AND c.deleted_at IS NULL
                  ORDER BY c.id DESC
                  LIMIT ' . max(1, $limit)
            );
            $stmt->execute(['group_id' => $groupId]);

            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function memberCount(int $groupId): int
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM customer_group_members m
                   JOIN customers c ON c.id = m.customer_id AND c.deleted_at IS NULL
                  WHERE m.group_id = :group_id'
            );
            $stmt->execute(['group_id' => $groupId]);

            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function addMember(int $groupId, int $customerId): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT IGNORE INTO customer_group_members (group_id, customer_id, added_at)
                 VALUES (:group_id, :customer_id, :added_at)'
            );
            $stmt->execute([
                'group_id' => $groupId,
                'customer_id' => $customerId,
                'added_at' => \current_datetime(),
            ]);

            return $stmt->rowCount() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function removeMember(int $groupId, int $customerId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM customer_group_members WHERE group_id = :group_id AND customer_id = :customer_id'
        );
        $stmt->execute(['group_id' => $groupId, 'customer_id' => $customerId]);
    }

    /** @param array<int, int> $customerIds */
    public function addMembers(int $groupId, array $customerIds): int
    {
        $added = 0;
        foreach ($customerIds as $customerId) {
            if ($this->addMember($groupId, (int) $customerId)) {
                $added++;
            }
        }

        return $added;
    }

    /** @return array<int, array<string, mixed>> */
    public function forCustomer(int $customerId): array
    {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT g.id, g.name, g.category
                   FROM customer_group_members m
                   JOIN customer_groups g ON g.id = m.group_id
                  WHERE m.customer_id = :customer_id
                  ORDER BY g.name ASC'
            );
            $stmt->execute(['customer_id' => $customerId]);

            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, int> */
    public function groupIdsForCustomer(int $customerId): array
    {
        return array_map(static fn (array $row): int => (int) $row['id'], $this->forCustomer($customerId));
    }

    /**
     * Replace the customer's group memberships with the given list.
     *
     * @param array<int, int> $groupIds
     */
    public function sync(int $customerId, array $groupIds): void
    {
        $groupIds = array_values(array_unique(array_filter(array_map('intval', $groupIds), static fn (int $id): bool => $id > 0)));

        try {
            if ($groupIds === []) {
                $this->pdo->prepare('DELETE FROM customer_group_members WHERE customer_id = :customer_id')
                    ->execute(['customer_id' => $customerId]);

                return;
            }

            $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
            $params = array_merge([$customerId], $groupIds);
            $this->pdo->prepare(
                'DELETE FROM customer_group_members WHERE customer_id = ? AND group_id NOT IN (' . $placeholders . ')'
            )->execute($params);
        } catch (\Throwable) {
            return;
        }

        $this->addMembersToCustomer($customerId, $groupIds);
    }

    /** @param array<int, int> $groupIds */
    private function addMembersToCustomer(int $customerId, array $groupIds): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT IGNORE INTO customer_group_members (group_id, customer_id, added_at)
                 VALUES (:group_id, :customer_id, :added_at)'
            );
            $now = \current_datetime();
            foreach ($groupIds as $groupId) {
                $stmt->execute(['group_id' => $groupId, 'customer_id' => $customerId, 'added_at' => $now]);
            }
        } catch (\Throwable) {
        }
    }
}
