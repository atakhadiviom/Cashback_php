<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Jalali;
use App\Services\DueDateService;
use App\Services\FollowupService;

$txLabels = ['cashback' => 'کش‌بک', 'reduction' => 'کسر', 'reversal' => 'برگشت', 'expiry' => 'انقضا'];
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h1 class="h3 mb-0"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></h1>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="<?= e(url('/customers/edit?id=' . $customer['id'])) ?>">ویرایش</a>
        <?php if (Auth::can('purchase')): ?><a class="btn btn-primary" href="<?= e(url('/purchases/create?customer_id=' . $customer['id'])) ?>">ثبت خرید</a><?php endif; ?>
        <a class="btn btn-success" href="<?= e(url('/followups/create?customer_id=' . $customer['id'])) ?>">ثبت پیگیری</a>
        <a class="btn btn-outline-primary" href="<?= e(url('/services/create?customer_id=' . $customer['id'])) ?>">ثبت سرویس</a>
        <a class="btn btn-outline-primary" href="<?= e(url('/contract-renewals/create?customer_id=' . $customer['id'])) ?>">تمدید قرارداد</a>
        <?php if (Auth::can('reduce_wallet')): ?><a class="btn btn-outline-danger" href="<?= e(url('/wallet/reduce?customer_id=' . $customer['id'])) ?>">کسر کیف پول</a><?php endif; ?>
    </div>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">کد ملی</div><div class="fw-bold ltr"><?= e($customer['national_code']) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">موبایل</div><div class="fw-bold ltr"><?= e($customer['phone_number']) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">شرکت</div><div class="fw-bold"><?= e($customer['company'] ?? '-') ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">ایمیل</div><div class="fw-bold ltr"><?= e($customer['email'] ?? '-') ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">موجودی کیف پول</div><div class="fw-bold"><?= e(money($customer['wallet_balance'])) ?> ریال</div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">کل کش‌بک دریافتی</div><div class="fw-bold"><?= e(money($lifetimeEarned)) ?> ریال</div></div></div></div>
    <?php if (!empty($nextExpiry['expires_at'])): ?>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">نزدیک‌ترین انقضای کش‌بک</div><div class="fw-bold"><?= e(money($nextExpiry['expiring_amount'])) ?> ریال</div><div class="small text-muted"><?= e(Jalali::formatDate($nextExpiry['expires_at'])) ?></div></div></div></div>
    <?php endif; ?>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">تولد</div><div><?= e(Jalali::formatDate($customer['birthday'])) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">شماره قرارداد</div><div class="fw-bold ltr"><?= e($customer['contract_number'] ?? '-') ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">شروع قرارداد</div><div><?= e(Jalali::formatDate($customer['contract_starts_at'] ?? null)) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">پایان قرارداد</div><div><?= e(Jalali::formatDate($customer['contract_ends_at'] ?? null)) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">سطح مشتری</div><div class="fw-bold"><?= e($customer['tier_name'] ?? 'نامشخص') ?></div></div></div></div>
</div>

<?php
$clubSegment = $segment ?? null;
$clubTags = $tags ?? [];
$clubGroups = $groups ?? [];
$clubSpend = (float) ($tierSpend ?? 0);
$clubNextTier = $nextTier ?? null;
$clubProgress = $clubNextTier !== null && (float) $clubNextTier['min_lifetime_spend'] > 0
    ? max(0.0, min(100.0, round($clubSpend / (float) $clubNextTier['min_lifetime_spend'] * 100, 1)))
    : 100.0;
