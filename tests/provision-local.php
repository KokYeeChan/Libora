<?php
declare(strict_types=1);
// Only for the separate, disposable MariaDB instance bound to port 3307.
if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__);
$path = $root . '/.runtime/test.config.php';
if (file_exists($path)) exit("Test configuration already exists.\n");
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE libora_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE libora_test');
$pdo->exec(file_get_contents($root . '/database/schema.sql'));
$password = bin2hex(random_bytes(32));
$pdo->exec("CREATE USER 'libora_test'@'localhost' IDENTIFIED BY " . $pdo->quote($password));
$pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON libora_test.* TO 'libora_test'@'localhost'");
$config = ['database' => ['host' => '127.0.0.1', 'port' => 3307, 'name' => 'libora_test', 'user' => 'libora_test', 'password' => $password], 'app_secret' => bin2hex(random_bytes(32))];
file_put_contents($path, "<?php return " . var_export($config, true) . ';');
echo "Isolated test database provisioned.\n";
