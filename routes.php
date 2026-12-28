<?php

declare(strict_types=1);

use App\Controllers\Admin\ActivityLogController;
use App\Controllers\Admin\AppUpdateController;
use App\Controllers\Admin\ApiKeyController;
use App\Controllers\Admin\CashbackSettingsController;
use App\Controllers\Admin\CpanelSettingsController;
use App\Controllers\Admin\CronController as AdminCronController;
use App\Controllers\Admin\CustomerImportController;
use App\Controllers\Admin\ClubReminderController;
use App\Controllers\Admin\ClubCampaignController;
use App\Controllers\Admin\ClubSettingsController;
use App\Controllers\Admin\FestivalController;
use App\Controllers\Admin\LoyaltyController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\SystemStatusController;
use App\Controllers\Admin\UserController;
use App\Controllers\AuthController;
use App\Controllers\ContractRenewalController;
use App\Controllers\CronController;
use App\Controllers\CustomerController;
use App\Controllers\CustomerGroupController;
use App\Controllers\CustomerTagController;
use App\Controllers\ClubDashboardController;
use App\Controllers\SegmentController;
use App\Controllers\ReportClubController;
use App\Controllers\DashboardController;
use App\Controllers\DueDateController;
use App\Controllers\FollowupController;
use App\Controllers\FollowupNoteController;
use App\Controllers\GuideController;
use App\Controllers\HealthController;
use App\Controllers\PortalController;
use App\Controllers\PurchaseController;
use App\Controllers\PurchaseVoidController;
use App\Controllers\ReminderController;
use App\Controllers\ReportController;
use App\Controllers\ServiceRecordController;
use App\Controllers\SmsController;
use App\Controllers\WalletController;
use App\Core\Router;

$router = new Router();

