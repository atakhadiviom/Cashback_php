<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Repositories\CashbackSettingsRepository;

$settings = (new CashbackSettingsRepository())->settings();
$enabledMenus = $settings['enabled_menus'] ?? null;

// Normalize
if (is_string($enabledMenus)) {
    $decoded = json_decode($enabledMenus, true);
    $enabledMenus = is_array($decoded) ? $decoded : null;
}

// Check if the column actually exists in the database.
// If the migration (017) has not been run, we must NOT hide any menus.
$menuColumnExists = false;
try {
    $pdo = \App\Core\Database::pdo();
    $col = $pdo->query("SHOW COLUMNS FROM cashback_settings LIKE 'enabled_menus'")->fetch();
    $menuColumnExists = (bool) $col;
} catch (\Throwable $e) {
    $menuColumnExists = false;
}

// Filtering rule:
// - If column does not exist yet → show everything (safe default)
// - If column exists but $enabledMenus is null or empty → show everything
// - Only when column exists AND we have a non-empty list → hide the ones not in the list
$menuEnabled = static function (string $key) use ($enabledMenus, $menuColumnExists): bool {
    if (!$menuColumnExists) {
        return true;
    }
    if (!is_array($enabledMenus) || count($enabledMenus) === 0) {
        return true;
    }
    return in_array($key, $enabledMenus, true);
};

$mainNavItems = [
    ['/dashboard', 'داشبورد', 'bi-speedometer2', null, 'dashboard'],
    ['/customers', 'مشتریان', 'bi-people', null, 'customers'],
    ['/customers/create', 'افزودن مشتری', 'bi-person-plus', null, 'add_customer'],
    ['/customers/tags', 'برچسب‌های مشتری', 'bi-tags', null, 'customers'],
    ['/customers/groups', 'گروه‌های مشتریان', 'bi-collection', null, 'customers'],
    ['/club', 'باشگاه مشتریان', 'bi-stars', null, 'reports'],
    ['/club/segments', 'بخش‌بندی مشتریان', 'bi-diagram-3', null, 'customers'],
    ['/contract-renewals', 'تمدید قراردادها', 'bi-arrow-repeat', null, 'contract_renewals'],
    ['/purchases/create', 'ثبت خرید', 'bi-receipt', 'purchase', 'purchases'],
    ['/services', 'سرویس‌ها', 'bi-tools', null, 'services'],
    ['/services/create', 'ثبت سرویس', 'bi-wrench', null, 'services'],
    ['/followups', 'پیگیری فروش', 'bi-telephone-outbound', null, 'followups'],
    ['/followups/create', 'ثبت پیگیری', 'bi-journal-plus', null, 'followups'],
    ['/followups/notes', 'یادداشت‌های مدیر', 'bi-bell', null, 'followups'],
    ['/reminders', 'یادآوری‌ها', 'bi-bell', null, 'reminders'],
    ['/due-dates', 'مدیریت سررسیدها', 'bi-calendar-event', null, 'due_dates'],
    ['/due-dates/create', 'ثبت سررسید', 'bi-calendar-plus', null, 'due_dates'],
    ['/reports', 'گزارش‌ها', 'bi-bar-chart-line', null, 'reports'],
    ['/sms/logs', 'لاگ پیامک', 'bi-chat-dots', null, 'sms_logs'],
    ['/guide', 'آموزش و مثال‌ها', 'bi-mortarboard', null, null],
];
$adminNavItems = [];
if (Auth::isAdmin()) {
    $adminNavItems = [
        ['/admin/users', 'اپراتورها', 'bi-person-gear', 'manage_users', null],
        ['/admin/activity-logs', 'فعالیت‌ها', 'bi-activity', null, null],
        ['/admin/system-status', 'وضعیت سیستم', 'bi-heart-pulse', null, null],
        ['/admin/cashback-settings', 'تنظیمات کش‌بک', 'bi-percent', 'manage_settings', null],
        ['/admin/sms-settings', 'تنظیمات پیامک', 'bi-sliders', 'manage_settings', null],
        ['/admin/cpanel-settings', 'تنظیمات cPanel', 'bi-hdd-network', 'manage_settings', null],
        ['/admin/loyalty', 'سطوح و پروموشن', 'bi-trophy', 'manage_loyalty', null],
        ['/admin/club', 'تنظیمات باشگاه', 'bi-stars', 'manage_loyalty', null],
        ['/admin/club-reminders', 'یادآوری و کمپین', 'bi-bell', 'manage_loyalty', null],
        ['/admin/club-campaigns', 'کمپین زمان‌بندی‌شده', 'bi-calendar2-week', 'manage_loyalty', null],
        ['/admin/festivals', 'جشنواره و تخفیف ویژه', 'bi-gift', 'manage_loyalty', null],
        ['/admin/api-keys', 'کلید API', 'bi-key', 'manage_api', null],
        ['/admin/customers/import', 'ورود فایل', 'bi-upload', 'import_customers', null],
        ['/admin/app-update', 'به‌روزرسانی', 'bi-cloud-download', 'manage_settings', null],
    ];
}

