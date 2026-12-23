<?php
require_once __DIR__ . '/_init.php';

TodoService::ensureDefaultCategories($userId);
$payload = todo_state_payload($userId, $_GET, !empty($_GET['with_categories']));
$payload['ok'] = true;
todo_json_exit($payload);
