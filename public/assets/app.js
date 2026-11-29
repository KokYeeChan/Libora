'use strict';

// All untrusted content is rendered as text nodes. Prompts and Markdown are never
// interpreted as HTML or executed. Authentication lives only in HttpOnly cookies.
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const state = {
    csrf: '', user: null, items: [], collections: [],
    model_names: ['GPT', 'Claude', 'Gemini', 'Llama', 'Mistral'],
    model_catalog: [], editorModels: [],
    view: 'library', collectionId: null, type: 'all', selectedId: null,
    authMode: 'login', layout: 'grid', pendingConfirmation: null,
};
let toastTimer;
let lastDetailTrigger;

const iconPaths = {
    settings: ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z', 'M9 3h6l1 3 3 1 2 5-2 5-3 1-1 3H9l-1-3-3-1-2-5 2-5 3-1 1-3Z'],
    library: ['m12 3 9 5-9 5-9-5 9-5Z', 'm3 12 9 5 9-5', 'm3 16 9 5 9-5'],
    star: ['m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z'],
    folder: ['M3 7V5a1 1 0 0 1 1-1h5l2 3h9a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7Z'],
    plus: ['M12 5v14', 'M5 12h14'], search: ['M20 20l-5-5', 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z'],
    prompt: ['M20 11a8 8 0 0 1-8 8H5l-3 3V11a9 9 0 0 1 18 0Z'],
    skill: ['m8 6-5 6 5 6', 'm16 6 5 6-5 6', 'm14 3-4 18'],
    spark: ['m12 2 2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2Z'],
    logout: ['M9 4H4v16h5', 'M9 12h12', 'm17 8 4 4-4 4'],
    menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'], close: ['m6 6 12 12', 'M6 18 18 6'],
    edit: ['m15 4 5 5', 'm3 21 5-1L21 7l-5-5L3 15v6Z'],
    copy: ['M9 9h12v12H9V9Z', 'M5 16H3V3h13v2'],
    trash: ['M3 6h18', 'M9 6V3h6v3', 'm5 6 1 15h12l1-15', 'M10 10v7', 'M14 10v7'],
    list: ['M8 5h13', 'M8 12h13', 'M8 19h13', 'M3 5h.01', 'M3 12h.01', 'M3 19h.01'],
    grid: ['M3 3h7v7H3V3Z', 'M14 3h7v7h-7V3Z', 'M3 14h7v7H3v-7Z', 'M14 14h7v7h-7v-7Z'],
    leaf: ['M4 20C3 10 9 3 21 3c0 12-7 18-17 17Z', 'M4 20 17 7'],
    petals: ['M11 11C3 12 2 7 3 3c5-1 9 1 8 8Z', 'M13 11c-1-7 3-9 8-8 1 5-1 9-8 8Z', 'M11 13c1 7-3 9-8 8-1-5 1-9 8-8Z', 'M13 13c7-1 9 3 8 8-5 1-9-1-8-8Z'],
    diamond: ['m12 2 10 10-10 10L2 12 12 2Z', 'm12 2 0 20', 'M2 12h20'],
    arches: ['M2 11a10 10 0 0 1 20 0H2Z', 'M2 22a10 10 0 0 1 20 0H2Z'],
};

function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    for (const pathData of iconPaths[name] || iconPaths.library) {
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', pathData);
        svg.append(path);
    }
    return svg;
}

function element(tag, className = '', text = '') {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
}

function actionButton(text, className, handler, iconName = '') {
    const button = element('button', className);
    button.type = 'button';
    if (iconName) button.append(icon(iconName));
    if (text) button.append(document.createTextNode(text));
    button.addEventListener('click', handler);
    return button;
}

function showError(selector, message = '') {
    const node = $(selector);
    node.textContent = message;
    node.hidden = !message;
}

function toast(message, isError = false) {
    const node = $('#toast');
    node.textContent = message;
    node.classList.toggle('error', isError);
    node.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { node.hidden = true; }, isError ? 6500 : 3500);
}

