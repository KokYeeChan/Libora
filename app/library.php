<?php
declare(strict_types=1);

require_once __DIR__ . '/model-catalog.php';

function ownedCollection(?int $id, int $userId): void
{
    if ($id === null) {
        return;
    }
    $statement = database()->prepare('SELECT id FROM collections WHERE id = ? AND user_id = ?');
    $statement->execute([$id, $userId]);
    if (!$statement->fetchColumn()) {
        throw new ApiError('Collection not found.', 404);
    }
}

function ownedItem(int $id, int $userId): array
{
    $statement = database()->prepare('SELECT * FROM items WHERE id = ? AND user_id = ?');
    $statement->execute([$id, $userId]);
    $item = $statement->fetch();
    if (!$item) {
        throw new ApiError('Item not found.', 404);
    }
    return $item;
}

function validateItem(array $body, int $userId): array
{
    $title = textField($body, 'title', 120);
    $type = $body['type'] ?? '';
    if (!in_array($type, ['prompt', 'skill'], true)) {
        throw new ApiError('Choose Prompt or Skill.');
    }
    $description = textField($body, 'description', 300, false);
    $content = textField($body, 'content', 30000);
    $models = $body['models'] ?? null;
    if (!is_array($models) || !array_is_list($models) || count($models) < 1 || count($models) > 5) {
        throw new ApiError('Select between 1 and 5 compatible models.');
    }
    $availableModels = array_column(modelCatalog($userId), 'name');
    foreach ($models as $model) {
        if (!is_string($model) || !in_array($model, $availableModels, true)) {
            throw new ApiError('Select models from the available list.');
        }
    }
    if (count(array_unique($models)) !== count($models)) {
        throw new ApiError('Each model can only be selected once.');
    }
    $tags = $body['tags'] ?? [];
    if (!is_array($tags) || !array_is_list($tags) || count($tags) > 10) {
        throw new ApiError('Use up to 10 tags.');
    }
    $cleanTags = [];
    foreach ($tags as $tag) {
        $cleanTags[] = textField(['tag' => $tag], 'tag', 30);
    }
    $collectionId = ($body['collection_id'] ?? null) === null ? null : positiveId($body['collection_id']);
    ownedCollection($collectionId, $userId);
    if (!isset($body['favorite']) || !is_bool($body['favorite'])) {
        throw new ApiError('Favorite must be true or false.');
    }
    return [$title, $type, $description, $content, json_encode(array_values(array_unique($cleanTags)), JSON_THROW_ON_ERROR), json_encode($models, JSON_THROW_ON_ERROR), (int) $body['favorite'], $collectionId];
}

