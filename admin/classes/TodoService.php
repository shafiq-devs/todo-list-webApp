<?php
if (!defined('BOOTSTRAP_LOADED')) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Personal Todo List & Category Service.
 * All queries are scoped by user_id and use prepared statements.
 */
class TodoService
{
    public const VALID_VIEWS = ['inbox', 'today', 'upcoming', 'all', 'completed'];

    public const PRIORITY_LABELS = [
        1 => 'P1 - Urgent',
        2 => 'P2 - High',
        3 => 'P3 - Medium',
        4 => 'P4 - Low',
    ];

    public const ALLOWED_ICONS = [
        'fa-briefcase',
        'fa-home',
        'fa-user',
        'fa-book',
        'fa-folder-o',
        'fa-star',
        'fa-heart',
        'fa-shopping-cart',
        'fa-code',
        'fa-graduation-cap',
        'fa-lightbulb-o',
        'fa-wrench',
        'fa-plane',
        'fa-medkit',
        'fa-money',
        'fa-flag',
    ];

    /**
     * Seed default categories once per user if they have no categories yet.
     */
    public static function ensureDefaultCategories(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $sessionKey = '_todo_cats_seeded_' . $userId;
        if (!empty($_SESSION[$sessionKey])) {
            return;
        }

        $exists = db_fetch_one(
            "SELECT id FROM task_categories WHERE user_id = ? LIMIT 1",
            'i',
            [$userId]
        );

        if ($exists) {
            $_SESSION[$sessionKey] = true;
            return;
        }

        $defaults = [
            ['Office Work',   '#3a86ff', 'fa-briefcase', 1],
            ['Home Work',     '#8338ec', 'fa-home',      2],
            ['Personal Work', '#ff006e', 'fa-user',      3],
            ['Learning',      '#fb5607', 'fa-book',      4],
            ['Other',         '#ffbe0b', 'fa-folder-o',  5],
        ];

        global $mysqli;
        $stmt = $mysqli->prepare(
            "INSERT IGNORE INTO task_categories (user_id, name, color, icon, sort_order) VALUES (?, ?, ?, ?, ?)"
        );
        if ($stmt) {
            foreach ($defaults as $cat) {
                $stmt->bind_param('isssi', $userId, $cat[0], $cat[1], $cat[2], $cat[3]);
                $stmt->execute();
            }
            $stmt->close();
        }
        $_SESSION[$sessionKey] = true;
    }