$canSeeNavItem = static fn (array $item): bool => $item[3] === null || Auth::can($item[3]);
// Items without a menu key (guide, ...) are never hidden by the menu settings.
$mainNavItems = array_values(array_filter($mainNavItems, function ($item) use ($canSeeNavItem, $menuEnabled) {
    return $canSeeNavItem($item) && (($item[4] ?? null) === null || $menuEnabled((string) $item[4]));
}));
$adminNavItems = array_values(array_filter($adminNavItems, $canSeeNavItem));

// Manager notes waiting for this user (bell in the top bar).
$managerNotesCount = 0;
if (Auth::check()) {
    try {
        $managerNotesCount = (new \App\Repositories\FollowupManagerNoteRepository())
            ->countOpen((int) (Auth::id() ?? 0), Auth::isAdmin());
    } catch (\Throwable) {
        $managerNotesCount = 0;
    }
}

// Follow-ups that must be contacted today / are already late (daily reminder in the top bar).
$followupDue = ['today' => 0, 'overdue' => 0];
if (Auth::check()) {
    try {
        $followupDue = (new \App\Repositories\FollowupRepository())
            ->dueCounts((int) (Auth::id() ?? 0), Auth::isAdmin());
    } catch (\Throwable) {
        $followupDue = ['today' => 0, 'overdue' => 0];
    }
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(\App\Services\BrandingService::name()) ?></title>
    <link href="<?= e(asset_url('vendor/bootstrap/bootstrap.rtl.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('vendor/jalalidatepicker/jalalidatepicker.min.css')) ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>?v=<?= e(app_version()) ?>">
</head>
<body>
<?php if (Auth::check()): ?>
<button class="sidebar-toggle btn btn-light d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="باز کردن منو">
    <i class="bi bi-list"></i>
</button>
<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$renderSidebar = function (string $extraClass = '') use ($mainNavItems, $adminNavItems, $currentPath): void {
$isActive = static fn (string $path): bool => $currentPath === $path || ($path !== '/dashboard' && str_starts_with($currentPath, $path));
$adminActive = false;
foreach ($adminNavItems as [$path]) {
    if ($isActive($path)) {
        $adminActive = true;
        break;
    }
}
?>
<aside class="app-sidebar <?= e($extraClass) ?>">
    <div class="brand-block">
        <a class="brand-mark" href="<?= e(url('/dashboard')) ?>">
            <span class="brand-icon"><i class="bi bi-wallet2"></i></span>
            <span>
                <strong><?= e(\App\Services\BrandingService::name()) ?></strong>
                <small><?= e(config_value('app.company_name', '')) ?></small>
            </span>
        </a>
        <div class="mt-2 small text-muted ltr">v<?= e(app_version()) ?></div>
    </div>
    <div class="sidebar-section">منوی اصلی</div>
    <nav class="sidebar-nav">
        <?php foreach ($mainNavItems as [$path, $label, $icon]): ?>
            <?php $active = $isActive($path); ?>
            <a class="sidebar-link <?= $active ? 'active' : '' ?>" href="<?= e(url($path)) ?>">
                <i class="bi <?= e($icon) ?>"></i>
                <span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php if ($adminNavItems): ?>
        <details class="sidebar-group" <?= $adminActive ? 'open' : '' ?>>
            <summary class="sidebar-group-toggle <?= $adminActive ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2"></i>
                <span>مدیریت سیستم</span>
                <i class="bi bi-chevron-down group-chevron"></i>
            </summary>
            <nav class="sidebar-subnav">
                <?php foreach ($adminNavItems as [$path, $label, $icon]): ?>
                    <?php $active = $isActive($path); ?>
                    <a class="sidebar-link sidebar-link-sub <?= $active ? 'active' : '' ?>" href="<?= e(url($path)) ?>">
                        <i class="bi <?= e($icon) ?>"></i>
                        <span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </details>
    <?php endif; ?>
    <div class="p-3"><a class="btn btn-outline-secondary btn-sm w-100" href="<?= e(url('/portal')) ?>" target="_blank">پرتال مشتری</a></div>
</aside>
<?php
};
$renderSidebar('d-none d-xl-flex');
?>
<div class="offcanvas offcanvas-start d-xl-none" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-body p-0"><?php $renderSidebar('mobile'); ?></div>
</div>
<?php endif; ?>
<div class="<?= Auth::check() ? 'app-main' : 'guest-main' ?>">
    <?php if (Auth::check()): ?>
        <header class="app-topbar">
            <div>
                <div class="topbar-kicker">پنل مدیریت</div>
                <h1><?= e(\App\Services\BrandingService::name()) ?></h1>
                <div class="text-muted small ltr">Version <?= e(app_version()) ?></div>
            </div>
            <div class="topbar-actions">
                <a class="btn btn-sm <?= $followupDue['today'] > 0 ? 'btn-danger' : 'btn-outline-secondary' ?>"
                   href="<?= e(url('/followups?due=today')) ?>"
                   title="پیگیری فروش‌هایی که باید امروز انجام شوند<?= $followupDue['overdue'] > 0 ? ' — ' . (int) $followupDue['overdue'] . ' مورد عقب‌افتاده' : '' ?>">
                    <i class="bi bi-telephone-outbound"></i>
                    <span class="d-none d-md-inline">پیگیری امروز</span>
                    <span class="badge <?= $followupDue['today'] > 0 ? 'bg-light text-danger' : 'bg-secondary' ?>"><?= e((string) $followupDue['today']) ?></span>
                </a>
                <a class="btn btn-sm position-relative <?= $managerNotesCount > 0 ? 'btn-warning' : 'btn-outline-secondary' ?>"
                   href="<?= e(url('/followups/notes')) ?>" title="یادداشت‌های مدیر / سرپرست">
                    <i class="bi bi-bell"></i>
                    <span class="d-none d-md-inline">یادداشت مدیر</span>
                    <?php if ($managerNotesCount > 0): ?>
                        <span class="badge bg-danger rounded-pill"><?= e((string) $managerNotesCount) ?></span>
                    <?php endif; ?>
                </a>
                <div class="user-chip">
                    <span class="user-avatar"><?= e(mb_substr(Auth::user()['name'] ?? 'ک', 0, 1)) ?></span>
                    <span>
                        <strong><?= e(Auth::user()['name'] ?? '') ?></strong>
                        <small><?= e(Auth::role() === 'admin' ? 'مدیر' : 'اپراتور') ?></small>
                    </span>
                </div>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-left"></i> خروج</button>
                </form>
            </div>
        </header>
    <?php endif; ?>
    <main class="page-shell">
        <?php foreach (Flash::all() as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>

    <?php if (Auth::check()): ?>
    <footer class="app-footer">
        <div>
            <span>ساخته شده توسط پرشین نت</span>
            <a href="https://persiannetco.ir" target="_blank" rel="noopener">ارتباط با ما</a>
        </div>
    </footer>
    <?php endif; ?>
</div>
<script src="<?= e(asset_url('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset_url('vendor/jalalidatepicker/jalalidatepicker.min.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof jalaliDatepicker !== 'undefined') {
        jalaliDatepicker.startWatch({ separatorChars: { date: '/' }, persianDigits: true, autoShow: true, autoHide: true, time: true });
    }
});
</script>
<script src="<?= e(asset_url('js/app.js')) ?>?v=<?= e(app_version()) ?>"></script>
</body>
</html>
