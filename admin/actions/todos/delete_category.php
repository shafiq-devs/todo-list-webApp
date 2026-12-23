<?php
require_once __DIR__ . '/_init.php';
todo_require_post_csrf();

$catId = post_int('id', 0);
$result = TodoService::deleteCategory($userId, $catId);
if (!$result['ok']) {
    todo_json_exit($result, 422);
}

$payload = todo_state_payload($userId, $_POST, true);
$payload['ok'] = true;
$payload['message'] = 'Category deleted.';
todo_json_exit($payload);
