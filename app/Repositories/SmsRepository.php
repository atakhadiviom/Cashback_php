<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SmsRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    public function settings(): array
    {
        $row = $this->pdo->query('SELECT * FROM sms_settings WHERE id = 1')->fetch();
        return $row ?: [];
    }

    public function updateSettings(array $data, bool $updateToken): void
    {
        if (!$updateToken) {
            $current = $this->settings();
            $data['api_token'] = (string) ($current['api_token'] ?? '');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO sms_settings (
                id, api_token, sender_number, sms_enabled, purchase_sms_enabled, birthday_sms_enabled,
                wallet_reduction_sms_enabled, welcome_sms_enabled, service_sms_enabled, contract_renewal_sms_enabled,
                due_date_sms_enabled, due_date_reminder_sms_enabled, cashback_expiry_sms_enabled,
                purchase_template, birthday_template,
                wallet_reduction_template, welcome_template, service_template, contract_renewal_template,
                due_date_template, due_date_reminder_template, cashback_expiry_template, updated_at
            ) VALUES (
                1, :api_token, :sender_number, :sms_enabled, :purchase_sms_enabled, :birthday_sms_enabled,
                :wallet_reduction_sms_enabled, :welcome_sms_enabled, :service_sms_enabled, :contract_renewal_sms_enabled,
                :due_date_sms_enabled, :due_date_reminder_sms_enabled, :cashback_expiry_sms_enabled,
                :purchase_template, :birthday_template,
                :wallet_reduction_template, :welcome_template, :service_template, :contract_renewal_template,
                :due_date_template, :due_date_reminder_template, :cashback_expiry_template, :updated_at
            )
            ON DUPLICATE KEY UPDATE
                api_token = VALUES(api_token),
                sender_number = VALUES(sender_number),
                sms_enabled = VALUES(sms_enabled),
                purchase_sms_enabled = VALUES(purchase_sms_enabled),
                birthday_sms_enabled = VALUES(birthday_sms_enabled),
                wallet_reduction_sms_enabled = VALUES(wallet_reduction_sms_enabled),
                welcome_sms_enabled = VALUES(welcome_sms_enabled),
                service_sms_enabled = VALUES(service_sms_enabled),
                contract_renewal_sms_enabled = VALUES(contract_renewal_sms_enabled),
                due_date_sms_enabled = VALUES(due_date_sms_enabled),
                due_date_reminder_sms_enabled = VALUES(due_date_reminder_sms_enabled),
                cashback_expiry_sms_enabled = VALUES(cashback_expiry_sms_enabled),
                purchase_template = VALUES(purchase_template),
                birthday_template = VALUES(birthday_template),
                wallet_reduction_template = VALUES(wallet_reduction_template),
                welcome_template = VALUES(welcome_template),
                service_template = VALUES(service_template),
                contract_renewal_template = VALUES(contract_renewal_template),
                due_date_template = VALUES(due_date_template),
                due_date_reminder_template = VALUES(due_date_reminder_template),
                cashback_expiry_template = VALUES(cashback_expiry_template),
                updated_at = VALUES(updated_at)'
        );
        $stmt->execute($data);
    }

    /**
     * Saves the wallet top-up event settings separately, so the main SMS form
     * keeps working on a database where migration 029 has not been applied yet.
     */
    public function updateWalletCreditSettings(int $enabled, string $template): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE sms_settings SET wallet_credit_sms_enabled = :enabled, wallet_credit_template = :template, updated_at = :updated_at WHERE id = 1'
            );
            $stmt->execute([
                'enabled' => $enabled,
                'template' => $template,
                'updated_at' => \current_datetime(),
            ]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function logPending(?int $customerId, string $phone, string $eventType, string $message, string $provider = 'ippanel'): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO sms_logs (customer_id, phone_number, event_type, message, provider, status, created_at) VALUES (:customer_id, :phone_number, :event_type, :message, :provider, "pending", :created_at)');
        $stmt->execute([
            'customer_id' => $customerId,
            'phone_number' => $phone,
            'event_type' => $eventType,
            'message' => $message,
            'provider' => $provider,
            'created_at' => \current_datetime(),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Saves the SMS provider (ippanel | maxsms) without touching the rest of the form. */
    public function updateProvider(string $provider): bool
    {
        $provider = in_array($provider, ['ippanel', 'maxsms'], true) ? $provider : 'ippanel';
        try {
            $stmt = $this->pdo->prepare('UPDATE sms_settings SET sms_provider = :provider, updated_at = :updated_at WHERE id = 1');
            $stmt->execute(['provider' => $provider, 'updated_at' => \current_datetime()]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Puts pending/failed messages from the last 7 days back into the retry
     * queue so they are sent again with the currently selected provider
     * (e.g. after switching to MaxSMS). Older messages are left alone so
     * customers do not receive stale notifications.
     *
     * @return int number of messages queued
     */
    public function requeueUnsent(int $limit = 25): int
    {
        $limit = max(1, $limit);
        $rows = $this->pdo->query("SELECT id FROM sms_logs WHERE status IN ('pending', 'failed') AND created_at >= (NOW() - INTERVAL 7 DAY) ORDER BY id ASC LIMIT " . $limit)->fetchAll();
        if (!$rows) {
            return 0;
        }
        $stmt = $this->pdo->prepare("UPDATE sms_logs SET status = 'pending', retry_count = 0, next_retry_at = :now WHERE id = :id");
        $now = \current_datetime();
        foreach ($rows as $row) {
            $stmt->execute(['now' => $now, 'id' => (int) $row['id']]);
        }

        return count($rows);
    }

    public function updateLog(int $id, string $status, string $response): void
    {
        $stmt = $this->pdo->prepare('UPDATE sms_logs SET status = :status, provider_response = :provider_response, sent_at = :sent_at, next_retry_at = NULL WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'provider_response' => $response,
            'sent_at' => $status === 'sent' ? \current_datetime() : null,
            'id' => $id,
        ]);
    }

    public function scheduleRetry(int $id, string $response, int $retryCount = 1): void
    {
        $maxRetries = 3;
        if ($retryCount >= $maxRetries) {
            $this->updateLog($id, 'failed', $response);
            return;
        }
        $delayMinutes = min(60, (int) pow(2, $retryCount) * 5);
        $next = date('Y-m-d H:i:s', time() + $delayMinutes * 60);
        $stmt = $this->pdo->prepare(
            'UPDATE sms_logs SET status = :status, provider_response = :provider_response, retry_count = :retry_count, next_retry_at = :next_retry_at WHERE id = :id'
        );
        $stmt->execute([
            'status' => 'pending',
            'provider_response' => $response,
            'retry_count' => $retryCount,
            'next_retry_at' => $next,
            'id' => $id,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function dueForRetry(): array
    {
        // Only recent messages: retrying week-old notifications would surprise customers.
        $stmt = $this->pdo->prepare(
            "SELECT * FROM sms_logs WHERE status = 'pending' AND next_retry_at IS NOT NULL AND next_retry_at <= :now AND retry_count < 3 AND created_at >= (NOW() - INTERVAL 7 DAY) ORDER BY id ASC LIMIT 50"
        );
        $stmt->execute(['now' => \current_datetime()]);
        return $stmt->fetchAll();
    }

    public function search(array $filters): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['event_type'])) {
            $where[] = 's.event_type = :event_type';
            $params['event_type'] = $filters['event_type'];
        }
        if (!empty($filters['status'])) {
            $where[] = 's.status = :status';
            $params['status'] = $filters['status'];
        }
        $sql = 'SELECT s.*, c.first_name, c.last_name FROM sms_logs s LEFT JOIN customers c ON c.id = s.customer_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY s.id DESC LIMIT 300';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function insertBirthdayHistory(int $customerId, int $year, ?int $smsLogId): void
    {
        $stmt = $this->pdo->prepare('INSERT IGNORE INTO birthday_sms_history (customer_id, sent_year, sms_log_id, created_at) VALUES (:customer_id, :sent_year, :sms_log_id, :created_at)');
        $stmt->execute(['customer_id' => $customerId, 'sent_year' => $year, 'sms_log_id' => $smsLogId, 'created_at' => \current_datetime()]);
    }
}
