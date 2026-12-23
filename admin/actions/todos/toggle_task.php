<?php
require_once __DIR__ . '/_init.php';
todo_require_post_csrf();

$taskId = post_int('id', 0);
$result = TodoService::toggleTaskStatus($userId, $taskId);
if (!$result['ok']) {
    todo_json_exit($result, 422);
}

$payload = todo_state_payload($userId, $_POST, true);
$payload['ok'] = true;
$payload['status'] = $result['status'];
$payload['message'] = $result['status'] === 'completed' ? 'Task completed.' : 'Task moved back to pending.';
todo_json_exit($payload);
