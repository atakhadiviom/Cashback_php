<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\CronStateRepository;
use App\Repositories\SmsRepository;
use App\Services\ActivityLogger;
use App\Services\CpanelCronService;
use App\Services\SchemaHealthService;

final class SystemStatusController
{
    public function clearCache(): void
    {
        Csrf::requireValid();

        $messages = [];
        if (function_exists('opcache_reset')) {
            $messages[] = @opcache_reset() ? 'کش OPcache پاک شد.' : 'پاک‌سازی OPcache ناموفق بود.';
        } else {
            $messages[] = 'OPcache روی این هاست فعال نیست.';
        }
        if (function_exists('apcu_clear_cache')) {
            @apcu_clear_cache();
            $messages[] = 'کش APCu پاک شد.';
        }

        Flash::set('success', implode(' ', $messages) . ' صفحه را با Ctrl+Shift+R تازه کنید.');
        \redirect('/admin/system-status');
    }

    public function index(): void
    {
        $root = dirname(__DIR__, 3);
        $storagePath = $root . '/storage';
        $cronState = (new CronStateRepository())->all();
        $smsSettings = (new SmsRepository())->settings();
        $webToken = trim((string) \config_value('cron.web_token', ''));

        $cpanel = new CpanelCronService();
        $cpanelStatus = $cpanel->isEnabled() ? $cpanel->listCrons() : ['ok' => false, 'message' => 'cPanel API disabled', 'crons' => []];
        $schemaHealth = new SchemaHealthService();
        $cronChecks = $this->cronChecks($cronState, $smsSettings);

        // A host cron can exist without the cPanel API (token not allowed on every
        // host): when tasks keep running, the scheduler is healthy regardless.
        $cronHealthy = false;
        $cronLastRun = '';
        foreach ($cronChecks as $check) {
            $lastRun = (string) ($check['last_run'] ?? '');
            if ($lastRun !== '' && $lastRun !== 'هرگز' && empty($check['due'])) {
                $cronHealthy = true;
                if ($lastRun > $cronLastRun) {
                    $cronLastRun = $lastRun;
                }
            }
        }

        View::render('admin/system_status', [
            'healthChecks' => $this->healthChecks($storagePath),
            'schemaChecks' => $schemaHealth->checks(),
            'schemaMissing' => $schemaHealth->hasMissingTables(),
            'cronChecks' => $cronChecks,
            'cronHealthy' => $cronHealthy,
            'cronLastRun' => $cronLastRun,
            'cronWebUrl' => $webToken !== '' ? \url('/internal/cron?task=all&token=' . rawurlencode($webToken)) : '',
            'cronStatePath' => $storagePath . '/cron_state.json',
            'phpVersion' => PHP_VERSION,
            'databaseName' => (string) \config_value('database.name', ''),
            'cpanelEnabled' => $cpanel->isEnabled(),
            'cpanelStatus' => $cpanelStatus,
            'backups' => (new \App\Services\DatabaseBackupService())->list(15),
            'errorLogTail' => $this->errorLogTail(),
            'uploadLimit' => (string) ini_get('upload_max_filesize'),
            'postLimit' => (string) ini_get('post_max_size'),
        ]);
    }

    public function restoreDatabase(): void
    {
        Csrf::requireValid();

        if (trim((string) ($_POST['confirm_text'] ?? '')) !== 'بازیابی') {
            Flash::set('danger', 'برای تأیید بازیابی، عبارت «بازیابی» را دقیقاً در کادر بنویس.');
            \redirect('/admin/system-status');
            return;
        }

        $service = new \App\Services\DatabaseRestoreService();
        $file = $_FILES['restore_file'] ?? null;
        $backupName = trim((string) ($_POST['backup_name'] ?? ''));

        if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $result = $service->restoreUploaded($file);
        } elseif ($backupName !== '') {
            $result = $service->restoreFile($backupName);
        } else {
            Flash::set('danger', 'یک پشتیبان از فهرست انتخاب کن یا فایل .sql/.sql.gz آپلود کن.');
            \redirect('/admin/system-status');
            return;
        }

