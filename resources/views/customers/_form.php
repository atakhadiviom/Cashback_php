<?php use App\Core\Csrf; use App\Core\Jalali; ?>
<input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
<?php if (!empty($customer['id'])): ?><input type="hidden" name="id" value="<?= e($customer['id']) ?>"><?php endif; ?>
<?php
$birthdayRaw = (string) ($customer['birthday'] ?? '');
if ($birthdayRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', \normalize_digits($birthdayRaw))) {
    $birthdayDisplay = Jalali::toInputValue($birthdayRaw);
} else {
    $birthdayDisplay = $birthdayRaw;
}
$contractStartsDisplay = '';
$contractStartsRaw = (string) ($customer['contract_starts_at'] ?? '');
if ($contractStartsRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', \normalize_digits($contractStartsRaw))) {
    $contractStartsDisplay = Jalali::toInputValue($contractStartsRaw);
} else {
    $contractStartsDisplay = $contractStartsRaw;
}
$contractEndsDisplay = '';
$contractEndsRaw = (string) ($customer['contract_ends_at'] ?? '');
if ($contractEndsRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', \normalize_digits($contractEndsRaw))) {
    $contractEndsDisplay = Jalali::toInputValue($contractEndsRaw);
} else {
    $contractEndsDisplay = $contractEndsRaw;
}
?>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">نام</label>
        <input class="form-control" name="first_name" value="<?= e($customer['first_name'] ?? '') ?>" required>
        <?php if (!empty($errors['first_name'])): ?><div class="form-text-error"><?= e($errors['first_name']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
        <label class="form-label">نام خانوادگی (اختیاری)</label>
        <input class="form-control" name="last_name" value="<?= e($customer['last_name'] ?? '') ?>">
        <?php if (!empty($errors['last_name'])): ?><div class="form-text-error"><?= e($errors['last_name']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">شرکت (اختیاری)</label>
        <input class="form-control" name="company" maxlength="150" value="<?= e($customer['company'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">کد ملی / شناسه ملی شرکت (اختیاری)</label>
        <input class="form-control ltr" name="national_code" maxlength="11" value="<?= e($customer['national_code'] ?? '') ?>">
        <div class="form-text">در صورت ورود، کد ملی ۱۰ رقم و شناسه ملی شرکت ۱۱ رقم است.</div>
        <?php if (!empty($errors['national_code'])): ?><div class="form-text-error"><?= e($errors['national_code']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">موبایل</label>
        <input class="form-control ltr" name="phone_number" maxlength="11" value="<?= e($customer['phone_number'] ?? '') ?>" required>
        <?php if (!empty($errors['phone_number'])): ?><div class="form-text-error"><?= e($errors['phone_number']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">ایمیل (اختیاری)</label>
        <input class="form-control ltr" type="email" name="email" maxlength="150" value="<?= e($customer['email'] ?? '') ?>">
        <?php if (!empty($errors['email'])): ?><div class="form-text-error"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">تاریخ تولد شمسی</label>
        <input
            class="form-control ltr"
            type="text"
            name="birthday"
            id="customer-birthday"
            data-jdp
            data-jdp-only-date
            placeholder="1403/06/15"
            value="<?= e($birthdayDisplay) ?>"
            autocomplete="off"
        >
        <div class="form-text">از تقویم شمسی انتخاب کنید. در پایگاه داده به‌صورت میلادی ذخیره می‌شود.</div>
        <?php if (!empty($errors['birthday'])): ?><div class="form-text-error"><?= e($errors['birthday']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">شناسه معرف (اختیاری)</label>
        <input class="form-control ltr" name="referred_by_customer_id" value="<?= e($customer['referred_by_customer_id'] ?? '') ?>" placeholder="ID مشتری معرف">
    </div>
    <div class="col-md-4">
        <label class="form-label">شماره قرارداد (اختیاری)</label>
        <input class="form-control ltr" name="contract_number" maxlength="64" value="<?= e($customer['contract_number'] ?? '') ?>">
        <?php if (!empty($errors['contract_number'])): ?><div class="form-text-error"><?= e($errors['contract_number']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-4">
        <label class="form-label">شروع قرارداد (شمسی)</label>
        <input class="form-control ltr" type="text" name="contract_starts_at" data-jdp data-jdp-only-date placeholder="1403/01/01" value="<?= e($contractStartsDisplay) ?>" autocomplete="off">
    </div>
    <div class="col-md-4">
        <label class="form-label">پایان قرارداد (شمسی)</label>
        <input class="form-control ltr" type="text" name="contract_ends_at" data-jdp data-jdp-only-date placeholder="1404/01/01" value="<?= e($contractEndsDisplay) ?>" autocomplete="off">
    </div>
    <div class="col-md-6">
        <label class="form-label">آدرس (اختیاری)</label>
        <textarea class="form-control" name="address" rows="3"><?= e($customer['address'] ?? '') ?></textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">توضیحات مشتری (اختیاری)</label>
        <textarea class="form-control" name="description" rows="3"><?= e($customer['description'] ?? '') ?></textarea>
    </div>
    <div class="col-12">
        <label class="form-label">برچسب‌ها</label>
        <input type="hidden" name="tags_submitted" value="1">
        <div class="d-flex flex-wrap gap-3">
            <?php foreach (($allTags ?? []) as $tag): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="tag_ids[]" value="<?= e($tag['id']) ?>" id="tag-<?= e($tag['id']) ?>"
                        <?= in_array((int) $tag['id'], array_map('intval', (array) ($customerTags ?? [])), true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="tag-<?= e($tag['id']) ?>"><?= e((string) $tag['name']) ?></label>
                </div>
            <?php endforeach; ?>
            <?php if (empty($allTags)): ?>
                <span class="text-muted small">برچسبی تعریف نشده است — <a href="<?= e(url('/customers/tags')) ?>">ساخت برچسب</a></span>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label">گروه مشتریان (نوع خدمت)</label>
        <input type="hidden" name="groups_submitted" value="1">
        <div class="d-flex flex-wrap gap-3">
            <?php foreach (($allGroups ?? []) as $group): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="group_ids[]" value="<?= e($group['id']) ?>" id="group-<?= e($group['id']) ?>"
                        <?= in_array((int) $group['id'], array_map('intval', (array) ($customerGroups ?? [])), true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="group-<?= e($group['id']) ?>">
                        <?= e((string) $group['name']) ?>
                        <?php if (!empty($group['category'])): ?><span class="text-muted small">(<?= e((string) $group['category']) ?>)</span><?php endif; ?>
                    </label>
                </div>
            <?php endforeach; ?>
            <?php if (empty($allGroups)): ?>
                <span class="text-muted small">گروهی تعریف نشده است — <a href="<?= e(url('/customers/groups')) ?>">ساخت گروه</a></span>
            <?php endif; ?>
        </div>
        <div class="form-text">مشتری می‌تواند عضو چند گروه باشد؛ پیام هر گروه فقط برای اعضای همان گروه ارسال می‌شود.</div>
    </div>
</div>
<div class="mt-4">
    <button class="btn btn-primary">ذخیره</button>
    <a class="btn btn-outline-secondary" href="<?= e(url('/customers')) ?>">بازگشت</a>
</div>
