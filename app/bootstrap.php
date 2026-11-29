<?php
declare(strict_types=1);

// Security headers apply to the HTML shell and every API response. No third-party
// scripts, fonts, analytics, or external connections are required by this app.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, private');

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$isLoopback = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (PHP_SAPI !== 'cli' && !$isHttps && !$isLoopback) {
    http_response_code(403);
    exit('HTTPS is required when accessing Libora from another device.');
}
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
// Isolate parallel installations (including test databases) even when PHP uses
// the same session storage and the browser shares cookies across local ports.
session_name('libora_' . substr(hash('sha256', configurationPath()), 0, 16));
$cookiePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$cookiePath = $cookiePath === '/' || $cookiePath === '.' ? '/' : rtrim($cookiePath, '/') . '/';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath,
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
// Expire both idle and absolute sessions, independent of PHP garbage collection.
if (isset($_SESSION['user_id']) && (
    time() - ($_SESSION['last_seen'] ?? 0) > 1800 ||
    time() - ($_SESSION['signed_in_at'] ?? 0) > 28800
)) {
    $_SESSION = [];
    session_regenerate_id(true);
}
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_seen'] = time();
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

final class ApiError extends RuntimeException
{
    public int $status;
    public function __construct(string $message, int $status = 422)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function configuration(): array
{
    static $configuration;
    if ($configuration !== null) {
        return $configuration;
    }
    $file = configurationPath();
    if (!is_file($file)) {
        throw new ApiError('Libora needs its database configured. Run php scripts/setup.php on the server.', 503);
    }
    $configuration = require $file;
    if (!is_array($configuration) || strlen($configuration['app_secret'] ?? '') < 64 ||
        ($configuration['database']['password'] ?? '') === 'SET_YOUR_DATABASE_PASSWORD_HERE') {
        throw new ApiError('Server configuration is incomplete.', 503);
    }
    return $configuration;
}

function configurationPath(): string
{
    // Environment overrides are controlled by the server process, never a request.
    return getenv('LIBORA_CONFIG_FILE') ?: dirname(__DIR__) . '/config.local.php';
}

function database(): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }
    $config = configuration()['database'];
    $connection = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['name']),
        $config['user'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $connection->exec("SET time_zone = '+00:00'");
    return $connection;
}

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

function requestBody(): array
{
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 150000) {
        throw new ApiError('This request is too large.', 413);
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        throw new ApiError('Send application/json.', 415);
    }
    $input = file_get_contents('php://input', false, null, 0, 150001);
    if ($input === false || strlen($input) > 150000) {
        throw new ApiError('This request is too large.', 413);
    }
    try {
        $body = json_decode($input, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new ApiError('The request is not valid JSON.', 400);
    }
    if (!is_array($body) || !str_starts_with(ltrim($input), '{')) {
        throw new ApiError('Expected a JSON object.', 400);
    }
    return $body;
}

function verifyCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        throw new ApiError('Your session changed. Refresh the page and try again.', 403);
    }
}

function currentUserId(): int
{
    if (!isset($_SESSION['user_id'])) {
        throw new ApiError('Please sign in to continue.', 401);
    }
    return (int) $_SESSION['user_id'];
}

function textField(array $body, string $key, int $maximum, bool $required = true): string
{
    if (!isset($body[$key]) || !is_string($body[$key])) {
        if (!$required && !isset($body[$key])) {
            return '';
        }
        throw new ApiError('Please provide a valid ' . $key . '.');
    }
    $value = trim($body[$key]);
    if (!mb_check_encoding($value, 'UTF-8') || ($required && $value === '') || mb_strlen($value) > $maximum || str_contains($value, "\0")) {
        throw new ApiError(ucfirst($key) . ' must contain ' . ($required ? '1' : '0') . '–' . $maximum . ' characters.');
    }
    return $value;
}

function positiveId(mixed $value): int
{
    if (!is_int($value) || $value < 1) {
        throw new ApiError('Invalid record ID.');
    }
    return $value;
}

// Atomic fixed-window throttling persists across sessions and PHP workers.
function throttle(string $action, string $identifier, int $limit): void
{
    $pdo = database();
    $bucket = hash_hmac('sha256', $action . ':' . $identifier, configuration()['app_secret']);
    $now = time();
    $statement = $pdo->prepare('INSERT INTO rate_limits (bucket, attempts, expires_at) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE attempts = IF(expires_at <= ?, 1, attempts + 1), expires_at = IF(expires_at <= ?, VALUES(expires_at), expires_at)');
    $statement->execute([$bucket, $now + 900, $now, $now]);
    $statement = $pdo->prepare('SELECT attempts FROM rate_limits WHERE bucket = ?');
    $statement->execute([$bucket]);
    if ((int) $statement->fetchColumn() > $limit) {
        header('Retry-After: 900');
        throw new ApiError('Too many attempts. Please try again in 15 minutes.', 429);
    }
    // Bound retained metadata without running a scheduled background service.
    $pdo->exec('DELETE FROM rate_limits WHERE expires_at < UNIX_TIMESTAMP() LIMIT 100');
}

function signIn(array $user): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['id'],
        'csrf' => bin2hex(random_bytes(32)),
        'signed_in_at' => time(),
        'last_seen' => time(),
    ];
}
