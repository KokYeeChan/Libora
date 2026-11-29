<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#eaf0e2">
        <meta name="description" content="Your personal library of AI prompts and skills. Save what works. Find it when it matters.">
        <title>
            Libora — Your prompt & skill library
        </title>
        <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
        <link rel="stylesheet" href="assets/app.css">
        <link rel="stylesheet" href="assets/sage.css">
        <link rel="stylesheet" href="assets/settings.css">
        <script src="assets/app.js" defer>
        </script>
    </head>
    <body>
        <a class="skip-link" href="#main-content">
            Skip to content
        </a>
        <div id="loading-screen" class="loading-screen">
            <span class="brand-mark" aria-hidden="true">
                ◫
            </span>
            <p>
                Opening your library…
            </p>
        </div>
        <section id="auth-screen" class="auth-screen" hidden aria-label="Account access">
            <div class="auth-main">
                <a class="brand" href="./" aria-label="Libora home">
                    <svg class="logo" viewBox="0 0 32 32" aria-hidden="true">
                        <path d="M14 14C4 16 2 9 4 3c7-1 12 3 10 11Zm4 0C16 6 21 2 28 3c2 7-2 12-10 11Zm-4 4C16 26 11 30 4 29c-2-7 2-12 10-11Zm4 0c8-2 12 3 10 11-7 1-12-3-10-11Z"/>
                    </svg>
                    Libora
                    <span class="brand-period">
                        .
                    </span>
                </a>
                <div class="auth-form-wrap">
                    <div class="eyebrow">
                        <span class="tiny-line">
                        </span>
                        A little order. A lot of possibility.
                    </div>
                    <h1 id="auth-heading">
                        Welcome back.
                    </h1>
                    <p id="auth-description" class="muted">
                        Your best ideas, right where you left them.
                    </p>
                    <div class="auth-tabs" role="group" aria-label="Account action">
                        <button id="login-tab" class="active" type="button">
                            Log in
                        </button>
                        <button id="signup-tab" type="button">
                            Create account
                        </button>
                    </div>
                    <div id="setup-notice" class="notice" hidden>
                        One server setup step remains. Run
                        <code>
                            php scripts/setup.php
                        </code>
                        in the project folder to connect MySQL.
                    </div>
                    <form id="auth-form">
                        <div id="name-field" class="field" hidden>
                            <label for="auth-name">
                                Your name
                            </label>
                            <input id="auth-name" name="name" autocomplete="name" maxlength="80" placeholder="Alex Morgan">
                        </div>
                        <div class="field">
                            <label for="auth-email">
                                Email address
                            </label>
                            <input id="auth-email" name="email" type="email" autocomplete="email" required maxlength="254" placeholder="you@example.com">
                        </div>
                        <div class="field">
                            <label for="auth-password">
                                Password
                            </label>
                            <div class="password-wrap">
                                <input id="auth-password" name="password" type="password" autocomplete="current-password" minlength="12" maxlength="72" required placeholder="At least 12 characters">
                                <button id="password-toggle" type="button" class="text-button" aria-label="Show password">
                                    Show
                                </button>
                            </div>
                            <p id="password-hint" class="field-hint" hidden>
                                Use 12–72 characters. A long, unique passphrase works well.
                            </p>
                        </div>
                        <p id="auth-error" class="form-error" role="alert" hidden>
                        </p>
                        <button id="auth-submit" class="button primary auth-submit" type="submit">
                            Log in to your library
                        </button>
                        <p id="signup-note" class="field-hint center" hidden>
                            Includes six editable examples to get you started.
                        </p>
                    </form>
                    <p class="auth-footnote">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11" rx="2"/>
                            <path d="M8 10V6a4 4 0 0 1 8 0v4"/>
                        </svg>
                        A private space for your prompts and skills.
                    </p>
                </div>
                <div class="auth-bottom">
                    Built for the way you think.
                    <span>
                        Make good work repeatable.
                    </span>
                </div>
            </div>
            <aside class="auth-art" aria-label="About your library">
                <div class="art-top">
                    <span class="pill">
                        YOUR PERSONAL AI TOOLKIT
                    </span>
                    <span class="art-symbol">
                        ✳
                    </span>
                </div>
                <div class="art-copy">
                    <h2>
                        Save the spark.
                        <br>
                        <span>
                            Keep the skill.
                        </span>
                    </h2>
                    <p>
                        One home for the prompts and skills
                        <br>
                        that make your best work happen.
                    </p>
                </div>
                <div class="art-library" aria-hidden="true">
                    <div class="art-library-title">
                        <span>
                            MY LIBRARY
                        </span>
                        <span>
                            06 ITEMS
                        </span>
                    </div>
                    <div class="art-row selected">
                        <span class="art-icon">
                            ✧
                        </span>
                        <div>
                            <strong>
                                Brand voice writer
                            </strong>
                            <small>
                                Prompt · Writing
                            </small>
                        </div>
                        <span class="art-star">
                            ★
                        </span>
                    </div>
                    <div class="art-row">
                        <span class="art-icon">
                            ⌘
                        </span>
                        <div>
                            <strong>
                                Code reviewer
                            </strong>
                            <small>
                                Skill · Engineering
                            </small>
                        </div>
                        <span class="art-star">
                            ★
                        </span>
                    </div>
                    <div class="art-row">
                        <span class="art-icon">
                            ⌕
                        </span>
                        <div>
                            <strong>
                                Research brief
                            </strong>
                            <small>
                                Prompt · Research
                            </small>
                        </div>
                        <span>
                            ☆
                        </span>
                    </div>
                    <div class="art-models">
                        <span>
                            GPT
                        </span>
                        <span>
                            Claude
                        </span>
                        <span>
                            Gemini
                        </span>
                        <span>
                            + your workflow
                        </span>
                    </div>
                </div>
                <div class="art-bottom">
                    <span>
                        LESS SEARCHING. MORE CREATING.
                    </span>
                    <span>
                        01 / ∞
                    </span>
                </div>
            </aside>
        </section>
        <div id="app-screen" class="app-shell" hidden>
            <button id="sidebar-backdrop" class="sidebar-backdrop" aria-label="Close navigation" hidden>
            </button>
            <aside id="sidebar" class="sidebar" aria-label="Main navigation">
                <a class="brand" href="./">
                    <svg class="logo" viewBox="0 0 32 32" aria-hidden="true">
                        <path d="M14 14C4 16 2 9 4 3c7-1 12 3 10 11Zm4 0C16 6 21 2 28 3c2 7-2 12-10 11Zm-4 4C16 26 11 30 4 29c-2-7 2-12 10-11Zm4 0c8-2 12 3 10 11-7 1-12-3-10-11Z"/>
                    </svg>
                    Libora
                    <span class="brand-period">
                        .
                    </span>
                </a>
                <p class="sidebar-caption">
                    Your personal AI toolkit
                </p>
                <nav class="main-nav">
                    <button class="nav-button active" data-view="library">
                        <span data-icon="library">
                        </span>
                        Library
                        <span id="library-count" class="nav-count">
                            0
                        </span>
                    </button>
                    <button class="nav-button" data-view="favorites">
                        <span data-icon="star">
                        </span>
                        Favorites
                        <span id="favorite-count" class="nav-count">
                            0
                        </span>
                    </button>
                    <button class="nav-button" data-view="collections">
                        <span data-icon="folder">
                        </span>
                        Collections
                    </button>
                    <button class="nav-button" data-view="settings">
                        <span data-icon="settings"></span>
                        Settings
                    </button>
                </nav>
                <div class="sidebar-section-title">
                    <span>
                        COLLECTIONS
                    </span>
                    <button id="add-collection" class="icon-button" aria-label="New collection" title="New collection">
                        <span data-icon="plus">
                        </span>
                    </button>
                </div>
                <nav id="collection-nav" class="collection-nav" aria-label="Collections">
                </nav>
                <div class="sidebar-bottom">
                    <div class="sidebar-tip">
                        <span data-icon="spark">
                        </span>
                        <strong>
                            A good prompt is worth keeping.
                        </strong>
                        <p>
                            Save it once. Make it yours.
                            <br>
                            Use it again and again.
                        </p>
                    </div>
                    <div class="account">
                        <span id="account-avatar" class="avatar">
                            A
                        </span>
                        <div>
                            <strong id="account-name">
                                Your account
                            </strong>
                            <small>
                                Personal workspace
                            </small>
                        </div>
                        <button id="logout" class="icon-button" aria-label="Log out" title="Log out">
                            <span data-icon="logout">
                            </span>
                        </button>
                    </div>
                </div>
            </aside>
            <div class="workspace">
                <header class="topbar">
                    <button id="menu-toggle" class="icon-button mobile-menu" aria-label="Open navigation" aria-expanded="false">
                        <span data-icon="menu">
                        </span>
                    </button>
                    <label class="search-box" for="search">
                        <span data-icon="search">
                        </span>
                        <input id="search" aria-label="Search your library" type="search" placeholder="Search your library…" autocomplete="off">
                        <kbd>
                            /
                        </kbd>
                    </label>
                    <button id="new-item" class="button primary">
                        <span data-icon="plus">
                        </span>
                        <span>
                            New item
                        </span>
                    </button>
                </header>
                <main id="main-content" class="main-content" tabindex="-1">
                    <div class="page-heading">
                        <div>
                            <div class="eyebrow">
                                A SPACE FOR YOUR BEST WORK
                            </div>
                            <h1 id="page-title">
                                Library
                                <span class="heading-dot">
                                    .
                                </span>
                            </h1>
                            <p id="page-description" class="muted">
                                Your saved prompts and skills, ready when you are.
                            </p>
                        </div>
                        <span id="item-total" class="total-label">
                            0 items
                        </span>
                    </div>
                    <div id="collection-actions" class="collection-actions" hidden>
                        <button id="rename-collection" class="button subtle">
                            <span data-icon="edit">
                            </span>
                            Rename collection
                        </button>
                        <button id="delete-collection" class="button subtle danger">
                            Delete collection
                        </button>
                    </div>
                    <div id="library-controls" class="library-controls">
                        <div class="type-tabs" role="group" aria-label="Filter by item type">
                            <button class="active" data-type="all">
                                All items
                                <span id="all-type-count">
                                    0
                                </span>
                            </button>
                            <button data-type="prompt">
                                <span data-icon="prompt">
                                </span>
                                Prompts
                            </button>
                            <button data-type="skill">
                                <span data-icon="skill">
                                </span>
                                Skills
                            </button>
                        </div>
                        <div class="filters">
                            <label class="select-wrap">
                                <span class="sr-only">
                                    Filter by AI model
                                </span>
                                <select id="model-filter">
                                    <option value="">
                                        All models
                                    </option>
                                    <option>
                                        GPT
                                    </option>
                                    <option>
                                        Claude
                                    </option>
                                    <option>
                                        Gemini
                                    </option>
                                    <option>
                                        Llama
                                    </option>
                                    <option>
                                        Mistral
                                    </option>
                                </select>
                            </label>
                            <label class="select-wrap">
                                <span class="sr-only">
                                    Filter by tag
                                </span>
                                <select id="tag-filter">
                                    <option value="">
                                        All tags
                                    </option>
                                </select>
                            </label>
                        </div>
                    </div>
                    <div id="list-toolbar" class="list-toolbar">
                        <p id="result-count" class="muted">
                            Your library
                        </p>
                        <div>
                            <label class="sort-wrap">
                                <span class="sr-only">
                                    Sort items
                                </span>
                                <select id="sort">
                                    <option value="updated">
                                        Recently updated
                                    </option>
                                    <option value="name">
                                        Name: A to Z
                                    </option>
                                    <option value="created">
                                        Recently created
                                    </option>
                                </select>
                            </label>
                            <div class="view-toggle" role="group" aria-label="Library layout">
                                <button id="list-view" class="icon-button" aria-label="List view" aria-pressed="false">
                                    <span data-icon="list">
                                    </span>
                                </button>
                                <button id="grid-view" class="icon-button active" aria-label="Grid view" aria-pressed="true">
                                    <span data-icon="grid">
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="library-layout" class="library-layout">
                        <section id="items-region" class="items-region" aria-label="Saved items">
                            <div id="list-header" class="list-header">
                                <span>
                                    Name
                                </span>
                                <span>
                                    Type / Models
                                </span>
                                <span>
                                    Collection
                                </span>
                            </div>
                            <div id="item-list" class="item-list">
                            </div>
                            <div id="empty-state" class="empty-state" hidden>
                                <span data-icon="library">
                                </span>
                                <h2 id="empty-heading">
                                    Room for your next great idea.
                                </h2>
                                <p id="empty-description">
                                    Save a prompt or skill to start building your library.
                                </p>
                                <button id="empty-new" class="button primary">
                                    <span data-icon="plus">
                                    </span>
                                    New item
                                </button>
                                <button id="clear-filters" class="button subtle" hidden>
                                    Clear filters
                                </button>
                            </div>
                        </section>
                        <aside id="detail-panel" class="detail-panel" aria-label="Selected item" hidden>
                        </aside>
                    </div>
                    <div id="collections-grid" class="collections-grid" hidden>
                    </div>
                    <section id="settings-panel" class="settings-panel" aria-label="Library settings" hidden>
                        <section class="settings-card" aria-labelledby="models-settings-heading">
                            <div class="settings-card-heading">
                                <div><h2 id="models-settings-heading">AI models</h2><p>Your personal list for prompts and skills. Select up to five per item.</p></div>
                                <button id="settings-add-model" class="button primary" type="button"><span data-icon="plus"></span>Add model</button>
                            </div>
                            <div id="settings-models" class="settings-list"></div>
                            <p class="field-hint">Renaming updates your saved items. Models in use cannot be deleted until removed from those items.</p>
                        </section>
                        <section class="settings-card" aria-labelledby="collections-settings-heading">
                            <div class="settings-card-heading">
                                <div><h2 id="collections-settings-heading">Collections</h2><p>Organize your library around the way you work.</p></div>
                                <button id="settings-add-collection" class="button secondary" type="button"><span data-icon="plus"></span>Add collection</button>
                            </div>
                            <div id="settings-collections" class="settings-list"></div>
                            <p class="field-hint">Deleting a collection keeps its prompts and skills in your library as Unfiled.</p>
                        </section>
                    </section>
                    <footer class="workspace-footer">
                        <span>
                            Good work starts with a good prompt.
                        </span>
                        <span>
                            LIBORA
                            <span class="footer-spark">
                                ✳
                            </span>
                        </span>
                    </footer>
                </main>
            </div>
        </div>
        <dialog id="item-dialog" class="dialog item-dialog" aria-labelledby="editor-heading">
            <form id="item-form">
                <div class="dialog-header">
                    <div>
                        <div class="eyebrow">
                            MAKE GOOD WORK REPEATABLE
                        </div>
                        <h2 id="editor-heading">
                            New item
                        </h2>
                    </div>
                    <button type="button" class="icon-button" data-close="item-dialog" aria-label="Close editor">
                        <span data-icon="close">
                        </span>
                    </button>
                </div>
                <div class="dialog-body">
                    <input id="item-id" type="hidden">
                    <div class="editor-type" role="group" aria-label="Item type">
                        <label>
                            <input name="type" type="radio" value="prompt" checked>
                            <span>
                                <span data-icon="prompt">
                                </span>
                                Prompt
                            </span>
                        </label>
                        <label>
                            <input name="type" type="radio" value="skill">
                            <span>
                                <span data-icon="skill">
                                </span>
                                Skill
                            </span>
                        </label>
                    </div>
                    <div class="field">
                        <label for="item-title">
                            Title
                            <span class="required">
                                *
                            </span>
                        </label>
                        <input id="item-title" name="title" required maxlength="120" placeholder="Give this idea a name">
                    </div>
                    <div class="field">
                        <label for="item-description">
                            Short description
                            <span class="optional">
                                optional
                            </span>
                        </label>
                        <input id="item-description" name="description" maxlength="300" placeholder="What does it help you do?">
                    </div>
                    <div class="field">
                        <label for="item-content">
                            Content
                            <span class="required">
                                *
                            </span>
                            <span class="optional">
                                Plain text or Markdown
                            </span>
                        </label>
                        <textarea id="item-content" name="content" required maxlength="30000" rows="10" placeholder="Write your prompt, or document a skill’s instructions and workflow…">
                        </textarea>
                        <span class="field-hint">
                            Tip: use {{placeholders}} for details you’ll replace each time.
                        </span>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="item-collection">
                                Collection
                            </label>
                            <select id="item-collection" name="collection_id">
                            </select>
                        </div>
                        <div class="field">
                            <label for="item-tags">
                                Tags
                                <span class="optional">
                                    optional
                                </span>
                            </label>
                            <input id="item-tags" name="tags" maxlength="308" placeholder="writing, brand, content">
                            <span class="field-hint">
                                Comma separated · up to 10 tags
                            </span>
                        </div>
                    </div>
                    <div class="field models-picker-field">
                        <label for="item-model-picker">Compatible models <span id="model-counter" class="optional" aria-live="polite">0/5</span></label>
                        <select id="item-model-picker" aria-describedby="model-picker-hint"></select>
                        <div id="model-options" class="selected-models" aria-label="Selected models"></div>
                        <p id="model-picker-hint" class="field-hint">Choose 1–5 models. Manage this list in Settings.</p>
                    </div>
                    <label class="favorite-field">
                        <input id="item-favorite" type="checkbox">
                        <span data-icon="star">
                        </span>
                        Add to favorites
                    </label>
                    <p id="item-error" class="form-error" role="alert" hidden>
                    </p>
                </div>
                <div class="dialog-footer">
                    <button type="button" class="button secondary" data-close="item-dialog">
                        Cancel
                    </button>
                    <button id="save-item" type="submit" class="button primary">
                        Save item
                    </button>
                </div>
            </form>
        </dialog>
        <dialog id="collection-dialog" class="dialog small-dialog" aria-labelledby="collection-heading">
            <form id="collection-form">
                <div class="dialog-header">
                    <h2 id="collection-heading">
                        New collection
                    </h2>
                    <button type="button" class="icon-button" data-close="collection-dialog" aria-label="Close">
                        <span data-icon="close">
                        </span>
                    </button>
                </div>
                <div class="dialog-body">
                    <p class="muted">
                        A little space for ideas that belong together.
                    </p>
                    <input id="collection-id" type="hidden">
                    <div class="field">
                        <label for="collection-name">
                            Collection name
                        </label>
                        <input id="collection-name" required maxlength="60" placeholder="e.g. My writing toolkit">
                    </div>
                    <p id="collection-error" class="form-error" role="alert" hidden>
                    </p>
                </div>
                <div class="dialog-footer">
                    <button type="button" class="button secondary" data-close="collection-dialog">
                        Cancel
                    </button>
                    <button class="button primary" type="submit">
                        Save collection
                    </button>
                </div>
            </form>
        </dialog>
        <dialog id="model-dialog" class="dialog small-dialog" aria-labelledby="model-heading">
            <form id="model-form">
                <div class="dialog-header">
                    <h2 id="model-heading">Add model</h2>
                    <button type="button" class="icon-button" data-close="model-dialog" aria-label="Close model editor"><span data-icon="close"></span></button>
                </div>
                <div class="dialog-body">
                    <p class="muted">Add any model name you use, such as GPT-6.2 Sol or Gemini Carbon.</p>
                    <input id="model-id" type="hidden">
                    <div class="field"><label for="model-name">Model name</label><input id="model-name" required maxlength="80" placeholder="e.g. GPT-6.2 Sol"></div>
                    <p id="model-error" class="form-error" role="alert" hidden></p>
                </div>
                <div class="dialog-footer">
                    <button type="button" class="button secondary" data-close="model-dialog">Cancel</button>
                    <button type="submit" class="button primary">Save model</button>
                </div>
            </form>
        </dialog>
        <dialog id="confirm-dialog" class="dialog small-dialog" aria-labelledby="confirm-heading">
            <div class="dialog-header">
                <h2 id="confirm-heading">
                    Delete item?
                </h2>
            </div>
            <div class="dialog-body">
                <p id="confirm-description" class="muted">
                </p>
                <p id="confirm-error" class="form-error" role="alert" hidden>
                </p>
            </div>
            <div class="dialog-footer">
                <button id="confirm-cancel" class="button secondary" type="button">
                    Cancel
                </button>
                <button id="confirm-delete" class="button destructive" type="button">
                    Delete
                </button>
            </div>
        </dialog>
        <div id="toast" class="toast" role="status" aria-live="polite" hidden>
        </div>
        <noscript>
            <div class="noscript">
                Please enable JavaScript to use Libora.
            </div>
        </noscript>
    </body>
</html>
