<?php use App\Core\Csrf; use App\Core\Auth; ?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <div class="text-muted small mb-1">Health check and cron checks</div>
        <h1 class="h3 fw-bold mb-0">وضعیت سیستم</h1>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post" action="<?= e(url('/admin/cron/run')) ?>" class="d-inline">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="task" value="all">
            <button class="btn btn-primary"><i class="bi bi-play-circle"></i> اجرای دستی همه</button>
        </form>
        <form method="post" action="<?= e(url('/admin/system-status/clear-cache')) ?>" class="d-inline">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <button class="btn btn-outline-secondary" title="اگر بعد از آپدیت تغییری ندیدی، این را بزن"><i class="bi bi-arrow-repeat"></i> پاک‌سازی کش (OPcache)</button>
        </form>
        <form method="post" action="<?= e(url('/admin/system-status/backup')) ?>" class="d-inline" data-confirm="پشتیبان دیتابیس ساخته شود؟">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <button class="btn btn-outline-primary"><i class="bi bi-database"></i> پشتیبان دیتابیس</button>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">PHP</div>
                <div class="fs-5 fw-bold ltr text-end"><?= e($phpVersion) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Database</div>
                <div class="fs-6 fw-bold ltr text-end"><?= e($databaseName) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Cron state</div>
                <div class="small ltr text-end text-break"><?= e($cronStatePath) ?></div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($schemaMissing)): ?>
