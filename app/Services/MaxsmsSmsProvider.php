<?php

declare(strict_types=1);

namespace App\Services;

/**
 * MaxSMS (panelchi) REST API — https://api.panelchi.com
 *
 * Auth:  Authorization: Bearer {api key}
 * Send:  POST /sms/send  { recipients: ["+98..."], sourceNumber, text }
 *
 * The API key is created in the MaxSMS user panel under «وب‌سرویس ← کلیدهای API».
 * The default sender for MaxSMS is 10001.
 */
final class MaxsmsSmsProvider
{
    private const ENDPOINT = 'https://api.panelchi.com/sms/send';

    public function send(array $settings, string $phoneNumber, string $message): array
    {
        $token = trim((string) ($settings['api_token'] ?? ''));
        $sender = trim((string) ($settings['sender_number'] ?? ''));
        if ($sender === '') {
            $sender = '10001';
        }
        if ($token === '') {
            return ['ok' => false, 'response' => 'maxsms api key is empty'];
        }

        $recipient = self::normalizePhone($phoneNumber);

        // Primary field is "text"; some panelchi deployments expect "message".
        // The API answers 422 {"errors":{"recipients":...}} when the recipient
        // list is missing, so recipients is always an array.
        $attempts = [
            ['recipients' => [$recipient], 'sourceNumber' => $sender, 'text' => $message],
            ['recipients' => [$recipient], 'sourceNumber' => $sender, 'message' => $message],
        ];

        $last = ['ok' => false, 'response' => 'maxsms: no response'];
        foreach ($attempts as $payload) {
            $last = $this->post($token, $payload);
            if ($last['ok']) {
                return $last;
            }
            if (!preg_match('/^HTTP (400|422):/', $last['response'])) {
                return $last;
            }
        }

        return $last;
    }

    /** 09151234567 / 989151234567 / +989151234567 → +989151234567 */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', \normalize_digits($phone)) ?? '';
        if ($digits === '') {
            return $phone;
        }
        if (str_starts_with($digits, '0098')) {
            return '+' . substr($digits, 2);
        }
        if (str_starts_with($digits, '98')) {
            return '+' . $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '+98' . substr($digits, 1);
        }
        if (strlen($digits) === 10) {
            return '+98' . $digits;
        }

        return '+' . $digits;
    }

    /** @param array<string, string> $payload */
    private function post(string $token, array $payload): array
    {
        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'response' => $error ?: 'curl failed'];
        }

        $ok = $code >= 200 && $code < 300;
        $body = (string) $response;
        // Some gateways return 200 with {"success": false} / {"status": false}.
        if ($ok) {
            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                if (array_key_exists('success', $decoded) && $decoded['success'] === false) {
                    $ok = false;
                }
                if (array_key_exists('status', $decoded) && $decoded['status'] === false) {
                    $ok = false;
                }
            }
        }

        return ['ok' => $ok, 'response' => 'HTTP ' . $code . ': ' . $body];
    }
}
