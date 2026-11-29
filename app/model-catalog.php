<?php
declare(strict_types=1);

const DEFAULT_MODEL_NAMES = ['GPT', 'Claude', 'Gemini', 'Llama', 'Mistral'];

function modelCatalog(int $userId): array
{
    $statement = database()->prepare('SELECT id, name FROM user_models WHERE user_id = ? ORDER BY name');
    $statement->execute([$userId]);
    return array_map(static fn(array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']], $statement->fetchAll());
}

function createDefaultModels(PDO $pdo, int $userId): void
{
    $statement = $pdo->prepare('INSERT INTO user_models (user_id, name) VALUES (?, ?)');
    foreach (DEFAULT_MODEL_NAMES as $name) {
        $statement->execute([$userId, $name]);
    }
}

// Serialize catalog changes and item saves per account. A concurrent model
// deletion cannot slip between validating an item's selections and saving it.
function userTransaction(int $userId, callable $operation): mixed
{
    $pdo = database();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
        $lock->execute([$userId]);
        if (!$lock->fetchColumn()) throw new ApiError('Please sign in again.', 401);
        $result = $operation($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function ownedModel(PDO $pdo, int $id, int $userId): array
{
    $statement = $pdo->prepare('SELECT id, name FROM user_models WHERE id = ? AND user_id = ?');
    $statement->execute([$id, $userId]);
    $model = $statement->fetch();
    if (!$model) throw new ApiError('Model not found.', 404);
    return $model;
}

function saveModel(array $body, int $userId): void
{
    $name = textField($body, 'name', 80);
    try {
        userTransaction($userId, static function (PDO $pdo) use ($body, $userId, $name): void {
            if (isset($body['id'])) {
                $id = positiveId($body['id']);
                $model = ownedModel($pdo, $id, $userId);
                $statement = $pdo->prepare('UPDATE user_models SET name = ? WHERE id = ? AND user_id = ?');
                $statement->execute([$name, $id, $userId]);
                // Preserve references on existing items when a model is renamed.
                $statement = $pdo->prepare('SELECT id, models FROM items WHERE user_id = ?');
                $statement->execute([$userId]);
                $update = $pdo->prepare('UPDATE items SET models = ? WHERE id = ? AND user_id = ?');
                foreach ($statement->fetchAll() as $item) {
                    $models = json_decode($item['models'], true, 16, JSON_THROW_ON_ERROR);
                    if (in_array($model['name'], $models, true)) {
                        $models = array_map(static fn(string $value): string => $value === $model['name'] ? $name : $value, $models);
                        $update->execute([json_encode($models, JSON_THROW_ON_ERROR), $item['id'], $userId]);
                    }
                }
            } else {
                $statement = $pdo->prepare('SELECT COUNT(*) FROM user_models WHERE user_id = ?');
                $statement->execute([$userId]);
                if ((int) $statement->fetchColumn() >= 200) throw new ApiError('Your list can contain up to 200 models.');
                $statement = $pdo->prepare('INSERT INTO user_models (user_id, name) VALUES (?, ?)');
                $statement->execute([$userId, $name]);
            }
        });
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') throw new ApiError('You already have a model with this name.', 409);
        throw $error;
    }
}

function deleteModel(array $body, int $userId): void
{
    $id = positiveId($body['id'] ?? null);
    userTransaction($userId, static function (PDO $pdo) use ($id, $userId): void {
        $model = ownedModel($pdo, $id, $userId);
        $statement = $pdo->prepare('SELECT models FROM items WHERE user_id = ?');
        $statement->execute([$userId]);
        foreach ($statement->fetchAll() as $item) {
            if (in_array($model['name'], json_decode($item['models'], true, 16, JSON_THROW_ON_ERROR), true)) {
                throw new ApiError('This model is used by saved items. Remove it from those items before deleting it.', 409);
            }
        }
        $statement = $pdo->prepare('DELETE FROM user_models WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
    });
}
