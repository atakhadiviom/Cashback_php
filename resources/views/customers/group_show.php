<?php

use App\Core\Csrf;

$group = $group ?? [];
$members = $members ?? [];
$candidates = $candidates ?? [];
$categories = $categories ?? [];
$memberCount = $memberCount ?? 0;
$q = $q ?? '';
$canSend = $canSend ?? false;
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <div class="text-muted small">
            <a href="<?= e(url('/customers/groups')) ?>">گروه‌های مشتریان</a>
            <?= $group['category'] ? ' / ' . e((string) $group['category']) : '' ?>
        </div>
        <h1 class="h3 mb-0"><?= e((string) $group['name']) ?></h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <span class="badge text-bg-secondary align-self-center ltr"><?= e(number_format((int) $memberCount)) ?> عضو</span>
        <?php if ($canSend): ?>
            <a class="btn btn-outline-primary" href="<?= e(url('/admin/club-campaigns')) ?>">کمپین زمان‌بندی‌شده</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header bg-white fw-bold">مشخصات گروه</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/customers/groups/update')) ?>" class="row g-2">
                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                    <input type="hidden" name="id" value="<?= e($group['id']) ?>">
                    <div class="col-12">
                        <label class="form-label small mb-0">نام گروه</label>
                        <input class="form-control form-control-sm" name="name" value="<?= e((string) $group['name']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-0">نوع خدمت</label>
                        <input class="form-control form-control-sm" name="category" list="group-categories" value="<?= e((string) ($group['category'] ?? '')) ?>">
                        <datalist id="group-categories">
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-0">توضیح</label>
                        <input class="form-control form-control-sm" name="description" value="<?= e((string) ($group['description'] ?? '')) ?>">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-sm btn-primary">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($canSend): ?>
            <div class="card">
                <div class="card-header bg-white fw-bold">پیام به این گروه</div>
                <div class="card-body">
                    <form method="post" action="<?= e(url('/customers/groups/send')) ?>" class="row g-2" data-confirm="پیام برای اعضای این گروه ارسال شود؟">
                        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                        <input type="hidden" name="group_id" value="<?= e($group['id']) ?>">
                        <div class="col-12">
                            <label class="form-label small mb-0">متن پیامک</label>
                            <textarea class="form-control form-control-sm" name="message" rows="3" placeholder="{full_name} عزیز، این ماه مهمان ما باشید…"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-0">کد تخفیف (اختیاری)</label>
                            <input class="form-control form-control-sm ltr" name="discount_code" placeholder="CAFE10">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-sm btn-danger w-100">ارسال به <?= e((string) $group['name']) ?></button>
                        </div>
                    </form>
                    <div class="form-text mt-2">متغیرها: <code class="ltr">{full_name}</code>, <code class="ltr">{discount_code}</code>, <code class="ltr">{company_name}</code></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header bg-white fw-bold">افزودن عضو</div>
            <div class="card-body">
                <form method="get" action="<?= e(url('/customers/groups/show')) ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="id" value="<?= e($group['id']) ?>">
                    <div class="col-md-8">
                        <label class="form-label small mb-0">جستجوی نام / موبایل / شماره قرارداد</label>
                        <input class="form-control form-control-sm" name="q" value="<?= e((string) $q) ?>" placeholder="مثلاً 09121234567">
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-sm btn-primary w-100">جستجو</button>
                    </div>
                </form>
                <div class="mt-2">
                    <a class="btn btn-sm btn-outline-success" href="<?= e(url('/customers/create?group_id=' . (int) $group['id'])) ?>">
                        <i class="bi bi-person-plus"></i> ثبت مشتری جدید در این گروه
                    </a>
                </div>

                <?php if ($q !== ''): ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm mb-0">
                            <tbody>
                            <?php foreach ($candidates as $candidate): ?>
                                <tr>
                                    <td>
                                        <?= e(trim($candidate['first_name'] . ' ' . ($candidate['last_name'] ?? ''))) ?>
                                        <span class="text-muted small ltr d-block"><?= e((string) $candidate['phone_number']) ?></span>
                                    </td>
                                    <td class="text-nowrap">
                                        <form method="post" action="<?= e(url('/customers/groups/add-member')) ?>" class="d-inline">
                                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                            <input type="hidden" name="group_id" value="<?= e($group['id']) ?>">
                                            <input type="hidden" name="customer_id" value="<?= e($candidate['id']) ?>">
                                            <input type="hidden" name="q" value="<?= e((string) $q) ?>">
                                            <button class="btn btn-sm btn-outline-primary">افزودن</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$candidates): ?>
                                <tr><td class="text-muted">مشتری‌ای با این عبارت پیدا نشد.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($candidates): ?>
                        <form method="post" action="<?= e(url('/customers/groups/add-bulk')) ?>" class="mt-3">
                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                            <input type="hidden" name="group_id" value="<?= e($group['id']) ?>">
                            <input type="hidden" name="q" value="<?= e((string) $q) ?>">
                            <button class="btn btn-sm btn-outline-success">افزودن همهٔ نتیجهٔ این جستجو</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-bold">اعضای گروه</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>مشتری</th><th>موبایل</th><th>کیف پول</th><th>تاریخ عضویت</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('/customers/show?id=' . (int) $member['id'])) ?>">
                                    <?= e(trim($member['first_name'] . ' ' . ($member['last_name'] ?? ''))) ?>
                                </a>
                            </td>
                            <td class="small ltr"><?= e((string) $member['phone_number']) ?></td>
                            <td class="small ltr"><?= e(money((float) ($member['wallet_balance'] ?? 0))) ?></td>
                            <td class="small ltr"><?= e(\App\Core\Jalali::formatDateTime($member['added_at'])) ?></td>
                            <td class="text-nowrap">
                                <form method="post" action="<?= e(url('/customers/groups/remove-member')) ?>" class="d-inline" data-confirm="از گروه حذف شود؟">
                                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                    <input type="hidden" name="group_id" value="<?= e($group['id']) ?>">
                                    <input type="hidden" name="customer_id" value="<?= e($member['id']) ?>">
                                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$members): ?>
                        <tr><td colspan="5" class="text-muted">عضوی ندارد؛ از بالای همین صفحه اضافه کن.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
