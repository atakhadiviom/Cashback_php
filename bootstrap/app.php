<?php

declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    $phpVersion = PHP_VERSION;
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Cashback requires PHP 8.1+. Current: {$phpVersion}\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Cashback requires PHP 8.1 or newer (current: {$phpVersion}).\n";
    echo "In cPanel open MultiPHP Manager and set this domain to PHP 8.1 or 8.2.\n";
    exit;
}

$rootPath = dirname(__DIR__);

// Route PHP warnings/fatals into storage/logs so the panel can show them and
// nothing leaks into HTTP responses.
$logDir = $rootPath . '/storage/logs';
if (is_dir($logDir) || @mkdir($logDir, 0755, true) || is_dir($logDir)) {
    @ini_set('error_log', $logDir . '/php-error.log');
    @ini_set('log_errors', '1');
}
@ini_set('display_errors', '0');

$rootConfig = $rootPath . '/cashback_config.php';
$externalConfig = dirname($rootPath) . '/cashback_config.php';
$internalConfig = $rootPath . '/config/config.php';
$exampleConfig = $rootPath . '/config/config.example.php';

// Prefer WordPress-style config in the project root (public_html),
// then fall back to the legacy parent-folder path, then the in-project config/.
$configSource = 'example';
if (is_file($rootConfig)) {
    $GLOBALS['config'] = require $rootConfig;
    $configSource = 'root';
} elseif (is_file($externalConfig)) {
    $GLOBALS['config'] = require $externalConfig;
    $configSource = 'external';
} elseif (is_file($internalConfig)) {
    $GLOBALS['config'] = require $internalConfig;
    $configSource = 'internal';
} else {
    $GLOBALS['config'] = require $exampleConfig;
}

// UI-saved cPanel credentials (survives ZIP updates; storage is updater-protected).
$cpanelOverlayFile = $rootPath . '/storage/cpanel_settings.php';
if (is_file($cpanelOverlayFile)) {
    $cpanelOverlay = require $cpanelOverlayFile;
    if (is_array($cpanelOverlay)) {
        $cpanelBase = $GLOBALS['config']['cpanel'] ?? [];
        if (!is_array($cpanelBase)) {
            $cpanelBase = [];
        }
        $GLOBALS['config']['cpanel'] = array_merge($cpanelBase, $cpanelOverlay);
    }
}

if ($configSource === 'example' && PHP_SAPI !== 'cli') {
    $requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $isInstallerRequest = basename($requestPath) === 'install.php';
    if (!$isInstallerRequest) {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $installUrl = ($docRoot !== '' && str_ends_with($docRoot, '/public')) ? '/install.php' : '/install.php';
        header('Location: ' . $installUrl);
        exit;
    }
}

$vendorAutoload = $rootPath . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require $vendorAutoload;
}

require dirname(__DIR__) . '/app/helpers.php';

date_default_timezone_set((string) config_value('app.timezone', 'Asia/Tehran'));

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

if (PHP_SAPI !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name((string) config_value('security.session_name', 'cashback_session'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$router = require dirname(__DIR__) . '/routes.php';
return $router;
