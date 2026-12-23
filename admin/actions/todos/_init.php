<?php
/**
 * Shared bootstrap, auth, CSRF, and JSON response helper for Todo endpoints.
 */
require_once dirname(__DIR__, 3) . '/core/bootstrap.php';
sec_session_start();

header('Content-Type: application/json; charset=utf-8');

function todo_json_exit(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (login_check($mysqli) !== true) {
    todo_json_exit(['ok' => false, 'error' => 'Session expired. Please sign in again.', 'redirect' => app_root_url()], 401);
}

$authUser = get_auth_user();
$userId = (int)($authUser['id'] ?? 0);
if ($userId <= 0) {
    todo_json_exit(['ok' => false, 'error' => 'Unauthorized.'], 401);
}

function todo_require_post_csrf(): void
{
    if (!request_is_post()) {
        todo_json_exit(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    if (!csrf_token_is_valid()) {
        todo_json_exit(['ok' => false, 'error' => 'Security token mismatch. Please refresh the page.'], 403);
    }
}

function todo_collect_filters(array $source): array
{
    return [
        'view'        => trim((string)($source['filter_view'] ?? $source['view'] ?? 'all')),
        'category_id' => trim((string)($source['filter_category_id'] ?? $source['category_id'] ?? '')),
        'due_date'    => trim((string)($source['filter_due_date'] ?? $source['due_date'] ?? '')),
        'priority'    => (int)($source['filter_priority'] ?? $source['priority'] ?? 0),
        'status'      => trim((string)($source['filter_status'] ?? $source['status'] ?? '')),
        'search'      => trim((string)($source['filter_search'] ?? $source['search'] ?? '')),
    ];
}

function todo_state_payload(int $userId, array $source, bool $includeCategories = true): array
{
    $filters = todo_collect_filters($source);
    $page = max(1, (int)($source['filter_page'] ?? $source['page'] ?? 1));
    $perPage = max(1, min(200, (int)($source['per_page'] ?? 24)));

    $payload = [
        'summary' => TodoService::getSummaryCounts($userId),
        'tasks'   => TodoService::getTasks($userId, $filters, $page, $perPage),
    ];
    if ($includeCategories) {
        $payload['categories'] = TodoService::getCategories($userId);
    }
    return $payload;
}
