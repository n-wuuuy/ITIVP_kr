<?php
require_once __DIR__ . '/config.php';
require_login();

$id = isset($_POST['id']) ? (int)$_POST['id'] : null;
$column_id = isset($_POST['column_id']) ? (int)$_POST['column_id'] : 0;

if (!$id || !$column_id) {
    header('Location: tasks.php');
    exit;
}

$user = current_user();

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
$stmt->execute([$id]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: tasks.php');
    exit;
}

if ($task['assigned_to'] != $user['id'] && !is_admin()) {
    header('Location: tasks.php');
    exit;
}

$colStmt = $pdo->prepare('SELECT name, board_id FROM columns WHERE id = ?');
$colStmt->execute([$column_id]);
$col = $colStmt->fetch();
if (!$col) {
    header('Location: tasks.php');
    exit;
}

$status = $col['name'];

$update = $pdo->prepare('UPDATE tasks SET column_id = ?, status = ? WHERE id = ?');
$update->execute([$column_id, $status, $id]);

header('Location: tasks.php');
exit;