<div class="alert alert-danger d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <strong>اسکیمای دیتابیس ناقص است.</strong>
        برخی جداول مورد نیاز نسخه فعلی برنامه وجود ندارند. تا زمانی که مایگریشن اجرا نشود، داشبورد و بخش سررسیدها ممکن است خطا بدهند.
    </div>
    <form method="post" action="<?= e(url('/admin/migrations/run')) ?>" class="m-0">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <button class="btn btn-danger"><i class="bi bi-database-check"></i> اجرای مایگریشن‌های دیتابیس</button>
    </form>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header bg-white fw-bold">بررسی جداول دیتابیس</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>بخش</th><th>جدول</th><th>فایل مایگریشن</th><th>وضعیت</th></tr></thead>
            <tbody>
            <?php foreach ($schemaChecks as $check): ?>
                <tr>
                    <td><?= e($check['label']) ?></td>
                    <td class="ltr text-end"><?= e($check['table']) ?></td>
                    <td class="ltr text-end"><?= e($check['migration']) ?></td>
                    <td><span class="badge bg-<?= $check['ok'] ? 'success' : 'danger' ?>"><?= $check['ok'] ? 'موجود' : 'ناموجود' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <form method="post" action="<?= e(url('/admin/migrations/run')) ?>" class="d-inline">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <button class="btn btn-outline-primary btn-sm"><i class="bi bi-database-check"></i> اجرای مایگریشن‌های pending</button>
        </form>
        <span class="text-muted small ms-2">معادل دستور <code class="ltr">php database/migrate.php</code></span>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-bold">بررسی سلامت</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>مورد</th><th>وضعیت</th><th>جزئیات</th></tr></thead>
            <tbody>
            <?php foreach ($healthChecks as $check): ?>
                <tr>
                    <td><?= e($check['label']) ?></td>
                    <td><span class="badge bg-<?= $check['ok'] ? 'success' : 'danger' ?>"><?= e($check['status']) ?></span></td>
                    <td class="small text-muted ltr text-break"><?= e($check['detail']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold">Cron checks</span>
        <span class="text-muted small">این وضعیت بر اساس آخرین اجرای ثبت‌شده در برنامه است.</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>کار</th><th>زمان‌بندی</th><th>آخرین اجرا</th><th>وضعیت</th><th>جزئیات</th></tr></thead>
            <tbody>
            <?php foreach ($cronChecks as $check): ?>
                <tr>
                    <td><?= e($check['label']) ?></td>
                    <td class="ltr text-end"><?= e($check['schedule']) ?></td>
                    <td class="ltr text-end"><?= e($check['last_run']) ?></td>
                    <td>
                        <?php if (!$check['enabled']): ?>
                            <span class="badge bg-secondary">غیرفعال</span>
                        <?php elseif ($check['due']): ?>
                            <span class="badge bg-warning text-dark">در انتظار اجرا</span>
                        <?php else: ?>
                            <span class="badge bg-success">به‌روز</span>
                        <?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= e($check['detail']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top small text-muted">
        <?php if (!empty($cronWebUrl)): ?>
            <div class="mb-2">آدرس اجرای خارجی:</div>
            <code class="user-select-all d-block ltr text-break"><?= e($cronWebUrl) ?></code>
        <?php else: ?>
            <div>برای فراخوانی از اینترنت، در <code>cashback_config.php</code> مقدار <code>cron.web_token</code> را تنظیم کنید.</div>
        <?php endif; ?>
    </div>

    <?php if (!empty($cronHealthy)): ?>
    <div class="card-body border-top bg-light">
        <div class="alert alert-success mb-0">
            <strong>کرون فعال است.</strong>
            آخرین اجرای ثبت‌شده: <span class="ltr"><?= e((string) ($cronLastRun ?? '')) ?></span>
            — برای مدیریت خودکار از طریق cPanel می‌توانی
            <a href="<?= e(url('/admin/cpanel-settings')) ?>">API سی‌پنل</a> را تنظیم کنی، ولی برای اجرای تسک‌ها لازم نیست.
        </div>
    </div>
    <?php elseif (!$cpanelEnabled || empty($cpanelStatus['ok'])): ?>
    <div class="card-body border-top bg-light">
        <div class="alert alert-warning mb-0">
            <strong>هشدار:</strong> کرون‌جاب‌های خودکار در cPanel تنظیم نشده‌اند.
            <?php if (!$cpanelEnabled): ?>
                <a class="btn btn-sm btn-warning ms-2" href="<?= e(url('/admin/cpanel-settings')) ?>">پیکربندی API سی‌پنل</a>
            <?php else: ?>
            <form method="post" action="<?= e(url('/admin/cron/setup-cpanel')) ?>" class="d-inline ms-2">
                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                <button class="btn btn-sm btn-warning">تنظیم خودکار در cPanel</button>
            </form>
            <a class="btn btn-sm btn-outline-secondary ms-1" href="<?= e(url('/admin/cpanel-settings')) ?>">تنظیمات cPanel</a>
            <?php endif; ?>
            <details class="mt-2">
                <summary class="text-decoration-underline">راهنمای دستی تنظیم کرون‌جاب</summary>
                <pre class="small mt-2 bg-white p-2 border"><code># Birthday SMS (Daily 08:00)
<?php
$cpanelAppRoot = trim((string) \config_value('cpanel.app_root', ''));
if ($cpanelAppRoot === '') {
    $cpanelHome = trim((string) \config_value('cpanel.home_dir', '/home/' . \config_value('cpanel.username', 'USER')));
    $cpanelAppRoot = rtrim($cpanelHome, '/') . '/' . \config_value('cpanel.domain', 'DOMAIN');
}
$cpanelPhp = \config_value('cpanel.php_path', '/usr/local/bin/ea-php81');
?>
<?= e($cpanelPhp) ?> <?= e($cpanelAppRoot) ?>/cron/run.php birthday

# Contract Renewal (Daily 09:00)
<?= e($cpanelPhp) ?> <?= e($cpanelAppRoot) ?>/cron/run.php contract_renewal

# Due Date Reminders (Daily 10:00)
<?= e($cpanelPhp) ?> <?= e($cpanelAppRoot) ?>/cron/run.php due_date_reminders

# Retry Failed SMS (Every 15 min)
<?= e($cpanelPhp) ?> <?= e($cpanelAppRoot) ?>/cron/run.php sms_retry

# Daily database backup (03:45) and log pruning (04:15)
<?= e($cpanelPhp) ?> <?= e($cpanelAppRoot) ?>/cron/run.php db_backup
<?= e($cpanelPhp) ?> <?= e($cpanelAppRoot) ?>/cron/run.php log_prune</code></pre>
            <p class="small mb-0">در cPanel → Cron Jobs این دستورات را اضافه کنید.</p>
            </details>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="card mt-4">
    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-database"></i> پشتیبان‌های دیتابیس</span>
        <span class="text-muted small">پوشه: storage/backups — نگهداری پیش‌فرض ۱۴ روز</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead><tr><th>فایل</th><th>حجم</th><th>تاریخ</th></tr></thead>
            <tbody>
            <?php foreach (($backups ?? []) as $backup): ?>
                <tr>
                    <td class="ltr small"><?= e($backup['name']) ?></td>
                    <td class="ltr small"><?= e(number_format($backup['size'] / 1024, 1)) ?> KB</td>
                    <td class="small"><?= e(\App\Core\Jalali::formatDateTime(date('Y-m-d H:i:s', $backup['modified']))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($backups)): ?>
                <tr><td colspan="3" class="text-muted">هنوز پشتیبانی از دیتابیس گرفته نشده است؛ دکمهٔ «پشتیبان دیتابیس» را بزن یا کرون روزانه را فعال کن.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-muted">
        کرون روزانه: <code class="ltr">cron/run.php db_backup</code> — پاک‌سازی لاگ‌های قدیمی: <code class="ltr">cron/run.php log_prune</code>
    </div>
</div>

<div class="card mt-3 border-danger">
    <div class="card-header bg-white fw-bold text-danger"><i class="bi bi-arrow-counterclockwise"></i> بازیابی دیتابیس</div>
    <div class="card-body">
        <div class="alert alert-warning small mb-3">
            بازیابی، داده‌های فعلی را با محتوای فایل پشتیبان جایگزین می‌کند. پیش از اجرا، برنامه خودش یک پشتیبان ایمنی از وضعیت فعلی می‌سازد و در پوشهٔ پشتیبان‌ها نگه می‌دارد.
            بعد از بازیابی از حساب خارج می‌شوی و باید دوباره وارد شوی.
        </div>
        <form method="post" action="<?= e(url('/admin/system-status/restore')) ?>" enctype="multipart/form-data"
              data-confirm="دیتابیس با این پشتیبان جایگزین شود؟ این عملیات برگشت‌پذیر نیست (فقط با پشتیبان ایمنی).">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small mb-0">از پشتیبان‌های موجود</label>
                    <select class="form-select form-select-sm ltr" name="backup_name">
                        <option value="">— انتخاب کنید —</option>
                        <?php foreach (($backups ?? []) as $backup): ?>
                            <option value="<?= e($backup['name']) ?>"><?= e($backup['name']) ?> (<?= e(number_format($backup['size'] / 1024, 1)) ?> KB)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-0">یا آپلود فایل</label>
                    <input class="form-control form-control-sm ltr" type="file" name="restore_file" accept=".sql,.gz,.sql.gz">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-0">برای تأیید «بازیابی» را بنویس</label>
                    <input class="form-control form-control-sm" name="confirm_text" placeholder="بازیابی" autocomplete="off">
                </div>
                <div class="col-12">
                    <button class="btn btn-sm btn-danger"><i class="bi bi-arrow-counterclockwise"></i> بازیابی دیتابیس</button>
                    <span class="text-muted small ms-2">سقف آپلود هاست: <?= e((string) ($uploadLimit ?? '-')) ?> (post: <?= e((string) ($postLimit ?? '-')) ?>)</span>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header bg-white fw-bold"><i class="bi bi-bug"></i> آخرین خطاهای PHP</div>
    <div class="card-body">
        <?php if (trim((string) ($errorLogTail ?? '')) !== ''): ?>
            <pre class="bg-dark text-light rounded p-3 small ltr mb-0" style="max-height:320px;overflow:auto;direction:ltr;text-align:left"><?= e($errorLogTail) ?></pre>
        <?php else: ?>
            <div class="text-muted small">خطایی در <code class="ltr">storage/logs/php-error.log</code> ثبت نشده است.</div>
        <?php endif; ?>
    </div>
</div>
