<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\SmsRepository;
use App\Services\SmsService;

final class SmsController
{
    public function logs(): void
    {
        $filters = $_GET;
        View::render('sms/logs', ['logs' => (new SmsRepository())->search($filters), 'filters' => $filters]);
    }

    /** Re-queues pending/failed messages and sends them again with the current provider. */
    public function retryUnsent(): void
    {
        Csrf::requireValid();

        $repo = new SmsRepository();
        $settings = $repo->settings();
        if (empty($settings['sms_enabled'])) {
            Flash::set('warning', 'فعال‌سازی کلی پیامک خاموش است؛ اول آن را روشن کنید.');
            \redirect('/sms/logs');
        }

        $queued = $repo->requeueUnsent(25);
        if ($queued === 0) {
            Flash::set('info', 'پیامک در انتظار یا ناموفقی برای ارسال مجدد وجود ندارد.');
            \redirect('/sms/logs');
        }

        $sent = (new SmsService())->retryPending();
        Flash::set($sent > 0 ? 'success' : 'warning', 'ارسال مجدد با ' . SmsService::providerName($settings) . ': ' . $sent . ' از ' . $queued . ' پیامک ارسال شد.');
        \redirect('/sms/logs');
    }
}
