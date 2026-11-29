<?php
declare(strict_types=1);

// CLI-only provisioning. Database administrator credentials are used transiently,
// never written to the app configuration, and never sent to the browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
if (is_file($root . '/config.local.php')) {
    fwrite(STDERR, "config.local.php already exists. No changes made.\n");
    exit(1);
}

function ask(string $label, string $default = ''): string
{
    fwrite(STDOUT, $label . ($default !== '' ? ' [' . $default . ']' : '') . ': ');
    $value = trim((string) fgets(STDIN));
    return $value !== '' ? $value : $default;
}

function secretInput(): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        // PowerShell reads a SecureString from the terminal; only this short-lived
        // child process and the PHP parent receive its plaintext representation.
        $command = 'powershell.exe -NoProfile -Command "$s = Read-Host \'Database administrator password\' -AsSecureString; $p = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); try { [Runtime.InteropServices.Marshal]::PtrToStringBSTR($p) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($p) }"';
        $output = shell_exec($command);
        if ($output === null) throw new RuntimeException('Could not read the password.');
        return rtrim($output, "\r\n");
    }
    fwrite(STDOUT, 'Database administrator password: ');
    system('stty -echo');
    try { return rtrim((string) fgets(STDIN), "\r\n"); }
    finally { system('stty echo'); fwrite(STDOUT, "\n"); }
}

try {
    $host = ask('Database host', '127.0.0.1');
    if (!filter_var($host, FILTER_VALIDATE_IP) && !preg_match('/^[a-zA-Z0-9.-]+$/D', $host)) {
        throw new RuntimeException('Invalid database host.');
    }
    $port = ask('Database port', '3306');
    if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new RuntimeException('Invalid port.');
    }
    $name = ask('New database name', 'libora');
    $appUser = ask('New dedicated app username', 'libora_app');
    foreach ([$name, $appUser] as $identifier) {
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,31}$/D', $identifier)) {
            throw new RuntimeException('Names must start with a letter and contain at most 32 letters, numbers, or underscores.');
        }
    }
    $admin = ask('Database administrator username', 'root');
    $adminPassword = secretInput();
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $admin, $adminPassword, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    unset($adminPassword);
    // Deliberately refuse existing databases/users; setup never repurposes data.
    $pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$name`");
    $pdo->exec(file_get_contents($root . '/database/schema.sql'));
    $password = bin2hex(random_bytes(32));
    $account = $pdo->quote($appUser) . "@'localhost'";
    $pdo->exec('CREATE USER ' . $account . ' IDENTIFIED BY ' . $pdo->quote($password));
    $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `$name`.* TO " . $account);
    $config = ['database' => ['host' => $host, 'port' => (int) $port, 'name' => $name, 'user' => $appUser, 'password' => $password], 'app_secret' => bin2hex(random_bytes(32))];
    $file = fopen($root . '/config.local.php', 'x');
    if (!$file) throw new RuntimeException('Could not create configuration.');
    fwrite($file, "<?php\n// Server-only credentials. Never commit or expose this file.\nreturn " . var_export($config, true) . ";\n");
    fclose($file);
    if (PHP_OS_FAMILY !== 'Windows') chmod($root . '/config.local.php', 0600);
    fwrite(STDOUT, "Libora is configured. Only a limited application credential was saved.\n");
} catch (Throwable $error) {
    // PDO messages can include connection information; keep terminal output generic.
    fwrite(STDERR, "Setup could not finish (" . get_class($error) . "). Check the server, credentials, and whether the requested database or user already exists. No existing database is overwritten.\n");
    exit(1);
}
