<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$path = getenv('LIBORA_CONFIG_FILE') ?: $root . '/config.local.php';
if (!is_file($path)) exit("Run setup.php or create config.local.php first.\n");
try {
    $settings = require $path;
    $config = $settings['database'];
    if ($config['password'] === 'SET_YOUR_DATABASE_PASSWORD_HERE') {
        fwrite(STDERR, "Database password has not been configured yet.\n"); exit(1);
    }
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['name']), $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec(file_get_contents($root . '/database/schema.sql'));
    fwrite(STDOUT, "Libora schema is ready. No existing records were removed.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Database setup failed (" . get_class($error) . ', code ' . $error->getCode() . "). Check the connection details and CREATE/ALTER permissions.\n");
    exit(1);
}
