<?php

use App\Core\Csrf;
use App\Core\Jalali;

$campaigns = $campaigns ?? [];
$repeats = $repeats ?? [];
$statuses = $statuses ?? [];
$segments = $segments ?? [];
$tiers = $tiers ?? [];
$tags = $tags ?? [];
$groups = $groups ?? [];
$placeholders = $placeholders ?? [];

$statusColors = [
    'scheduled' => 'info',
    'planned' => 'warning',
    'sent' => 'success',
    'canceled' => 'secondary',
];
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <div class="text-muted small">باشگاه مشتریان</div>
        <h1 class="h3 mb-0">کمپین زمان‌بندی‌شده (یادآوری و کد تخفیف)</h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="<?= e(url('/admin/club-reminders')) ?>">یادآوری‌های خودکار</a>
        <a class="btn btn-outline-secondary" href="<?= e(url('/admin/festivals')) ?>">جشنواره‌ها</a>
        <form method="post" action="<?= e(url('/admin/club-campaigns/run')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <button class="btn btn-primary"><i class="bi bi-send"></i> اجرای زمان‌بندی و ارسال صف</button>
        </form>
    </div>
</div>

<div class="alert alert-info small">
    یک پیام زمان‌دار بساز: تاریخ و ساعت را بده، گروه مخاطب را انتخاب کن (همه اعضا، سطح، بخش، برچسب، ماه تولد یا جستجوی نام/موبایل) و متن را بنویس.
    می‌توانی کد تخفیف هم بدهی؛ در متن با <code class="ltr">{discount_code}</code> درج می‌شود.
    تکرار «هر ماه» برای ارسال ماهانه مناسب است. متغیرهای مجاز:
    <?php foreach ($placeholders as $placeholder): ?><code class="ltr"><?= e($placeholder) ?></code> <?php endforeach; ?>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-bold">کمپین جدید</div>
    <div class="card-body">
        <form method="post" action="<?= e(url('/admin/club-campaigns/store')) ?>" class="row g-2">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <div class="col-md-6">
                <label class="form-label small mb-0">عنوان</label>
                <input class="form-control form-control-sm" name="title" placeholder="مثلاً یادآوری نوبت آرایشگاه">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">تاریخ و ساعت ارسال</label>
                <input class="form-control form-control-sm ltr" name="scheduled_at" data-jdp autocomplete="off" placeholder="1404/01/12 10:00">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">تکرار</label>
                <select class="form-select form-select-sm" name="repeat_rule">
                    <?php foreach ($repeats as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small mb-0">کد تخفیف (اختیاری)</label>
                <input class="form-control form-control-sm ltr" name="discount_code" placeholder="SALON15">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">سطح مشتری</label>
                <select class="form-select form-select-sm" name="tier_id">
                    <option value="">همه سطح‌ها</option>
                    <?php foreach ($tiers as $tier): ?>
                        <option value="<?= e($tier['id']) ?>"><?= e((string) $tier['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">بخش مشتریان</label>
                <select class="form-select form-select-sm" name="segment">
                    <option value="">همه بخش‌ها</option>
                    <?php foreach ($segments as $segment): ?>
                        <option value="<?= e((string) $segment['code']) ?>"><?= e((string) $segment['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">برچسب</label>
                <select class="form-select form-select-sm" name="tag_id">
                    <option value="">همه برچسب‌ها</option>
                    <?php foreach ($tags as $tag): ?>
                        <option value="<?= e($tag['id']) ?>"><?= e((string) $tag['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">گروه مشتریان</label>
                <select class="form-select form-select-sm" name="group_id">
                    <option value="">همه گروه‌ها</option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?= e($group['id']) ?>"><?= e((string) $group['name']) ?><?= $group['category'] ? ' — ' . e((string) $group['category']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">ماه تولد (۱ تا ۱۲)</label>
                <input class="form-control form-control-sm ltr" name="birthday_month" inputmode="numeric" placeholder="اختیاری">
            </div>
            <div class="col-md-9">
                <label class="form-label small mb-0">جستجوی نام/موبایل (اختیاری)</label>
                <input class="form-control form-control-sm" name="q" placeholder="مثلاً 0912… یا نام مشتری">
            </div>

            <div class="col-12">
                <label class="form-label small mb-0">متن پیامک</label>
                <textarea class="form-control form-control-sm" name="message" rows="3" placeholder="{full_name} عزیز، کد تخفیف {discount_code} برای شما فعال شد."></textarea>
            </div>

            <div class="col-12 d-flex gap-2 flex-wrap">
                <button class="btn btn-sm btn-outline-primary" name="mode" value="preview">پیش‌نمایش تعداد گیرنده</button>
                <button class="btn btn-sm btn-primary" name="mode" value="save">ذخیره و زمان‌بندی</button>
                <button class="btn btn-sm btn-danger" name="mode" value="send_now" data-confirm="همین حالا برای همه گیرنده‌ها ارسال شود؟">ذخیره و ارسال فوری</button>
            </div>
        </form>

        <div class="row g-2 mt-3">
            <div class="col-md-6">
                <div class="border rounded p-2 small h-100">
                    <div class="fw-bold mb-1">مثال ۱ — یادآوری نوبت آرایشگاه</div>
                    عنوان: یادآوری آرایشگاه · تاریخ: ۱۴۰۴/۰۱/۱۲ ساعت ۱۰:۰۰ · تکرار: یک‌بار · برچسب: آرایشگاه<br>
                    متن: «{full_name} عزیز، نوبت شما فردا ساعت ۱۷:۰۰ است. لطفاً ۱۰ دقیقه قبل حضور داشته باشید. {company_name}»
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-2 small h-100">
                    <div class="fw-bold mb-1">مثال ۲ — کد تخفیف ماهانه</div>
                    عنوان: تخفیف ماهانه باشگاه · تاریخ: ۱۴۰۴/۰۱/۰۵ ساعت ۰۹:۰۰ · تکرار: هر ماه · بخش: مشتریان وفادار<br>
                    کد: MONTH15<br>
                    متن: «{full_name} عزیز، کد تخفیف ۱۵٪ این ماه شما: {discount_code} — تا پایان ماه اعتبار دارد.»
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-bold">کمپین‌ها</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>عنوان</th>
                    <th>زمان ارسال</th>
                    <th>تکرار</th>
                    <th>وضعیت</th>
                    <th>گیرنده</th>
                    <th>ارسال‌شده / در صف</th>
                    <th>کد</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($campaigns as $campaign): ?>
                <tr>
                    <td>
                        <div><?= e((string) $campaign['title']) ?></div>
                        <div class="text-muted small"><?= e(mb_substr((string) $campaign['message'], 0, 70)) ?></div>
                    </td>
                    <td class="small ltr"><?= e(Jalali::formatDateTime($campaign['scheduled_at'])) ?></td>
                    <td class="small"><?= e($repeats[(string) $campaign['repeat_rule']] ?? (string) $campaign['repeat_rule']) ?></td>
                    <td>
                        <span class="badge text-bg-<?= e($statusColors[(string) $campaign['status']] ?? 'secondary') ?>">
                            <?= e($statuses[(string) $campaign['status']] ?? (string) $campaign['status']) ?>
                        </span>
                    </td>
                    <td class="small ltr"><?= e(number_format((int) $campaign['recipients_count'])) ?></td>
                    <td class="small ltr"><?= e(number_format((int) ($campaign['sent_count'] ?? 0))) ?> / <?= e(number_format((int) ($campaign['pending_count'] ?? 0))) ?></td>
                    <td class="small ltr"><?= e((string) ($campaign['discount_code'] ?? '—')) ?></td>
                    <td class="text-nowrap">
                        <?php if (!in_array((string) $campaign['status'], ['canceled'], true)): ?>
                            <form method="post" action="<?= e(url('/admin/club-campaigns/send-now')) ?>" class="d-inline" data-confirm="همین حالا ارسال شود؟">
                                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= e($campaign['id']) ?>">
                                <button class="btn btn-sm btn-outline-primary">ارسال فوری</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/club-campaigns/cancel')) ?>" class="d-inline" data-confirm="کمپین لغو شود؟">
                                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= e($campaign['id']) ?>">
                                <button class="btn btn-sm btn-outline-warning">لغو</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('/admin/club-campaigns/delete')) ?>" class="d-inline" data-confirm="کمپین حذف شود؟ (پیام‌های در صف آن باقی می‌مانند)">
                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                            <input type="hidden" name="id" value="<?= e($campaign['id']) ?>">
                            <button class="btn btn-sm btn-outline-danger">حذف</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$campaigns): ?>
                <tr><td colspan="8" class="text-muted">کمپینی ثبت نشده است.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
