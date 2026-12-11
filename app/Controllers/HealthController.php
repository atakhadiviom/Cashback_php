<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

/**
 * Public, database-aware health probe for uptime monitors: /healthz
 * Deliberately returns only a boolean for the database and the app version.
 */
final class HealthController
{
    public function index(): void
    {
        $database = true;
        try {
            Database::pdo()->query('SELECT 1');
        } catch (\Throwable) {
            $database = false;
        }

        http_response_code($database ? 200 : 503);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode([
            'ok' => $database,
            'version' => \app_version(),
            'database' => $database,
            'time' => date('c'),
        ], JSON_UNESCAPED_UNICODE);
    }
}
