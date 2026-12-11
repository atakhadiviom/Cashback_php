<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Jalali;
use App\Core\View;
use App\Repositories\CustomerRepository;
use App\Repositories\DueDateRepository;
use App\Repositories\FollowupRepository;
use App\Repositories\PurchaseRepository;
use App\Repositories\ServiceRecordRepository;
use App\Repositories\TierRepository;
use App\Repositories\WalletRepository;
use App\Services\ActivityLogger;
use App\Services\CustomerService;
use App\Services\DataAccessControl;

final class CustomerController
{
    public function index(): void
    {
        $filters = $_GET;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $repository = new CustomerRepository();
        $customers = $repository->search($filters, $perPage, ($page - 1) * $perPage);
        $total = $repository->countSearch($filters);
        $ids = array_map(static fn (array $row): int => (int) $row['id'], $customers);
        View::render('customers/index', compact('customers', 'filters') + [
            'segmentMap' => (new \App\Repositories\SegmentRepository())->mapForCustomers($ids),
            'tagMap' => (new \App\Repositories\CustomerTagRepository())->mapForCustomers($ids),
            'segments' => (new \App\Repositories\SegmentRepository())->catalog(),
            'tiers' => (new TierRepository())->all(),
            'allTags' => (new \App\Repositories\CustomerTagRepository())->all(),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'lastPage' => max(1, (int) ceil($total / $perPage)),
        ]);
    }

    public function create(): void
    {
        $preselectedGroup = (int) ($_GET['group_id'] ?? 0);

        View::render('customers/create', [
            'customer' => [],
            'errors' => [],
            'allTags' => (new \App\Repositories\CustomerTagRepository())->all(),
            'customerTags' => [],
            'allGroups' => (new \App\Repositories\CustomerGroupRepository())->all(),
            'customerGroups' => $preselectedGroup > 0 ? [$preselectedGroup] : [],
        ]);
    }

    public function searchJson(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $customers = $q === '' ? [] : (new CustomerRepository())->search(['q' => $q], 20);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(array_map(static function (array $customer): array {
            $parts = [trim($customer['first_name'] . ' ' . $customer['last_name'])];
            if (!empty($customer['company'])) {
                $parts[] = $customer['company'];
            }
            if (!empty($customer['contract_number'])) {
                $parts[] = 'قرارداد ' . $customer['contract_number'];
            }
            if (!empty($customer['national_code'])) {
                $parts[] = $customer['national_code'];
            }
            $parts[] = $customer['phone_number'];
            return [
                'id' => (string) $customer['id'],
                'label' => implode(' - ', $parts),
            ];
        }, $customers), JSON_UNESCAPED_UNICODE);
    }

    public function store(): void
    {
        Csrf::requireValid();
        $result = (new CustomerService())->create($_POST);
        if (!$result['ok']) {
            View::render('customers/create', [
                'customer' => $_POST,
                'errors' => $result['errors'],
                'allTags' => (new \App\Repositories\CustomerTagRepository())->all(),
                'customerTags' => array_map('intval', (array) ($_POST['tag_ids'] ?? [])),
                'allGroups' => (new \App\Repositories\CustomerGroupRepository())->all(),
                'customerGroups' => array_map('intval', (array) ($_POST['group_ids'] ?? [])),
            ]);
            return;
        }
        $this->syncTags((int) $result['id']);
        $this->syncGroups((int) $result['id']);
        Flash::set('success', 'مشتری با موفقیت ثبت شد.');
        \redirect('/customers/show?id=' . $result['id']);
    }

    public function edit(): void
    {
        $customer = (new CustomerRepository())->find((int) ($_GET['id'] ?? 0));
        if (!$customer) {
            Flash::set('danger', 'مشتری یافت نشد.');
            \redirect('/customers');
        }
        View::render('customers/edit', [
            'customer' => $customer,
            'errors' => [],
            'allTags' => (new \App\Repositories\CustomerTagRepository())->all(),
            'customerTags' => array_map(static fn (array $tag): int => (int) $tag['id'], (new \App\Repositories\CustomerTagRepository())->forCustomer((int) $customer['id'])),
            'allGroups' => (new \App\Repositories\CustomerGroupRepository())->all(),
            'customerGroups' => (new \App\Repositories\CustomerGroupRepository())->groupIdsForCustomer((int) $customer['id']),
        ]);
    }

    public function update(): void
    {
        Csrf::requireValid();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = (new CustomerRepository())->find($id);
        if (!$existing || !DataAccessControl::canModifyOwner((int) $existing['created_by'])) {
            Flash::set('danger', 'شما مجوز ویرایش این رکورد را ندارید.');
            \redirect('/customers');
        }
        $result = (new CustomerService())->update($id, $_POST);
        if (!$result['ok']) {
            $tagRepository = new \App\Repositories\CustomerTagRepository();
            View::render('customers/edit', [
                'customer' => array_merge($_POST, ['id' => $id]),
                'errors' => $result['errors'],
                'allTags' => $tagRepository->all(),
                'customerTags' => array_map('intval', (array) ($_POST['tag_ids'] ?? [])),
                'allGroups' => (new \App\Repositories\CustomerGroupRepository())->all(),
                'customerGroups' => array_map('intval', (array) ($_POST['group_ids'] ?? [])),
            ]);
            return;
        }
        $this->syncTags($id);
        $this->syncGroups($id);
        Flash::set('success', 'اطلاعات مشتری ویرایش شد.');
        \redirect('/customers/show?id=' . $id);
    }

