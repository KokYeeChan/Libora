<?php
declare(strict_types=1);
require_once __DIR__ . '/model-catalog.php';

function migrateDatabase(PDO $pdo): void
{
    $pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    // Apply the backfill exactly once. Subsequent deployments must not resurrect
    // default models that users deliberately removed from their personal lists.
    $version = '20261129_personal_model_catalog';
    $check = $pdo->prepare('SELECT version FROM schema_migrations WHERE version = ?');
    $check->execute([$version]);
    if ($check->fetchColumn()) return;
    $pdo->beginTransaction();
    try {
        $insert = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
        $insert->execute([$version]);
        $insert = $pdo->prepare('INSERT IGNORE INTO user_models (user_id, name) SELECT id, ? FROM users');
        foreach (DEFAULT_MODEL_NAMES as $name) $insert->execute([$name]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
