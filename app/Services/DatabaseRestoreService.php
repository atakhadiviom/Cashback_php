<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Restores a logical dump produced by DatabaseBackupService (or any compatible
 * SQL dump). Statements are executed one by one with a small tokenizer that
 * understands quoted strings and comments, because PDO cannot run multi
 * statements on every host.
 */
final class DatabaseRestoreService
{
    private const MAX_BYTES = 268435456; // 256 MB

    public function __construct(private ?string $directory = null)
    {
        $this->directory ??= dirname(__DIR__, 2) . '/storage/backups';
    }

    /**
     * Restore one of the files already stored in storage/backups.
     *
     * @return array{ok: bool, statements: int, failed: int, messages: list<string>}
     */
    public function restoreFile(string $fileName): array
    {
        if (!preg_match('/^db-\d{8}-\d{6}\.sql(\.gz)?$/', $fileName)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['نام فایل پشتیبان معتبر نیست.']];
        }

        $path = (string) realpath($this->directory . '/' . $fileName);
        $base = (string) realpath($this->directory);
        if ($path === '' || $base === '' || !str_starts_with($path, $base) || !is_file($path)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['فایل پشتیبان پیدا نشد.']];
        }

        return $this->restorePath($path);
    }

    /**
     * @param array<string, mixed> $file entry of $_FILES
     * @return array{ok: bool, statements: int, failed: int, messages: list<string>}
     */
    public function restoreUploaded(array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => [$this->uploadError($error)]];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['فایل آپلود شده معتبر نیست.']];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['حجم فایل باید بین ۱ بایت و ۲۵۶ مگابایت باشد.']];
        }

        $name = (string) ($file['name'] ?? 'upload.sql');
        if (!preg_match('/\.sql(\.gz)?$/i', $name)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['فقط فایل .sql یا .sql.gz پذیرفته می‌شود.']];
        }

        if (!is_dir($this->directory) && !@mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['پوشهٔ پشتیبان قابل نوشتن نیست.']];
        }

        $target = $this->directory . '/upload-' . date('Ymd-His') . (str_ends_with(strtolower($name), '.gz') ? '.sql.gz' : '.sql');
        if (!@move_uploaded_file($tmp, $target)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['انتقال فایل آپلود شده انجام نشد.']];
        }

        $result = $this->restorePath($target);
        @unlink($target);

        return $result;
    }

    /**
     * @return array{ok: bool, statements: int, failed: int, messages: list<string>}
     */
    public function restorePath(string $path): array
    {
        $messages = [];
        if (!is_file($path) || !is_readable($path)) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['فایل پشتیبان خوانده نشد.']];
        }

        $raw = (string) file_get_contents($path);
        if ($raw === '') {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['فایل پشتیبان خالی است.']];
        }
        if (str_ends_with(strtolower($path), '.gz')) {
            $decoded = @gzdecode($raw);
            if ($decoded === false) {
                return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['فایل gzip خراب است.']];
            }
            $raw = $decoded;
        }

        // Safety net: dump the current state before touching anything.
        $safety = (new DatabaseBackupService($this->directory))->run();
        if (!$safety['ok'] || ($safety['file'] ?? null) === null) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => array_merge(
                ['برای امنیت، بازیابی انجام نشد چون پشتیبانگیری از وضعیت فعلی ممکن نبود.'],
                $safety['messages']
            )];
        }
        $messages[] = 'پشتیبان ایمنی از وضعیت فعلی ساخته شد: ' . (string) $safety['file'];

        $statements = $this->splitStatements($raw);
        if ($statements === []) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['هیچ دستور SQL معتبری در فایل پیدا نشد.']];
        }

        try {
            $pdo = Database::pdo();
        } catch (\Throwable $exception) {
            return ['ok' => false, 'statements' => 0, 'failed' => 0, 'messages' => ['اتصال به دیتابیس برقرار نشد: ' . $exception->getMessage()]];
        }

        $applied = 0;
        $failed = 0;
        $errors = [];
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        } catch (\Throwable) {
        }

        foreach ($statements as $statement) {
            try {
                $pdo->exec($statement);
                $applied++;
            } catch (\Throwable $exception) {
                $failed++;
                if (count($errors) < 5) {
                    $errors[] = mb_substr($exception->getMessage(), 0, 200);
                }
            }
        }

        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        } catch (\Throwable) {
        }

        $messages[] = 'بازیابی انجام شد: ' . $applied . ' دستور اجرا شد' . ($failed > 0 ? '، ' . $failed . ' خطا.' : '.');
        foreach ($errors as $error) {
            $messages[] = 'خطا: ' . $error;
        }

        return ['ok' => $failed === 0, 'statements' => $applied, 'failed' => $failed, 'messages' => $messages];
    }

    /**
     * Split a dump into executable statements, respecting quotes, backslash
     * escapes, `--` line comments and `/* ... *\/` blocks.
     *
     * @return list<string>
     */
    public function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $inString = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                    $buffer .= $char;
                }
                continue;
            }
            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }
            if (!$inString && $char === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if (!$inString && $char === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }

            if ($char === '\\' && $inString) {
                $buffer .= $char . $next;
                $i++;
                continue;
            }
            if ($char === "'") {
                if ($inString && $next === "'") {
                    $buffer .= "''";
                    $i++;
                    continue;
                }
                $inString = !$inString;
                $buffer .= $char;
                continue;
            }
            if ($char === ';' && !$inString) {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }

    private function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیشتر از سقف مجاز هاست است (upload_max_filesize).',
            UPLOAD_ERR_PARTIAL => 'فایل ناقص آپلود شد؛ دوباره تلاش کنید.',
            UPLOAD_ERR_NO_FILE => 'فایلی انتخاب نشده است.',
            default => 'آپلود فایل با خطا مواجه شد (کد ' . $code . ').',
        };
    }
}
