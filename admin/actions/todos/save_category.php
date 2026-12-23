<?php
require_once __DIR__ . '/_init.php';
todo_require_post_csrf();

$result = TodoService::saveCategory($userId, $_POST);
if (!$result['ok']) {
    todo_json_exit($result, 422);
}

$payload = todo_state_payload($userId, $_POST, true);
$payload['ok'] = true;
$payload['id'] = $result['id'];
$payload['message'] = !empty($_POST['id']) ? 'Category updated.' : 'Category created.';
todo_json_exit($payload);
