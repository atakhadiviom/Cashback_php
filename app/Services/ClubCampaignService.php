<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Jalali;
use App\Repositories\ClubCampaignRepository;
use App\Repositories\ClubReminderRepository;
use App\Repositories\CustomerRepository;

/**
 * Time-based club campaigns: "send this message (optionally with a discount
 * code) to this group at this date and time". Planning materialises one row per
 * customer in the club_reminders queue, so the existing dispatcher, daily cap
 * and reports keep working unchanged.
 */
final class ClubCampaignService
{
    private ClubCampaignRepository $campaigns;
    private ClubReminderRepository $queue;

    public function __construct()
    {
        $this->campaigns = new ClubCampaignRepository();
        $this->queue = new ClubReminderRepository();
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, id?: int, preview?: int, errors: array<string, string>}
     */
    public function store(array $input, bool $sendNow = false, bool $previewOnly = false): array
    {
        $errors = [];
        $title = trim((string) ($input['title'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        $repeat = (string) ($input['repeat_rule'] ?? 'once');
        $code = trim((string) ($input['discount_code'] ?? ''));

        if ($title === '') {
            $errors['title'] = 'عنوان کمپین الزامی است.';
        }
        if ($message === '') {
            $errors['message'] = 'متن پیام الزامی است.';
        }
        if (!array_key_exists($repeat, ClubCampaignRepository::REPEATS)) {
            $errors['repeat_rule'] = 'نوع تکرار نامعتبر است.';
        }

        $scheduledAt = '';
        if ($sendNow) {
            $scheduledAt = \current_datetime();
        } else {
            $raw = trim((string) ($input['scheduled_at'] ?? ''));
            $parsed = $raw === '' ? '' : Jalali::parseDateTimeInput($raw);
            if ($parsed === null || $parsed === '') {
                $errors['scheduled_at'] = 'تاریخ و ساعت ارسال معتبر نیست.';
            } else {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $parsed)) {
                    $parsed .= ' ' . ReminderSchedule::normalizeTime((string) ($input['scheduled_time'] ?? '10:00'));
                }
                $scheduledAt = $parsed;
            }
        }

        $filters = $this->filtersFromInput($input);

        if ($previewOnly) {
            return ['ok' => true, 'preview' => count($this->recipients($filters, 2000)), 'errors' => []];
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $id = $this->campaigns->create([
            'title' => mb_substr($title, 0, 150),
            'message' => mb_substr($message, 0, 1000),
            'discount_code' => $code === '' ? null : mb_substr($code, 0, 64),
            'scheduled_at' => $scheduledAt,
            'repeat_rule' => $repeat,
            'filters' => $filters === [] ? null : json_encode($filters, JSON_UNESCAPED_UNICODE),
            'created_by' => \App\Core\Auth::id(),
        ]);
        if ($id === null) {
            return ['ok' => false, 'errors' => ['db' => 'ذخیره کمپین انجام نشد (مهاجرت ۰۳۲ اجرا شده است؟).']];
        }

        return ['ok' => true, 'id' => $id, 'errors' => []];
    }

    /**
     * Turn every due campaign into queued reminders. Runs inside the
     * "club_reminders" cron (every 15 minutes).
     *
     * @return array{ok: bool, campaigns: int, planned: int, messages: list<string>}
     */
    public function planDue(int $perCampaignLimit = 500): array
    {
        $campaigns = 0;
        $planned = 0;
        $messages = [];

        foreach ($this->campaigns->dueNow(20) as $campaign) {
            $filters = json_decode((string) ($campaign['filters'] ?? ''), true);
            $filters = is_array($filters) ? $filters : [];
            $customers = $this->recipients($filters, $perCampaignLimit);
            $day = substr((string) $campaign['scheduled_at'], 0, 10);
            $inserted = 0;

            foreach ($customers as $customer) {
                if (trim((string) ($customer['phone_number'] ?? '')) === '') {
                    continue;
                }
                $rendered = $this->render($campaign, $customer);
                if ($rendered === '') {
                    continue;
                }
                $rendered = mb_substr($rendered, 0, 500);
                $saved = $this->queue->planInsert([
                    'customer_id' => (int) $customer['id'],
                    'rule_id' => 0,
                    'kind' => 'campaign',
                    'due_at' => (string) $campaign['scheduled_at'],
                    'message' => $rendered,
                    'dedupe_key' => 'campaign:' . (int) $campaign['id'] . ':' . (int) $customer['id'] . ':' . $day,
                    'meta' => ['campaign_id' => (int) $campaign['id'], 'discount_code' => $campaign['discount_code']],
                ]);
                if ($saved) {
                    $inserted++;
                }
            }

            $this->campaigns->markPlanned(
                (int) $campaign['id'],
                count($customers),
                $inserted,
                $this->nextRunAt((string) $campaign['scheduled_at'], (string) $campaign['repeat_rule'])
            );

            $campaigns++;
            $planned += $inserted;
            $messages[] = 'کمپین «' . (string) $campaign['title'] . '»: ' . $inserted . ' پیام در صف قرار گرفت.';
        }

        return ['ok' => true, 'campaigns' => $campaigns, 'planned' => $planned, 'messages' => $messages];
    }

    /** @return array{ok: bool, planned: int, messages: list<string>} */
    public function sendNow(int $id): array
    {
        $campaign = $this->campaigns->find($id);
        if ($campaign === null) {
            return ['ok' => false, 'planned' => 0, 'messages' => ['کمپین یافت نشد.']];
        }
        if (in_array((string) $campaign['status'], ['canceled'], true)) {
            return ['ok' => false, 'planned' => 0, 'messages' => ['کمپین لغو شده است.']];
        }

        $this->campaigns->update($id, [
            'scheduled_at' => \current_datetime(),
            'status' => 'scheduled',
        ]);

        return $this->planDue();
    }

    public function preview(array $filters): int
    {
        return count($this->recipients($filters, 2000));
    }

    public function closeFinished(): int
    {
        return $this->campaigns->closeFinished();
    }

    /** @param array<string, mixed> $input */
    public function filtersFromInput(array $input): array
    {
        $filters = [];
        foreach (['tier_id', 'segment', 'tag_id', 'group_id', 'birthday_month', 'q'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }

        return $filters;
    }

    /** @return array<int, array<string, mixed>> */
    private function recipients(array $filters, int $limit): array
    {
        return (new CustomerRepository())->search($filters, $limit);
    }

    /**
     * @param array<string, mixed> $campaign
     * @param array<string, mixed> $customer
     */
    private function render(array $campaign, array $customer): string
    {
        $code = trim((string) ($campaign['discount_code'] ?? ''));
        $vars = [
            'discount_code' => $code,
            'code' => $code,
            'campaign_title' => (string) $campaign['title'],
            'date' => Jalali::formatDate(substr((string) $campaign['scheduled_at'], 0, 10)),
        ];

        return trim((new SmsTemplateRenderer())->render((string) $campaign['message'], $customer, $vars));
    }

    private function nextRunAt(string $scheduledAt, string $repeat): ?string
    {
        if ($repeat === 'once') {
            return null;
        }
        $stamp = strtotime($scheduledAt);
        if ($stamp === false) {
            return null;
        }
        $next = $repeat === 'weekly' ? strtotime('+7 days', $stamp) : strtotime('+1 month', $stamp);
        if ($next === false) {
            return null;
        }
        // a paused/overdue campaign must not plan dozens of cycles at once
        while ($next <= time()) {
            $next = $repeat === 'weekly' ? strtotime('+7 days', $next) : strtotime('+1 month', $next);
            if ($next === false) {
                return null;
            }
        }

        return date('Y-m-d H:i:s', $next);
    }
}
