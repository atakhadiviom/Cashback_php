<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Csrf;
use App\Core\Flash;
use App\Core\View;
use App\Repositories\CashbackSettingsRepository;
use App\Services\ActivityLogger;

final class CashbackSettingsController
{
    public function edit(): void
    {
        View::render('admin/cashback_settings', ['settings' => (new CashbackSettingsRepository())->settings()]);
    }

    /**
     * Saves only the company/shop name. Kept separate from update() so that
     * changing the name never touches the cashback numbers or the menu list.
     */
    public function updateName(): void
    {
        Csrf::requireValid();

        $name = trim((string) ($_POST['panel_title'] ?? $_POST['company_name'] ?? ''));
        $saved = (new CashbackSettingsRepository())->updatePanelTitle($name);

        if (!$saved) {
            Flash::set('danger', 'ذخیره نام انجام نشد (ستون panel_title در دیتابیس وجود دارد؟).');
        } else {
            (new ActivityLogger())->log('settings_update', 'نام شرکت / فروشگاه به «' . $name . '» تغییر کرد.');
            Flash::set('success', 'نام شرکت / فروشگاه ذخیره شد؛ در نوار کناری و پیامک‌ها ({company_name}) اعمال شد.');
        }

        $return = (string) ($_POST['return'] ?? '');
        \redirect($return === 'sms' ? '/admin/sms-settings' : '/admin/cashback-settings');
    }

    public function update(): void
    {
        Csrf::requireValid();
        $nullableFloat = static fn ($v): ?float => trim((string) $v) === '' ? null : \parse_money_input($v);
        $now = \current_datetime();

        // Build enabled_menus JSON from the checkboxes
        $allMenuKeys = ['dashboard','customers','add_customer','contract_renewals','purchases','services','followups','reminders','due_dates','reports','sms_logs'];
        $enabled = [];
        foreach ($allMenuKeys as $key) {
            if (isset($_POST['menu_' . $key])) {
                $enabled[] = $key;
            }
        }
        // If nothing checked → null means "show all menus"
        $enabledMenusJson = empty($enabled) ? null : json_encode($enabled);

        $repo = new CashbackSettingsRepository();

        // Save the regular cashback/wallet fields
        $repo->update([
            'cashback_percent' => \parse_money_input($_POST['cashback_percent'] ?? '5'),
            'min_purchase_amount' => \parse_money_input($_POST['min_purchase_amount'] ?? '0'),
            'max_cashback_per_purchase' => $nullableFloat($_POST['max_cashback_per_purchase'] ?? ''),
            'min_redemption_amount' => $nullableFloat($_POST['min_redemption_amount'] ?? ''),
            'max_redemption_percent_of_purchase' => $nullableFloat($_POST['max_redemption_percent_of_purchase'] ?? ''),
            'large_redemption_threshold' => $nullableFloat($_POST['large_redemption_threshold'] ?? ''),
            'birthday_bonus_amount' => \parse_money_input($_POST['birthday_bonus_amount'] ?? '0'),
            'referral_bonus_amount' => \parse_money_input($_POST['referral_bonus_amount'] ?? '0'),
            'duplicate_purchase_window_minutes' => max(0, (int) ($_POST['duplicate_purchase_window_minutes'] ?? 5)),
            'updated_at' => $now,
        ]);

        // Cashback expiry period (0 = never expires) and how early the warning SMS goes out.
        $expirySaved = $repo->updateExpirySettings(
            max(0, (int) \normalize_digits((string) ($_POST['cashback_expiry_months'] ?? '0'))),
            max(1, (int) \normalize_digits((string) ($_POST['cashback_expiry_warning_days'] ?? '30')))
        );

        // Try to save menu visibility
        $menusSaved = $repo->updateEnabledMenus($enabledMenusJson);

        // System name (migration 030); ignored when the column does not exist yet.
        $repo->updatePanelTitle((string) ($_POST['panel_title'] ?? ''));

        (new ActivityLogger())->log('settings_update', 'تنظیمات کش‌بک به‌روزرسانی شد.');

        if (!$expirySaved) {
            Flash::set('warning', 'تنظیمات ذخیره شد، اما ستون‌های انقضای کش‌بک در دیتابیس وجود ندارد. لطفاً روی سرور دستور php database/migrate.php را اجرا کنید، سپس دوباره ذخیره کنید.');
            \redirect('/admin/cashback-settings');
            return;
        }

        if ($menusSaved) {
            Flash::set('success', 'تنظیمات ذخیره شد. برای دیدن تغییرات منوها، صفحه را کامل رفرش کنید (Ctrl + Shift + R).');
        } else {
            Flash::set('warning', 'تنظیمات ذخیره شد، اما ستون کنترل منوها در دیتابیس وجود ندارد. لطفاً روی سرور دستور php database/migrate.php را اجرا کنید، سپس دوباره ذخیره کنید.');
        }

        \redirect('/admin/cashback-settings');
    }
}
