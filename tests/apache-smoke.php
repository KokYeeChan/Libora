<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$base = 'http://127.0.0.1/libora/';
$checks = 0;
foreach (['' => 200, 'assets/app.css' => 200, 'assets/sage.css' => 200, 'assets/settings.css' => 200, 'assets/app.js' => 200, 'assets/favicon.svg' => 200,
    'config.local.php' => 404, 'config.example.php' => 404, '.git/config' => 404,
    'app/bootstrap.php' => 404, 'database/schema.sql' => 404, 'tests/integration.php' => 404,
    'scripts/setup.php' => 404, 'api.php?action=library' => 401,
    'api.php?action[]=session' => 400] as $path => $expected) {
    $handle = curl_init($base . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);
    if ($status !== $expected) {
        fwrite(STDERR, "FAIL: $path returned $status, expected $expected\n"); exit(1);
    }
    if ($path === '' && (!str_contains($body, 'Libora') || str_contains($body, 'SET_YOUR_DATABASE_PASSWORD_HERE'))) {
        fwrite(STDERR, "FAIL: Unexpected HTML shell.\n"); exit(1);
    }
    $checks++;
    echo 'PASS: ' . ($path ?: 'HTML shell') . " ($status)\n";
}
echo "$checks Apache checks passed.\n";
