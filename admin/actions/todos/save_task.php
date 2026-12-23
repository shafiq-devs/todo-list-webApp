<?php
require_once __DIR__ . '/_init.php';
todo_require_post_csrf();

$result = TodoService::saveTask($userId, $_POST);
if (!$result['ok']) {
    todo_json_exit($result, 422);
}

$payload = todo_state_payload($userId, $_POST, true);
$payload['ok'] = true;
$payload['id'] = $result['id'];
$payload['message'] = !empty($_POST['id']) ? 'Task updated.' : 'Task added.';
todo_json_exit($payload);
