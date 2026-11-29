<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || getenv('CI') !== 'true') exit('CI only.');
$root = dirname(__DIR__);
if (file_exists($root . '/config.local.php')) exit('Refusing to overwrite configuration.');
$config = ['database' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'libora_ci', 'user' => 'libora_ci', 'password' => 'ci-only-password'], 'app_secret' => bin2hex(random_bytes(32))];
file_put_contents($root . '/config.local.php', "<?php return " . var_export($config, true) . ';');
$pdo = new PDO('mysql:host=127.0.0.1;dbname=libora_ci;charset=utf8mb4', 'libora_ci', 'ci-only-password', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(file_get_contents($root . '/database/schema.sql'));
