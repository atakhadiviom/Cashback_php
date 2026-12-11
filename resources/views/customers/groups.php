<?php

use App\Core\Csrf;

$groups = $groups ?? [];
$categories = $categories ?? [];
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <div class="text-muted small">مشتریان</div>
        <h1 class="h3 mb-0">گروه‌های مشتریان (بر اساس نوع خدمت)</h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="<?= e(url('/customers')) ?>">فهرست مشتریان</a>
        <a class="btn btn-outline-secondary" href="<?= e(url('/customers/tags')) ?>">برچسب‌ها</a>
    </div>
</div>

<div class="alert alert-info small">
    مشتریان را بر اساس نوع خدمت دسته‌بندی کن: «کافه»، «سالن آرایشگاه»، «ماساژ» و هر گروه دیگری که لازم داری.
    هر گروه اعضای خودش را دارد و می‌توانی پیام مخصوص همان گروه را بفرستی؛ همه در همین پنل و با همان سیستم کمپین.
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-bold">گروه جدید</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/customers/groups')) ?>" class="row g-2">
                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                    <div class="col-12">
                        <label class="form-label small mb-0">نام گروه</label>
                        <input class="form-control form-control-sm" name="name" placeholder="مثلاً مشتریان کافه">
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-0">نوع خدمت</label>
                        <input class="form-control form-control-sm" name="category" list="group-categories" placeholder="کافه / آرایشگاه / ماساژ …">
                        <datalist id="group-categories">
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-12">
                        <label class="form-label small mb-0">توضیح (اختیاری)</label>
                        <input class="form-control form-control-sm" name="description" placeholder="مثلاً مشتریان شعبه مرکزی">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-sm btn-primary w-100">ساخت گروه</button>
                    </div>
                </form>
                <div class="form-text mt-2">پس از ساخت، در همان صفحه اعضا را با جستجوی نام/موبایل اضافه کن.</div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-bold">گروه‌ها</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr><th>نام</th><th>نوع خدمت</th><th>اعضا</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($groups as $group): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('/customers/groups/show?id=' . (int) $group['id'])) ?>"><?= e((string) $group['name']) ?></a>
                                <?php if (!empty($group['description'])): ?>
                                    <div class="text-muted small"><?= e((string) $group['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e((string) ($group['category'] ?? '—')) ?></td>
                            <td><span class="badge text-bg-secondary ltr"><?= e(number_format((int) ($group['members_count'] ?? 0))) ?></span></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/customers/groups/show?id=' . (int) $group['id'])) ?>">اعضا و پیام</a>
                                <form method="post" action="<?= e(url('/customers/groups/delete')) ?>" class="d-inline" data-confirm="گروه و عضویت‌هایش حذف شود؟">
                                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                                    <input type="hidden" name="id" value="<?= e($group['id']) ?>">
                                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$groups): ?>
                        <tr><td colspan="4" class="text-muted">گروهی ساخته نشده است.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
