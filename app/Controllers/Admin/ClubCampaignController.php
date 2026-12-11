<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\ClubCampaignRepository;
use App\Repositories\CustomerGroupRepository;
use App\Repositories\CustomerTagRepository;
use App\Repositories\SegmentRepository;
use App\Repositories\TierRepository;
use App\Services\ActivityLogger;
use App\Services\ClubCampaignService;
use App\Services\ClubReminderService;

final class ClubCampaignController
{
    public function index(): void
    {
        View::render('admin/club_campaigns', [
            'campaigns' => (new ClubCampaignRepository())->all(),
            'repeats' => ClubCampaignRepository::REPEATS,
            'statuses' => ClubCampaignRepository::STATUSES,
            'segments' => (new SegmentRepository())->catalog(),
            'tiers' => (new TierRepository())->all(),
            'tags' => (new CustomerTagRepository())->all(),
            'groups' => (new CustomerGroupRepository())->all(),
            'placeholders' => [
                '{full_name}', '{first_name}', '{discount_code}', '{campaign_title}',
                '{date}', '{wallet_balance}', '{tier_name}', '{company_name}',
            ],
        ]);
    }

    public function store(): void
    {
        Csrf::requireValid();
        $mode = (string) ($_POST['mode'] ?? 'save');
        $service = new ClubCampaignService();

        if ($mode === 'preview') {
            $result = $service->store($_POST, false, true);
            $count = (int) ($result['preview'] ?? 0);
            Flash::set('info', 'با این فیلتر ' . number_format($count) . ' گیرنده پیدا شد.');
            \redirect('/admin/club-campaigns');
            return;
        }

        $sendNow = $mode === 'send_now';
        $result = $service->store($_POST, $sendNow);
        if (!$result['ok']) {
            Flash::set('danger', implode(' ', array_values($result['errors'])));
            \redirect('/admin/club-campaigns');
            return;
        }

        $id = (int) ($result['id'] ?? 0);
        (new ActivityLogger())->log('settings_update', 'کمپین باشگاه ساخته شد: #' . $id . ' ' . trim((string) ($_POST['title'] ?? '')));

        if ($sendNow) {
            $planned = $service->planDue();
            $sent = (new ClubReminderService())->dispatch(100);
            Flash::set('success', 'کمپین فوری: ' . (int) $planned['planned'] . ' پیام در صف، ' . (int) $sent['sent'] . ' ارسال شد.');
        } else {
            Flash::set('success', 'کمپین زمان‌بندی شد؛ در زمان مقرر به‌صورت خودکار ارسال می‌شود.');
        }

        \redirect('/admin/club-campaigns');
    }

    public function sendNow(): void
    {
        Csrf::requireValid();
        $result = (new ClubCampaignService())->sendNow((int) ($_POST['id'] ?? 0));
        $sent = (new ClubReminderService())->dispatch(100);
        Flash::set($result['ok'] ? 'success' : 'danger', implode(' ', $result['messages']) . ' ارسال شد: ' . (int) $sent['sent']);
        \redirect('/admin/club-campaigns');
    }

    public function cancel(): void
    {
        Csrf::requireValid();
        $id = (int) ($_POST['id'] ?? 0);
        (new ClubCampaignRepository())->cancel($id);
        (new ActivityLogger())->log('settings_update', 'کمپین باشگاه لغو شد: #' . $id);
        Flash::set('success', 'کمپین لغو شد.');
        \redirect('/admin/club-campaigns');
    }

    public function delete(): void
    {
        Csrf::requireValid();
        (new ClubCampaignRepository())->delete((int) ($_POST['id'] ?? 0));
        Flash::set('success', 'کمپین حذف شد.');
        \redirect('/admin/club-campaigns');
    }

    public function run(): void
    {
        Csrf::requireValid();
        $planned = (new ClubCampaignService())->planDue();
        $sent = (new ClubReminderService())->dispatch(200);
        (new ClubCampaignService())->closeFinished();
        $message = implode(' ', $planned['messages']);
        Flash::set('success', ($message !== '' ? $message . ' ' : '') . 'ارسال شد: ' . (int) $sent['sent']);
        \redirect('/admin/club-campaigns');
    }
}
