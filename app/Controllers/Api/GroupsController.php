<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\CustomerGroupRepository;

final class GroupsController extends ApiController
{
    public function index(array $params = []): void
    {
        $items = [];
        foreach ((new CustomerGroupRepository())->all() as $group) {
            $items[] = $this->resource($group);
        }

        $this->ok([
            'items' => $items,
            'total' => count($items),
            'categories' => CustomerGroupRepository::CATEGORIES,
        ]);
    }

    public function show(array $params): void
    {
        $repository = new CustomerGroupRepository();
        $group = $repository->find((int) $params['id']);
        if ($group === null) {
            $this->fail('گروه یافت نشد.', 404);
            return;
        }

        $members = [];
        foreach ($repository->members((int) $group['id']) as $member) {
            $members[] = [
                'id' => (int) $member['id'],
                'full_name' => trim($member['first_name'] . ' ' . ($member['last_name'] ?? '')),
                'phone_number' => $member['phone_number'],
                'wallet_balance' => (float) $member['wallet_balance'],
                'added_at' => $member['added_at'],
            ];
        }

        $this->ok([
            'group' => $this->resource($group) + ['members_count' => $repository->memberCount((int) $group['id'])],
            'members' => $members,
        ]);
    }

    public function create(array $params = []): void
    {
        $body = $this->body();
        $name = mb_substr(trim((string) ($body['name'] ?? '')), 0, 120);
        if ($name === '') {
            $this->fail('نام گروه الزامی است.', 422);
            return;
        }

        $repository = new CustomerGroupRepository();
        if ($repository->exists($name)) {
            $this->fail('گروهی با این نام وجود دارد.', 409);
            return;
        }

        $id = $repository->create(
            $name,
            $this->nullable($body['category'] ?? null, 60),
            $this->nullable($body['description'] ?? null, 255)
        );
        if ($id === null) {
            $this->fail('ساخت گروه انجام نشد.', 422);
            return;
        }

        $group = $repository->find($id);
        $this->ok(['group' => $group !== null ? $this->resource($group) : ['id' => $id]], 201);
    }

    public function update(array $params): void
    {
        $repository = new CustomerGroupRepository();
        $group = $repository->find((int) $params['id']);
        if ($group === null) {
            $this->fail('گروه یافت نشد.', 404);
            return;
        }

        $body = $this->body();
        $name = mb_substr(trim((string) ($body['name'] ?? $group['name'])), 0, 120);
        if ($name === '') {
            $this->fail('نام گروه نمی‌تواند خالی باشد.', 422);
            return;
        }
        if ($repository->exists($name, (int) $group['id'])) {
            $this->fail('گروهی با این نام وجود دارد.', 409);
            return;
        }

        $repository->update(
            (int) $group['id'],
            $name,
            array_key_exists('category', $body) ? $this->nullable($body['category'], 60) : ($group['category'] ?? null),
            array_key_exists('description', $body) ? $this->nullable($body['description'], 255) : ($group['description'] ?? null)
        );

        $updated = $repository->find((int) $group['id']);
        $this->ok(['group' => $updated !== null ? $this->resource($updated) : ['id' => (int) $group['id']]]);
    }

    public function destroy(array $params): void
    {
        $repository = new CustomerGroupRepository();
        if ($repository->find((int) $params['id']) === null) {
            $this->fail('گروه یافت نشد.', 404);
            return;
        }

        $repository->delete((int) $params['id']);
        $this->ok(['deleted' => true, 'id' => (int) $params['id']]);
    }

    public function addMembers(array $params): void
    {
        $repository = new CustomerGroupRepository();
        if ($repository->find((int) $params['id']) === null) {
            $this->fail('گروه یافت نشد.', 404);
            return;
        }

        $body = $this->body();
        $ids = $body['customer_ids'] ?? ($body['customer_id'] ?? []);
        $ids = is_array($ids) ? $ids : [$ids];
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            $this->fail('customer_id یا customer_ids لازم است.', 422);
            return;
        }

        $added = $repository->addMembers((int) $params['id'], $ids);
        $this->ok(['added' => $added, 'members_count' => $repository->memberCount((int) $params['id'])]);
    }

    public function removeMember(array $params): void
    {
        $repository = new CustomerGroupRepository();
        if ($repository->find((int) $params['id']) === null) {
            $this->fail('گروه یافت نشد.', 404);
            return;
        }

        $repository->removeMember((int) $params['id'], (int) $params['customer_id']);
        $this->ok(['removed' => true, 'members_count' => $repository->memberCount((int) $params['id'])]);
    }

    private function nullable(mixed $value, int $max): ?string
    {
        $value = mb_substr(trim((string) ($value ?? '')), 0, $max);

        return $value === '' ? null : $value;
    }

    /**
     * @param array<string, mixed> $group
     * @return array<string, mixed>
     */
    private function resource(array $group): array
    {
        return [
            'id' => (int) $group['id'],
            'name' => (string) $group['name'],
            'category' => $group['category'],
            'description' => $group['description'],
            'members_count' => (int) ($group['members_count'] ?? 0),
            'is_active' => (int) ($group['is_active'] ?? 1) === 1,
            'created_at' => $group['created_at'],
        ];
    }
}
