<?php
$pageTitle = 'My Todo List';
$pageStyles = '<link rel="stylesheet" href="assets/css/todos.css?v=8">';
$pageScripts = '<script src="assets/js/todos.js?v=7"></script>';

$authUser = $authUser ?? get_auth_user();
$userId = (int)$authUser['id'];

TodoService::ensureDefaultCategories($userId);

$view = get_str('view', 'all');
if (!in_array($view, TodoService::VALID_VIEWS, true)) {
    $view = 'all';
}

$initialFilters = [
    'view'        => $view,
    'category_id' => get_str('category_id', ''),
    'due_date'    => get_str('due_date', ''),
    'priority'    => get_int('priority', 0),
    'status'      => get_str('status', ''),
    'search'      => get_str('search', ''),
    'page'        => max(1, get_int('page', 1)),
];

$summary = TodoService::getSummaryCounts($userId);
$categories = TodoService::getCategories($userId);
$tasksResult = TodoService::getTasks($userId, $initialFilters, $initialFilters['page'], 24);

$bootPayload = [
    'summary'    => $summary,
    'categories' => $categories,
    'tasks'      => $tasksResult,
    'filters'    => $initialFilters,
    'csrf'       => csrf_token(),
    'today'      => date('Y-m-d'),
];
?>

<div class="content-wrapper">
    <section class="content">
        <div class="todo-page-wrap">
            <!-- 4 Clean Summary Tiles -->
            <div class="todo-summary-grid">
                <button type="button" class="todo-stat-card" data-jump="all" title="View all tasks">
                    <div>
                        <div class="todo-stat-label">Total</div>
                        <div class="todo-stat-value" id="statTotal"><?php echo $summary['total_tasks']; ?></div>
                    </div>
                    <div class="todo-stat-icon" aria-hidden="true"><i class="fa fa-tasks"></i></div>
                </button>
                <button type="button" class="todo-stat-card stat-today" data-jump="today" title="View today's tasks">
                    <div>
                        <div class="todo-stat-label">Today</div>
                        <div class="todo-stat-value" id="statToday"><?php echo $summary['today_tasks']; ?></div>
                    </div>
                    <div class="todo-stat-icon" aria-hidden="true"><i class="fa fa-clock-o"></i></div>
                </button>
                <button type="button" class="todo-stat-card stat-urgent" data-jump="urgent" title="View urgent tasks">
                    <div>
                        <div class="todo-stat-label">Urgent</div>
                        <div class="todo-stat-value" id="statUrgent"><?php echo $summary['urgent_count']; ?></div>
                    </div>
                    <div class="todo-stat-icon" aria-hidden="true"><i class="fa fa-bolt"></i></div>
                </button>
                <button type="button" class="todo-stat-card stat-overdue" data-jump="overdue" title="View overdue tasks">
                    <div>
                        <div class="todo-stat-label">Overdue</div>
                        <div class="todo-stat-value" id="statOverdue"><?php echo $summary['overdue_tasks']; ?></div>
                    </div>
                    <div class="todo-stat-icon" aria-hidden="true"><i class="fa fa-exclamation-circle"></i></div>
                </button>
            </div>

            <div class="todo-shell">
                <!-- View Switcher & Compact Action Controls -->
                <div class="todo-topbar">
                    <div class="todo-views-nav" role="tablist" aria-label="Task views">
                        <button type="button" class="todo-view-btn <?php echo $view === 'inbox' ? 'active' : ''; ?>" data-view="inbox">
                            <i class="fa fa-inbox" aria-hidden="true"></i> Inbox <span class="todo-view-count" id="cntInbox"><?php echo $summary['inbox_count']; ?></span>
                        </button>
                        <button type="button" class="todo-view-btn <?php echo $view === 'today' ? 'active' : ''; ?>" data-view="today">
                            <i class="fa fa-clock-o" aria-hidden="true"></i> Today <span class="todo-view-count" id="cntToday"><?php echo $summary['today_tasks']; ?></span>
                        </button>
                        <button type="button" class="todo-view-btn <?php echo $view === 'upcoming' ? 'active' : ''; ?>" data-view="upcoming">
                            <i class="fa fa-calendar" aria-hidden="true"></i> Upcoming <span class="todo-view-count" id="cntUpcoming"><?php echo $summary['upcoming_count']; ?></span>
                        </button>
                        <button type="button" class="todo-view-btn <?php echo $view === 'all' ? 'active' : ''; ?>" data-view="all">
                            <i class="fa fa-list-ul" aria-hidden="true"></i> All <span class="todo-view-count" id="cntAll"><?php echo $summary['total_tasks']; ?></span>
                        </button>
                        <button type="button" class="todo-view-btn <?php echo $view === 'completed' ? 'active' : ''; ?>" data-view="completed">
                            <i class="fa fa-check" aria-hidden="true"></i> Done <span class="todo-view-count" id="cntCompleted"><?php echo $summary['completed_tasks']; ?></span>
                        </button>
                        <button type="button" class="todo-view-btn todo-urgent-btn <?php echo $initialFilters['priority'] === 1 ? 'active' : ''; ?>" id="btnUrgentView">
                            <i class="fa fa-bolt" aria-hidden="true"></i> Urgent <span class="todo-view-count" id="cntUrgent"><?php echo $summary['urgent_count']; ?></span>
                        </button>
                    </div>

                    <div class="todo-topbar-actions">
                        <span id="todoSyncPill" class="todo-sync-pill" style="display:none;" aria-live="polite"></span>
                        <div class="todo-seg-toggle" role="group" aria-label="Layout view">
                            <button type="button" class="todo-seg-btn js-layout-btn active" data-layout="list" aria-label="List View" title="List View">
                                <i class="fa fa-bars" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="todo-seg-btn js-layout-btn" data-layout="grid" aria-label="Grid View" title="Grid View">
                                <i class="fa fa-th-large" aria-hidden="true"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-default btn-sm todo-action-pill" id="btnManageCategories">
                            <i class="fa fa-tags" aria-hidden="true"></i> <span>Categories</span>
                        </button>
                        <button type="button" class="btn btn-primary btn-sm todo-action-pill" id="btnOpenNewTask">
                            <i class="fa fa-plus" aria-hidden="true"></i> <span>New Task</span>
                        </button>
                    </div>
                </div>

                <!-- Quick Add Bar -->
                <form id="quickAddForm" class="todo-quick-add">
                    <input type="text" name="title" id="quickTitle" class="form-control todo-quick-title" placeholder="Add a quick task..." required maxlength="255" aria-label="Quick task title">
                    <select name="category_id" id="quickCategory" class="form-control todo-quick-cat" aria-label="Task category">
                        <option value="">Inbox (No Category)</option>
                    </select>
                    <input type="date" name="due_date" id="quickDueDate" class="form-control todo-quick-date" aria-label="Due date" title="Due date">
                    <label class="todo-urgent-check" title="Mark as urgent">
                        <input type="checkbox" name="is_urgent" id="quickUrgent" value="1">
                        <span><i class="fa fa-bolt" aria-hidden="true"></i> Urgent</span>
                    </label>
                    <button type="submit" class="btn btn-success todo-quick-submit" aria-label="Add task">
                        <i class="fa fa-plus" aria-hidden="true"></i> <span class="hidden-xs">Add</span>
                    </button>
                </form>

                <!-- Horizontal Category Filter Strip -->
                <div class="todo-cat-strip" id="todoCatStrip" aria-label="Filter by category"></div>

                <!-- Clean Search + Collapsible Filter Toggle -->
                <div class="todo-search-row">
                    <div class="todo-search-wrap">
                        <i class="fa fa-search" aria-hidden="true"></i>
                        <input type="text" id="filterSearch" class="form-control" placeholder="Search tasks..." aria-label="Search tasks">
                    </div>
                    <button type="button" id="btnToggleFilters" class="todo-filter-toggle" aria-expanded="false" aria-controls="todoFilterDrawer">
                        <i class="fa fa-sliders" aria-hidden="true"></i>
                        <span>Filters</span>
                        <span class="todo-filter-badge" id="activeFilterBadge" style="display:none;">0</span>
                    </button>
                </div>

                <div class="todo-filter-drawer" id="todoFilterDrawer">
                    <select id="filterCategory" class="form-control input-sm" aria-label="Filter by category">
                        <option value="">All Categories</option>
                    </select>
                    <input type="date" id="filterDueDate" class="form-control input-sm" aria-label="Filter by due date" title="Filter by due date">
                    <select id="filterStatus" class="form-control input-sm" aria-label="Filter by status">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                    </select>
                    <button type="button" id="btnResetFilters" class="btn btn-default btn-sm" style="display:none;">
                        <i class="fa fa-times" aria-hidden="true"></i> Reset
                    </button>
                </div>

                <!-- Tasks List / Grid -->
                <div id="todoItemsContainer"></div>

                <!-- Pagination -->
                <div id="todoPagination" style="margin-top:12px;text-align:right;"></div>
            </div>
        </div>
    </section>
