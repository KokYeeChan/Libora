<?php
declare(strict_types=1);
// Run against an isolated configured test instance. Test-created users and their
// records are removed in finally; no existing users or rate buckets are deleted.
if (PHP_SAPI !== 'cli') exit;
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8088', '/');
if (!preg_match('~^http://127\.0\.0\.1:\d+(?:/libora)?$~D', $base)) exit("Use a loopback test server with an explicit port.\n");
$config = require (getenv('LIBORA_CONFIG_FILE') ?: dirname(__DIR__) . '/config.local.php');
if (!in_array($config['database']['name'], ['libora_test', 'libora_ci'], true)) exit("Refusing to test against a non-test database.\n");
$db = $config['database'];
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']), $db['user'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$testEmails = [];
$checks = 0;
$failed = false;
$pdo->exec('DELETE FROM rate_limits'); // Explicitly restricted to isolated test databases above.

function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    $checks++;
    echo 'PASS: ' . $message . "\n";
}

function client(): array
{
    $handle = curl_init();
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false]);
    return ['handle' => $handle, 'csrf' => ''];
}

function request(array &$client, string $action, ?array $body = null, ?string $csrf = null, ?string $raw = null): array
{
    global $base;
    $handle = $client['handle'];
    $headers = [];
    curl_setopt($handle, CURLOPT_HEADERFUNCTION, static function ($handle, string $line) use (&$headers): int {
        $headers[] = trim($line); return strlen($line);
    });
    curl_setopt($handle, CURLOPT_URL, $base . '/api.php?action=' . urlencode($action));
    curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'X-CSRF-Token: ' . ($csrf ?? $client['csrf'])]);
    if ($body !== null || $raw !== null) {
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $raw ?? json_encode($body === [] ? new stdClass() : $body, JSON_THROW_ON_ERROR));
    } else {
        curl_setopt($handle, CURLOPT_HTTPGET, true);
    }
    $response = curl_exec($handle);
    if ($response === false) throw new RuntimeException('HTTP request failed: ' . curl_error($handle));
    $data = json_decode($response, true, 32, JSON_THROW_ON_ERROR);
    if (isset($data['csrf'])) $client['csrf'] = $data['csrf'];
    return [(int) curl_getinfo($handle, CURLINFO_HTTP_CODE), $data, $headers, $response];
}

