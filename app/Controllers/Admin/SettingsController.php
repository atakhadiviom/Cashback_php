<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\SmsRepository;
use App\Services\BrandingService;
use App\Services\SmsService;

final class SettingsController
{
    public function edit(): void
    {
        View::render('admin/sms_settings', ['settings' => (new SmsRepository())->settings()]);
    }

    /** Sends a test message through the selected provider and shows its raw answer. */
    public function test(): void
    {
        Csrf::requireValid();

        $phone = \normalize_digits(trim((string) ($_POST['test_phone'] ?? '')));
        if (!preg_match('/^09\d{9}$/', $phone)) {
            Flash::set('danger', 'شماره موبایل معتبر وارد کنید (مثل 09120000000).');
            \redirect('/admin/sms-settings');
        }

        $repo = new SmsRepository();
        $settings = $repo->settings();
        $message = 'پیامک آزمایشی ' . BrandingService::name();
        $providerName = SmsService::providerName($settings);

        $logId = $repo->logPending(null, $phone, 'settings_test', $message, $providerName);
        $result = (new SmsService())->provider($settings)->send($settings, $phone, $message);
        $response = (string) ($result['response'] ?? '');

        if ($result['ok']) {
            $repo->updateLog($logId, 'sent', $response);
            Flash::set('success', 'پیامک آزمایشی با ' . $providerName . ' ارسال شد. پاسخ: ' . mb_substr($response, 0, 300));
        } else {
            $repo->updateLog($logId, 'failed', $response);
            Flash::set('danger', 'ارسال آزمایشی با ' . $providerName . ' ناموفق بود. پاسخ: ' . mb_substr($response, 0, 400));
        }

        \redirect('/admin/sms-settings');
    }

    public function update(): void
    {
        Csrf::requireValid();
        $repo = new SmsRepository();
        $token = trim((string) ($_POST['api_token'] ?? ''));
        $senderNumber = \normalize_digits(trim((string) ($_POST['sender_number'] ?? '')));
        $repo->updateSettings([
            'api_token' => $token,
            'sender_number' => $senderNumber,
            'sms_enabled' => isset($_POST['sms_enabled']) ? 1 : 0,
            'purchase_sms_enabled' => isset($_POST['purchase_sms_enabled']) ? 1 : 0,
            'birthday_sms_enabled' => isset($_POST['birthday_sms_enabled']) ? 1 : 0,
            'wallet_reduction_sms_enabled' => isset($_POST['wallet_reduction_sms_enabled']) ? 1 : 0,
            'welcome_sms_enabled' => isset($_POST['welcome_sms_enabled']) ? 1 : 0,
            'service_sms_enabled' => isset($_POST['service_sms_enabled']) ? 1 : 0,
            'contract_renewal_sms_enabled' => isset($_POST['contract_renewal_sms_enabled']) ? 1 : 0,
            'due_date_sms_enabled' => isset($_POST['due_date_sms_enabled']) ? 1 : 0,
            'due_date_reminder_sms_enabled' => isset($_POST['due_date_reminder_sms_enabled']) ? 1 : 0,
            'cashback_expiry_sms_enabled' => isset($_POST['cashback_expiry_sms_enabled']) ? 1 : 0,
            'purchase_template' => (string) ($_POST['purchase_template'] ?? ''),
            'birthday_template' => (string) ($_POST['birthday_template'] ?? ''),
            'wallet_reduction_template' => (string) ($_POST['wallet_reduction_template'] ?? ''),
            'welcome_template' => (string) ($_POST['welcome_template'] ?? ''),
            'service_template' => (string) ($_POST['service_template'] ?? ''),
            'contract_renewal_template' => (string) ($_POST['contract_renewal_template'] ?? ''),
            'due_date_template' => (string) ($_POST['due_date_template'] ?? ''),
            'due_date_reminder_template' => (string) ($_POST['due_date_reminder_template'] ?? ''),
            'cashback_expiry_template' => (string) ($_POST['cashback_expiry_template'] ?? ''),
            'updated_at' => \current_datetime(),
        ], $token !== '');

        // Wallet top-up event lives in its own guarded update (migration 029).
        $repo->updateWalletCreditSettings(
            isset($_POST['wallet_credit_sms_enabled']) ? 1 : 0,
            (string) ($_POST['wallet_credit_template'] ?? '')
        );

        // Provider choice lives in its own guarded update (migration 038).
        $providerSaved = $repo->updateProvider((string) ($_POST['sms_provider'] ?? 'ippanel'));

        if (!$providerSaved) {
            Flash::set('warning', 'تنظیمات ذخیره شد، اما انتخاب سرویس‌دهنده ذخیره نشد (ستون sms_provider وجود ندارد؛ مهاجرت ۰۳۸ اجرا نشده است).');
            \redirect('/admin/sms-settings');
        }

        Flash::set('success', 'تنظیمات پیامک ذخیره شد.');
        \redirect('/admin/sms-settings');
    }
}