        (new ActivityLogger())->log('settings_update', 'بازیابی دیتابیس از ' . ($backupName !== '' ? $backupName : 'فایل آپلودی') . ' — ' . ($result['ok'] ? 'موفق' : 'ناموفق'));

        if ($result['ok']) {
            Flash::set('success', implode(' ', $result['messages']) . ' حالا دوباره وارد شو.');
            \redirect('/login');
            return;
        }

        Flash::set('danger', implode(' ', $result['messages']));
        \redirect('/admin/system-status');
    }

    public function backupDatabase(): void
    {
        Csrf::requireValid();
        $result = (new \App\Services\DatabaseBackupService())->run();
        (new ActivityLogger())->log('settings_update', 'پشتیبان دیتابیس: ' . (string) ($result['file'] ?? 'ناموفق'));
        Flash::set($result['ok'] ? 'success' : 'danger', implode(' ', $result['messages']));
        \redirect('/admin/system-status');
    }

    /** Last lines of storage/logs/php-error.log, for the status page. */
    private function errorLogTail(int $lines = 40): string
    {
        $path = dirname(__DIR__, 3) . '/storage/logs/php-error.log';
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }

        $content = (string) @file_get_contents($path, false, null, max(0, (int) @filesize($path) - 32768));
        $rows = preg_split('/\R/', trim($content)) ?: [];

        return implode("\n", array_slice($rows, -$lines));
    }

    private function healthChecks(string $storagePath): array
    {
        $checks = [
            [
                'label' => 'نسخه PHP',
                'ok' => version_compare(PHP_VERSION, '8.1.0', '>='),
                'status' => PHP_VERSION,
                'detail' => 'حداقل نسخه مورد نیاز 8.1 است.',
            ],
            [
                'label' => 'افزونه PDO MySQL',
                'ok' => extension_loaded('pdo_mysql'),
                'status' => extension_loaded('pdo_mysql') ? 'فعال' : 'غیرفعال',
                'detail' => 'برای اتصال به دیتابیس لازم است.',
            ],
            [
                'label' => 'افزونه cURL',
                'ok' => extension_loaded('curl'),
                'status' => extension_loaded('curl') ? 'فعال' : 'غیرفعال',
                'detail' => 'برای ارسال پیامک و آپدیت برنامه استفاده می‌شود.',
            ],
            [
                'label' => 'افزونه mbstring',
                'ok' => extension_loaded('mbstring'),
                'status' => extension_loaded('mbstring') ? 'فعال' : 'غیرفعال',
                'detail' => 'برای پردازش متن فارسی لازم است.',
            ],
            [
                'label' => 'نوشتن در storage',
                'ok' => is_dir($storagePath) && is_writable($storagePath),
                'status' => is_writable($storagePath) ? 'قابل نوشتن' : 'غیرقابل نوشتن',
                'detail' => $storagePath,
            ],
        ];

        try {
            $pdo = Database::pdo();
            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $checks[] = [
                'label' => 'اتصال دیتابیس',
                'ok' => true,
                'status' => 'متصل',
                'detail' => $version,
            ];
        } catch (\Throwable $e) {
            $checks[] = [
                'label' => 'اتصال دیتابیس',
                'ok' => false,
                'status' => 'خطا',
                'detail' => $e->getMessage(),
            ];
        }

        return $checks;
    }

    /**
     * @param array<string, string> $cronState
     * @param array<string, mixed> $smsSettings
     * @return list<array{key: string, label: string, schedule: string, last_run: string, due: bool, enabled: bool, detail: string}>
     */
    private function cronChecks(array $cronState, array $smsSettings): array
    {
        $retryMinutes = max(1, (int) \config_value('cron.sms_retry_interval_minutes', 15));

        return [
            [
                'key' => 'birthday',
                'label' => 'پیامک تولد',
                'schedule' => 'روزانه 08:00',
                'last_run' => $cronState['birthday'] ?? 'هرگز',
                'due' => $this->dailyDue($cronState['birthday'] ?? null),
                'enabled' => !empty($smsSettings['sms_enabled']) && !empty($smsSettings['birthday_sms_enabled']),
                'detail' => !empty($smsSettings['birthday_sms_enabled']) ? 'فعال در تنظیمات پیامک' : 'Birthday SMS is disabled.',
            ],
            [
                'key' => 'contract_renewal',
                'label' => 'یادآوری تمدید قرارداد',
                'schedule' => 'روزانه 09:00',
                'last_run' => $cronState['contract_renewal'] ?? 'هرگز',
                'due' => $this->dailyDue($cronState['contract_renewal'] ?? null),
                'enabled' => !empty($smsSettings['sms_enabled']) && !empty($smsSettings['contract_renewal_sms_enabled']),
                'detail' => !empty($smsSettings['contract_renewal_sms_enabled']) ? 'فعال در تنظیمات پیامک' : 'Contract renewal SMS is disabled.',
            ],
            [
                'key' => 'due_date_reminders',
                'label' => 'یادآوری سررسیدها',
                'schedule' => 'روزانه 10:00',
                'last_run' => $cronState['due_date_reminders'] ?? 'هرگز',
                'due' => $this->dailyDue($cronState['due_date_reminders'] ?? null),
                'enabled' => !empty($smsSettings['sms_enabled']) && !empty($smsSettings['due_date_reminder_sms_enabled']),
                'detail' => !empty($smsSettings['due_date_reminder_sms_enabled']) ? 'فعال در تنظیمات پیامک' : 'Due date reminder SMS is disabled.',
            ],
            [
                'key' => 'cashback_expiry',
                'label' => 'انقضای کش‌بک و هشدار آن',
                'schedule' => 'روزانه 11:00',
                'last_run' => $cronState['cashback_expiry'] ?? 'هرگز',
                'due' => $this->dailyDue($cronState['cashback_expiry'] ?? null),
                'enabled' => true,
                'detail' => !empty($smsSettings['cashback_expiry_sms_enabled'])
                    ? 'کسر کش‌بک منقضی‌شده و ارسال هشدار پیش از انقضا.'
                    : 'کسر کش‌بک منقضی‌شده انجام می‌شود، اما پیامک هشدار غیرفعال است.',
            ],
            [
                'key' => 'sms_retry',
                'label' => 'تلاش مجدد پیامک',
                'schedule' => 'هر ' . $retryMinutes . ' دقیقه',
                'last_run' => $cronState['sms_retry'] ?? 'هرگز',
                'due' => $this->intervalDue($cronState['sms_retry'] ?? null, $retryMinutes),
                'enabled' => true,
                'detail' => 'ارسال دوباره پیامک‌های ناموفق یا در انتظار.',
            ],
        ];
    }

    private function dailyDue(?string $lastRun): bool
    {
        return $lastRun === null || substr($lastRun, 0, 10) !== date('Y-m-d');
    }

    private function intervalDue(?string $lastRun, int $minutes): bool
    {
        if ($lastRun === null) {
            return true;
        }

        $timestamp = strtotime($lastRun);
        return $timestamp === false || time() - $timestamp >= $minutes * 60;
    }

    public function setupCpanelCron(): void
    {
        \App\Core\Csrf::requireValid();

        $service = new CpanelCronService();
        $result = $service->ensureCronJobs();

        if ($result['ok']) {
            \App\Core\Flash::set('success', $result['message']);
        } else {
            \App\Core\Flash::set('danger', 'cPanel setup failed: ' . $result['message']);
        }

        \redirect('/admin/system-status');
    }

    public function runMigrations(): void
    {
        \App\Core\Csrf::requireValid();

        try {
            $result = (new SchemaHealthService())->runPendingMigrations();
            $messages = [];
            if ($result['applied'] !== []) {
                $messages[] = 'مایگریشن‌های اعمال‌شده: ' . implode(', ', $result['applied']);
            }
            if ($result['repaired'] !== []) {
                $messages[] = 'مایگریشن‌های تعمیرشده: ' . implode(', ', $result['repaired']);
            }
            if ($messages === []) {
                $messages[] = 'اسکیمای دیتابیس از قبل به‌روز بود.';
            }
            \App\Core\Flash::set('success', implode(' ', $messages));
        } catch (\Throwable $exception) {
            \App\Core\Flash::set('danger', 'اجرای مایگریشن ناموفق بود: ' . $exception->getMessage());
        }

        \redirect('/admin/system-status');
    }
}
