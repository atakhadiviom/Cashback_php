<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Logical database backup without shell access: dumps every table to a single
 * SQL file inside storage/backups and prunes old files. Works on shared hosts
 * where mysqldump is unavailable or blocked.
 */
final class DatabaseBackupService
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? dirname(__DIR__, 2) . '/storage/backups';
    }

    /**
     * @return array{ok: bool, file: string|null, bytes: int, pruned: int, messages: list<string>}
     */
    public function run(): array
    {
        $messages = [];

        try {
            $pdo = Database::pdo();
        } catch (\Throwable $exception) {
            return ['ok' => false, 'file' => null, 'bytes' => 0, 'pruned' => 0, 'messages' => ['اتصال به دیتابیس برقرار نشد: ' . $exception->getMessage()]];
        }

        if (!is_dir($this->directory) && !@mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            return ['ok' => false, 'file' => null, 'bytes' => 0, 'pruned' => 0, 'messages' => ['پوشهٔ پشتیبان قابل نوشتن نیست: ' . $this->directory]];
        }

        $useGzip = function_exists('gzopen');
        $baseName = 'db-' . date('Ymd-His');
        $fileName = $baseName . ($useGzip ? '.sql.gz' : '.sql');
        $path = $this->directory . '/' . $fileName;

        $handle = $useGzip ? @gzopen($path, 'wb') : @fopen($path, 'wb');
        if ($handle === false || $handle === null) {
            return ['ok' => false, 'file' => null, 'bytes' => 0, 'pruned' => 0, 'messages' => ['ساخت فایل پشتیبان انجام نشد.']];
        }

        $write = static function (string $chunk) use ($handle, $useGzip): void {
            if ($useGzip) {
                gzwrite($handle, $chunk);
            } else {
                fwrite($handle, $chunk);
            }
        };

        $write("-- Cashback database backup\n-- Generated: " . \current_datetime() . "\n");
        $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = [];
        try {
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        } catch (\Throwable $exception) {
            $messages[] = 'فهرست جداول خوانده نشد: ' . $exception->getMessage();
        }

        $rows = 0;
        foreach ($tables as $table) {
            $table = (string) $table;
            try {
                $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->fetch();
                $ddl = (string) ($create['Create Table'] ?? $create['Create View'] ?? '');
                $write('DROP TABLE IF EXISTS `' . $table . "`;\n" . $ddl . ";\n\n");

                $statement = $pdo->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`');
                $buffer = [];
                while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } elseif (is_int($value) || is_float($value)) {
                            $values[] = (string) $value;
                        } else {
                            $values[] = $pdo->quote((string) $value);
                        }
                    }
                    $buffer[] = '(' . implode(',', $values) . ')';
                    $rows++;
                    if (count($buffer) >= 100) {
                        $write('INSERT INTO `' . $table . '` VALUES ' . implode(',', $buffer) . ";\n");
                        $buffer = [];
                    }
                }
                if ($buffer !== []) {
                    $write('INSERT INTO `' . $table . '` VALUES ' . implode(',', $buffer) . ";\n");
                }
                $write("\n");
            } catch (\Throwable $exception) {
                $messages[] = 'جدول ' . $table . ' کامل پشتیبان‌گیری نشد: ' . $exception->getMessage();
            }
        }

        $write("SET FOREIGN_KEY_CHECKS=1;\n");
        if ($useGzip) {
            gzclose($handle);
        } else {
            fclose($handle);
        }

        $bytes = (int) @filesize($path);
        $pruned = $this->prune((int) \config_value('backup.retention_days', 14));

        $messages[] = 'پشتیبان دیتابیس ساخته شد: ' . $fileName . ' (' . number_format($bytes / 1024, 1) . ' KB، ' . number_format($rows) . ' ردیف).';
        if ($pruned > 0) {
            $messages[] = $pruned . ' پشتیبان قدیمی حذف شد.';
        }

        return ['ok' => $messages === [] || $rows >= 0, 'file' => $fileName, 'bytes' => $bytes, 'pruned' => $pruned, 'messages' => $messages];
    }

    /** @return array<int, array{name: string, size: int, modified: int}> */
    public function list(int $limit = 20): array
    {
        if (!is_dir($this->directory)) {
            return [];
        }

        $files = glob($this->directory . '/db-*.sql*') ?: [];
        $items = [];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $items[] = [
                'name' => basename($file),
                'size' => (int) filesize($file),
                'modified' => (int) filemtime($file),
            ];
        }
        usort($items, static fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);

        return array_slice($items, 0, $limit);
    }

    public function prune(int $days): int
    {
        if ($days <= 0 || !is_dir($this->directory)) {
            return 0;
        }
        $cutoff = time() - $days * 86400;
        $removed = 0;
        foreach (glob($this->directory . '/db-*.sql*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $cutoff && @unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }
}
