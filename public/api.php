<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/library.php';

try {
    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    if (!is_string($action)) {
        throw new ApiError('Invalid action.', 400);
    }
    if ($method === 'GET' && $action === 'session') {
        respond(['csrf' => $_SESSION['csrf'], 'authenticated' => isset($_SESSION['user_id']), 'configured' => is_file(configurationPath())]);
    }
    if ($method === 'GET' && $action === 'library') {
        respond(libraryData(currentUserId()));
    }
    if ($method !== 'POST') {
        header('Allow: GET, POST');
        throw new ApiError('Method not allowed.', 405);
    }
    verifyCsrf();
    $body = requestBody();
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        respond(['csrf' => $_SESSION['csrf']]);
    }
    if (in_array($action, ['signup', 'login'], true)) {
        throttle($action . '-ip', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $action === 'signup' ? 5 : 20);
        $email = mb_strtolower(textField($body, 'email', 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiError('Enter a valid email address.');
        }
        $password = $body['password'] ?? null;
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new ApiError('Use a password between 12 and 72 bytes.');
        }
        throttle($action . '-email', $email, $action === 'signup' ? 5 : 10);
        $pdo = database();
        if ($action === 'signup') {
            $name = textField($body, 'name', 80);
            $pdo->beginTransaction();
            try {
                $statement = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $statement->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])]);
                $user = ['id' => (int) $pdo->lastInsertId()];
                createStarterLibrary($user['id']);
                $pdo->commit();
            } catch (PDOException $error) {
                $pdo->rollBack();
                if ($error->getCode() === '23000') {
                    throw new ApiError('Unable to create this account. Try signing in or use another email address.', 409);
                }
                throw $error;
            }
        } else {
            $statement = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $statement->execute([$email]);
            $user = $statement->fetch();
            // A valid dummy bcrypt hash keeps unknown-account timing comparable.
            $dummyHash = '$2y$12$abcdefghijklmnopqrstuu0uH7dCgYmxZ7pP9KDPbcCP1XLyZv7dW';
            $verified = password_verify($password, $user['password_hash'] ?? $dummyHash);
            if (!$user || !$verified) {
                throw new ApiError('Email or password is incorrect.', 401);
            }
            if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
                $statement = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $statement->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $user['id']]);
            }
        }
        signIn($user);
        respond(libraryData(currentUserId()), $action === 'signup' ? 201 : 200);
    }

    $userId = currentUserId();
    $pdo = database();
    // Every lookup and mutation includes the authenticated user's ID. Never trust
    // an owner supplied by the client, including collection relationships.
    if ($action === 'save_item') {
        $id = userTransaction($userId, static function (PDO $pdo) use ($body, $userId): int {
            $values = validateItem($body, $userId);
            if (isset($body['id'])) {
                $id = positiveId($body['id']);
                ownedItem($id, $userId);
                $statement = $pdo->prepare('UPDATE items SET title = ?, type = ?, description = ?, content = ?, tags = ?, models = ?, favorite = ?, collection_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?');
                $statement->execute([...$values, $id, $userId]);
            } else {
                $statement = $pdo->prepare('INSERT INTO items (title, type, description, content, tags, models, favorite, collection_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $statement->execute([...$values, $userId]);
                $id = (int) $pdo->lastInsertId();
            }
            return $id;
        });
        respond([...libraryData($userId), 'saved_id' => $id]);
    }
    if ($action === 'save_model') {
        saveModel($body, $userId);
        respond(libraryData($userId));
    }
    if ($action === 'delete_model') {
        deleteModel($body, $userId);
        respond(libraryData($userId));
    }
    if ($action === 'favorite') {
        $id = positiveId($body['id'] ?? null);
        ownedItem($id, $userId);
        if (!isset($body['favorite']) || !is_bool($body['favorite'])) {
            throw new ApiError('Favorite must be true or false.');
        }
        $statement = $pdo->prepare('UPDATE items SET favorite = ? WHERE id = ? AND user_id = ?');
        $statement->execute([(int) $body['favorite'], $id, $userId]);
        respond(libraryData($userId));
    }
    if ($action === 'delete_item') {
        $id = positiveId($body['id'] ?? null);
        ownedItem($id, $userId);
        $statement = $pdo->prepare('DELETE FROM items WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
        respond(libraryData($userId));
    }
    if ($action === 'save_collection') {
        $name = textField($body, 'name', 60);
        try {
            if (isset($body['id'])) {
                $id = positiveId($body['id']);
                ownedCollection($id, $userId);
                $statement = $pdo->prepare('UPDATE collections SET name = ? WHERE id = ? AND user_id = ?');
                $statement->execute([$name, $id, $userId]);
            } else {
                $statement = $pdo->prepare('INSERT INTO collections (name, user_id) VALUES (?, ?)');
                $statement->execute([$name, $userId]);
            }
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                throw new ApiError('You already have a collection with this name.', 409);
            }
            throw $error;
        }
        respond(libraryData($userId));
    }
    if ($action === 'delete_collection') {
        $id = positiveId($body['id'] ?? null);
        ownedCollection($id, $userId);
        $statement = $pdo->prepare('DELETE FROM collections WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
        respond(libraryData($userId));
    }
    throw new ApiError('Action not found.', 404);
} catch (ApiError $error) {
    respond(['error' => $error->getMessage()], $error->status);
} catch (Throwable $error) {
    // Log only an opaque incident reference and class; never return SQL, paths,
    // credentials, submitted prompts, or stack traces to the browser.
    $reference = bin2hex(random_bytes(6));
    error_log('Libora incident ' . $reference . ': ' . get_class($error) . ' code ' . $error->getCode());
    respond(['error' => 'The server could not complete this request. Reference: ' . $reference], 500);
}