</div>

<!-- Mobile Bottom Navigation Bar -->
<nav class="todo-mobile-nav" aria-label="Mobile task navigation">
    <button type="button" class="todo-mnav-btn" data-mview="inbox">
        <i class="fa fa-inbox" aria-hidden="true"></i>
        <span>Inbox</span>
    </button>
    <button type="button" class="todo-mnav-btn" data-mview="today">
        <i class="fa fa-clock-o" aria-hidden="true"></i>
        <span>Today</span>
    </button>
    <button type="button" class="todo-mnav-fab" id="btnMobileFab" aria-label="Create new task">
        <i class="fa fa-plus" aria-hidden="true"></i>
    </button>
    <button type="button" class="todo-mnav-btn" data-mview="all">
        <i class="fa fa-list-ul" aria-hidden="true"></i>
        <span>All</span>
    </button>
    <button type="button" class="todo-mnav-btn" data-mview="completed">
        <i class="fa fa-check-circle-o" aria-hidden="true"></i>
        <span>Done</span>
    </button>
</nav>

<!-- Add / Edit Task Modal (Bottom Sheet on Mobile) -->
<div class="modal fade todo-modal" id="taskModal" tabindex="-1" role="dialog" aria-labelledby="taskModalHeading" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="sheet-handle" aria-hidden="true"></div>
            <form id="taskModalForm">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="taskModalHeading">New Task</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="taskModalId">
                    <div class="form-group">
                        <label for="taskModalTitle">Task Title *</label>
                        <input type="text" name="title" id="taskModalTitle" class="form-control" required maxlength="255" placeholder="What needs to be done?">
                    </div>
                    <div class="form-group">
                        <label for="taskModalDesc">Description</label>
                        <textarea name="description" id="taskModalDesc" rows="3" class="form-control" placeholder="Optional details or notes..."></textarea>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-4">
                            <label for="taskModalCategory">Category</label>
                            <select name="category_id" id="taskModalCategory" class="form-control">
                                <option value="">No Category (Inbox)</option>
                            </select>
                        </div>
                        <div class="form-group col-sm-4">
                            <label for="taskModalDueDate">Due Date</label>
                            <input type="date" name="due_date" id="taskModalDueDate" class="form-control">
                        </div>
                        <div class="form-group col-sm-4">
                            <label>Urgency</label>
                            <label class="todo-modal-urgent-check">
                                <input type="checkbox" name="is_urgent" id="taskModalUrgent" value="1">
                                <span><i class="fa fa-bolt" aria-hidden="true"></i> Urgent Task</span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Category Manager Modal (Bottom Sheet on Mobile) -->