$clubHistory = $tierHistory ?? [];
$clubReminders = $upcomingReminders ?? [];
?>
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold"><i class="bi bi-stars"></i> باشگاه مشتریان</span>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <?php if ($clubSegment !== null): ?>
                <span class="badge text-bg-<?= e(\App\Services\RfmCalculator::segmentColor((string) $clubSegment['segment_code'])) ?>"><?= e(\App\Services\RfmCalculator::segmentLabel((string) $clubSegment['segment_code'])) ?></span>
            <?php else: ?>
                <span class="text-muted small">بخش‌بندی نشده</span>
            <?php endif; ?>
            <?php foreach ($clubTags as $tag): ?>
                <span class="badge text-bg-light border"><?= e((string) $tag['name']) ?></span>
            <?php endforeach; ?>
            <?php foreach ($clubGroups as $clubGroup): ?>
                <a class="badge text-bg-primary text-decoration-none" href="<?= e(url('/customers/groups/show?id=' . (int) $clubGroup['id'])) ?>">
                    <i class="bi bi-collection"></i> <?= e((string) $clubGroup['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card-body row g-3">
        <div class="col-lg-5">
            <div class="d-flex justify-content-between small">
                <span>سطح فعلی: <strong><?= e($customer['tier_name'] ?? 'نامشخص') ?></strong></span>
                <span class="text-muted"><?= $clubNextTier !== null ? 'تا ' . e((string) $clubNextTier['name']) : 'بالاترین سطح' ?></span>
            </div>
            <div class="progress my-2" style="height:10px"><div class="progress-bar bg-success" style="width:<?= e(number_format($clubProgress, 1)) ?>%"></div></div>
            <div class="small text-muted ltr">خرید مبنا: <?= e(money($clubSpend)) ?> ریال</div>
            <?php if ($clubNextTier !== null): ?>
                <div class="small text-muted ltr">باقی‌مانده تا سطح بعد: <?= e(money(max(0, (float) $clubNextTier['min_lifetime_spend'] - $clubSpend))) ?> ریال</div>
            <?php endif; ?>
        </div>
        <div class="col-lg-7">
            <div class="text-muted small mb-1">یادآوری‌های باشگاه</div>
            <?php if ($clubReminders === []): ?>
                <div class="text-muted small">یادآوری‌ای زمان‌بندی نشده است.</div>
            <?php else: ?>
                <table class="table table-sm mb-0">
                    <thead><tr><th>نوع</th><th>موعد</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    <?php foreach ($clubReminders as $reminder): ?>
                        <tr>
                            <td class="small"><?= e(\App\Services\ReminderSchedule::kindLabel((string) $reminder['kind'])) ?></td>
                            <td class="small ltr"><?= e(Jalali::formatDateTime($reminder['due_at'])) ?></td>
                            <td class="small"><?= e((string) $reminder['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php if ($clubHistory !== []): ?>
            <div class="col-12">
                <div class="text-muted small mb-1">تاریخچه تغییر سطح</div>
                <table class="table table-sm mb-0">
                    <thead><tr><th>از</th><th>به</th><th>مبلغ مبنا</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php foreach ($clubHistory as $history): ?>
                        <tr>
                            <td class="small"><?= e((string) ($history['old_tier_name'] ?? '—')) ?></td>
                            <td class="small"><?= e((string) ($history['new_tier_name'] ?? '—')) ?></td>
                            <td class="small ltr"><?= e(money((float) $history['spend'])) ?></td>
                            <td class="small ltr"><?= e(Jalali::formatDateTime($history['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php if (!empty($customer['address']) || !empty($customer['description'])): ?>
<div class="card mb-4"><div class="card-body row g-3">
    <div class="col-md-6"><div class="text-muted mb-1">آدرس</div><div><?= nl2br(e($customer['address'] ?? '-')) ?></div></div>
    <div class="col-md-6"><div class="text-muted mb-1">توضیحات مشتری</div><div><?= nl2br(e($customer['description'] ?? '-')) ?></div></div>
</div></div>
<?php endif; ?>
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span>سوابق پیگیری فروش</span>
        <a class="btn btn-sm btn-success" href="<?= e(url('/followups/create?customer_id=' . $customer['id'])) ?>">ثبت پیگیری</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>تاریخ</th><th>اپراتور</th><th>وضعیت</th><th>پیش‌فاکتور</th><th>فاکتور</th><th>تماس بعدی</th><th>خلاصه مکالمه</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($followups as $followup): ?>
                <tr>
                    <td><?= e(\App\Core\Jalali::formatDateTime($followup['followup_date'])) ?></td>
                    <td><?= e($followup['operator_name']) ?></td>
                    <td><?= e(FollowupService::salesStatusLabel($followup['sales_status'])) ?></td>
                    <td><?= $followup['pre_invoice_amount'] !== null ? e(money($followup['pre_invoice_amount'])) . ' ریال' : '-' ?></td>
                    <td><?= $followup['invoice_amount'] !== null ? e(money($followup['invoice_amount'])) . ' ریال' : '-' ?></td>
                    <td><?= e(Jalali::formatDate($followup['next_contact_date'] ?? null)) ?> <?= e($followup['reminder_time'] ? substr($followup['reminder_time'], 0, 5) : '') ?></td>
                    <td><?= e(mb_substr($followup['conversation_notes'], 0, 80)) ?><?= mb_strlen($followup['conversation_notes']) > 80 ? '...' : '' ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/followups/show?id=' . $followup['id'])) ?>">مشاهده</a>
                        <?php if (Auth::isAdmin()): ?>
                        <form method="post" action="<?= e(url('/followups/delete')) ?>" class="d-inline" onsubmit="return confirm('این پیگیری فروش برای همیشه حذف شود؟');">
                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                            <input type="hidden" name="id" value="<?= e($followup['id']) ?>">
                            <input type="hidden" name="return_to" value="customer">
                            <button class="btn btn-sm btn-outline-danger">حذف</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$followups): ?><tr><td colspan="8" class="text-muted">هنوز پیگیری ثبت نشده است.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if (!empty($services)): ?>
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span>سرویس‌های اخیر</span>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/services/create?customer_id=' . $customer['id'])) ?>">ثبت سرویس</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>تاریخ</th><th>نوع</th><th>تکنسین</th><th>مبلغ</th><th>وضعیت</th><th>توضیحات</th><th>پیامک</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($services as $service): ?>
                <tr>
                    <td><?= e(Jalali::formatDate($service['service_date'])) ?></td>
                    <td><?= e(\App\Services\ServiceRecordService::serviceTypeLabel($service['service_type'])) ?></td>
                    <td><?= e($service['technician_name']) ?></td>
                    <td><?= e(money($service['paid_amount'])) ?> ریال</td>
                    <td><?= $service['payment_status'] === 'paid' ? 'پرداخت شده' : 'پرداخت نشده' ?></td>
                    <td>
                        <?php if (!empty($service['description'])): ?>
                            <span title="<?= e($service['description']) ?>"><?= e(mb_substr($service['description'], 0, 40)) ?><?= mb_strlen($service['description']) > 40 ? '...' : '' ?></span>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($service['sms_status'] ?? '-') ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/services/edit?id=' . $service['id'])) ?>">ویرایش</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span>سررسیدهای پرداخت</span>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/due-dates/create?customer_id=' . $customer['id'])) ?>">ثبت سررسید</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>نوع</th><th>مبلغ</th><th>تاریخ سررسید</th><th>شماره مرجع</th><th>وضعیت</th><th>اپراتور</th></tr></thead>
            <tbody>
            <?php foreach ($dueDates as $due): ?>
                <tr>
                    <td><?= e(DueDateService::dueTypeLabel($due['due_type'])) ?></td>
                    <td><?= e(money($due['amount'])) ?> ریال</td>
                    <td><?= e(Jalali::formatDate($due['due_date'])) ?></td>
                    <td class="ltr"><?= e($due['reference_number'] ?? '-') ?></td>
                    <td><?= e(DueDateService::statusLabel($due['status'])) ?></td>
                    <td><?= e($due['operator_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$dueDates): ?><tr><td colspan="6" class="text-muted">سررسیدی ثبت نشده است.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white">تاریخچه خرید</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>مبلغ</th><th>کش‌بک</th><th>نرخ</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($purchases as $purchase): ?>
                        <tr>
                            <td><?= e(money($purchase['amount'])) ?></td>
                            <td><?= e(money($purchase['cashback_amount'])) ?></td>
                            <td><?= e($purchase['cashback_percent_applied'] ?? '-') ?>٪</td>
                            <td><?= ($purchase['status'] ?? 'active') === 'voided' ? 'ابطال' : 'فعال' ?></td>
                            <td><?= e(\App\Core\Jalali::formatDateTime($purchase['created_at'])) ?></td>
                            <td>
                                <?php if ($canVoid && ($purchase['status'] ?? 'active') === 'active'): ?>
                                <form method="post" action="<?= e(url('/purchases/void')) ?>" class="d-inline" onsubmit="return confirm('ابطال این خرید؟');">
                                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                    <input type="hidden" name="purchase_id" value="<?= e($purchase['id']) ?>">
                                    <input type="hidden" name="customer_id" value="<?= e($customer['id']) ?>">
                                    <input type="hidden" name="reason" value="ابطال توسط مدیر">
                                    <button class="btn btn-sm btn-outline-danger">ابطال</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white">تراکنش‌های کیف پول</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>نوع</th><th>مبلغ</th><th>موجودی بعد</th><th>توضیح</th></tr></thead>
                    <tbody>
                    <?php foreach ($walletTransactions as $tx): ?>
                        <tr>
                            <td><?= e($txLabels[$tx['type']] ?? $tx['type']) ?></td>
                            <td><?= e(money($tx['amount'])) ?></td>
                            <td><?= e(money($tx['balance_after'])) ?></td>
                            <td><?= e($tx['reason']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php if (Auth::isAdmin()): ?>
<div class="mt-3 d-flex gap-2">
    <form method="post" action="<?= e(url('/customers/delete')) ?>" onsubmit="return confirm('حذف نرم مشتری؟');">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= e($customer['id']) ?>">
        <button class="btn btn-outline-secondary btn-sm">حذف نرم</button>
    </form>
    <form method="post" action="<?= e(url('/customers/anonymize')) ?>" onsubmit="return confirm('ناشناس‌سازی غیرقابل بازگشت؟');">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>"><input type="hidden" name="id" value="<?= e($customer['id']) ?>">
        <button class="btn btn-outline-danger btn-sm">ناشناس‌سازی</button>
    </form>
</div>
<?php endif; ?>