    /** Replace the customer's tags when the form actually submitted the picker. */
    private function syncTags(int $customerId): void
    {
        if ($customerId <= 0 || (string) ($_POST['tags_submitted'] ?? '') !== '1') {
            return;
        }
        $tagIds = array_map('intval', (array) ($_POST['tag_ids'] ?? []));
        (new \App\Repositories\CustomerTagRepository())->sync($customerId, $tagIds);
    }

    /** Replace the customer's service groups when the form submitted the picker. */
    private function syncGroups(int $customerId): void
    {
        if ($customerId <= 0 || (string) ($_POST['groups_submitted'] ?? '') !== '1') {
            return;
        }
        $groupIds = array_map('intval', (array) ($_POST['group_ids'] ?? []));
        (new \App\Repositories\CustomerGroupRepository())->sync($customerId, $groupIds);
    }

    public function show(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $customers = new CustomerRepository();
        $purchases = new PurchaseRepository();
        $customer = $customers->find($id);
        if (!$customer) {
            Flash::set('danger', 'مشتری یافت نشد.');
            \redirect('/customers');
        }
        $tier = $customer['tier_id'] ? (new TierRepository())->find((int) $customer['tier_id']) : null;
        $customer['tier_name'] = $tier['name'] ?? null;
        $tierSpend = (new \App\Services\CustomerTierService())->basisSpend($id);

        View::render('customers/show', [
            'customer' => $customer,
            'purchases' => $purchases->forCustomer($id),
            'followups' => (new FollowupRepository())->forCustomer($id),
            'services' => (new ServiceRecordRepository())->forCustomer($id),
            'dueDates' => (new DueDateRepository())->forCustomer($id),
            'walletTransactions' => (new WalletRepository())->forCustomer($id),
            'lifetimeEarned' => $purchases->lifetimeCashbackEarned($id),
            'nextExpiry' => (new \App\Services\CashbackExpiryService())->nextExpiry($id),
            'canVoid' => Auth::can('void_purchase'),
            'segment' => (new \App\Repositories\SegmentRepository())->forCustomer($id),
            'tags' => (new \App\Repositories\CustomerTagRepository())->forCustomer($id),
            'groups' => (new \App\Repositories\CustomerGroupRepository())->forCustomer($id),
            'tierSpend' => $tierSpend,
            'nextTier' => (new TierRepository())->nextTier($tierSpend),
            'tierHistory' => (new \App\Repositories\TierHistoryRepository())->forCustomer($id, 10),
            'upcomingReminders' => (new \App\Services\ClubReminderService())->upcomingForCustomer($id, 6),
        ]);
    }

    public function export(): void
    {
        $customers = (new CustomerRepository())->search($_GET, 10000);
        (new ActivityLogger())->log('report_export', 'خروجی CSV مشتریان دریافت شد.');
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="customers.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['نام', 'نام خانوادگی', 'کد ملی', 'شماره قرارداد', 'موبایل', 'تولد', 'شروع قرارداد', 'پایان قرارداد', 'موجودی کیف پول', 'تاریخ ایجاد']);
        foreach ($customers as $customer) {
            fputcsv($out, [
                $customer['first_name'],
                $customer['last_name'],
                $customer['national_code'],
                $customer['contract_number'] ?? '',
                $customer['phone_number'],
                Jalali::formatDate($customer['birthday']),
                Jalali::formatDate($customer['contract_starts_at'] ?? null),
                Jalali::formatDate($customer['contract_ends_at'] ?? null),
                $customer['wallet_balance'],
                $customer['created_at'],
            ]);
        }
        exit;
    }

    public function delete(): void
    {
        Csrf::requireValid();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = (new CustomerRepository())->find($id);
        if (!$existing || !DataAccessControl::canModifyOwner((int) $existing['created_by'])) {
            Flash::set('danger', 'شما مجوز حذف این رکورد را ندارید.');
            \redirect('/customers');
        }
        (new CustomerRepository())->softDelete($id);
        (new ActivityLogger())->log('customer_delete', 'مشتری حذف نرم شد.', $id);
        Flash::set('success', 'مشتری حذف شد.');
        \redirect('/customers');
    }

    public function anonymize(): void
    {
        Csrf::requireValid();
        $id = (int) ($_POST['id'] ?? 0);
        $existing = (new CustomerRepository())->find($id);
        if (!$existing || !DataAccessControl::canModifyOwner((int) $existing['created_by'])) {
            Flash::set('danger', 'شما مجوز حذف این رکورد را ندارید.');
            \redirect('/customers');
        }
        (new CustomerRepository())->anonymize($id);
        (new ActivityLogger())->log('customer_anonymize', 'مشتری ناشناس‌سازی شد.', $id);
        Flash::set('success', 'اطلاعات شخصی مشتری حذف شد.');
        \redirect('/customers');
    }
}