async function api(action, body) {
    let response;
    try {
        response = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
            method: body === undefined ? 'GET' : 'POST',
            credentials: 'same-origin',
            headers: body === undefined ? { Accept: 'application/json' } : {
                Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': state.csrf,
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch {
        throw new Error('Could not reach the server. Check your connection and try again.');
    }
    let data;
    try { data = await response.json(); } catch { throw new Error('The server returned an unexpected response. Please try again.'); }
    if (data.csrf) state.csrf = data.csrf;
    if (!response.ok) {
        if (response.status === 401 && state.user) {
            clearAccount();
            showAuth();
            $$('dialog[open]').forEach(dialog => dialog.close());
        }
        throw new Error(data.error || 'Something went wrong. Please try again.');
    }
    return data;
}

function applyLibrary(data) {
    state.user = data.user;
    state.items = data.items;
    state.collections = data.collections;
    state.model_names = data.model_names;
    state.model_catalog = data.model_catalog;
    if (state.selectedId && !state.items.some(item => item.id === state.selectedId)) state.selectedId = null;
    render();
}

function clearAccount() {
    state.user = null;
    state.items = [];
    state.collections = [];
    state.model_catalog = [];
    state.model_names = [];
    state.editorModels = [];
    state.selectedId = null;
    state.collectionId = null;
    state.view = 'library';
    state.type = 'all';
    // Remove private text from the DOM as well as from memory on logout/expiry.
    $('#item-list').replaceChildren();
    $('#detail-panel').replaceChildren();
    $('#collections-grid').replaceChildren();
    $('#collection-nav').replaceChildren();
    $('#settings-models').replaceChildren();
    $('#settings-collections').replaceChildren();
    $('#model-options').replaceChildren();
    $('#item-model-picker').replaceChildren();
    $('#model-filter').replaceChildren(new Option('All models', ''));
    $('#item-form').reset();
    $('#collection-form').reset();
    $('#model-form').reset();
    $('#search').value = '';
    $('#model-filter').value = '';
    $('#tag-filter').replaceChildren(new Option('All tags', ''));
    $('#auth-password').value = '';
    $('#account-name').textContent = 'Your account';
}

function showAuth() {
    $('#loading-screen').hidden = true;
    $('#app-screen').hidden = true;
    $('#auth-screen').hidden = false;
    document.title = 'Libora — Your prompt & skill library';
}

function setAuthMode(mode) {
    state.authMode = mode;
    const signup = mode === 'signup';
    $('#login-tab').classList.toggle('active', !signup);
    $('#signup-tab').classList.toggle('active', signup);
    $('#name-field').hidden = !signup;
    $('#auth-name').required = signup;
    $('#password-hint').hidden = !signup;
    $('#signup-note').hidden = !signup;
    $('#auth-password').autocomplete = signup ? 'new-password' : 'current-password';
    $('#auth-heading').textContent = signup ? 'Make room for great work.' : 'Welcome back.';
    $('#auth-description').textContent = signup ? 'Your best prompts and skills deserve a home.' : 'Your best ideas, right where you left them.';
    $('#auth-submit').textContent = signup ? 'Create your library' : 'Log in to your library';
    showError('#auth-error');
}

function showApp() {
    $('#loading-screen').hidden = true;
    $('#auth-screen').hidden = true;
    $('#app-screen').hidden = false;
    $('#auth-password').value = '';
    window.scrollTo({ top: 0, behavior: 'instant' });
    if (window.matchMedia('(min-width: 1001px)').matches && !state.selectedId && state.items.length) {
        state.selectedId = state.items[0].id;
        renderItems();
    }
}

function collectionName(id) {
    return state.collections.find(collection => collection.id === id)?.name || 'Unfiled';
}

function baseItems() {
    return state.items.filter(item => (state.view !== 'favorites' || item.favorite) &&
        (state.collectionId === null || item.collection_id === state.collectionId));
}

function filteredItems() {
    const query = $('#search').value.trim().toLocaleLowerCase();
    const model = $('#model-filter').value;
    const tag = $('#tag-filter').value;
    const items = baseItems().filter(item =>
        (state.type === 'all' || item.type === state.type) &&
        (!model || item.models.includes(model)) && (!tag || item.tags.includes(tag)) &&
        (!query || [item.title, item.description, item.content, ...item.tags, ...item.models, collectionName(item.collection_id)].join(' ').toLocaleLowerCase().includes(query)));
    const sort = $('#sort').value;
    return items.sort((a, b) => sort === 'name' ? a.title.localeCompare(b.title) :
        (sort === 'created' ? b.created_at.localeCompare(a.created_at) : b.updated_at.localeCompare(a.updated_at)) || b.id - a.id);
}

function setView(view, collectionId = null) {
    state.view = view;
    state.collectionId = collectionId;
    state.selectedId = null;
    resetFilters();
    closeSidebar();
    render();
}

function resetFilters() {
    state.type = 'all';
    $('#search').value = '';
    $('#model-filter').value = '';
    $('#tag-filter').value = '';
}

function render() {
    if (!state.user) return;
    $('#account-name').textContent = state.user.name;
    $('#account-avatar').textContent = state.user.name.slice(0, 1).toLocaleUpperCase();
    $('#library-count').textContent = state.items.length;
    $('#favorite-count').textContent = state.items.filter(item => item.favorite).length;
    $$('.main-nav .nav-button').forEach(button => {
        const active = !state.collectionId && button.dataset.view === state.view;
        button.classList.toggle('active', active);
        if (active) button.setAttribute('aria-current', 'page'); else button.removeAttribute('aria-current');
    });
    const nav = $('#collection-nav');
    nav.replaceChildren();
    for (const collection of state.collections) {
        const button = actionButton('', `nav-button${state.collectionId === collection.id ? ' active' : ''}`, () => setView('library', collection.id), 'folder');
        button.append(element('span', 'collection-label', collection.name), element('span', 'nav-count', String(state.items.filter(item => item.collection_id === collection.id).length)));
        if (state.collectionId === collection.id) button.setAttribute('aria-current', 'page');
        nav.append(button);
    }
    const heading = state.collectionId ? collectionName(state.collectionId) : state.view === 'favorites' ? 'Favorites' : state.view === 'collections' ? 'Collections' : state.view === 'settings' ? 'Settings' : 'Library';
    $('#page-title').replaceChildren(document.createTextNode(heading), element('span', 'heading-dot', '.'));
    document.title = `${heading} — Libora`;
    $('#page-description').textContent = state.view === 'collections' ? 'A place for everything. A little more room to think.' : state.view === 'favorites' ? 'The tried, the trusted, and the worth-keeping.' : state.collectionId ? 'Prompts and skills that belong together.' : 'Your saved prompts and skills, ready when you are.';
    if (state.view === 'settings') $('#page-description').textContent = 'Your models. Your collections. A library that fits you.';
    $('#collection-actions').hidden = !state.collectionId;
    const collectionsView = state.view === 'collections';
    const settingsView = state.view === 'settings';
    $('#library-controls').hidden = collectionsView || settingsView;
    $('#list-toolbar').hidden = collectionsView || settingsView;
    $('#library-layout').hidden = collectionsView || settingsView;
    $('#collections-grid').hidden = !collectionsView;
    $('#settings-panel').hidden = !settingsView;
    const previousModel = $('#model-filter').value;
    $('#model-filter').replaceChildren(new Option('All models', ''), ...state.model_names.map(name => new Option(name, name)));
    if (state.model_names.includes(previousModel)) $('#model-filter').value = previousModel;
    if (settingsView) {
        renderSettings();
        return;
    }
    if (collectionsView) {
        renderCollections();
        return;
    }
    const previousTag = $('#tag-filter').value;
    const allTags = [...new Set(baseItems().flatMap(item => item.tags))].sort((a, b) => a.localeCompare(b));
    $('#tag-filter').replaceChildren(new Option('All tags', ''), ...allTags.map(tag => new Option(tag, tag)));
    if (allTags.includes(previousTag)) $('#tag-filter').value = previousTag;
    renderItems();
}

function renderCollections() {
    const grid = $('#collections-grid');
    grid.replaceChildren();
    const query = $('#search').value.trim().toLocaleLowerCase();
    const collections = state.collections.filter(collection => collection.name.toLocaleLowerCase().includes(query));
    $('#item-total').textContent = `${collections.length} collection${collections.length === 1 ? '' : 's'}`;
    collections.forEach(collection => {
        const card = actionButton('', 'collection-card', () => setView('library', collection.id));
        const folder = element('span'); folder.append(icon('folder'));
        const count = state.items.filter(item => item.collection_id === collection.id).length;
        card.append(folder, element('h2', '', collection.name), element('p', '', `${count} item${count === 1 ? '' : 's'}`));
        grid.append(card);
    });
    const add = actionButton('', 'collection-card add-card', () => openCollectionEditor());
    const plus = element('span'); plus.append(icon('plus'));
    add.append(plus, element('h2', '', 'New collection'), element('p', '', 'Give your ideas a home.'));
    grid.append(add);
}

function renderSettings() {
    $('#item-total').textContent = `${state.model_catalog.length} models · ${state.collections.length} collections`;
    const query = $('#search').value.trim().toLocaleLowerCase();
    for (const kind of ['models', 'collections']) {
        const list = $(`#settings-${kind}`);
        list.replaceChildren();
        const records = kind === 'models' ? state.model_catalog : state.collections;
        const filtered = records.filter(record => record.name.toLocaleLowerCase().includes(query));
        for (const record of filtered) {
            const count = state.items.filter(item => kind === 'models' ? item.models.includes(record.name) : item.collection_id === record.id).length;
            const row = element('div', 'settings-row');
            const label = element('div', 'settings-row-label');
            label.append(element('strong', '', record.name), element('small', '', `${count} saved item${count === 1 ? '' : 's'}`));
            const actions = element('div', 'settings-row-actions');
            const edit = actionButton('', 'icon-button', () => kind === 'models' ? openModelEditor(record) : openCollectionEditor(record), 'edit');
            edit.setAttribute('aria-label', `Rename ${kind === 'models' ? 'model' : 'collection'} ${record.name}`);
            const remove = actionButton('', 'icon-button danger', () => {
                if (kind === 'collections') return removeCollection(record);
                confirmDelete('Delete model?', `Remove “${record.name}” from your model list? Models used by saved items must be removed from those items first.`, async () => {
                    applyLibrary(await api('delete_model', { id: record.id })); toast('Model removed.');
                });
            }, 'trash');
            remove.setAttribute('aria-label', `Delete ${kind === 'models' ? 'model' : 'collection'} ${record.name}`);
            actions.append(edit, remove); row.append(label, actions); list.append(row);
        }
        if (!filtered.length) list.append(element('p', 'settings-empty muted', query ? 'No matches for this search.' : kind === 'models' ? 'Add your first model to get started.' : 'Add a collection to organize your library.'));
    }
}

function openModelEditor(model = null) {
    $('#model-form').reset();
    showError('#model-error');
    $('#model-heading').textContent = model ? 'Rename model' : 'Add model';
    $('#model-id').value = model?.id || '';
    $('#model-name').value = model?.name || '';
    $('#model-dialog').showModal();
    $('#model-name').focus();
}

function removeCollection(collection) {
    confirmDelete('Delete collection?', `“${collection.name}” will be removed. Its prompts and skills will stay in your library as Unfiled.`, async () => {
        const data = await api('delete_collection', { id: collection.id });
        state.collectionId = null; state.selectedId = null;
        if (state.view !== 'settings') state.view = 'collections';
        applyLibrary(data); toast('Collection deleted. Your items are safe.');
    });
}

function renderItems() {
    const items = filteredItems();
    if (state.selectedId && !items.some(item => item.id === state.selectedId)) state.selectedId = null;
    $('#all-type-count').textContent = baseItems().length;
    $$('[data-type]').forEach(button => {
        button.classList.toggle('active', state.type === button.dataset.type);
        button.setAttribute('aria-pressed', String(state.type === button.dataset.type));
    });
    $('#item-total').textContent = `${baseItems().length} item${baseItems().length === 1 ? '' : 's'}`;
    $('#result-count').textContent = `${items.length} item${items.length === 1 ? '' : 's'}${items.length !== baseItems().length ? ` of ${baseItems().length}` : ' in your library'}`;
    const list = $('#item-list');
    list.replaceChildren();
    items.forEach(item => {
        const row = element('article', `item-row${state.selectedId === item.id ? ' selected' : ''}`);
        row.dataset.type = item.type;
        const star = actionButton('', `item-favorite${item.favorite ? ' is-favorite' : ''}`, async event => {
            event.stopPropagation();
            star.disabled = true;
            try { applyLibrary(await api('favorite', { id: item.id, favorite: !item.favorite })); }
            catch (error) { toast(error.message, true); star.disabled = false; }
        }, 'star');
        star.setAttribute('aria-label', `${item.favorite ? 'Unfavorite' : 'Favorite'} ${item.title}`);
        star.setAttribute('aria-pressed', String(item.favorite));
        const info = element('div', 'item-info');
        const itemIcon = element('span', 'item-icon');
        itemIcon.append(icon(item.type === 'skill' ? 'diamond' : item.id % 2 ? 'leaf' : 'petals'));
        const text = element('div', 'item-title-wrap');
        const title = actionButton(item.title, 'item-title-button', event => { event.stopPropagation(); selectItem(item.id, title); });
        title.setAttribute('aria-expanded', String(state.selectedId === item.id));
        title.setAttribute('aria-controls', 'detail-panel');
        text.append(title, element('p', 'item-description', item.description || (item.type === 'skill' ? 'A reusable workflow for your AI toolkit.' : 'A prompt, ready for your next idea.')));
        info.append(itemIcon, text);
        const meta = element('div', 'item-meta');
        const badge = element('span', 'type-badge', item.type === 'skill' ? 'Skill' : 'Prompt');
        // Cards expose the type above the title; list mode keeps it in metadata.
        text.prepend(badge.cloneNode(true));
        const models = element('div', 'model-chips');
        item.models.forEach(model => models.append(element('span', 'model-chip', model)));
        meta.append(badge, models);
        const collection = element('div', 'item-collection');
        collection.append(icon('folder'), element('span', '', collectionName(item.collection_id)));
        const footer = element('div', 'item-footer');
        const tags = element('div', 'item-card-tags');
        item.tags.slice(0, 3).forEach(tag => tags.append(element('span', 'card-tag', tag)));
        footer.append(collection, tags);
        row.append(star, info, meta, footer);
        row.addEventListener('click', () => selectItem(item.id, title));
        list.append(row);
    });
    $('#empty-state').hidden = items.length > 0;
    $('#list-header').hidden = items.length === 0;
    const hasFilters = !!($('#search').value || $('#model-filter').value || $('#tag-filter').value || state.type !== 'all');
    $('#empty-heading').textContent = hasFilters ? 'No matches. New possibilities.' : state.view === 'favorites' ? 'Keep your best work close.' : 'Room for your next great idea.';
    $('#empty-description').textContent = hasFilters ? 'Try another search or clear your filters.' : state.view === 'favorites' ? 'Tap the star on any prompt or skill to find it here.' : 'Save a prompt or skill to start building your library.';
    $('#clear-filters').hidden = !hasFilters;
    $('#empty-new').hidden = hasFilters || state.view === 'favorites';
    $('#library-layout').classList.toggle('grid-mode', state.layout === 'grid');
    $('#library-layout').classList.toggle('has-detail', !!state.selectedId);
    renderDetail();
}

function selectItem(id, trigger) {
    state.selectedId = id;
    lastDetailTrigger = trigger;
    renderItems();
    if (window.matchMedia('(max-width: 760px)').matches) {
        $('#detail-close').focus();
    }
}

function detailSection(title) {
    const section = element('section', 'detail-section');
    section.append(element('h3', '', title));
    return section;
}

function renderDetail() {
    const panel = $('#detail-panel');
    panel.replaceChildren();
    const item = state.items.find(candidate => candidate.id === state.selectedId);
    panel.hidden = !item;
    const mobile = window.matchMedia('(max-width: 760px)').matches;
    const modal = !!item && mobile;
    if (modal) {
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'true');
    } else {
        panel.removeAttribute('role');
        panel.removeAttribute('aria-modal');
    }
    // The mobile inspector covers the workspace. Keep keyboard and assistive
    // technology focus inside it until the user closes it.
    for (const selector of ['.topbar', '.page-heading', '#collection-actions', '#library-controls', '#list-toolbar', '#items-region', '.workspace-footer']) {
        $(selector).inert = modal;
    }
    if (!item) return;
    const top = element('div', 'detail-top');
    panel.dataset.type = item.type;
    const badge = element('span', 'type-badge'); badge.append(icon(item.type), document.createTextNode(item.type === 'skill' ? 'Skill' : 'Prompt'));
    const identity = element('div', 'detail-identity');
    const illustration = element('span', 'detail-illustration');
    illustration.append(icon(item.type === 'skill' ? 'diamond' : 'leaf'));
    identity.append(illustration, badge);
    const actions = element('div');
    const star = actionButton('', `icon-button item-favorite${item.favorite ? ' is-favorite' : ''}`, async () => {
        star.disabled = true;
        try { applyLibrary(await api('favorite', { id: item.id, favorite: !item.favorite })); }
        catch (error) { toast(error.message, true); star.disabled = false; }
    }, 'star');
    star.setAttribute('aria-label', item.favorite ? 'Remove from favorites' : 'Add to favorites');
    star.setAttribute('aria-pressed', String(item.favorite));
    const close = actionButton('', 'icon-button', closeDetail, 'close');
    close.id = 'detail-close'; close.setAttribute('aria-label', 'Close item details');
    actions.append(star, close); top.append(identity, actions);
    const buttons = element('div', 'detail-buttons');
    buttons.append(actionButton('Copy content', 'button primary', () => copyContent(item), 'copy'), actionButton('Edit', 'button secondary', () => openItemEditor(item), 'edit'));
    const content = detailSection(item.type === 'skill' ? 'Skill instructions' : 'Prompt content');
    const preview = element('pre', 'detail-content', item.content);
    preview.tabIndex = 0; preview.setAttribute('aria-label', 'Content preview');
    content.append(preview);
    const collection = detailSection('Collection');
    const folder = element('div', 'detail-collection'); folder.append(icon('folder'), document.createTextNode(collectionName(item.collection_id)));
    collection.append(folder);
    const tags = detailSection('Tags');
    const tagList = element('div', 'tag-chips');
    item.tags.forEach(tag => tagList.append(actionButton(tag, 'tag-chip', () => { $('#tag-filter').value = tag; state.selectedId = null; renderItems(); })));
    if (!item.tags.length) tagList.append(element('span', 'field-hint', 'No tags yet'));
    tags.append(tagList);
    const models = detailSection('Compatible models');
    const modelHeading = $('h3', models);
    modelHeading.className = 'model-heading';
    modelHeading.append(element('small', '', `${item.models.length}/5 · max 5`));
    const checks = element('div', 'model-checks');
    item.models.forEach(model => {
        const selected = item.models.includes(model);
        const check = element('span', `model-check${selected ? ' checked' : ''}`, model);
        check.setAttribute('aria-label', `${model}: ${selected ? 'compatible' : 'not selected'}`);
        checks.append(check);
    });
    models.append(checks);
    const date = new Date(item.updated_at.replace(' ', 'T') + 'Z');
    const dateText = Number.isNaN(date.valueOf()) ? '' : `Updated ${date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })}`;
    const remove = actionButton('Delete item', 'detail-delete', () => confirmDelete('Delete item?', `“${item.title}” will be permanently deleted from your library.`, async () => {
        applyLibrary(await api('delete_item', { id: item.id })); toast('Item deleted.');
    }), 'trash');
    const modelSummary = element('div', 'model-chips detail-model-summary');
    item.models.forEach(model => modelSummary.append(element('span', 'model-chip', model)));
    panel.append(top, element('h2', '', item.title), element('p', 'detail-description', item.description), modelSummary, buttons, content, collection, tags, models, element('p', 'detail-date', dateText), remove);
}

function closeDetail() {
    state.selectedId = null;
    renderItems();
    if (lastDetailTrigger?.isConnected) lastDetailTrigger.focus();
    else $('.item-title-button')?.focus();
}

async function copyContent(item) {
    try {
        if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(item.content);
        else {
            // Legacy local HTTP fallback, called only after an explicit user click.
            const input = element('textarea', 'sr-only', item.content);
            document.body.append(input); input.select();
            const copied = document.execCommand('copy'); input.remove();
            if (!copied) throw new Error('Clipboard unavailable');
        }
        toast('Copied. Ready for your next conversation.');
    } catch { toast('Clipboard unavailable. Select and copy the content from the preview.', true); }
}

function openItemEditor(item = null) {
    $('#item-form').reset();
    showError('#item-error');
    $('#editor-heading').textContent = item ? 'Edit item' : 'New item';
    $('#item-id').value = item?.id || '';
    $('#item-title').value = item?.title || '';
    $('#item-description').value = item?.description || '';
    $('#item-content').value = item?.content || '';
    $(`input[name="type"][value="${item?.type || 'prompt'}"]`).checked = true;
    const collections = $('#item-collection');
    collections.replaceChildren(new Option('Unfiled', ''), ...state.collections.map(collection => new Option(collection.name, String(collection.id))));
    collections.value = String(item?.collection_id || state.collectionId || '');
    $('#item-tags').value = item?.tags.join(', ') || '';
    $('#item-favorite').checked = item?.favorite || false;
    state.editorModels = [...(item?.models || [])];
    updateModelCount();
    $('#item-dialog').showModal();
    $('#item-title').focus();
}

function updateModelCount() {
    const selected = state.editorModels;
    const picker = $('#item-model-picker');
    picker.replaceChildren(new Option(selected.length === 5 ? '5 models selected — remove one to change' : state.model_names.length ? 'Choose a model…' : 'Add models in Settings first', ''));
    state.model_names.forEach(name => {
        const option = new Option(name, name);
        option.disabled = selected.includes(name) || selected.length >= 5;
        picker.append(option);
    });
    picker.disabled = selected.length >= 5 || !state.model_names.length;
    $('#model-counter').textContent = `${selected.length}/5`;
    const chips = $('#model-options'); chips.replaceChildren();
    selected.forEach(name => {
        const remove = actionButton(name, 'selected-model-chip', () => {
            state.editorModels = state.editorModels.filter(value => value !== name);
            updateModelCount(); $('#item-model-picker').focus();
        });
        remove.append(icon('close'));
        remove.setAttribute('aria-label', `Remove ${name}`);
        chips.append(remove);
    });
}

function openCollectionEditor(collection = null) {
    $('#collection-form').reset();
    showError('#collection-error');
    $('#collection-heading').textContent = collection ? 'Rename collection' : 'New collection';
    $('#collection-id').value = collection?.id || '';
    $('#collection-name').value = collection?.name || '';
    $('#collection-dialog').showModal();
    $('#collection-name').focus();
}

function confirmDelete(title, description, handler) {
    $('#confirm-heading').textContent = title;
    $('#confirm-description').textContent = description;
    showError('#confirm-error');
    state.pendingConfirmation = handler;
    $('#confirm-dialog').showModal();
    $('#confirm-cancel').focus();
}

function closeSidebar() {
    $('#sidebar').classList.remove('open');
    $('#sidebar-backdrop').hidden = true;
    $('#menu-toggle').setAttribute('aria-expanded', 'false');
    $('#sidebar').inert = window.matchMedia('(max-width: 760px)').matches;
    $('.workspace').inert = false;
}

function setLayout(layout) {
    state.layout = layout;
    for (const mode of ['list', 'grid']) {
        $(`#${mode}-view`).classList.toggle('active', layout === mode);
        $(`#${mode}-view`).setAttribute('aria-pressed', String(layout === mode));
    }
    renderItems();
}

// Wire stable shell controls once. Dynamic records own their local handlers.
$$('[data-icon]').forEach(node => node.append(icon(node.dataset.icon)));
$('#login-tab').addEventListener('click', () => setAuthMode('login'));
$('#signup-tab').addEventListener('click', () => setAuthMode('signup'));
$('#password-toggle').addEventListener('click', () => {
    const visible = $('#auth-password').type === 'password';
    $('#auth-password').type = visible ? 'text' : 'password';
    $('#password-toggle').textContent = visible ? 'Hide' : 'Show';
    $('#password-toggle').setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
});
$('#auth-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = $('#auth-submit'); button.disabled = true;
    showError('#auth-error');
    try {
        const body = { email: $('#auth-email').value, password: $('#auth-password').value };
        if (state.authMode === 'signup') body.name = $('#auth-name').value;
        applyLibrary(await api(state.authMode, body));
        showApp();
        toast(state.authMode === 'signup' ? 'Welcome to Libora. Your library starts here.' : 'Welcome back.');
    } catch (error) { showError('#auth-error', error.message); }
    finally { button.disabled = false; }
});
$('#logout').addEventListener('click', async () => {
    try {
        await api('logout', {});
        clearAccount(); closeSidebar(); showAuth(); toast('You’ve been logged out.');
    } catch (error) { toast(error.message, true); }
});
$$('[data-view]').forEach(button => button.addEventListener('click', () => setView(button.dataset.view)));
$$('[data-type]').forEach(button => button.addEventListener('click', () => { state.type = button.dataset.type; renderItems(); }));
$('#search').addEventListener('input', () => { if (state.view === 'settings') renderSettings(); else if (state.view === 'collections') renderCollections(); else renderItems(); });
for (const id of ['model-filter', 'tag-filter', 'sort']) $(`#${id}`).addEventListener('change', renderItems);
$('#clear-filters').addEventListener('click', () => { resetFilters(); renderItems(); });
$('#new-item').addEventListener('click', () => openItemEditor());
$('#empty-new').addEventListener('click', () => openItemEditor());
$('#add-collection').addEventListener('click', () => openCollectionEditor());
$('#settings-add-collection').addEventListener('click', () => openCollectionEditor());
$('#settings-add-model').addEventListener('click', () => openModelEditor());
$('#item-model-picker').addEventListener('change', event => {
    const name = event.target.value;
    if (name && state.editorModels.length < 5 && !state.editorModels.includes(name)) {
        state.editorModels.push(name);
    }
    updateModelCount();
});
$('#model-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = $('button[type="submit"]', event.currentTarget); button.disabled = true;
    showError('#model-error');
    try {
        const body = { name: $('#model-name').value };
        if ($('#model-id').value) body.id = Number($('#model-id').value);
        applyLibrary(await api('save_model', body));
        $('#model-dialog').close(); toast('Model list updated.');
    } catch (error) { showError('#model-error', error.message); }
    finally { button.disabled = false; }
});
$('#rename-collection').addEventListener('click', () => openCollectionEditor(state.collections.find(collection => collection.id === state.collectionId)));
$('#delete-collection').addEventListener('click', () => {
    removeCollection(state.collections.find(collection => collection.id === state.collectionId));
});
$('#list-view').addEventListener('click', () => setLayout('list'));
$('#grid-view').addEventListener('click', () => setLayout('grid'));
$$('[data-close]').forEach(button => button.addEventListener('click', () => $(`#${button.dataset.close}`).close()));
$('#item-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = $('#save-item'); button.disabled = true;
    showError('#item-error');
    try {
        const models = [...state.editorModels];
        if (!models.length || models.length > 5) throw new Error('Select between 1 and 5 compatible models.');
        const tags = $('#item-tags').value.split(',').map(tag => tag.trim()).filter(Boolean);
        if (tags.length > 10 || tags.some(tag => [...tag].length > 30)) throw new Error('Use up to 10 tags, with at most 30 characters each.');
        const body = {
            title: $('#item-title').value, description: $('#item-description').value,
            content: $('#item-content').value, type: $('input[name="type"]:checked').value,
            collection_id: $('#item-collection').value ? Number($('#item-collection').value) : null,
            tags, models, favorite: $('#item-favorite').checked,
        };
        if ($('#item-id').value) body.id = Number($('#item-id').value);
        const data = await api('save_item', body);
        resetFilters(); state.view = 'library'; state.collectionId = null;
        state.selectedId = data.saved_id;
        applyLibrary(data); $('#item-dialog').close(); toast('Saved to your library.');
    } catch (error) { showError('#item-error', error.message); }
    finally { button.disabled = false; }
});
$('#collection-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = $('button[type="submit"]', event.currentTarget); button.disabled = true;
    showError('#collection-error');
    try {
        const body = { name: $('#collection-name').value };
        if ($('#collection-id').value) body.id = Number($('#collection-id').value);
        applyLibrary(await api('save_collection', body));
        $('#collection-dialog').close(); toast('Collection saved.');
    } catch (error) { showError('#collection-error', error.message); }
    finally { button.disabled = false; }
});
$('#confirm-cancel').addEventListener('click', () => $('#confirm-dialog').close());
$('#confirm-delete').addEventListener('click', async () => {
    const button = $('#confirm-delete'); button.disabled = true;
    try { if (state.pendingConfirmation) await state.pendingConfirmation(); $('#confirm-dialog').close(); }
    catch (error) { showError('#confirm-error', error.message); }
    finally { button.disabled = false; }
});
$('#confirm-dialog').addEventListener('close', () => { state.pendingConfirmation = null; });
$('#menu-toggle').addEventListener('click', () => {
    const open = !$('#sidebar').classList.contains('open');
    $('#sidebar').classList.toggle('open', open);
    $('#sidebar-backdrop').hidden = !open;
    $('#menu-toggle').setAttribute('aria-expanded', String(open));
    $('#sidebar').inert = !open;
    $('.workspace').inert = open;
    if (open) $('.main-nav button').focus();
});
$('#sidebar-backdrop').addEventListener('click', closeSidebar);
window.matchMedia('(max-width: 760px)').addEventListener('change', () => {
    closeSidebar();
    if (state.user) render();
});
document.addEventListener('keydown', event => {
    if (event.key === 'Tab' && $('#sidebar').classList.contains('open')) {
        const controls = $$('a, button', $('#sidebar'));
        const first = controls[0]; const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
    if (event.key === 'Tab' && state.selectedId && window.matchMedia('(max-width: 760px)').matches && !$('dialog[open]')) {
        const focusable = $$('button, [tabindex="0"]', $('#detail-panel')).filter(node => !node.disabled);
        const first = focusable[0]; const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    }
    if (event.key === '/' && state.user && !event.ctrlKey && !event.metaKey && !event.altKey &&
        !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName) && !$('dialog[open]')) {
        event.preventDefault(); $('#search').focus();
    }
    if (event.key === 'Escape' && !$('dialog[open]')) {
        if ($('#sidebar').classList.contains('open')) { closeSidebar(); $('#menu-toggle').focus(); }
        else if (state.selectedId) closeDetail();
    }
});

async function start() {
    closeSidebar();
    setLayout(state.layout);
    try {
        const session = await api('session');
        $('#setup-notice').hidden = session.configured;
        if (session.authenticated) { applyLibrary(await api('library')); showApp(); }
        else showAuth();
    } catch (error) { showAuth(); showError('#auth-error', error.message); }
}
start();
