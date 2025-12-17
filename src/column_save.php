<?php
require_once __DIR__ . '/config.php';
require_login();

$board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
$name = trim($_POST['name'] ?? '');

if (!can_manage_board($board_id)) {
    http_response_code(403);
    echo 'Нет прав для управления колонками на этой доске';
    exit;
}

if ($board_id && $name !== '') {
    $posStmt = $pdo->prepare('SELECT COALESCE(MAX(position) + 1, 1) AS next_pos FROM columns WHERE board_id = ?');
    $posStmt->execute([$board_id]);
    $nextPos = (int)$posStmt->fetchColumn();

    $stmt = $pdo->prepare('INSERT INTO columns (board_id, name, position) VALUES (?, ?, ?)');
    $stmt->execute([$board_id, $name, $nextPos]);
}

header('Location: board_view.php?id=' . $board_id);
exit;
