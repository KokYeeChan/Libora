<?php
// Copy to config.local.php. Keep this file outside the Apache public directory.
return [
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'libora',
        'user' => 'libora_app',
        'password' => 'REPLACE_WITH_A_RANDOM_PASSWORD',
    ],
    // Generate with: php -r "echo bin2hex(random_bytes(32));"
    'app_secret' => 'REPLACE_WITH_64_RANDOM_HEXADECIMAL_CHARACTERS',
];