function libraryData(int $userId): array
{
    $pdo = database();
    $statement = $pdo->prepare('SELECT id, name, email FROM users WHERE id = ?');
    $statement->execute([$userId]);
    $user = $statement->fetch();
    if (!$user) {
        throw new ApiError('Please sign in again.', 401);
    }
    $user['id'] = (int) $user['id'];
    $statement = $pdo->prepare('SELECT id, name FROM collections WHERE user_id = ? ORDER BY name');
    $statement->execute([$userId]);
    $collections = array_map(static fn(array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']], $statement->fetchAll());
    $statement = $pdo->prepare('SELECT id, collection_id, title, type, description, content, tags, models, favorite, created_at, updated_at FROM items WHERE user_id = ? ORDER BY updated_at DESC, id DESC');
    $statement->execute([$userId]);
    $items = array_map(static function (array $row): array {
        $row['id'] = (int) $row['id'];
        $row['collection_id'] = $row['collection_id'] === null ? null : (int) $row['collection_id'];
        $row['favorite'] = (bool) $row['favorite'];
        $row['tags'] = json_decode($row['tags'], true, 16, JSON_THROW_ON_ERROR);
        $row['models'] = json_decode($row['models'], true, 16, JSON_THROW_ON_ERROR);
        return $row;
    }, $statement->fetchAll());
    $catalog = modelCatalog($userId);
    return ['user' => $user, 'collections' => $collections, 'items' => $items, 'model_catalog' => $catalog, 'model_names' => array_column($catalog, 'name'), 'csrf' => $_SESSION['csrf']];
}

function createStarterLibrary(int $userId): void
{
    $pdo = database();
    createDefaultModels($pdo, $userId);
    $folders = [];
    $insertFolder = $pdo->prepare('INSERT INTO collections (user_id, name) VALUES (?, ?)');
    foreach (['Writing', 'Research', 'Engineering', 'Product & UX', 'Operations'] as $name) {
        $insertFolder->execute([$userId, $name]);
        $folders[$name] = (int) $pdo->lastInsertId();
    }
    $examples = [
        ['Brand voice writer', 'prompt', 'Write on-brand content in a consistent voice, tone, and style for any format.', "Write content in our brand voice.\n\nUse these brand guidelines:\n- Voice: clear, confident, and warm\n- Tone: helpful, expert, and human\n- Style: concise, scannable, and practical\n\nTask: {{describe the content you need}}\nAudience: {{target audience}}\nFormat: {{blog, email, social post}}", ['brand', 'writing', 'content'], ['GPT', 'Claude', 'Gemini'], true, 'Writing'],
        ['Research brief', 'prompt', 'Turn a topic or goal into a clear, actionable research brief.', "You are a research strategist. Turn the following topic into a clear research brief.\n\nInclude:\n- Objective and key questions\n- Scope and exclusions\n- Proposed methods\n- Source quality criteria\n- Deliverables and success criteria\n\nTopic: {{topic}}\nGoal: {{goal}}\nContext: {{context}}\n\nSeparate verified facts from assumptions. Never invent sources.", ['research', 'planning', 'discovery'], ['GPT', 'Claude', 'Llama'], false, 'Research'],
        ['Code reviewer', 'skill', 'Review code for correctness, security, and best practices.', "# Code review\n\n## When to use\nUse when reviewing a patch or pull request.\n\n## Procedure\n1. Read the change and its surrounding code.\n2. Trace inputs through authorization, validation, and persistence.\n3. Check correctness, security, and failure handling.\n4. Report actionable findings with file and line references.\n5. Suggest focused tests for important behavior.\n\nPrioritize real defects. State what could not be verified.", ['code', 'review', 'quality'], ['GPT', 'Claude', 'Mistral'], true, 'Engineering'],
        ['Meeting notes', 'prompt', 'Turn rough notes into clear summaries, decisions, and next steps.', "Summarize these meeting notes.\n\nReturn:\n1. A short overview\n2. Decisions made\n3. Action items, with owner and due date where provided\n4. Open questions\n\nDo not invent attendees, dates, or commitments. Mark missing details as unspecified.\n\nNotes: {{meeting notes}}", ['meetings', 'notes'], ['GPT', 'Gemini', 'Llama'], false, 'Operations'],
        ['UX audit', 'skill', 'Evaluate a product flow for usability, clarity, and conversion.', "# UX audit\n\n## Inputs\nA product flow, screenshots, or a working interface.\n\n## Procedure\n1. Identify the user goal and primary task.\n2. Inspect navigation, readability, feedback, and recovery.\n3. Check keyboard access and mobile layouts.\n4. Rank findings by impact and effort.\n5. Recommend concrete improvements.\n\nDistinguish observations from assumptions and explain verification limits.", ['ux', 'design', 'audit'], ['Claude', 'Gemini', 'Mistral'], true, 'Product & UX'],
        ['Launch checklist', 'prompt', 'Create a practical checklist to take a product from draft to launch.', "Create a launch checklist for {{product or feature}}.\n\nGroup tasks into product, engineering, support, and communications.\nFor each task, suggest an owner role, dependency, and acceptance check.\nInclude a rollback plan and post-launch review.\n\nTarget audience: {{audience}}\nLaunch date: {{date}}", ['launch', 'checklist'], ['GPT', 'Claude', 'Gemini'], false, 'Operations'],
    ];
    $insert = $pdo->prepare('INSERT INTO items (title, type, description, content, tags, models, favorite, collection_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach (array_reverse($examples) as [$title, $type, $description, $content, $tags, $models, $favorite, $folder]) {
        $insert->execute([$title, $type, $description, $content, json_encode($tags), json_encode($models), (int) $favorite, $folders[$folder], $userId]);
    }
}