<div class="modal fade todo-modal" id="categoryModal" tabindex="-1" role="dialog" aria-labelledby="catModalHeading" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="sheet-handle" aria-hidden="true"></div>
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="catModalHeading">Manage Categories</h4>
            </div>
            <div class="modal-body">
                <div class="cat-mgr-list" id="catMgrList"></div>

                <form id="catForm">
                    <input type="hidden" name="id" id="catFormId">
                    <div class="row">
                        <div class="form-group col-sm-8">
                            <label for="catFormName">Category Name *</label>
                            <input type="text" name="name" id="catFormName" class="form-control" required maxlength="80" placeholder="e.g. Health, Finance">
                        </div>
                        <div class="form-group col-sm-4">
                            <label for="catFormColor">Color</label>
                            <input type="color" name="color" id="catFormColor" class="form-control" value="#3a86ff" style="padding:3px;">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Icon</label>
                        <input type="hidden" name="icon" id="catFormIcon" value="fa-folder-o">
                        <div class="cat-icon-grid">
                            <?php foreach (TodoService::ALLOWED_ICONS as $iconCls) { ?>
                                <button type="button" class="cat-icon-opt <?php echo $iconCls === 'fa-folder-o' ? 'active' : ''; ?>" data-icon="<?php echo esc($iconCls); ?>" aria-label="<?php echo esc($iconCls); ?>" title="<?php echo esc($iconCls); ?>">
                                    <i class="fa <?php echo esc($iconCls); ?>" aria-hidden="true"></i>
                                </button>
                            <?php } ?>
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-success btn-sm" id="catFormSubmitBtn">Add Category</button>
                        <button type="button" class="btn btn-default btn-sm" id="catFormCancelBtn" style="display:none;">Cancel Edit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="todoToast" class="todo-toast" role="status" aria-live="polite"></div>

<script>
window.TODO_APP = <?php echo json_encode($bootPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
</script>
