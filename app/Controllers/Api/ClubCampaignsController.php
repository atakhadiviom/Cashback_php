<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Repositories\ClubCampaignRepository;
use App\Services\ClubCampaignService;

final class ClubCampaignsController extends ApiController
{
    public function index(array $params = []): void
    {
        $items = [];
        foreach ((new ClubCampaignRepository())->all() as $campaign) {
            $items[] = $this->resource($campaign);
        }

        $this->ok([
            'items' => $items,
            'total' => count($items),
            'repeats' => ClubCampaignRepository::REPEATS,
            'statuses' => ClubCampaignRepository::STATUSES,
        ]);
    }

    public function show(array $params): void
    {
        $campaign = (new ClubCampaignRepository())->find((int) $params['id']);
        if ($campaign === null) {
            $this->fail('کمپین یافت نشد.', 404);
            return;
        }

        $this->ok(['campaign' => $this->resource($campaign)]);
    }

    public function create(array $params = []): void
    {
        $body = $this->body();
        $service = new ClubCampaignService();

        if (!empty($body['preview_only'])) {
            $this->ok(['preview' => $service->preview($service->filtersFromInput($body))]);

            return;
        }

        $sendNow = !empty($body['send_now']);
        $result = $service->store($body, $sendNow);
        if (!$result['ok']) {
            $this->fail('ایجاد کمپین انجام نشد.', 422, ['errors' => $result['errors']]);
            return;
        }

        $id = (int) ($result['id'] ?? 0);
        $planned = [];
        if ($sendNow) {
            $planned = $service->planDue();
        }

        $campaign = (new ClubCampaignRepository())->find($id);
        $this->ok([
            'campaign' => $campaign !== null ? $this->resource($campaign) : ['id' => $id],
            'planned' => (int) ($planned['planned'] ?? 0),
        ], 201);
    }

    public function update(array $params): void
    {
        $campaign = (new ClubCampaignRepository())->find((int) $params['id']);
        if ($campaign === null) {
            $this->fail('کمپین یافت نشد.', 404);
            return;
        }

        $status = (string) ($this->body()['status'] ?? '');
        if ($status !== 'canceled') {
            $this->fail('فقط لغو کمپین از طریق API مجاز است (status=canceled).', 422);
            return;
        }

        (new ClubCampaignRepository())->cancel((int) $params['id']);
        $this->ok(['canceled' => true, 'id' => (int) $params['id']]);
    }

    public function destroy(array $params): void
    {
        if ((new ClubCampaignRepository())->find((int) $params['id']) === null) {
            $this->fail('کمپین یافت نشد.', 404);
            return;
        }

        (new ClubCampaignRepository())->delete((int) $params['id']);
        $this->ok(['deleted' => true, 'id' => (int) $params['id']]);
    }

    public function send(array $params): void
    {
        $result = (new ClubCampaignService())->sendNow((int) $params['id']);
        if (!$result['ok']) {
            $this->fail(implode(' ', $result['messages']), 422);
            return;
        }

        $this->ok(['planned' => (int) $result['planned'], 'messages' => $result['messages']]);
    }

    /**
     * @param array<string, mixed> $campaign
     * @return array<string, mixed>
     */
    private function resource(array $campaign): array
    {
        $filters = json_decode((string) ($campaign['filters'] ?? ''), true);

        return [
            'id' => (int) $campaign['id'],
            'title' => (string) $campaign['title'],
            'message' => (string) $campaign['message'],
            'discount_code' => $campaign['discount_code'],
            'scheduled_at' => (string) $campaign['scheduled_at'],
            'repeat_rule' => (string) $campaign['repeat_rule'],
            'status' => (string) $campaign['status'],
            'filters' => is_array($filters) ? $filters : [],
            'recipients_count' => (int) $campaign['recipients_count'],
            'planned_count' => (int) $campaign['planned_count'],
            'sent_count' => (int) ($campaign['sent_count'] ?? 0),
            'pending_count' => (int) ($campaign['pending_count'] ?? 0),
            'last_planned_at' => $campaign['last_planned_at'],
            'created_at' => $campaign['created_at'],
        ];
    }
}