    /**
     * Single aggregated query for summary cards and view counts.
     */
    public static function getSummaryCounts(int $userId): array
    {
        $today = date('Y-m-d');
        $row = db_fetch_one(
            "SELECT
                COUNT(*) AS total_tasks,
                SUM(CASE WHEN status = 'pending' AND due_date = ? THEN 1 ELSE 0 END) AS today_tasks,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks,
                SUM(CASE WHEN status = 'pending' AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdue_tasks,
                SUM(CASE WHEN status = 'pending' AND (category_id IS NULL OR due_date IS NULL) THEN 1 ELSE 0 END) AS inbox_count,
                SUM(CASE WHEN status = 'pending' AND due_date > ? THEN 1 ELSE 0 END) AS upcoming_count,
                SUM(CASE WHEN status = 'pending' AND priority = 1 THEN 1 ELSE 0 END) AS urgent_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_tasks
             FROM tasks
             WHERE user_id = ? AND deleted_at IS NULL",
            'sssi',
            [$today, $today, $today, $userId]
        );

        return [
            'total_tasks'     => (int)($row['total_tasks'] ?? 0),
            'today_tasks'     => (int)($row['today_tasks'] ?? 0),
            'completed_tasks' => (int)($row['completed_tasks'] ?? 0),
            'overdue_tasks'   => (int)($row['overdue_tasks'] ?? 0),
            'inbox_count'     => (int)($row['inbox_count'] ?? 0),
            'upcoming_count'  => (int)($row['upcoming_count'] ?? 0),
            'urgent_count'    => (int)($row['urgent_count'] ?? 0),
            'pending_tasks'   => (int)($row['pending_tasks'] ?? 0),
        ];
    }

    /**
     * Fetch user categories with pending task count in a single query.
     */
    public static function getCategories(int $userId): array
    {
        return db_fetch_all(
            "SELECT c.id, c.name, c.color, c.icon, c.sort_order,
                    COUNT(CASE WHEN t.status = 'pending' AND t.deleted_at IS NULL THEN 1 END) AS pending_count
             FROM task_categories c
             LEFT JOIN tasks t ON t.category_id = c.id AND t.user_id = c.user_id
             WHERE c.user_id = ?
             GROUP BY c.id, c.name, c.color, c.icon, c.sort_order
             ORDER BY c.sort_order ASC, c.id ASC",
            'i',
            [$userId]
        );
    }

    /**
     * Query filtered tasks with pagination.
     */
    public static function getTasks(int $userId, array $filters = [], int $page = 1, int $perPage = 24): array
    {
        $today = date('Y-m-d');
        $view = in_array($filters['view'] ?? 'all', self::VALID_VIEWS, true) ? $filters['view'] : 'all';

        $where = ['t.user_id = ?', 't.deleted_at IS NULL'];
        $types = 'i';
        $params = [$userId];

        switch ($view) {
            case 'inbox':
                $where[] = "t.status = 'pending' AND (t.category_id IS NULL OR t.due_date IS NULL)";
                break;
            case 'today':
                $where[] = "t.status = 'pending' AND t.due_date = ?";
                $types .= 's';
                $params[] = $today;
                break;
            case 'upcoming':
                $where[] = "t.status = 'pending' AND t.due_date > ?";
                $types .= 's';
                $params[] = $today;
                break;
            case 'completed':
                $where[] = "t.status = 'completed'";
                break;
            case 'all':
            default:
                break;
        }

        // Category filter
        $catFilter = $filters['category_id'] ?? '';
        if ($catFilter === 'none') {
            $where[] = 't.category_id IS NULL';
        } elseif (is_numeric($catFilter) && (int)$catFilter > 0) {
            $where[] = 't.category_id = ?';
            $types .= 'i';
            $params[] = (int)$catFilter;
        }

        // Due date filter (exact YYYY-MM-DD or quick preset)
        $dueFilter = trim((string)($filters['due_date'] ?? ''));
        if ($dueFilter === 'overdue') {
            $where[] = "t.status = 'pending' AND t.due_date IS NOT NULL AND t.due_date < ?";
            $types .= 's';
            $params[] = $today;
        } elseif ($dueFilter === 'no_date') {
            $where[] = 't.due_date IS NULL';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueFilter)) {
            $where[] = 't.due_date = ?';
            $types .= 's';
            $params[] = $dueFilter;
        }

        // Priority filter (1..4)
        $priority = (int)($filters['priority'] ?? 0);
        if ($priority >= 1 && $priority <= 4) {
            $where[] = 't.priority = ?';
            $types .= 'i';
            $params[] = $priority;
        }

        // Status filter (pending / completed)
        $status = trim((string)($filters['status'] ?? ''));
        if ($status === 'pending' || $status === 'completed') {
            $where[] = 't.status = ?';
            $types .= 's';
            $params[] = $status;
        }

        // Title search
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = 't.title LIKE ?';
            $types .= 's';
            $params[] = '%' . $search . '%';
        }

        $whereSql = implode(' AND ', $where);

        $countRow = db_fetch_one("SELECT COUNT(*) AS cnt FROM tasks t WHERE $whereSql", $types, $params);
        $total = (int)($countRow['cnt'] ?? 0);
        $perPage = max(1, min(200, $perPage));
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $orderBy = ($view === 'completed')
            ? 't.completed_at DESC, t.id DESC'
            : 't.status ASC, (t.due_date IS NULL) ASC, t.due_date ASC, t.priority ASC, t.id DESC';