try {
    $a = client(); $b = client();
    [$status, $session, $headers] = request($a, 'session');
    check($status === 200 && !$session['authenticated'], 'Anonymous session bootstraps with CSRF token');
    check((bool) preg_grep('/^Set-Cookie:.*HttpOnly.*SameSite=Lax/i', $headers), 'Session cookie uses HttpOnly and SameSite');
    check((bool) preg_grep('/^Content-Security-Policy:.*frame-ancestors \'none\'/i', $headers), 'Restrictive CSP is returned');
    check((bool) preg_grep('/^Cache-Control:.*no-store/i', $headers), 'Private responses are not cached');
    check(request($a, 'library')[0] === 401, 'Anonymous library access is rejected');
    check(request($a, 'signup', ['email' => 'unused@example.com'], 'wrong-token')[0] === 403, 'Signup without valid CSRF is rejected');
    check(request($a, 'signup', [], null, '{broken')[0] === 400, 'Malformed JSON is rejected');
    check(request($a, 'signup', ['name' => 'Invalid', 'email' => 'not-an-email', 'password' => 'long-enough-test-password'])[0] === 422, 'Invalid email is rejected');
    check(request($a, 'signup', ['name' => 'Invalid', 'email' => 'invalid@example.com', 'password' => 'short'])[0] === 422, 'Short password is rejected');
    $suffix = bin2hex(random_bytes(6));
    $emailA = 'test-a-' . $suffix . '@example.invalid'; $testEmails[] = $emailA;
    $emailB = 'test-b-' . $suffix . '@example.invalid'; $testEmails[] = $emailB;
    $password = bin2hex(random_bytes(16));
    $oldCsrf = $a['csrf'];
    [$status, $libraryA] = request($a, 'signup', ['name' => 'Test A', 'email' => $emailA, 'password' => $password]);
    check($status === 201 && count($libraryA['items']) === 6, 'Signup creates an account and starter library');
    check($a['csrf'] !== $oldCsrf, 'Authentication rotates the CSRF token');
    check(!isset($libraryA['user']['password_hash']), 'Password hashes never appear in the API');
    $hash = $pdo->prepare('SELECT password_hash FROM users WHERE email = ?'); $hash->execute([$emailA]);
    check(password_verify($password, $hash->fetchColumn()), 'Stored password is hashed and verifiable');
    request($b, 'session');
    [$status, $libraryB] = request($b, 'signup', ['name' => 'Test B', 'email' => $emailB, 'password' => $password]);
    check($status === 201, 'Second isolated account can sign up');
    $idsA = array_column($libraryA['items'], 'id'); $idsB = array_column($libraryB['items'], 'id');
    check(!array_intersect($idsA, $idsB), 'Accounts receive separate item records');
    $foreignId = $idsB[0]; $ownId = $idsA[0];
    check(request($a, 'favorite', ['id' => $foreignId, 'favorite' => true])[0] === 404, 'Cannot favorite another user’s item');
    check(request($a, 'delete_item', ['id' => $foreignId])[0] === 404, 'Cannot delete another user’s item');
    check(request($a, 'delete_collection', ['id' => $libraryB['collections'][0]['id']])[0] === 404, 'Cannot delete another user’s collection');
    check(request($a, 'save_collection', ['id' => $libraryB['collections'][0]['id'], 'name' => 'Hijacked'])[0] === 404, 'Cannot rename another user’s collection');
    $item = ['title' => '<img src=x onerror=alert(1)>', 'type' => 'prompt', 'description' => "Quotes ' and SQL ; DROP TABLE users;", 'content' => '<script>alert(1)</script> {{safe}}', 'tags' => ['test'], 'models' => ['GPT'], 'favorite' => false, 'collection_id' => null];
    check(request($a, 'save_item', [...$item, 'id' => $foreignId])[0] === 404, 'Cannot edit another user’s item');
    check(request($a, 'save_item', [...$item, 'collection_id' => $libraryB['collections'][0]['id']])[0] === 404, 'Cannot assign an item to another user’s collection');
    check(request($a, 'save_item', [...$item, 'models' => []])[0] === 422, 'At least one model is required');
    check(request($a, 'save_item', [...$item, 'models' => ['GPT', 'Claude', 'Gemini', 'Llama', 'Mistral', 'Other']])[0] === 422, 'More than five models is rejected');
    check(request($a, 'save_item', [...$item, 'models' => ['GPT', 'GPT']])[0] === 422, 'Duplicate model selection is rejected');
    check(request($a, 'save_item', [...$item, 'models' => ['Unapproved']])[0] === 422, 'Unknown models are rejected');
    check(request($a, 'save_item', [...$item, 'tags' => array_fill(0, 11, 'x')])[0] === 422, 'Tag count is enforced on the server');
    check(request($a, 'save_item', [...$item, 'favorite' => 'false'])[0] === 422, 'Boolean fields are strictly validated');
    check(request($a, 'save_item', [...$item, 'title' => str_repeat('x', 121)])[0] === 422, 'Title length is enforced on the server');
    [$status, $saved] = request($a, 'save_item', $item);
    check($status === 200 && count($saved['items']) === 7, 'Prompt with quotes and HTML-shaped text saves safely');
    $newId = $saved['saved_id'];
    $new = array_values(array_filter($saved['items'], static fn($row) => $row['id'] === $newId))[0];
    check($new['content'] === $item['content'] && $new['title'] === $item['title'], 'Content round-trips as data without HTML transformation');
    check(request($a, 'save_item', [...$item, 'id' => $newId, 'models' => ['GPT', 'Claude', 'Gemini', 'Llama', 'Mistral'], 'type' => 'skill'])[0] === 200, 'Skills can be edited with all five compatible models');
    [$status, $favorited] = request($a, 'favorite', ['id' => $newId, 'favorite' => true]);
    $record = array_values(array_filter($favorited['items'], static fn($row) => $row['id'] === $newId))[0];
    check($status === 200 && $record['favorite'], 'Favorite persists to MySQL');
    [$status, $folders] = request($a, 'save_collection', ['name' => 'Temporary collection']);
    $folder = array_values(array_filter($folders['collections'], static fn($row) => $row['name'] === 'Temporary collection'))[0];
    check($status === 200, 'Collection creation persists');
    check(request($a, 'save_collection', ['name' => 'Temporary collection'])[0] === 409, 'Duplicate collection names are rejected');
    check(request($a, 'save_collection', ['id' => $folder['id'], 'name' => 'Renamed collection'])[0] === 200, 'Collection rename persists');
    request($a, 'save_item', [...$item, 'id' => $newId, 'collection_id' => $folder['id']]);
    [$status, $withoutFolder] = request($a, 'delete_collection', ['id' => $folder['id']]);
    $unfiled = array_values(array_filter($withoutFolder['items'], static fn($row) => $row['id'] === $newId))[0];
    check($status === 200 && $unfiled['collection_id'] === null, 'Deleting a collection preserves items as Unfiled');
    check(request($a, 'delete_item', ['id' => $newId])[0] === 200, 'Item deletion persists');
    check(request($a, 'delete_item', ['id' => $newId])[0] === 404, 'Deleted item can no longer be accessed');
    check(count($libraryA['model_catalog']) === 5, 'New accounts receive a personal model catalog');
    $foreignModelId = $libraryB['model_catalog'][0]['id'];
    check(request($a, 'save_model', ['id' => $foreignModelId, 'name' => 'Hijacked'])[0] === 404, 'Cannot rename another user’s model');
    check(request($a, 'delete_model', ['id' => $foreignModelId])[0] === 404, 'Cannot delete another user’s model');
    check(request($a, 'save_model', ['name' => 'x'], 'invalid-csrf')[0] === 403, 'Model changes require CSRF protection');
    check(request($a, 'save_model', ['name' => str_repeat('x', 81)])[0] === 422, 'Model name length is enforced');
    check(request($a, 'save_model', ['name' => '   '])[0] === 422, 'Blank model names are rejected');
    [$status, $customCatalog] = request($a, 'save_model', ['name' => 'GPT-6.2 Sol']);
    check($status === 200 && in_array('GPT-6.2 Sol', $customCatalog['model_names'], true), 'Users can add custom model names');
    $customModel = array_values(array_filter($customCatalog['model_catalog'], static fn($row) => $row['name'] === 'GPT-6.2 Sol'))[0];
    check(request($a, 'save_model', ['name' => 'gpt-6.2 sol'])[0] === 409, 'Duplicate model names are rejected case-insensitively');
    [$status, $carbonCatalog] = request($a, 'save_model', ['name' => 'Gemini Carbon']);
    check($status === 200, 'Model list can grow beyond five choices');
    $carbon = array_values(array_filter($carbonCatalog['model_catalog'], static fn($row) => $row['name'] === 'Gemini Carbon'))[0];
    check(!in_array('GPT-6.2 Sol', request($b, 'library')[1]['model_names'], true), 'Custom model lists are isolated by account');
    request($b, 'save_model', ['name' => 'Private B model']);
    check(request($a, 'save_item', [...$item, 'models' => ['Private B model']])[0] === 422, 'Cannot select a model that belongs only to another account');
    check(request($a, 'save_item', [...$item, 'models' => ['GPT', 'Claude', 'Gemini', 'Llama', 'Mistral', 'GPT-6.2 Sol']])[0] === 422, 'Five-model limit holds even when all six choices are valid');
    [$status, $customSaved] = request($a, 'save_item', [...$item, 'models' => ['GPT', 'GPT-6.2 Sol']]);
    check($status === 200, 'Custom model selections persist on saved items');
    $customItemId = $customSaved['saved_id'];
    [$status, $renamedCatalog] = request($a, 'save_model', ['id' => $customModel['id'], 'name' => 'GPT-6.2 Sol Updated']);
    $renamedItem = array_values(array_filter($renamedCatalog['items'], static fn($row) => $row['id'] === $customItemId))[0];
    check($status === 200 && $renamedItem['models'] === ['GPT', 'GPT-6.2 Sol Updated'], 'Renaming a model preserves and updates item references');
    check(request($a, 'delete_model', ['id' => $customModel['id']])[0] === 409, 'Models in use cannot be deleted');
    check(request($a, 'delete_model', ['id' => $carbon['id']])[0] === 200, 'Unused models can be deleted');
    check(request($a, 'delete_model', ['id' => $carbon['id']])[0] === 404, 'Deleted models are no longer addressable');
    check(request($a, 'delete_item', ['id' => $customItemId])[0] === 200, 'Custom-model test item is removable');
    check(request($a, 'delete_model', ['id' => $customModel['id']])[0] === 200, 'A model can be deleted after its last reference is removed');
    check(request($a, 'favorite', ['id' => $ownId, 'favorite' => true], $oldCsrf)[0] === 403, 'Pre-authentication CSRF token cannot mutate data');
    check(request($a, 'logout', [])[0] === 200, 'Logout succeeds');
    check(request($a, 'library')[0] === 401, 'Logout revokes authenticated library access');
    check(request($a, 'login', ['email' => $emailA, 'password' => 'incorrect-password'])[0] === 401, 'Incorrect password fails generically');
    [$status, $signedIn] = request($a, 'login', ['email' => $emailA, 'password' => $password]);
    check($status === 200 && count($signedIn['items']) === 6, 'Existing account signs in with its persisted library');
    for ($attempt = 0; $attempt < 11; $attempt++) {
        [$status] = request($b, 'login', ['email' => 'rate-' . $suffix . '@example.invalid', 'password' => 'incorrect-password']);
        if ($status === 429) break;
    }
    check($status === 429, 'Repeated authentication attempts are throttled');
    echo "\n$checks checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    $failed = true;
} finally {
    $delete = $pdo->prepare('DELETE FROM users WHERE email = ?');
    foreach ($testEmails as $email) $delete->execute([$email]);
}
exit($failed ? 1 : 0);
