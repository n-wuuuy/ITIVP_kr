<?php
require_once __DIR__ . '/config.php';
require_login();

$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$assigned_to = isset($_POST['assigned_to']) && $_POST['assigned_to'] !== '' ? (int)$_POST['assigned_to'] : null;
$board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
$column_id = isset($_POST['column_id']) ? (int)$_POST['column_id'] : 0;
$labels = isset($_POST['labels']) && is_array($_POST['labels']) ? array_map('intval', $_POST['labels']) : [];

if ($title === '' || !$board_id || !$column_id) {
    $query = $id ? ('?id=' . $id) : ('?board_id=' . $board_id . '&column_id=' . $column_id);
    header('Location: task_form.php' . $query);
    exit;
}

$user = current_user();

if (!can_edit_tasks_on_board($board_id)) {
    http_response_code(403);
    echo 'Нет прав для работы с задачами на этой доске';
    exit;
}

$colStmt = $pdo->prepare('SELECT name FROM columns WHERE id = ? AND board_id = ?');
$colStmt->execute([$column_id, $board_id]);
$col = $colStmt->fetch();
if (!$col) {
    header('Location: boards.php');
    exit;
}
$status = $col['name'];

if ($id) {
    $stmt = $pdo->prepare('UPDATE tasks SET board_id = ?, column_id = ?, title = ?, description = ?, assigned_to = ?, status = ? WHERE id = ?');
    $stmt->execute([$board_id, $column_id, $title, $description, $assigned_to, $status, $id]);
} else {
    $posStmt = $pdo->prepare('SELECT COALESCE(MAX(position) + 1, 1) AS next_pos FROM tasks WHERE column_id = ?');
    $posStmt->execute([$column_id]);
    $nextPos = (int)$posStmt->fetchColumn();

    $stmt = $pdo->prepare('INSERT INTO tasks (board_id, column_id, title, description, status, created_by, assigned_to, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$board_id, $column_id, $title, $description, $status, $user['id'], $assigned_to, $nextPos]);
    $id = (int)$pdo->lastInsertId();
}

$pdo->prepare('DELETE FROM task_labels WHERE task_id = ?')->execute([$id]);
if (!empty($labels)) {
    $ins = $pdo->prepare('INSERT INTO task_labels (task_id, label_id) VALUES (?, ?)');
    foreach ($labels as $labId) {
        $ins->execute([$id, $labId]);
    }
}

header('Location: boards.php');
exit;
