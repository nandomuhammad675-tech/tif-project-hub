<?php

/**
 * TIF Hub - Stateless Mobile REST API Front Controller
 *
 * Contoh endpoint:
 * - POST /api.php/auth/login
 * - GET  /api.php/auth/me
 * - POST /api.php/auth/change-password
 * - POST /api.php/auth/logout
 * - GET  /api.php/projects
 * - GET  /api.php/projects/{idOrSlug}
 * - POST /api.php/projects/{id}/claim
 * - POST /api.php/wishlists/{id}/toggle
 * - GET  /api.php/notifications
 * - POST /api.php/notifications/read-all
 * - POST /api.php/notifications/{id}/read
 */

declare(strict_types=1);

if (!defined('TIF_API_REQUEST')) {
    define('TIF_API_REQUEST', true);
}

// Load .env
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Jakarta');

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Cache-Control: private, no-store, max-age=0');
    header('Pragma: no-cache');

    $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $trustProxy = getenv('TRUST_PROXY') === 'true'
        || ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || ($trustProxy && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    // Izinkan CORS untuk origin APP_URL; origin localhost hanya saat dev atau jika APP_URL memang localhost
    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $appOrigin = rtrim((string) (getenv('APP_URL') ?: ''), '/');
        $appEnv = strtolower(trim((string) (getenv('APP_ENV') ?: 'production')));
        $appIsLocal = $appOrigin === '' || (bool) preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#i', $appOrigin);
        $isLocalOrigin = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#i', $origin);
        $allowLocal = $isLocalOrigin && ($appEnv !== 'production' || $appIsLocal);
        if ($allowLocal || ($appOrigin !== '' && strcasecmp($origin, $appOrigin) === 0)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept, X-Requested-With');
            header('Access-Control-Max-Age: 3600');
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (getenv('APP_DEBUG') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

set_exception_handler(function (Throwable $e): void {
    error_log('[TIF Hub API] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
    }
    $debug = getenv('APP_DEBUG') === 'true';
    $payload = [
        'success' => false,
        'message' => $debug ? ($e->getMessage() ?: 'Terjadi kesalahan pada server.') : 'Terjadi kesalahan pada server API.',
    ];
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});

$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

require dirname(__DIR__) . '/app/Helpers/helpers.php';

// Ekstrak path API baik via PATH_INFO, REQUEST_URI (/api.php/... atau /api/...), atau query ?route=
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$routePath = '';

if (!empty($_SERVER['PATH_INFO']) && is_string($_SERVER['PATH_INFO'])) {
    $routePath = $_SERVER['PATH_INFO'];
} else {
    $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $uriPath = is_string($uriPath) ? $uriPath : '/';
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

    if ($scriptName !== '' && str_starts_with($uriPath, $scriptName)) {
        $routePath = substr($uriPath, strlen($scriptName));
    } elseif (preg_match('#(?:/api\.php|/api)(/.*)?$#', $uriPath, $m)) {
        $routePath = $m[1] ?? '/';
    } elseif (isset($_GET['route']) && is_string($_GET['route'])) {
        $routePath = $_GET['route'];
    } else {
        $routePath = $uriPath;
    }
}

$path = '/' . trim((string) $routePath, '/');
if ($path === '//') {
    $path = '/';
}

// Daftar endpoint REST API Mobile (MVC Api\*)
$routes = [
    ['GET',  '/',                     'AuthController',    null],
    ['GET',  '/health',               'AuthController',    null],
    ['GET',  '/app/version',          'AppController',     'version'],
    ['POST', '/auth/login',           'AuthController',    'login'],
    ['POST', '/login',                'AuthController',    'login'],
    ['GET',  '/auth/me',              'AuthController',    'me'],
    ['GET',  '/me',                   'AuthController',    'me'],
    ['POST', '/auth/change-password', 'AuthController',    'changePassword'],
    ['POST', '/auth/logout',          'AuthController',    'logout'],
    ['POST', '/logout',               'AuthController',    'logout'],
    ['GET',  '/projects',             'ProjectController', 'index'],
    ['GET',  '/claims/mine',          'ProjectController', 'myClaim'],
    ['POST', '/projects/{id}/claim',  'ProjectController', 'claim'],
    ['GET',  '/projects/{id}',        'ProjectController', 'show'],
    ['POST', '/wishlists/{id}/toggle','ProjectController', 'toggleWishlist'],
    ['GET',  '/notifications',                    'NotificationController', 'index'],
    ['POST', '/notifications/read-all',           'NotificationController', 'markAllAsRead'],
    ['POST', '/notifications/{id}/read',          'NotificationController', 'markAsRead'],
    ['GET',  '/profile/overview',                 'ProfileController',      'overview'],
    ['POST', '/profile/update',                   'ProfileController',      'updateProfile'],
    ['POST', '/profile/avatar',                   'ProfileController',      'updateAvatar'],
    ['POST', '/profile/avatar/remove',            'ProfileController',      'removeAvatar'],
    ['POST', '/profile/group/create',             'ProfileController',      'createGroup'],
    ['POST', '/profile/group/name',               'ProfileController',      'updateGroupName'],
    ['POST', '/profile/group/leader',             'ProfileController',      'updateGroupLeader'],
    ['GET',  '/profile/students/search',          'ProfileController',      'searchStudents'],
    ['POST', '/profile/invitations/send',         'ProfileController',      'sendInvitation'],
    ['POST', '/profile/invitations/{id}/accept',  'ProfileController',      'acceptInvitation'],
    ['POST', '/profile/invitations/{id}/reject',  'ProfileController',      'rejectInvitation'],
    ['POST', '/profile/invitations/{id}/cancel',  'ProfileController',      'cancelInvitation'],
    ['POST', '/profile/members/remove',           'ProfileController',      'removeMember'],
    ['GET',  '/media',                            'MediaController',        'serve'],
    ['GET',  '/media/{bucket}/{filename}',        'MediaController',        'serve'],
];

$matchedPathDifferentMethod = false;

foreach ($routes as [$routeMethod, $patternPath, $ctrlName, $action]) {
    $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $patternPath);
    $regex = '#^' . $regex . '$#';

    if (!preg_match($regex, $path, $matches)) {
        continue;
    }

    if ($routeMethod !== $method) {
        $matchedPathDifferentMethod = true;
        continue;
    }

    if ($action === null) {
        echo json_encode([
            'success' => true,
            'service' => 'TIF Hub Mobile API',
            'version' => '1.0',
            'time'    => date('c'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    array_shift($matches);
    $matches = array_map(static fn(string $seg): string => rawurldecode($seg), $matches);

    $fqcn = 'App\\Controllers\\Api\\' . $ctrlName;
    $controller = new $fqcn();
    $controller->{$action}(...$matches);
    exit;
}

http_response_code($matchedPathDifferentMethod ? 405 : 404);
echo json_encode([
    'success' => false,
    'message' => $matchedPathDifferentMethod ? 'Metode HTTP tidak diizinkan untuk endpoint ini.' : 'Endpoint API tidak ditemukan.',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