$router->get('/', [DashboardController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/login', [AuthController::class, 'login'], false);
$router->get('/healthz', [HealthController::class, 'index'], false);
$router->post('/login', [AuthController::class, 'authenticate'], false);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/internal/cron', [CronController::class, 'run'], false);
$router->get('/guide', [GuideController::class, 'index']);

$router->get('/portal', [PortalController::class, 'index'], false);
$router->post('/portal', [PortalController::class, 'requestOtp'], false);
$router->get('/portal/verify', [PortalController::class, 'verifyForm'], false);
$router->post('/portal/verify', [PortalController::class, 'verify'], false);
$router->get('/portal/dashboard', [PortalController::class, 'dashboard'], false);
$router->post('/portal/logout', [PortalController::class, 'logout'], false);

$router->get('/customers', [CustomerController::class, 'index']);
$router->get('/customers/search', [CustomerController::class, 'searchJson']);
$router->get('/customers/create', [CustomerController::class, 'create']);
$router->post('/customers/create', [CustomerController::class, 'store']);
$router->get('/customers/edit', [CustomerController::class, 'edit']);
$router->post('/customers/edit', [CustomerController::class, 'update']);
$router->get('/customers/show', [CustomerController::class, 'show']);
$router->get('/customers/export', [CustomerController::class, 'export'], true, null, 'export');
$router->post('/customers/delete', [CustomerController::class, 'delete'], true, 'admin');
$router->post('/customers/anonymize', [CustomerController::class, 'anonymize'], true, 'admin');

$router->get('/purchases/create', [PurchaseController::class, 'create'], true, null, 'purchase');
$router->post('/purchases/create', [PurchaseController::class, 'store'], true, null, 'purchase');
$router->post('/purchases/void', [PurchaseVoidController::class, 'store'], true, null, 'void_purchase');

$router->get('/wallet/reduce', [WalletController::class, 'reduce'], true, null, 'reduce_wallet');
$router->post('/wallet/reduce', [WalletController::class, 'store'], true, null, 'reduce_wallet');

$router->get('/services', [ServiceRecordController::class, 'index']);
$router->get('/services/show', [ServiceRecordController::class, 'show']);
$router->get('/services/create', [ServiceRecordController::class, 'create']);
$router->post('/services/create', [ServiceRecordController::class, 'store']);
$router->get('/services/edit', [ServiceRecordController::class, 'edit']);
$router->post('/services/edit', [ServiceRecordController::class, 'update']);

$router->get('/followups', [FollowupController::class, 'index']);
$router->get('/followups/create', [FollowupController::class, 'create']);
$router->post('/followups/create', [FollowupController::class, 'store']);
$router->get('/followups/edit', [FollowupController::class, 'edit']);
$router->post('/followups/edit', [FollowupController::class, 'update']);
$router->get('/followups/show', [FollowupController::class, 'show']);
$router->post('/followups/delete', [FollowupController::class, 'delete'], true, 'admin');
$router->get('/followups/attachment', [FollowupController::class, 'attachment']);

// --- manager/supervisor notes on follow-ups (notification flow for operators)
$router->get('/followups/notes', [FollowupNoteController::class, 'index']);
$router->post('/followups/notes', [FollowupNoteController::class, 'store']);
$router->post('/followups/notes/done', [FollowupNoteController::class, 'done']);
$router->post('/followups/notes/delete', [FollowupNoteController::class, 'delete'], true, 'admin');

$router->get('/reminders', [ReminderController::class, 'index']);
$router->post('/reminders/mark-seen', [ReminderController::class, 'markSeen']);
$router->post('/reminders/mark-done', [ReminderController::class, 'markDone']);

$router->get('/due-dates', [DueDateController::class, 'index']);
$router->get('/due-dates/create', [DueDateController::class, 'create']);
$router->post('/due-dates/create', [DueDateController::class, 'store']);
$router->get('/due-dates/edit', [DueDateController::class, 'edit']);
$router->post('/due-dates/edit', [DueDateController::class, 'update']);
$router->post('/due-dates/delete', [DueDateController::class, 'delete']);
$router->get('/due-dates/export', [DueDateController::class, 'export'], true, null, 'export');
$router->get('/due-dates/print', [DueDateController::class, 'print'], true, null, 'export');

$router->get('/contract-renewals', [ContractRenewalController::class, 'index']);
$router->get('/contract-renewals/create', [ContractRenewalController::class, 'create']);
$router->post('/contract-renewals/create', [ContractRenewalController::class, 'store']);

$router->get('/reports', [ReportController::class, 'index']);
$router->get('/reports/export', [ReportController::class, 'export'], true, null, 'export');
$router->get('/reports/services-export', [ReportController::class, 'exportServices'], true, null, 'export');
$router->get('/reports/crm', [ReportController::class, 'crm']);
$router->get('/reports/crm/export', [ReportController::class, 'exportCrm'], true, null, 'export');
$router->get('/reports/crm/print', [ReportController::class, 'crmPrint'], true, null, 'export');
$router->get('/sms/logs', [SmsController::class, 'logs']);

$router->get('/admin/users', [UserController::class, 'index'], true, 'admin');
$router->get('/admin/users/create', [UserController::class, 'create'], true, 'admin');
$router->post('/admin/users/create', [UserController::class, 'store'], true, 'admin');
$router->get('/admin/users/edit', [UserController::class, 'edit'], true, 'admin');
$router->post('/admin/users/edit', [UserController::class, 'update'], true, 'admin');
$router->get('/admin/activity-logs', [ActivityLogController::class, 'index'], true, 'admin');
$router->get('/admin/system-status', [SystemStatusController::class, 'index'], true, 'admin');
$router->get('/admin/sms-settings', [SettingsController::class, 'edit'], true, 'admin');
$router->post('/admin/sms-settings', [SettingsController::class, 'update'], true, 'admin');
$router->post('/admin/sms-settings/test', [SettingsController::class, 'test'], true, 'admin');
$router->post('/sms/logs/retry', [SmsController::class, 'retryUnsent'], true, 'admin');
$router->get('/admin/cpanel-settings', [CpanelSettingsController::class, 'edit'], true, 'admin', 'manage_settings');
$router->post('/admin/cpanel-settings', [CpanelSettingsController::class, 'update'], true, 'admin', 'manage_settings');
$router->post('/admin/cpanel-settings/setup-cron', [CpanelSettingsController::class, 'setupCron'], true, 'admin', 'manage_settings');
$router->post('/admin/cron/run', [AdminCronController::class, 'run'], true, 'admin');
$router->post('/admin/cron/setup-cpanel', [SystemStatusController::class, 'setupCpanelCron'], true, 'admin');
$router->post('/admin/migrations/run', [SystemStatusController::class, 'runMigrations'], true, 'admin');
$router->post('/admin/system-status/clear-cache', [SystemStatusController::class, 'clearCache'], true, 'admin');
$router->post('/admin/system-status/backup', [SystemStatusController::class, 'backupDatabase'], true, 'admin');
$router->post('/admin/system-status/restore', [SystemStatusController::class, 'restoreDatabase'], true, 'admin');
$router->get('/admin/cashback-settings', [CashbackSettingsController::class, 'edit'], true, 'admin');
$router->post('/admin/cashback-settings', [CashbackSettingsController::class, 'update'], true, 'admin');
$router->post('/admin/company-name', [CashbackSettingsController::class, 'updateName'], true, 'admin');
$router->get('/admin/customers/import', [CustomerImportController::class, 'form'], true, 'admin');
$router->post('/admin/customers/import', [CustomerImportController::class, 'import'], true, 'admin');
$router->get('/admin/loyalty', [LoyaltyController::class, 'index'], true, 'admin');
$router->post('/admin/loyalty/tiers', [LoyaltyController::class, 'storeTier'], true, 'admin');
$router->post('/admin/loyalty/tiers/edit', [LoyaltyController::class, 'updateTier'], true, 'admin');
$router->post('/admin/loyalty/tiers/delete', [LoyaltyController::class, 'deleteTier'], true, 'admin');
$router->post('/admin/loyalty/recalculate', [LoyaltyController::class, 'recalculate'], true, 'admin');
$router->post('/admin/loyalty/promotions', [LoyaltyController::class, 'storePromotion'], true, 'admin');
$router->post('/admin/loyalty/promotions/edit', [LoyaltyController::class, 'updatePromotion'], true, 'admin');
$router->post('/admin/loyalty/promotions/delete', [LoyaltyController::class, 'deletePromotion'], true, 'admin');

// --- customer club: dashboard, segmentation, tags, settings, scheduled reminders
$router->get('/club', [ClubDashboardController::class, 'index']);
$router->get('/club/segments', [SegmentController::class, 'index']);
$router->post('/club/segments/refresh', [SegmentController::class, 'refresh']);
$router->get('/customers/tags', [CustomerTagController::class, 'index']);
$router->post('/customers/tags', [CustomerTagController::class, 'store']);
$router->post('/customers/tags/edit', [CustomerTagController::class, 'update']);
$router->post('/customers/tags/delete', [CustomerTagController::class, 'delete']);

$router->get('/customers/groups', [CustomerGroupController::class, 'index']);
$router->post('/customers/groups', [CustomerGroupController::class, 'store']);
$router->get('/customers/groups/show', [CustomerGroupController::class, 'show']);
$router->post('/customers/groups/update', [CustomerGroupController::class, 'update']);
$router->post('/customers/groups/delete', [CustomerGroupController::class, 'delete']);
$router->post('/customers/groups/add-member', [CustomerGroupController::class, 'addMember']);
$router->post('/customers/groups/add-bulk', [CustomerGroupController::class, 'addBulk']);
$router->post('/customers/groups/remove-member', [CustomerGroupController::class, 'removeMember']);
$router->post('/customers/groups/send', [CustomerGroupController::class, 'send']);
$router->get('/admin/club', [ClubSettingsController::class, 'edit'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club', [ClubSettingsController::class, 'update'], true, 'admin', 'manage_loyalty');
$router->get('/admin/club/suggest-thresholds', [SegmentController::class, 'suggest'], true, 'admin', 'manage_loyalty');
$router->get('/admin/club-reminders', [ClubReminderController::class, 'index'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/store', [ClubReminderController::class, 'store'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/update', [ClubReminderController::class, 'update'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/toggle', [ClubReminderController::class, 'toggle'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/delete', [ClubReminderController::class, 'delete'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/plan', [ClubReminderController::class, 'plan'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/dispatch', [ClubReminderController::class, 'dispatch'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/campaign', [ClubReminderController::class, 'campaign'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-reminders/test', [ClubReminderController::class, 'test'], true, 'admin', 'manage_loyalty');

$router->get('/admin/club-campaigns', [ClubCampaignController::class, 'index'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-campaigns/store', [ClubCampaignController::class, 'store'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-campaigns/send-now', [ClubCampaignController::class, 'sendNow'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-campaigns/cancel', [ClubCampaignController::class, 'cancel'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-campaigns/delete', [ClubCampaignController::class, 'delete'], true, 'admin', 'manage_loyalty');
$router->post('/admin/club-campaigns/run', [ClubCampaignController::class, 'run'], true, 'admin', 'manage_loyalty');

// --- festivals / special-discount campaigns
$router->get('/admin/festivals', [FestivalController::class, 'index'], true, 'admin', 'manage_loyalty');
$router->post('/admin/festivals', [FestivalController::class, 'store'], true, 'admin', 'manage_loyalty');
$router->post('/admin/festivals/send', [FestivalController::class, 'send'], true, 'admin', 'manage_loyalty');
$router->post('/admin/festivals/cancel', [FestivalController::class, 'cancel'], true, 'admin', 'manage_loyalty');
$router->post('/admin/festivals/delete', [FestivalController::class, 'delete'], true, 'admin', 'manage_loyalty');
$router->get('/admin/festivals/preview', [FestivalController::class, 'preview'], true, 'admin', 'manage_loyalty');

// --- customer club reports
$router->get('/reports/club/purchases', [ReportClubController::class, 'purchases']);
$router->get('/reports/club/tiers', [ReportClubController::class, 'tiers']);
$router->get('/reports/club/liability', [ReportClubController::class, 'liability']);
$router->get('/reports/club/earn-redeem', [ReportClubController::class, 'earnRedeem']);
$router->get('/reports/club/leads', [ReportClubController::class, 'leads']);
$router->get('/reports/club/reminders', [ReportClubController::class, 'reminders']);
$router->get('/reports/club/export', [ReportClubController::class, 'export'], true, null, 'export');
$router->get('/admin/api-keys', [ApiKeyController::class, 'index'], true, 'admin');
$router->post('/admin/api-keys', [ApiKeyController::class, 'store'], true, 'admin');
$router->post('/admin/api-keys/deactivate', [ApiKeyController::class, 'deactivate'], true, 'admin');
$router->post('/admin/api-keys/scopes', [ApiKeyController::class, 'updateScopes'], true, 'admin');
$router->get('/admin/app-update', [AppUpdateController::class, 'index'], true, 'admin');
$router->post('/admin/app-update', [AppUpdateController::class, 'update'], true, 'admin');

return $router;
