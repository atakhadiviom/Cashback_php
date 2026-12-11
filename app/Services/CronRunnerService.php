<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\CashbackSettingsRepository;
use App\Repositories\ContractRenewalSmsRepository;
use App\Repositories\CronStateRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\DueDateRepository;
use App\Repositories\SmsRepository;
use App\Repositories\WalletRepository;

final class CronRunnerService
{
    private CronStateRepository $state;

    public function __construct(?CronStateRepository $state = null)
    {
        $this->state = $state ?? new CronStateRepository();
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runBirthdaySms(): array
    {
        $messages = [];
        $settings = (new SmsRepository())->settings();
        if (empty($settings['sms_enabled']) || empty($settings['birthday_sms_enabled'])) {
            return ['ok' => true, 'messages' => ['Birthday SMS is disabled.']];
        }

        $year = (int) date('Y');
        $customers = (new CustomerRepository())->birthdayTodayWithoutHistory($year);
        if (!$customers) {
            $this->state->markRun('birthday');
            return ['ok' => true, 'messages' => ['No eligible birthday customers today.']];
        }

        $bonus = (float) ((new CashbackSettingsRepository())->settings()['birthday_bonus_amount'] ?? 0);
        $sms = new SmsService();
        $smsRepo = new SmsRepository();
        $customersRepo = new CustomerRepository();

        foreach ($customers as $customer) {
            $logId = $sms->sendEvent('birthday', $customer);
            $smsRepo->insertBirthdayHistory((int) $customer['id'], $year, $logId);

            if ($bonus > 0) {
                $pdo = Database::pdo();
                $pdo->beginTransaction();
                try {
                    $customersRepo->incrementWallet((int) $customer['id'], $bonus);
                    $updated = $customersRepo->find((int) $customer['id']);
                    $walletTxId = (new WalletRepository())->create(
                        (int) $customer['id'],
                        'cashback',
                        $bonus,
                        (float) $updated['wallet_balance'],
                        'پاداش تولد',
                        null,
                        SystemUserService::actorId()
                    );
                    (new CashbackExpiryService())->credit((int) $customer['id'], $bonus, 'birthday', $walletTxId);
                    $stmt = $pdo->prepare('UPDATE birthday_sms_history SET bonus_credited = 1 WHERE customer_id = :cid AND sent_year = :year');
                    $stmt->execute(['cid' => $customer['id'], 'year' => $year]);
                    $pdo->commit();
                    $messages[] = "Birthday bonus credited for customer #{$customer['id']}.";
                } catch (\Throwable $e) {
                    $pdo->rollBack();
                    $messages[] = "Bonus failed for #{$customer['id']}: {$e->getMessage()}";
                }
            }

            $messages[] = "Birthday SMS attempted for customer #{$customer['id']} ({$customer['phone_number']}).";
        }

        $this->state->markRun('birthday');
        return ['ok' => true, 'messages' => $messages];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runContractRenewalReminders(int $reminderDays = 5): array
    {
        $settings = (new SmsRepository())->settings();
        if (empty($settings['sms_enabled']) || empty($settings['contract_renewal_sms_enabled'])) {
            return ['ok' => true, 'messages' => ['Contract renewal SMS is disabled.']];
        }

        $customers = (new CustomerRepository())->dueForContractRenewal($reminderDays);
        if (!$customers) {
            $this->state->markRun('contract_renewal');
            return ['ok' => true, 'messages' => ['No eligible contract renewals today.']];
        }

        $sms = new SmsService();
        $history = new ContractRenewalSmsRepository();
        $messages = [];

        foreach ($customers as $customer) {
            $customerId = (int) $customer['id'];
            $contractEndsAt = (string) $customer['contract_ends_at'];
            if ($history->exists($customerId, $contractEndsAt, $reminderDays)) {
                $messages[] = "Skipping customer #{$customerId}: reminder already sent.";
                continue;
            }
            $logId = $sms->sendEvent('contract_renewal', $customer);
            $history->insert($customerId, $contractEndsAt, $reminderDays, $logId);
            $messages[] = "Contract renewal SMS attempted for customer #{$customerId} ({$customer['phone_number']}).";
        }

        $this->state->markRun('contract_renewal');
        return ['ok' => true, 'messages' => $messages];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runDueDateStatusUpdate(): array
    {
        $count = (new DueDateRepository())->markOverduePending();
        $this->state->markRun('due_date_status');
        return ['ok' => true, 'messages' => ["Marked {$count} due dates as overdue."]];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runDueDateReminders(): array
    {
        $this->runDueDateStatusUpdate();
        $result = (new DueDateSmsService())->runReminders();
        $this->state->markRun('due_date_reminders');
        return $result;
    }

    /**
     * Expire unspent cashback that is past its date, then warn everyone whose cashback
     * expires within the warning window (one month by default).
     *
     * @return array{ok: bool, messages: string[]}
     */
    public function runCashbackExpiry(): array
    {
        $service = new CashbackExpiryService();
        $messages = array_merge(
            $service->runExpiry()['messages'],
            $service->runExpiryWarnings()['messages']
        );
        $this->state->markRun('cashback_expiry');

        return ['ok' => true, 'messages' => $messages];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runSmsRetry(): array
    {
        $count = (new SmsService())->retryPending();
        $this->state->markRun('sms_retry');
        return ['ok' => true, 'messages' => ["Retried {$count} SMS messages."]];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runClubPlan(): array
    {
        $result = (new ClubReminderService())->plan();
        $this->state->markRun('club_plan');

        return ['ok' => $result['ok'], 'messages' => $result['messages']];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runClubReminders(): array
    {
        $messages = [];
        $campaigns = (new ClubCampaignService())->planDue();
        foreach ($campaigns['messages'] as $message) {
            $messages[] = $message;
        }

        $result = (new ClubReminderService())->dispatch(100);
        foreach ($result['messages'] as $message) {
            $messages[] = $message;
        }
        (new ClubCampaignService())->closeFinished();
        $this->state->markRun('club_reminders');

        return ['ok' => $result['ok'], 'messages' => $messages];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runTierRefresh(): array
    {
        $result = (new CustomerTierService())->recomputeAll();
        (new SegmentService())->refreshIfStale();
        $this->state->markRun('tier_refresh');

        return ['ok' => true, 'messages' => [
            'سطح مشتریان: ' . (int) $result['changed'] . ' تغییر از ' . (int) $result['processed'] . ' مشتری بازمحاسبه شد.',
        ]];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runSegmentRefresh(): array
    {
        $result = (new SegmentService())->refreshIfStale();
        $this->state->markRun('segment_refresh');
        if ($result === null) {
            return ['ok' => true, 'messages' => []];
        }

        return ['ok' => true, 'messages' => [
            'بخش‌بندی RFM: ' . (int) $result['saved'] . ' مشتری به‌روزرسانی شد.',
        ]];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runFestivalSend(): array
    {
        $result = (new FestivalService())->dispatchDue();
        $this->state->markRun('festival_send');

        return ['ok' => true, 'messages' => [
            'جشنواره‌ها: ' . (int) $result['festivals'] . ' جشنواره، ' . (int) $result['sent'] . ' پیامک ارسال شد.',
        ]];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runDatabaseBackup(): array
    {
        $result = (new DatabaseBackupService())->run();
        $this->state->markRun('db_backup');

        return ['ok' => $result['ok'], 'messages' => $result['messages']];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runLogPrune(): array
    {
        $days = max(30, (int) \config_value('logs.retention_days', 180));
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        $pdo = \App\Core\Database::pdo();
        $removed = 0;

        foreach (['activity_logs', 'sms_logs', 'login_attempts'] as $table) {
            try {
                $statement = $pdo->prepare('DELETE FROM ' . $table . ' WHERE created_at < :cutoff LIMIT 20000');
                $statement->execute(['cutoff' => $cutoff]);
                $removed += $statement->rowCount();
            } catch (\Throwable) {
            }
        }

        $this->state->markRun('log_prune');

        return ['ok' => true, 'messages' => ['لاگ‌های قدیمی‌تر از ' . $days . ' روز: ' . $removed . ' ردیف حذف شد.']];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runDailyTasks(): array
    {
        $messages = [];
        $tasks = [
            'birthday' => fn (): array => $this->runBirthdaySms(),
            'contract_renewal' => fn (): array => $this->runContractRenewalReminders(),
            'due_date_reminders' => fn (): array => $this->runDueDateReminders(),
            'cashback_expiry' => fn (): array => $this->runCashbackExpiry(),
            'tier_refresh' => fn (): array => $this->runTierRefresh(),
            'club_plan' => fn (): array => $this->runClubPlan(),
            'db_backup' => fn (): array => $this->runDatabaseBackup(),
            'log_prune' => fn (): array => $this->runLogPrune(),
        ];

        foreach ($tasks as $task => $run) {
            if (!$this->state->shouldRunDaily($task)) {
                continue;
            }
            $messages = array_merge($messages, $run()['messages']);
        }

        return ['ok' => true, 'messages' => $messages];
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runTask(string $task): array
    {
        return match ($task) {
            'birthday' => $this->runBirthdaySms(),
            'contract_renewal' => $this->runContractRenewalReminders(),
            'due_date_status' => $this->runDueDateStatusUpdate(),
            'due_date_reminders' => $this->runDueDateReminders(),
            'cashback_expiry' => $this->runCashbackExpiry(),
            'sms_retry' => $this->runSmsRetry(),
            'club_plan' => $this->runClubPlan(),
            'club_reminders' => $this->runClubReminders(),
            'tier_refresh' => $this->runTierRefresh(),
            'segment_refresh' => $this->runSegmentRefresh(),
            'festival_send' => $this->runFestivalSend(),
            'db_backup' => $this->runDatabaseBackup(),
            'log_prune' => $this->runLogPrune(),
            'all' => $this->runAll(),
            default => ['ok' => false, 'messages' => ['Unknown cron task.']],
        };
    }

    /** @return array{ok: bool, messages: string[]} */
    public function runAll(): array
    {
        $messages = [];
        foreach ([$this->runDailyTasks(), $this->runSmsRetry()] as $result) {
            $messages = array_merge($messages, $result['messages']);
        }

        // Interval tasks: a single "all" cron (every 15 minutes) covers them too.
        $minutes = (int) \config_value('cron.sms_retry_interval_minutes', 15);
        $intervalTasks = [
            'club_reminders' => fn (): array => $this->runClubReminders(),
            'festival_send' => fn (): array => $this->runFestivalSend(),
        ];
        foreach ($intervalTasks as $task => $run) {
            if (!$this->state->shouldRunInterval($task, $minutes)) {
                continue;
            }
            $messages = array_merge($messages, $run()['messages']);
        }

        return ['ok' => true, 'messages' => $messages];
    }

    /** Run due tasks when an admin opens the dashboard (no server cron required). */
    public function maybeRunFromDashboard(): array
    {
        if (!(bool) \config_value('cron.dashboard_auto_run', true)) {
            return ['ok' => true, 'messages' => []];
        }

        $messages = [];
        if ($this->state->shouldRunDaily('birthday')) {
            $messages = array_merge($messages, $this->runBirthdaySms()['messages']);
        }
        if ($this->state->shouldRunDaily('contract_renewal')) {
            $messages = array_merge($messages, $this->runContractRenewalReminders()['messages']);
        }
        if ($this->state->shouldRunDaily('due_date_reminders')) {
            $messages = array_merge($messages, $this->runDueDateReminders()['messages']);
        }
        if ($this->state->shouldRunDaily('cashback_expiry')) {
            $messages = array_merge($messages, $this->runCashbackExpiry()['messages']);
        }

        $retryMinutes = (int) \config_value('cron.sms_retry_interval_minutes', 15);
        if ($this->state->shouldRunInterval('sms_retry', $retryMinutes)) {
            $messages = array_merge($messages, $this->runSmsRetry()['messages']);
        }
        if ($this->state->shouldRunDaily('tier_refresh')) {
            $messages = array_merge($messages, $this->runTierRefresh()['messages']);
        }
        if ($this->state->shouldRunDaily('club_plan')) {
            $messages = array_merge($messages, $this->runClubPlan()['messages']);
        }
        if ($this->state->shouldRunInterval('club_reminders', $retryMinutes)) {
            $messages = array_merge($messages, $this->runClubReminders()['messages']);
        }
        if ($this->state->shouldRunInterval('festival_send', $retryMinutes)) {
            $messages = array_merge($messages, $this->runFestivalSend()['messages']);
        }

        return ['ok' => true, 'messages' => $messages];
    }

    public function state(): CronStateRepository
    {
        return $this->state;
    }
}
