<?php
require_once __DIR__ . '/config.php';
require_login();

$column_id = isset($_POST['column_id']) ? (int)$_POST['column_id'] : 0;
$orderJson = $_POST['order'] ?? '';

if (!$column_id || $orderJson === '') {
    http_response_code(400);
    echo 'Bad request';
    exit;
}

$order = json_decode($orderJson, true);
if (!is_array($order)) {
    http_response_code(400);
    echo 'Bad request';
    exit;
}

$colStmt = $pdo->prepare('SELECT board_id, name FROM columns WHERE id = ?');
$colStmt->execute([$column_id]);
$col = $colStmt->fetch();
if (!$col) {
    http_response_code(400);
    echo 'Column not found';
    exit;
}
$board_id = (int)$col['board_id'];
$status = $col['name'];

if (!can_edit_tasks_on_board($board_id)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$pdo->beginTransaction();
try {
    $pos = 1;
    $update = $pdo->prepare('UPDATE tasks SET board_id = ?, column_id = ?, status = ?, position = ? WHERE id = ?');
    foreach ($order as $taskId) {
        $taskId = (int)$taskId;
        if ($taskId <= 0) continue;
        $update->execute([$board_id, $column_id, $status, $pos, $taskId]);
        $pos++;
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Error';
    exit;
}

echo 'OK';
