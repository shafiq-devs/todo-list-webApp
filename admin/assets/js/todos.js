(function () {
    'use strict';

    var cfg = window.TODO_APP || {};
    var state = {
        summary: cfg.summary || {},
        categories: cfg.categories || [],
        tasks: cfg.tasks || { items: [], total: 0, page: 1, total_pages: 1 },
        filters: cfg.filters || {
            view: 'all',
            category_id: '',
            due_date: '',
            priority: 0,
            status: '',
            search: '',
            page: 1
        },
        layout: 'list',
        csrf: cfg.csrf || '',
        today: cfg.today || localTodayStr(),
        isSyncing: false,
        pendingSyncCount: 0
    };

    try {
        var savedLayout = localStorage.getItem('todo_layout_mode');
        if (savedLayout === 'grid' || savedLayout === 'list') {
            state.layout = savedLayout;
        }
    } catch (e) {}

    var searchTimer = null;

    function localTodayStr() {
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + day;
    }

    // ----------------------------------------------------------------------
    // IndexedDB Offline Storage & Sync Queue
    // ----------------------------------------------------------------------
    var IDB_NAME = 'todo_offline_db';
    var IDB_VERSION = 1;
    var dbPromise = null;

    function openIDB() {
        if (!window.indexedDB) {
            return Promise.reject(new Error('No IndexedDB'));
        }
        if (dbPromise) return dbPromise;
        dbPromise = new Promise(function (resolve, reject) {
            var req = window.indexedDB.open(IDB_NAME, IDB_VERSION);
            req.onupgradeneeded = function (e) {
                var db = e.target.result;
                if (!db.objectStoreNames.contains('snapshot')) {
                    db.createObjectStore('snapshot', { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains('queue')) {
                    db.createObjectStore('queue', { keyPath: 'seq', autoIncrement: true });
                }
            };
            req.onsuccess = function (e) { resolve(e.target.result); };
            req.onerror = function (e) { reject(e.target.error); };
        });
        return dbPromise;
    }

    function idbGetSnapshot() {
        return openIDB().then(function (db) {
            return new Promise(function (resolve) {
                var tx = db.transaction('snapshot', 'readonly');
                var req = tx.objectStore('snapshot').get('main');
                req.onsuccess = function () { resolve(req.result || null); };
                req.onerror = function () { resolve(null); };
            });
        }).catch(function () { return null; });
    }

    function idbSaveSnapshot(categories, allTasks) {
        return openIDB().then(function (db) {
            return new Promise(function (resolve) {
                var tx = db.transaction('snapshot', 'readwrite');
                tx.objectStore('snapshot').put({
                    key: 'main',
                    categories: categories || [],
                    allTasks: allTasks || [],
                    updatedAt: Date.now()
                });
                tx.oncomplete = function () { resolve(true); };
                tx.onerror = function () { resolve(false); };
            });
        }).catch(function () { return false; });
    }

    function idbGetQueue() {
        return openIDB().then(function (db) {
            return new Promise(function (resolve) {
                var tx = db.transaction('queue', 'readonly');
                var req = tx.objectStore('queue').getAll();
                req.onsuccess = function () {
                    var rows = req.result || [];
                    rows.sort(function (a, b) { return a.seq - b.seq; });
                    resolve(rows);
                };
                req.onerror = function () { resolve([]); };
            });
        }).catch(function () { return []; });
    }

    function idbEnqueue(action) {
        return openIDB().then(function (db) {
            return new Promise(function (resolve) {
                var tx = db.transaction('queue', 'readwrite');
                tx.objectStore('queue').add(action);
                tx.oncomplete = function () { resolve(true); };
                tx.onerror = function () { resolve(false); };
            });
        }).catch(function () { return false; });
    }

    function idbRemoveQueueItem(seq) {
        return openIDB().then(function (db) {
            return new Promise(function (resolve) {
                var tx = db.transaction('queue', 'readwrite');
                tx.objectStore('queue').delete(seq);
                tx.oncomplete = function () { resolve(true); };
                tx.onerror = function () { resolve(false); };
            });
        }).catch(function () { return false; });
    }

    function updateSyncPill() {
        var pill = document.getElementById('todoSyncPill');
        if (!pill) return;
        var offline = (navigator.onLine === false);
        if (state.isSyncing) {
            pill.className = 'todo-sync-pill';
            pill.innerHTML = '<i class="fa fa-refresh fa-spin" aria-hidden="true"></i> Syncing...';
            pill.style.display = 'inline-flex';
        } else if (offline) {
            pill.className = 'todo-sync-pill is-offline';
            pill.innerHTML = '<i class="fa fa-wifi" aria-hidden="true"></i> Offline'
                + (state.pendingSyncCount > 0 ? ' (' + state.pendingSyncCount + ')' : '');
            pill.style.display = 'inline-flex';
        } else if (state.pendingSyncCount > 0) {
            pill.className = 'todo-sync-pill';
            pill.innerHTML = '<i class="fa fa-clock-o" aria-hidden="true"></i> Pending Sync (' + state.pendingSyncCount + ')';
            pill.style.display = 'inline-flex';
        } else {
            pill.style.display = 'none';
        }
    }

    function refreshQueueBadge() {
        return idbGetQueue().then(function (rows) {
            state.pendingSyncCount = rows.length;
            updateSyncPill();
            return rows;
        });
    }

    function computeOfflineSummary(allTasks, categories) {
        var today = state.today || localTodayStr();
        var s = {
            total_tasks: 0,
            today_tasks: 0,
            completed_tasks: 0,
            overdue_tasks: 0,
            inbox_count: 0,
            upcoming_count: 0,
            urgent_count: 0,
            pending_tasks: 0
        };
        var catPending = {};
        allTasks.forEach(function (t) {
            s.total_tasks++;
            if (t.status === 'completed') {
                s.completed_tasks++;
            } else {
                s.pending_tasks++;
                if (t.due_date === today) s.today_tasks++;
                if (t.due_date && t.due_date < today) s.overdue_tasks++;
                if (t.due_date && t.due_date > today) s.upcoming_count++;
                if (!t.category_id || !t.due_date) s.inbox_count++;
                if (parseInt(t.priority, 10) === 1) s.urgent_count++;
                if (t.category_id) {
                    catPending[t.category_id] = (catPending[t.category_id] || 0) + 1;
                }
            }
        });
        var nextCats = (categories || []).map(function (c) {
            return Object.assign({}, c, { pending_count: catPending[c.id] || 0 });
        });
        return { summary: s, categories: nextCats };
    }

    function filterOfflineTasks(allTasks) {
        var today = state.today || localTodayStr();
        var f = state.filters;
        var search = (f.search || '').trim().toLowerCase();

        var filtered = (allTasks || []).filter(function (t) {
            if (f.view === 'inbox') {
                if (!(t.status === 'pending' && (!t.category_id || !t.due_date))) return false;
            } else if (f.view === 'today') {
                if (!(t.status === 'pending' && t.due_date === today)) return false;
            } else if (f.view === 'upcoming') {
                if (!(t.status === 'pending' && t.due_date && t.due_date > today)) return false;
            } else if (f.view === 'completed') {
                if (t.status !== 'completed') return false;
            }

            if (f.category_id === 'none') {
                if (t.category_id) return false;
            } else if (f.category_id !== '' && String(t.category_id) !== String(f.category_id)) {
                return false;
            }

            if (f.due_date === 'overdue') {
                if (!(t.status === 'pending' && t.due_date && t.due_date < today)) return false;
            } else if (f.due_date === 'no_date') {
                if (t.due_date) return false;
            } else if (/^\d{4}-\d{2}-\d{2}$/.test(f.due_date || '')) {
                if (t.due_date !== f.due_date) return false;
            }

            if (parseInt(f.priority, 10) > 0 && parseInt(t.priority, 10) !== parseInt(f.priority, 10)) {
                return false;
            }
            if (f.status && t.status !== f.status) {
                return false;
            }
            if (search && String(t.title || '').toLowerCase().indexOf(search) === -1) {
                return false;
            }
            return true;
        });

        filtered.sort(function (a, b) {
            if (a.status !== b.status) return a.status === 'pending' ? -1 : 1;
            var aHas = a.due_date ? 0 : 1;
            var bHas = b.due_date ? 0 : 1;
            if (aHas !== bHas) return aHas - bHas;
            if (a.due_date && b.due_date && a.due_date !== b.due_date) {
                return a.due_date < b.due_date ? -1 : 1;
            }
            if (a.priority !== b.priority) return a.priority - b.priority;
            return b.id - a.id;
        });

        var perPage = 24;
        var total = filtered.length;
        var totalPages = Math.max(1, Math.ceil(total / perPage));
        var page = Math.max(1, Math.min(f.page || 1, totalPages));
        var start = (page - 1) * perPage;
        return {
            items: filtered.slice(start, start + perPage),
            total: total,
            page: page,
            per_page: perPage,
            total_pages: totalPages
        };
    }

    function renderFromOfflineSnapshot() {
        return idbGetSnapshot().then(function (snap) {
            if (!snap) return false;
            var allTasks = snap.allTasks || [];
            var computed = computeOfflineSummary(allTasks, snap.categories || state.categories);
            state.summary = computed.summary;
            state.categories = computed.categories;
            state.tasks = filterOfflineTasks(allTasks);
            renderAll();
            return true;
        });
    }

    function warmOfflineCache() {
        if (navigator.onLine === false) return;
        var isFullUnfiltered = (
            state.filters.view === 'all' &&
            !state.filters.category_id &&
            !state.filters.due_date &&
            !state.filters.priority &&
            !state.filters.status &&
            !state.filters.search &&
            (state.tasks.total || 0) <= 24
        );
        if (isFullUnfiltered) {
            idbSaveSnapshot(state.categories, state.tasks.items || []);
            return;
        }
        fetch('actions/todos/list.php?view=all&with_categories=1&per_page=200', { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (res) {
                if (res && res.ok && res.tasks) {
                    idbSaveSnapshot(res.categories || state.categories, res.tasks.items || []);
                }
            })
            .catch(function () {});
    }

    function addTaskOffline(formData) {
        var title = String(formData.get('title') || '').trim();
        if (!title) {
            showToast('Task title is required.', true);
            return Promise.resolve(null);
        }
        var desc = String(formData.get('description') || '').trim();
        var catIdRaw = String(formData.get('category_id') || '').trim();
        var catId = catIdRaw ? parseInt(catIdRaw, 10) : null;
        var dueDate = String(formData.get('due_date') || '').trim() || null;
        var isUrgent = formData.get('is_urgent') === '1';
        var catObj = catId ? findCategory(catId) : null;
        var today = state.today || localTodayStr();
        var tempId = -Date.now();

        var newTask = {
            id: tempId,
            category_id: catId,
            category_name: catObj ? catObj.name : null,
            category_color: catObj ? catObj.color : null,
            category_icon: catObj ? catObj.icon : null,
            title: title,
            description: desc || null,
            due_date: dueDate,
            priority: isUrgent ? 1 : 4,
            status: 'pending',
            is_overdue: !!(dueDate && dueDate < today),
            is_today: !!(dueDate && dueDate === today)
        };

        return idbGetSnapshot().then(function (snap) {
            var cats = (snap && snap.categories) ? snap.categories : state.categories;
            var allTasks = (snap && snap.allTasks) ? snap.allTasks.slice() : (state.tasks.items || []).slice();
            allTasks.unshift(newTask);
            return idbSaveSnapshot(cats, allTasks);
        }).then(function () {
            return idbEnqueue({
                type: 'add',
                temp_id: tempId,
                data: {
                    title: title,
                    description: desc,
                    category_id: catIdRaw,
                    due_date: dueDate || '',
                    is_urgent: isUrgent ? '1' : '0'
                },
                created_at: Date.now()
            });
        }).then(function () {
            return refreshQueueBadge();
        }).then(function () {
            return renderFromOfflineSnapshot();
        }).then(function () {
            showToast('Saved offline. Will sync when online.', false);
            return { ok: true, offline: true, id: tempId };
        });
    }

    function toggleTaskOffline(taskId) {
        return idbGetSnapshot().then(function (snap) {
            var cats = (snap && snap.categories) ? snap.categories : state.categories;
            var allTasks = (snap && snap.allTasks) ? snap.allTasks.slice() : (state.tasks.items || []).slice();
            var today = state.today || localTodayStr();
            var found = false;
            var newStatus = 'pending';

            for (var i = 0; i < allTasks.length; i++) {
                if (Number(allTasks[i].id) === Number(taskId)) {
                    newStatus = allTasks[i].status === 'completed' ? 'pending' : 'completed';
                    allTasks[i] = Object.assign({}, allTasks[i], {
                        status: newStatus,
                        is_overdue: (newStatus === 'pending' && !!allTasks[i].due_date && allTasks[i].due_date < today)
                    });
                    found = true;
                    break;
                }
            }
            if (!found) return null;
            return idbSaveSnapshot(cats, allTasks).then(function () {
                return idbEnqueue({
                    type: 'toggle',
                    task_id: Number(taskId),
                    created_at: Date.now()
                });
            }).then(function () {
                return refreshQueueBadge();
            }).then(function () {
                return renderFromOfflineSnapshot();
            }).then(function () {
                showToast(newStatus === 'completed' ? 'Completed offline (pending sync).' : 'Moved to pending offline.', false);
                return { ok: true, offline: true };
            });
        });
    }

    function syncOfflineQueue() {
        if (state.isSyncing || navigator.onLine === false) {
            updateSyncPill();
            return Promise.resolve(false);
        }

        return idbGetQueue().then(function (items) {
            if (!items.length) {
                state.pendingSyncCount = 0;
                updateSyncPill();
                return false;
            }

            state.isSyncing = true;
            state.pendingSyncCount = items.length;
            updateSyncPill();

            var tempIdMap = {};
            var chain = Promise.resolve();
            var syncedCount = 0;

            items.forEach(function (item) {
                chain = chain.then(function () {
                    if (item.type === 'add') {
                        var fd = new FormData();
                        fd.append('csrf_token', state.csrf);
                        fd.append('title', item.data.title || '');
                        fd.append('description', item.data.description || '');
                        fd.append('category_id', item.data.category_id || '');
                        fd.append('due_date', item.data.due_date || '');
                        fd.append('is_urgent', item.data.is_urgent || '0');
                        return fetch('actions/todos/save_task.php', {
                            method: 'POST',
                            body: fd,
                            credentials: 'same-origin'
                        }).then(function (r) { return r.json(); }).then(function (res) {
                            if (res && res.ok) {
                                tempIdMap[item.temp_id] = res.id;
                                syncedCount++;
                                return idbRemoveQueueItem(item.seq);
                            }
                            if (res && res.redirect) {
                                window.location.href = res.redirect;
                            }
                            throw new Error((res && res.error) || 'Sync error');
                        });
                    }

                    if (item.type === 'toggle') {
                        var targetId = tempIdMap[item.task_id] || item.task_id;
                        if (!targetId || targetId < 0) {
                            return idbRemoveQueueItem(item.seq);
                        }
                        var fdT = new FormData();
                        fdT.append('csrf_token', state.csrf);
                        fdT.append('id', String(targetId));
                        return fetch('actions/todos/toggle_task.php', {
                            method: 'POST',
                            body: fdT,
                            credentials: 'same-origin'
                        }).then(function (r) { return r.json(); }).then(function (res) {
                            if (res && res.ok) {
                                syncedCount++;
                                return idbRemoveQueueItem(item.seq);
                            }
                            if (res && res.error === 'Task not found.') {
                                return idbRemoveQueueItem(item.seq);
                            }
                            throw new Error((res && res.error) || 'Sync error');
                        });
                    }
                    return null;
                });
            });

            return chain.then(function () {
                state.isSyncing = false;
                return refreshQueueBadge().then(function () {
                    if (syncedCount > 0) {
                        fetchList(true);
                        showToast('Offline changes synced!', false);
                    }
                    return true;
                });
            }).catch(function () {
                state.isSyncing = false;
                refreshQueueBadge();
                return false;
            });
        });
    }

    // ----------------------------------------------------------------------
    // Core Helpers & Rendering
    // ----------------------------------------------------------------------
    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showToast(msg, isError) {
        var toast = document.getElementById('todoToast');
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'todo-toast' + (isError ? ' is-error' : '');
        toast.style.display = 'block';
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.style.display = 'none';
        }, 2500);
    }

    function appendFilters(fd, prefix) {
        fd.append(prefix + 'view', state.filters.view || 'all');
        fd.append(prefix + 'category_id', state.filters.category_id || '');
        fd.append(prefix + 'due_date', state.filters.due_date || '');
        fd.append(prefix + 'priority', String(state.filters.priority || 0));
        fd.append(prefix + 'status', state.filters.status || '');
        fd.append(prefix + 'search', state.filters.search || '');
        fd.append(prefix + 'page', String(state.filters.page || 1));
    }

    function postAction(url, formData) {
        formData.append('csrf_token', state.csrf);
        appendFilters(formData, 'filter_');

        return fetch(url, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.ok) {
                if (res.redirect) {
                    window.location.href = res.redirect;
                    return null;
                }
                showToast(res.error || 'Action failed.', true);
                return null;
            }
            applyServerPayload(res);
            warmOfflineCache();
            if (res.message) {
                showToast(res.message, false);
            }
            return res;
        })
        .catch(function () {
            // Network failure fallback for Add or Toggle
            if (url.indexOf('save_task.php') !== -1 && !formData.get('id')) {
                return addTaskOffline(formData);
            }
            if (url.indexOf('toggle_task.php') !== -1 && formData.get('id')) {
                return toggleTaskOffline(parseInt(formData.get('id'), 10));
            }
            showToast('You are offline. Reconnect to perform this action.', true);
            return null;
        });
    }

    function fetchList(withCategories) {
        if (navigator.onLine === false) {
            renderFromOfflineSnapshot();
            syncUrl();
            return;
        }

        var qs = new URLSearchParams({
            view: state.filters.view || 'all',
            category_id: state.filters.category_id || '',
            due_date: state.filters.due_date || '',
            priority: String(state.filters.priority || 0),
            status: state.filters.status || '',
            search: state.filters.search || '',
            page: String(state.filters.page || 1)
        });
        if (withCategories) {
            qs.set('with_categories', '1');
        }

        fetch('actions/todos/list.php?' + qs.toString(), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.ok) {
                    if (res.redirect) window.location.href = res.redirect;
                    return;
                }
                applyServerPayload(res);
                warmOfflineCache();
            })
            .catch(function () {
                renderFromOfflineSnapshot();
            });
    }

    function applyServerPayload(res) {
        if (res.summary) state.summary = res.summary;
        if (res.categories) state.categories = res.categories;
        if (res.tasks) state.tasks = res.tasks;
        renderAll();
        syncUrl();
    }

    function syncUrl() {
        if (!window.history || !window.history.replaceState) return;
        var qs = new URLSearchParams();
        if (state.filters.view && state.filters.view !== 'all') qs.set('view', state.filters.view);
        if (state.filters.category_id) qs.set('category_id', state.filters.category_id);
        if (state.filters.due_date) qs.set('due_date', state.filters.due_date);
        if (state.filters.priority) qs.set('priority', String(state.filters.priority));
        if (state.filters.status) qs.set('status', state.filters.status);
        if (state.filters.search) qs.set('search', state.filters.search);
        var q = qs.toString();
        window.history.replaceState(null, '', 'todos' + (q ? '?' + q : ''));
    }

    function setText(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = String(val);
    }

    function renderSummary() {
        var s = state.summary || {};
        setText('statTotal', s.total_tasks || 0);
        setText('statToday', s.today_tasks || 0);
        setText('statUrgent', s.urgent_count || 0);
        setText('statOverdue', s.overdue_tasks || 0);

        setText('cntInbox', s.inbox_count || 0);
        setText('cntToday', s.today_tasks || 0);
        setText('cntUpcoming', s.upcoming_count || 0);
        setText('cntAll', s.total_tasks || 0);
        setText('cntCompleted', s.completed_tasks || 0);
        setText('cntUrgent', s.urgent_count || 0);

        var isUrgentMode = (parseInt(state.filters.priority, 10) === 1);
        document.querySelectorAll('.todo-view-btn[data-view]').forEach(function (btn) {
            btn.classList.toggle('active', !isUrgentMode && btn.getAttribute('data-view') === state.filters.view);
        });
        var urgentBtn = document.getElementById('btnUrgentView');
        if (urgentBtn) {
            urgentBtn.classList.toggle('active', isUrgentMode);
        }

        document.querySelectorAll('.todo-mnav-btn').forEach(function (btn) {
            btn.classList.toggle('active', !isUrgentMode && btn.getAttribute('data-mview') === state.filters.view);
        });
    }

    function renderCategories() {
        var strip = document.getElementById('todoCatStrip');
        if (strip) {
            var html = '<button type="button" class="todo-cat-pill ' + (state.filters.category_id === '' ? 'active' : '') + '" data-cat-id="">All</button>';
            html += '<button type="button" class="todo-cat-pill ' + (state.filters.category_id === 'none' ? 'active' : '') + '" data-cat-id="none"><i class="fa fa-inbox" aria-hidden="true"></i> Uncategorized</button>';
            state.categories.forEach(function (cat) {
                var active = String(state.filters.category_id) === String(cat.id) ? ' active' : '';
                html += '<button type="button" class="todo-cat-pill' + active + '" data-cat-id="' + cat.id + '">'
                    + '<span class="todo-cat-dot" style="background:' + esc(cat.color) + '" aria-hidden="true"></span>'
                    + '<i class="fa ' + esc(cat.icon) + '" style="color:' + esc(cat.color) + '" aria-hidden="true"></i> '
                    + esc(cat.name) + ' <span class="text-muted">(' + (cat.pending_count || 0) + ')</span>'
                    + '</button>';
            });
            strip.innerHTML = html;
        }

        var selects = [
            { id: 'quickCategory', emptyLabel: 'Inbox (No Category)' },
            { id: 'taskModalCategory', emptyLabel: 'No Category (Inbox)' },
            { id: 'filterCategory', emptyLabel: 'All Categories', includeNone: true }
        ];
        selects.forEach(function (selCfg) {
            var sel = document.getElementById(selCfg.id);
            if (!sel) return;
            var prev = selCfg.id === 'filterCategory' ? state.filters.category_id : sel.value;
            var opts = '<option value="">' + esc(selCfg.emptyLabel) + '</option>';
            if (selCfg.includeNone) {
                opts += '<option value="none">Uncategorized</option>';
            }
            state.categories.forEach(function (cat) {
                opts += '<option value="' + cat.id + '">' + esc(cat.name) + '</option>';
            });
            sel.innerHTML = opts;
            sel.value = prev || '';
        });

        renderCategoryManagerList();
    }

    function getContrastInk(hex) {
        var m = /^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(String(hex || ''));
        if (!m) return '#ffffff';
        var r = parseInt(m[1], 16), g = parseInt(m[2], 16), b = parseInt(m[3], 16);
        var yiq = ((r * 299) + (g * 587) + (b * 114)) / 1000;
        return yiq >= 155 ? '#0f172a' : '#ffffff';
    }

    function renderCategoryManagerList() {
        var box = document.getElementById('catMgrList');
        if (!box) return;
        if (!state.categories.length) {
            box.innerHTML = '<div class="text-center text-muted" style="padding:14px;">No categories yet.</div>';
            return;
        }
        box.innerHTML = state.categories.map(function (cat) {
            var ink = getContrastInk(cat.color);
            return '<div class="cat-mgr-row">'
                + '<div>'
                + '<span class="todo-badge-cat" style="background:' + esc(cat.color) + ';color:' + ink + '"><i class="fa ' + esc(cat.icon) + '" aria-hidden="true"></i> ' + esc(cat.name) + '</span>'
                + ' <small class="text-muted">' + (cat.pending_count || 0) + ' pending</small>'
                + '</div>'
                + '<div style="white-space:nowrap;">'
                + '<button type="button" class="todo-icon-btn js-edit-cat" data-id="' + cat.id + '" aria-label="Edit category" title="Edit"><i class="fa fa-pencil" aria-hidden="true"></i></button> '
                + '<button type="button" class="todo-icon-btn is-danger js-del-cat" data-id="' + cat.id + '" aria-label="Delete category" title="Delete"><i class="fa fa-trash" aria-hidden="true"></i></button>'
                + '</div>'
                + '</div>';
        }).join('');
    }

    function formatDateBadge(task) {
        if (!task.due_date) {
            return '<span class="todo-badge-date text-muted"><i class="fa fa-calendar-o" aria-hidden="true"></i> No date</span>';
        }
        var cls = 'todo-badge-date';
        var label = task.due_date;
        if (task.is_overdue) {
            cls += ' is-overdue';
            label = 'Overdue: ' + task.due_date;
        } else if (task.is_today) {
            cls += ' is-today';
            label = 'Today';
        }
        return '<span class="' + cls + '"><i class="fa fa-calendar" aria-hidden="true"></i> ' + esc(label) + '</span>';
    }

    function categoryBadge(task) {
        if (!task.category_name) {
            return '<span class="label label-default" style="border-radius:999px;padding:3px 9px;">Inbox</span>';
        }
        var bg = task.category_color || '#3a86ff';
        var ink = getContrastInk(bg);
        return '<span class="todo-badge-cat" style="background:' + esc(bg) + ';color:' + ink + '">'
            + '<i class="fa ' + esc(task.category_icon || 'fa-folder-o') + '" aria-hidden="true"></i> ' + esc(task.category_name) + '</span>';
    }

    function priorityBadge(prio) {
        var p = parseInt(prio, 10) || 4;
        if (p !== 1) return '';
        return '<span class="todo-badge-prio prio-1"><i class="fa fa-bolt" aria-hidden="true"></i> Urgent</span>';
    }

    function renderTasks() {
        var container = document.getElementById('todoItemsContainer');
        if (!container) return;

        var items = (state.tasks && state.tasks.items) ? state.tasks.items : [];
        if (!items.length) {
            container.innerHTML = '<div class="todo-empty"><i class="fa fa-check-square-o" aria-hidden="true"></i><strong>No tasks found</strong><p style="margin:4px 0 0;">Add a task or adjust your filters.</p></div>';
            renderPagination();
            return;
        }

        if (state.layout === 'grid') {
            container.innerHTML = '<div class="todo-grid">' + items.map(function (t) {
                var done = t.status === 'completed';
                return '<div class="todo-card' + (done ? ' is-completed' : '') + '" data-task-id="' + t.id + '">'
                    + '<div>'
                    + '<div class="todo-card-head">'
                    + '<button type="button" class="todo-check-btn js-toggle-task' + (done ? ' checked' : '') + '" data-id="' + t.id + '" aria-label="' + (done ? 'Mark as pending' : 'Mark as completed') + '" title="' + (done ? 'Mark as pending' : 'Mark as completed') + '">'
                    + (done ? '<i class="fa fa-check" aria-hidden="true"></i>' : '')
                    + '</button>'
                    + '<div class="todo-item-main">'
                    + '<div class="todo-item-title">' + esc(t.title) + '</div>'
                    + (t.description ? '<div class="todo-item-desc">' + esc(t.description) + '</div>' : '')
                    + '</div>'
                    + priorityBadge(t.priority)
                    + '</div>'
                    + '</div>'
                    + '<div class="todo-card-foot">'
                    + '<div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">'
                    + categoryBadge(t) + ' ' + formatDateBadge(t)
                    + '</div>'
                    + '<div class="todo-item-actions">'
                    + '<button type="button" class="todo-icon-btn js-edit-task" data-id="' + t.id + '" aria-label="Edit task" title="Edit"><i class="fa fa-pencil" aria-hidden="true"></i></button>'
                    + '<button type="button" class="todo-icon-btn is-danger js-del-task" data-id="' + t.id + '" aria-label="Delete task" title="Delete"><i class="fa fa-trash" aria-hidden="true"></i></button>'
                    + '</div>'
                    + '</div>'
                    + '</div>';
            }).join('') + '</div>';
        } else {
            container.innerHTML = '<div class="todo-list">' + items.map(function (t) {
                var done = t.status === 'completed';
                return '<div class="todo-list-item' + (done ? ' is-completed' : '') + '" data-task-id="' + t.id + '">'
                    + '<div class="todo-item-left">'
                    + '<button type="button" class="todo-check-btn js-toggle-task' + (done ? ' checked' : '') + '" data-id="' + t.id + '" aria-label="' + (done ? 'Mark as pending' : 'Mark as completed') + '" title="' + (done ? 'Mark as pending' : 'Mark as completed') + '">'
                    + (done ? '<i class="fa fa-check" aria-hidden="true"></i>' : '')
                    + '</button>'
                    + '<div class="todo-item-main">'
                    + '<div class="todo-item-title">' + esc(t.title) + '</div>'
                    + (t.description ? '<div class="todo-item-desc">' + esc(t.description) + '</div>' : '')
                    + '</div>'
                    + '</div>'
                    + '<div class="todo-item-actions">'
                    + '<button type="button" class="todo-icon-btn js-edit-task" data-id="' + t.id + '" aria-label="Edit task" title="Edit"><i class="fa fa-pencil" aria-hidden="true"></i></button>'
                    + '<button type="button" class="todo-icon-btn is-danger js-del-task" data-id="' + t.id + '" aria-label="Delete task" title="Delete"><i class="fa fa-trash" aria-hidden="true"></i></button>'
                    + '</div>'
                    + '</div>';
            }).join('') + '</div>';
        }

        renderPagination();
    }

    function renderPagination() {
        var wrap = document.getElementById('todoPagination');
        if (!wrap) return;
        var totalPages = (state.tasks && state.tasks.total_pages) ? state.tasks.total_pages : 1;
        var cur = (state.tasks && state.tasks.page) ? state.tasks.page : 1;
        if (totalPages <= 1) {
            wrap.innerHTML = '';
            return;
        }
        var html = '<ul class="pagination pagination-sm no-margin">';
        for (var p = 1; p <= totalPages; p++) {
            html += '<li class="' + (p === cur ? 'active' : '') + '"><a href="#" data-page="' + p + '">' + p + '</a></li>';
        }
        html += '</ul>';
        wrap.innerHTML = html;
    }

    function renderLayoutButtons() {
        document.querySelectorAll('.js-layout-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-layout') === state.layout);
        });
    }

    function renderFilterInputs() {
        var sInput = document.getElementById('filterSearch');
        var dInput = document.getElementById('filterDueDate');
        var stSelect = document.getElementById('filterStatus');
        if (sInput && sInput.value !== (state.filters.search || '')) sInput.value = state.filters.search || '';
        if (dInput) dInput.value = (/^\d{4}-\d{2}-\d{2}$/.test(state.filters.due_date || '')) ? state.filters.due_date : '';
        if (stSelect) stSelect.value = state.filters.status || '';

        var activeCount = 0;
        if (state.filters.category_id) activeCount++;
        if (state.filters.due_date) activeCount++;
        if (state.filters.status) activeCount++;

        var toggleBtn = document.getElementById('btnToggleFilters');
        var badge = document.getElementById('activeFilterBadge');
        if (toggleBtn) toggleBtn.classList.toggle('has-active', activeCount > 0);
        if (badge) {
            badge.textContent = String(activeCount);
            badge.style.display = activeCount > 0 ? 'inline-block' : 'none';
        }

        var resetBtn = document.getElementById('btnResetFilters');
        if (resetBtn) {
            var hasAny = activeCount > 0 || !!state.filters.search;
            resetBtn.style.display = hasAny ? 'inline-block' : 'none';
        }
    }

    function renderAll() {
        renderSummary();
        renderCategories();
        renderFilterInputs();
        renderLayoutButtons();
        renderTasks();
        updateSyncPill();
    }

    function findTask(id) {
        var items = (state.tasks && state.tasks.items) ? state.tasks.items : [];
        for (var i = 0; i < items.length; i++) {
            if (items[i].id === id) return items[i];
        }
        return null;
    }

    function findCategory(id) {
        for (var i = 0; i < state.categories.length; i++) {
            if (Number(state.categories[i].id) === id) return state.categories[i];
        }
        return null;
    }

    function openTaskModal(task) {
        if (task && navigator.onLine === false) {
            showToast('Editing tasks requires an internet connection.', true);
            return;
        }
        document.getElementById('taskModalId').value = task ? task.id : '';
        document.getElementById('taskModalTitle').value = task ? task.title : '';
        document.getElementById('taskModalDesc').value = task && task.description ? task.description : '';

        var defaultCat = '';
        if (task) {
            defaultCat = task.category_id ? String(task.category_id) : '';
        } else if (state.filters.category_id && state.filters.category_id !== 'none') {
            defaultCat = String(state.filters.category_id);
        }
        document.getElementById('taskModalCategory').value = defaultCat;

        var defaultDate = '';
        if (task) {
            defaultDate = task.due_date ? task.due_date : '';
        } else if (state.filters.view === 'today' && state.today) {
            defaultDate = state.today;
        }
        document.getElementById('taskModalDueDate').value = defaultDate;

        var modalUrgent = document.getElementById('taskModalUrgent');
        if (modalUrgent) {
            modalUrgent.checked = task ? (task.priority === 1) : (parseInt(state.filters.priority, 10) === 1);
        }
        document.getElementById('taskModalHeading').textContent = task ? 'Edit Task' : 'New Task';
        $('#taskModal').modal('show');
    }

    function resetCategoryForm() {
        document.getElementById('catFormId').value = '';
        document.getElementById('catFormName').value = '';
        document.getElementById('catFormColor').value = '#3a86ff';
        document.getElementById('catFormIcon').value = 'fa-folder-o';
        document.getElementById('catFormSubmitBtn').textContent = 'Add Category';
        document.getElementById('catFormCancelBtn').style.display = 'none';
        document.querySelectorAll('.cat-icon-opt').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-icon') === 'fa-folder-o');
        });
    }

    function switchView(nextView) {
        state.filters.view = nextView || 'all';
        state.filters.due_date = '';
        state.filters.status = '';
        state.filters.priority = 0;
        state.filters.page = 1;
        fetchList(false);
    }

    function bindEvents() {
        window.addEventListener('online', function () {
            updateSyncPill();
            syncOfflineQueue();
        });
        window.addEventListener('offline', function () {
            updateSyncPill();
            showToast('You are offline. Tasks can still be viewed, added, and completed.', false);
        });

        // Summary card shortcuts
        document.querySelectorAll('.todo-stat-card').forEach(function (card) {
            card.addEventListener('click', function () {
                var target = card.getAttribute('data-jump');
                state.filters.page = 1;
                if (target === 'urgent') {
                    state.filters.view = 'all';
                    state.filters.due_date = '';
                    state.filters.status = 'pending';
                    state.filters.priority = 1;
                } else if (target === 'overdue') {
                    state.filters.view = 'all';
                    state.filters.due_date = 'overdue';
                    state.filters.status = 'pending';
                    state.filters.priority = 0;
                } else {
                    state.filters.view = target || 'all';
                    state.filters.due_date = '';
                    state.filters.status = '';
                    state.filters.priority = 0;
                }
                fetchList(false);
            });
        });

        // View tabs + Urgent quick filter + Mobile bottom nav
        document.querySelectorAll('.todo-view-btn[data-view]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchView(btn.getAttribute('data-view'));
            });
        });

        var btnUrgentView = document.getElementById('btnUrgentView');
        if (btnUrgentView) {
            btnUrgentView.addEventListener('click', function () {
                if (parseInt(state.filters.priority, 10) === 1) {
                    state.filters.priority = 0;
                    state.filters.status = '';
                    state.filters.view = 'all';
                } else {
                    state.filters.view = 'all';
                    state.filters.due_date = '';
                    state.filters.status = 'pending';
                    state.filters.priority = 1;
                }
                state.filters.page = 1;
                fetchList(false);
            });
        }

        document.querySelectorAll('.todo-mnav-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchView(btn.getAttribute('data-mview'));
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        // Layout toggle
        document.querySelectorAll('.js-layout-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.getAttribute('data-layout');
                if (mode === 'grid' || mode === 'list') {
                    state.layout = mode;
                    try { localStorage.setItem('todo_layout_mode', mode); } catch (e) {}
                    renderLayoutButtons();
                    renderTasks();
                }
            });
        });

        // Collapsible Filters Drawer
        var btnToggleFilters = document.getElementById('btnToggleFilters');
        var filterDrawer = document.getElementById('todoFilterDrawer');
        if (btnToggleFilters && filterDrawer) {
            btnToggleFilters.addEventListener('click', function () {
                var isOpen = filterDrawer.classList.toggle('open');
                btnToggleFilters.setAttribute('aria-expanded', String(isOpen));
            });
        }

        // Quick Add form
        var quickForm = document.getElementById('quickAddForm');
        if (quickForm) {
            quickForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var fd = new FormData(quickForm);
                if (state.filters.view === 'today' && !fd.get('due_date') && state.today) {
                    fd.set('due_date', state.today);
                }
                if (state.filters.category_id && state.filters.category_id !== 'none' && !fd.get('category_id')) {
                    fd.set('category_id', state.filters.category_id);
                }
                var actionPromise = (navigator.onLine === false)
                    ? addTaskOffline(fd)
                    : postAction('actions/todos/save_task.php', fd);

                actionPromise.then(function (res) {
                    if (res) {
                        document.getElementById('quickTitle').value = '';
                        var qu = document.getElementById('quickUrgent');
                        if (qu) qu.checked = false;
                    }
                });
            });
        }

        // New Task triggers (Desktop button + Mobile FAB)
        var btnNew = document.getElementById('btnOpenNewTask');
        if (btnNew) {
            btnNew.addEventListener('click', function () { openTaskModal(null); });
        }
        var btnMobFab = document.getElementById('btnMobileFab');
        if (btnMobFab) {
            btnMobFab.addEventListener('click', function () { openTaskModal(null); });
        }

        // Task modal form
        var taskModalForm = document.getElementById('taskModalForm');
        if (taskModalForm) {
            taskModalForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var fd = new FormData(taskModalForm);
                var isNew = !fd.get('id');
                if (navigator.onLine === false) {
                    if (!isNew) {
                        showToast('Editing tasks requires an internet connection.', true);
                        return;
                    }
                    addTaskOffline(fd).then(function (res) {
                        if (res) $('#taskModal').modal('hide');
                    });
                    return;
                }
                postAction('actions/todos/save_task.php', fd).then(function (res) {
                    if (res) $('#taskModal').modal('hide');
                });
            });
        }

        // Category pills click
        var catStrip = document.getElementById('todoCatStrip');
        if (catStrip) {
            catStrip.addEventListener('click', function (e) {
                var btn = e.target.closest('.todo-cat-pill');
                if (!btn) return;
                state.filters.category_id = btn.getAttribute('data-cat-id') || '';
                state.filters.page = 1;
                fetchList(false);
            });
        }

        // Filter controls
        var fSearch = document.getElementById('filterSearch');
        if (fSearch) {
            fSearch.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    state.filters.search = fSearch.value.trim();
                    state.filters.page = 1;
                    fetchList(false);
                }, 260);
            });
        }

        var fCat = document.getElementById('filterCategory');
        if (fCat) {
            fCat.addEventListener('change', function () {
                state.filters.category_id = fCat.value;
                state.filters.page = 1;
                fetchList(false);
            });
        }

        var fDate = document.getElementById('filterDueDate');
        if (fDate) {
            fDate.addEventListener('change', function () {
                state.filters.due_date = fDate.value;
                state.filters.page = 1;
                fetchList(false);
            });
        }

        var fStatus = document.getElementById('filterStatus');
        if (fStatus) {
            fStatus.addEventListener('change', function () {
                state.filters.status = fStatus.value;
                state.filters.page = 1;
                fetchList(false);
            });
        }

        var btnReset = document.getElementById('btnResetFilters');
        if (btnReset) {
            btnReset.addEventListener('click', function () {
                state.filters.category_id = '';
                state.filters.due_date = '';
                state.filters.priority = 0;
                state.filters.status = '';
                state.filters.search = '';
                state.filters.page = 1;
                fetchList(false);
            });
        }

        // Delegated task actions (toggle, edit, delete)
        var itemsWrap = document.getElementById('todoItemsContainer');
        if (itemsWrap) {
            itemsWrap.addEventListener('click', function (e) {
                var toggleBtn = e.target.closest('.js-toggle-task');
                if (toggleBtn) {
                    var tid = parseInt(toggleBtn.getAttribute('data-id'), 10);
                    if (navigator.onLine === false) {
                        toggleTaskOffline(tid);
                        return;
                    }
                    var fd = new FormData();
                    fd.append('id', String(tid));
                    postAction('actions/todos/toggle_task.php', fd);
                    return;
                }
                var editBtn = e.target.closest('.js-edit-task');
                if (editBtn) {
                    if (navigator.onLine === false) {
                        showToast('Editing tasks requires an internet connection.', true);
                        return;
                    }
                    var t = findTask(parseInt(editBtn.getAttribute('data-id'), 10));
                    if (t) openTaskModal(t);
                    return;
                }
                var delBtn = e.target.closest('.js-del-task');
                if (delBtn) {
                    if (navigator.onLine === false) {
                        showToast('Deleting tasks requires an internet connection.', true);
                        return;
                    }
                    if (!window.confirm('Delete this task?')) return;
                    var fdDel = new FormData();
                    fdDel.append('id', delBtn.getAttribute('data-id'));
                    postAction('actions/todos/delete_task.php', fdDel);
                }
            });
        }

        // Pagination clicks
        var pagWrap = document.getElementById('todoPagination');
        if (pagWrap) {
            pagWrap.addEventListener('click', function (e) {
                var link = e.target.closest('a[data-page]');
                if (!link) return;
                e.preventDefault();
                state.filters.page = parseInt(link.getAttribute('data-page'), 10) || 1;
                fetchList(false);
            });
        }

        // Category Manager Modal
        var btnCats = document.getElementById('btnManageCategories');
        if (btnCats) {
            btnCats.addEventListener('click', function () {
                if (navigator.onLine === false) {
                    showToast('Managing categories requires an internet connection.', true);
                    return;
                }
                resetCategoryForm();
                $('#categoryModal').modal('show');
            });
        }

        document.querySelectorAll('.cat-icon-opt').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var icon = btn.getAttribute('data-icon');
                document.getElementById('catFormIcon').value = icon;
                document.querySelectorAll('.cat-icon-opt').forEach(function (b) {
                    b.classList.toggle('active', b === btn);
                });
            });
        });

        var catForm = document.getElementById('catForm');
        if (catForm) {
            catForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var fd = new FormData(catForm);
                postAction('actions/todos/save_category.php', fd).then(function (res) {
                    if (res) resetCategoryForm();
                });
            });
        }

        var catCancelBtn = document.getElementById('catFormCancelBtn');
        if (catCancelBtn) {
            catCancelBtn.addEventListener('click', resetCategoryForm);
        }

        var catMgrList = document.getElementById('catMgrList');
        if (catMgrList) {
            catMgrList.addEventListener('click', function (e) {
                var editBtn = e.target.closest('.js-edit-cat');
                if (editBtn) {
                    var cat = findCategory(parseInt(editBtn.getAttribute('data-id'), 10));
                    if (!cat) return;
                    document.getElementById('catFormId').value = cat.id;
                    document.getElementById('catFormName').value = cat.name;
                    document.getElementById('catFormColor').value = cat.color;
                    document.getElementById('catFormIcon').value = cat.icon;
                    document.getElementById('catFormSubmitBtn').textContent = 'Update Category';
                    document.getElementById('catFormCancelBtn').style.display = 'inline-block';
                    document.querySelectorAll('.cat-icon-opt').forEach(function (b) {
                        b.classList.toggle('active', b.getAttribute('data-icon') === cat.icon);
                    });
                    return;
                }
                var delBtn = e.target.closest('.js-del-cat');
                if (delBtn) {
                    if (!window.confirm('Delete this category? Tasks inside will move to Inbox.')) return;
                    var catId = delBtn.getAttribute('data-id');
                    var fd = new FormData();
                    fd.append('id', catId);
                    if (String(state.filters.category_id) === String(catId)) {
                        state.filters.category_id = '';
                    }
                    postAction('actions/todos/delete_category.php', fd);
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderAll();
        bindEvents();

        refreshQueueBadge().then(function (queue) {
            if (navigator.onLine === false) {
                renderFromOfflineSnapshot();
            } else if (queue.length > 0) {
                syncOfflineQueue();
            } else {
                warmOfflineCache();
            }
        });
    });
})();
