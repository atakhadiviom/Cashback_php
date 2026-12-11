<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\CustomerGroupRepository;
use App\Repositories\CustomerRepository;
use App\Services\ActivityLogger;
use App\Services\ClubCampaignService;
use App\Services\ClubReminderService;

/**
 * Customer groups by service type (cafe, hair salon, massage, ...). Each group
 * has its own member list and can receive a message of its own; the sending
 * itself goes through the scheduled-campaign pipeline so caps and history stay
 * in one place.
 */
final class CustomerGroupController
{
    public function index(): void
    {
        View::render('customers/groups', [
            'groups' => (new CustomerGroupRepository())->all(),
            'categories' => CustomerGroupRepository::CATEGORIES,
        ]);
    }

    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $repository = new CustomerGroupRepository();
        $group = $repository->find($id);
        if ($group === null) {
            Flash::set('danger', 'گروه یافت نشد.');
            \redirect('/customers/groups');
            return;
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        $candidates = $q === '' ? [] : (new CustomerRepository())->search(['q' => $q], 30);

        View::render('customers/group_show', [
            'group' => $group,
            'groups' => $repository->all(),
            'members' => $repository->members($id),
            'memberCount' => $repository->memberCount($id),
            'categories' => CustomerGroupRepository::CATEGORIES,
            'q' => $q,
            'candidates' => $candidates,
            'canSend' => Auth::can('manage_loyalty'),
        ]);
    }

    public function store(): void
    {
        Csrf::requireValid();
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $category = mb_substr(trim((string) ($_POST['category'] ?? '')), 0, 60);
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 255);
        $repository = new CustomerGroupRepository();

        if ($name === '') {
            Flash::set('danger', 'نام گروه الزامی است.');
            \redirect('/customers/groups');
            return;
        }
        if ($repository->exists($name)) {
            Flash::set('danger', 'گروهی با این نام وجود دارد.');
            \redirect('/customers/groups');
            return;
        }

        $id = $repository->create($name, $category === '' ? null : $category, $description === '' ? null : $description);
        if ($id === null) {
            Flash::set('danger', 'ساخت گروه انجام نشد (مهاجرت ۰۳۳ اجرا شده است؟).');
            \redirect('/customers/groups');
            return;
        }

        (new ActivityLogger())->log('settings_update', 'گروه مشتریان ساخته شد: ' . $name);
        Flash::set('success', 'گروه ساخته شد؛ حالا اعضا را اضافه کن.');
        \redirect('/customers/groups/show?id=' . $id);
    }

    public function update(): void
    {
        Csrf::requireValid();
        $id = (int) ($_POST['id'] ?? 0);
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
        $category = mb_substr(trim((string) ($_POST['category'] ?? '')), 0, 60);
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 255);
        $repository = new CustomerGroupRepository();

        if ($id <= 0 || $repository->find($id) === null || $name === '') {
            Flash::set('danger', 'داده‌های گروه معتبر نیست.');
            \redirect('/customers/groups');
            return;
        }
        if ($repository->exists($name, $id)) {
            Flash::set('danger', 'گروهی با این نام وجود دارد.');
            \redirect('/customers/groups/show?id=' . $id);
            return;
        }

        $repository->update($id, $name, $category === '' ? null : $category, $description === '' ? null : $description);
        Flash::set('success', 'گروه ذخیره شد.');
        \redirect('/customers/groups/show?id=' . $id);
    }

    public function delete(): void
    {
        Csrf::requireValid();
        $id = (int) ($_POST['id'] ?? 0);
        (new CustomerGroupRepository())->delete($id);
        Flash::set('success', 'گروه و عضویت‌هایش حذف شد.');
        \redirect('/customers/groups');
    }

    public function addMember(): void
    {
        Csrf::requireValid();
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $added = (new CustomerGroupRepository())->addMember($groupId, $customerId);
        Flash::set($added ? 'success' : 'info', $added ? 'مشتری به گروه اضافه شد.' : 'این مشتری از قبل عضو گروه بود.');
        $this->backTo($groupId, (string) ($_POST['q'] ?? ''));
    }

    public function addBulk(): void
    {
        Csrf::requireValid();
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $q = trim((string) ($_POST['q'] ?? ''));
        if ($groupId <= 0 || $q === '') {
            Flash::set('danger', 'برای افزودن گروهی، عبارت جستجو را وارد کن.');
            $this->backTo($groupId, $q);
            return;
        }

        $customers = (new CustomerRepository())->search(['q' => $q], 500);
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $customers);
        $added = (new CustomerGroupRepository())->addMembers($groupId, $ids);
        Flash::set('success', $added . ' مشتری از نتیجهٔ جستجو به گروه اضافه شد.');
        $this->backTo($groupId, $q);
    }

    public function removeMember(): void
    {
        Csrf::requireValid();
        $groupId = (int) ($_POST['group_id'] ?? 0);
        (new CustomerGroupRepository())->removeMember($groupId, (int) ($_POST['customer_id'] ?? 0));
        Flash::set('success', 'مشتری از گروه حذف شد.');
        $this->backTo($groupId, '');
    }

    public function send(): void
    {
        Csrf::requireValid();
        if (!Auth::can('manage_loyalty')) {
            Flash::set('danger', 'دسترسی ارسال پیام گروهی را نداری.');
            \redirect('/customers/groups');
            return;
        }

        $id = (int) ($_POST['group_id'] ?? 0);
        $group = (new CustomerGroupRepository())->find($id);
        $message = trim((string) ($_POST['message'] ?? ''));
        if ($group === null || $message === '') {
            Flash::set('danger', 'گروه یا متن پیام معتبر نیست.');
            \redirect('/customers/groups');
            return;
        }

        $service = new ClubCampaignService();
        $result = $service->store([
            'title' => 'پیام گروه ' . (string) $group['name'],
            'message' => $message,
            'discount_code' => (string) ($_POST['discount_code'] ?? ''),
            'repeat_rule' => 'once',
            'group_id' => (string) $id,
        ], true);

        if (!$result['ok']) {
            Flash::set('danger', implode(' ', array_values($result['errors'])));
            \redirect('/customers/groups/show?id=' . $id);
            return;
        }

        $planned = $service->planDue();
        $sent = (new ClubReminderService())->dispatch(100);
        (new ActivityLogger())->log('sms_sent', 'پیام گروه ' . $group['name'] . ': ' . (int) $sent['sent'] . ' ارسال');
        Flash::set('success', 'پیام گروه: ' . (int) $planned['planned'] . ' در صف، ' . (int) $sent['sent'] . ' ارسال شد.');
        \redirect('/customers/groups/show?id=' . $id);
    }

    private function backTo(int $groupId, string $q): void
    {
        $url = '/customers/groups/show?id=' . $groupId;
        if ($q !== '') {
            $url .= '&q=' . rawurlencode($q);
        }
        \redirect($url);
    }
}