        $items = db_fetch_all(
            "SELECT t.id, t.category_id, t.title, t.description, t.due_date, t.priority, t.status,
                    t.created_at, t.updated_at, t.completed_at,
                    c.name AS category_name, c.color AS category_color, c.icon AS category_icon
             FROM tasks t
             LEFT JOIN task_categories c ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE $whereSql
             ORDER BY $orderBy
             LIMIT ? OFFSET ?",
            $types . 'ii',
            array_merge($params, [$perPage, $offset])
        );

        foreach ($items as &$item) {
            $item['id'] = (int)$item['id'];
            $item['category_id'] = $item['category_id'] !== null ? (int)$item['category_id'] : null;
            $item['priority'] = (int)$item['priority'];
            $item['is_overdue'] = ($item['status'] === 'pending' && !empty($item['due_date']) && $item['due_date'] < $today);
            $item['is_today'] = (!empty($item['due_date']) && $item['due_date'] === $today);
        }
        unset($item);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Create or update a task owned by $userId.
     */
    public static function saveTask(int $userId, array $input): array
    {
        $id = (int)($input['id'] ?? 0);
        $title = trim((string)($input['title'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $dueDate = trim((string)($input['due_date'] ?? ''));
        if (array_key_exists('is_urgent', $input)) {
            $priority = ((string)$input['is_urgent'] === '1' || $input['is_urgent'] === true) ? 1 : 4;
        } elseif (isset($input['priority'])) {
            $priority = (int)$input['priority'];
        } else {
            $priority = 4;
        }
        $categoryId = isset($input['category_id']) && $input['category_id'] !== '' ? (int)$input['category_id'] : null;

        if ($title === '') {
            return ['ok' => false, 'error' => 'Task title is required.'];
        }
        if (mb_strlen($title) > 255) {
            $title = mb_substr($title, 0, 255);
        }

        if ($priority < 1 || $priority > 4) {
            $priority = 4;
        }

        $dueDateVal = null;
        if ($dueDate !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $dueDate);
            if (!$dt || $dt->format('Y-m-d') !== $dueDate) {
                return ['ok' => false, 'error' => 'Invalid due date format.'];
            }
            $dueDateVal = $dueDate;
        }

        if ($categoryId !== null) {
            $cat = db_fetch_one(
                "SELECT id FROM task_categories WHERE id = ? AND user_id = ? LIMIT 1",
                'ii',
                [$categoryId, $userId]
            );
            if (!$cat) {
                $categoryId = null;
            }
        }

        $descVal = $description !== '' ? $description : null;

        if ($id > 0) {
            $existing = db_fetch_one(
                "SELECT id, status FROM tasks WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1",
                'ii',
                [$id, $userId]
            );
            if (!$existing) {
                return ['ok' => false, 'error' => 'Task not found.'];
            }

            $ok = db_execute(
                "UPDATE tasks SET category_id = ?, title = ?, description = ?, due_date = ?, priority = ? WHERE id = ? AND user_id = ?",
                'isssiii',
                [$categoryId, $title, $descVal, $dueDateVal, $priority, $id, $userId]
            );
            return $ok ? ['ok' => true, 'id' => $id] : ['ok' => false, 'error' => 'Failed to update task.'];
        }

        global $mysqli;
        $stmt = $mysqli->prepare(
            "INSERT INTO tasks (user_id, category_id, title, description, due_date, priority, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')"
        );
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Database error while creating task.'];
        }
        $stmt->bind_param('iisssi', $userId, $categoryId, $title, $descVal, $dueDateVal, $priority);
        $ok = $stmt->execute();
        $newId = $ok ? (int)$mysqli->insert_id : 0;
        $stmt->close();

        return $newId > 0 ? ['ok' => true, 'id' => $newId] : ['ok' => false, 'error' => 'Failed to create task.'];
    }

    /**
     * Toggle pending <-> completed status.
     */
    public static function toggleTaskStatus(int $userId, int $taskId): array
    {
        $task = db_fetch_one(
            "SELECT id, status FROM tasks WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1",
            'ii',
            [$taskId, $userId]
        );
        if (!$task) {
            return ['ok' => false, 'error' => 'Task not found.'];
        }

        $newStatus = ($task['status'] === 'completed') ? 'pending' : 'completed';
        $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : null;

        $ok = db_execute(
            "UPDATE tasks SET status = ?, completed_at = ? WHERE id = ? AND user_id = ?",
            'ssii',
            [$newStatus, $completedAt, $taskId, $userId]
        );

        return $ok
            ? ['ok' => true, 'id' => $taskId, 'status' => $newStatus]
            : ['ok' => false, 'error' => 'Failed to update task status.'];
    }

    /**
     * Soft delete a task.
     */
    public static function softDeleteTask(int $userId, int $taskId): array
    {
        $now = date('Y-m-d H:i:s');
        global $mysqli;
        $stmt = $mysqli->prepare(
            "UPDATE tasks SET deleted_at = ? WHERE id = ? AND user_id = ? AND deleted_at IS NULL"
        );
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Database error.'];
        }
        $stmt->bind_param('sii', $now, $taskId, $userId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $affected > 0
            ? ['ok' => true, 'id' => $taskId]
            : ['ok' => false, 'error' => 'Task not found.'];
    }

    /**
     * Create or update a category.
     */
    public static function saveCategory(int $userId, array $input): array
    {
        $id = (int)($input['id'] ?? 0);
        $name = trim((string)($input['name'] ?? ''));
        $color = trim((string)($input['color'] ?? '#1545b8'));
        $icon = trim((string)($input['icon'] ?? 'fa-folder-o'));

        if ($name === '') {
            return ['ok' => false, 'error' => 'Category name is required.'];
        }
        if (mb_strlen($name) > 80) {
            $name = mb_substr($name, 0, 80);
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#1545b8';
        }
        if (!in_array($icon, self::ALLOWED_ICONS, true)) {
            $icon = 'fa-folder-o';
        }

        $dup = db_fetch_one(
            "SELECT id FROM task_categories WHERE user_id = ? AND name = ? AND id != ? LIMIT 1",
            'isi',
            [$userId, $name, $id]
        );
        if ($dup) {
            return ['ok' => false, 'error' => 'A category with this name already exists.'];
        }

        if ($id > 0) {
            $existing = db_fetch_one(
                "SELECT id FROM task_categories WHERE id = ? AND user_id = ? LIMIT 1",
                'ii',
                [$id, $userId]
            );
            if (!$existing) {
                return ['ok' => false, 'error' => 'Category not found.'];
            }
            $ok = db_execute(
                "UPDATE task_categories SET name = ?, color = ?, icon = ? WHERE id = ? AND user_id = ?",
                'sssii',
                [$name, $color, $icon, $id, $userId]
            );
            return $ok ? ['ok' => true, 'id' => $id] : ['ok' => false, 'error' => 'Failed to update category.'];
        }

        $maxSort = db_fetch_one(
            "SELECT COALESCE(MAX(sort_order), 0) AS max_sort FROM task_categories WHERE user_id = ?",
            'i',
            [$userId]
        );
        $nextSort = (int)($maxSort['max_sort'] ?? 0) + 1;

        global $mysqli;
        $stmt = $mysqli->prepare(
            "INSERT INTO task_categories (user_id, name, color, icon, sort_order) VALUES (?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Database error while creating category.'];
        }
        $stmt->bind_param('isssi', $userId, $name, $color, $icon, $nextSort);
        $ok = $stmt->execute();
        $newId = $ok ? (int)$mysqli->insert_id : 0;
        $stmt->close();

        return $newId > 0 ? ['ok' => true, 'id' => $newId] : ['ok' => false, 'error' => 'Failed to create category.'];
    }

    /**
     * Delete a category; associated tasks move to Inbox (category_id = NULL).
     */
    public static function deleteCategory(int $userId, int $categoryId): array
    {
        global $mysqli;
        $stmt = $mysqli->prepare("DELETE FROM task_categories WHERE id = ? AND user_id = ?");
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Database error.'];
        }
        $stmt->bind_param('ii', $categoryId, $userId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $affected > 0
            ? ['ok' => true, 'id' => $categoryId]
            : ['ok' => false, 'error' => 'Category not found.'];
    }
}
