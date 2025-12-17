<?php
require_once __DIR__ . '/config.php';
require_login();

$user = current_user();

$board_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save_board';

    if ($action === 'save_board') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {
            $error = 'Название доски обязательно';
        } else {
            if ($id > 0) {
                if (!can_manage_board($id)) {
                    http_response_code(403);
                    echo 'Нет прав для редактирования этой доски';
                    exit;
                }
                $stmt = $pdo->prepare('UPDATE boards SET name = ?, description = ? WHERE id = ?');
                $stmt->execute([$name, $description, $id]);
                header('Location: board_edit.php?id=' . $id);
                exit;
            } else {
                $stmt = $pdo->prepare('INSERT INTO boards (name, description, created_by) VALUES (?, ?, ?)');
                $stmt->execute([$name, $description, $user['id']]);
                $newId = (int)$pdo->lastInsertId();
                $link = $pdo->prepare('INSERT INTO board_users (board_id, user_id, role) VALUES (?, ?, "owner")');
                $link->execute([$newId, $user['id']]);
                header('Location: board_edit.php?id=' . $newId);
                exit;
            }
        }
    } elseif ($action === 'add_column') {
        $board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
        if (!can_manage_board($board_id)) {
            http_response_code(403);
            echo 'Нет прав для управления колонками на этой доске';
            exit;
        }
        $name = trim($_POST['name'] ?? '');
        if ($board_id && $name !== '') {
            $posStmt = $pdo->prepare('SELECT COALESCE(MAX(position) + 1, 1) AS next_pos FROM columns WHERE board_id = ?');
            $posStmt->execute([$board_id]);
            $nextPos = (int)$posStmt->fetchColumn();

            $stmt = $pdo->prepare('INSERT INTO columns (board_id, name, position) VALUES (?, ?, ?)');
            $stmt->execute([$board_id, $name, $nextPos]);
        }
        header('Location: board_edit.php?id=' . $board_id);
        exit;
    } elseif ($action === 'rename_column') {
        $board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
        $column_id = isset($_POST['column_id']) ? (int)$_POST['column_id'] : 0;
        $name = trim($_POST['name'] ?? '');
        if ($board_id && $column_id && $name !== '' && can_manage_board($board_id)) {
            $stmt = $pdo->prepare('UPDATE columns SET name = ? WHERE id = ? AND board_id = ?');
            $stmt->execute([$name, $column_id, $board_id]);
        }
        header('Location: board_edit.php?id=' . $board_id);
        exit;
    } elseif ($action === 'move_column') {
        $board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
        $column_id = isset($_POST['column_id']) ? (int)$_POST['column_id'] : 0;
        $direction = $_POST['direction'] ?? '';
        if ($board_id && $column_id && in_array($direction, ['up', 'down'], true) && can_manage_board($board_id)) {
            $stmt = $pdo->prepare('SELECT id, position FROM columns WHERE id = ? AND board_id = ?');
            $stmt->execute([$column_id, $board_id]);
            $col = $stmt->fetch();
            if ($col) {
                if ($direction === 'up') {
                    $nStmt = $pdo->prepare('SELECT id, position FROM columns WHERE board_id = ? AND position < ? ORDER BY position DESC LIMIT 1');
                    $nStmt->execute([$board_id, $col['position']]);
                } else {
                    $nStmt = $pdo->prepare('SELECT id, position FROM columns WHERE board_id = ? AND position > ? ORDER BY position ASC LIMIT 1');
                    $nStmt->execute([$board_id, $col['position']]);
                }
                $neighbor = $nStmt->fetch();
                if ($neighbor) {
                    $pdo->beginTransaction();
                    try {
                        $u1 = $pdo->prepare('UPDATE columns SET position = ? WHERE id = ?');
                        $u2 = $pdo->prepare('UPDATE columns SET position = ? WHERE id = ?');
                        $u1->execute([$neighbor['position'], $col['id']]);
                        $u2->execute([$col['position'], $neighbor['id']]);
                        $pdo->commit();
                    } catch (Exception $e) {
                        $pdo->rollBack();
                    }
                }
            }
        }
        header('Location: board_edit.php?id=' . $board_id);
        exit;
    } elseif ($action === 'delete_column') {
        $board_id = isset($_POST['board_id']) ? (int)$_POST['board_id'] : 0;
        $column_id = isset($_POST['column_id']) ? (int)$_POST['column_id'] : 0;
        if ($board_id && $column_id && can_manage_board($board_id)) {
            $del = $pdo->prepare('DELETE FROM columns WHERE id = ? AND board_id = ?');
            $del->execute([$column_id, $board_id]);
        }
        header('Location: board_edit.php?id=' . $board_id);
        exit;
    }
}

$board = null;
$columns = [];

if ($board_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM boards WHERE id = ?');
    $stmt->execute([$board_id]);
    $board = $stmt->fetch();
    if (!$board) {
        http_response_code(404);
        echo 'Доска не найдена';
        exit;
    }
    if (!can_manage_board($board_id)) {
        http_response_code(403);
        echo 'Нет прав для редактирования этой доски';
        exit;
    }
    $cStmt = $pdo->prepare('SELECT * FROM columns WHERE board_id = ? ORDER BY position');
    $cStmt->execute([$board_id]);
    $columns = $cStmt->fetchAll();
}

include __DIR__ . '/header.php';
?>
<h1><?= $board ? 'Настройка доски' : 'Новая доска' ?></h1>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="simple-form" style="max-width: 480px;">
    <input type="hidden" name="action" value="save_board">
    <input type="hidden" name="id" value="<?= $board ? (int)$board['id'] : '' ?>">

    <label>
        Название доски
        <input type="text" name="name" required value="<?= $board ? htmlspecialchars($board['name']) : '' ?>">
    </label>

    <label>
        Описание
        <textarea name="description" rows="3"><?= $board ? htmlspecialchars($board['description'] ?? '') : '' ?></textarea>
    </label>

    <button type="submit">Сохранить</button>
    <a class="button secondary" href="boards.php">К списку досок</a>
</form>

<?php if ($board): ?>
<hr style="margin:20px 0; border:none; border-top:1px solid #dfe1e6;">
<h2 style="font-size:16px; margin-bottom:8px;">Колонки доски</h2>

<form method="post" class="inline-form" style="margin-bottom:12px;">
    <input type="hidden" name="action" value="add_column">
    <input type="hidden" name="board_id" value="<?= (int)$board_id ?>">
    <input type="text" name="name" placeholder="Название новой колонки" required>
    <button type="submit">Добавить колонку</button>
</form>

<table class="table">
    <thead>
        <tr>
            <th>Позиция</th>
            <th>Название</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($columns as $col): ?>
        <tr>
            <td><?= (int)$col['position'] ?></td>
            <td>
                <form method="post" class="inline-form" style="width:100%;">
                    <input type="hidden" name="action" value="rename_column">
                    <input type="hidden" name="board_id" value="<?= (int)$board_id ?>">
                    <input type="hidden" name="column_id" value="<?= (int)$col['id'] ?>">
                    <input type="text" name="name" value="<?= htmlspecialchars($col['name']) ?>" style="width:220px;">
                    <button type="submit">Сохранить</button>
                </form>
            </td>
            <td>
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="move_column">
                    <input type="hidden" name="board_id" value="<?= (int)$board_id ?>">
                    <input type="hidden" name="column_id" value="<?= (int)$col['id'] ?>">
                    <input type="hidden" name="direction" value="up">
                    <button type="submit">▲</button>
                </form>
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="move_column">
                    <input type="hidden" name="board_id" value="<?= (int)$board_id ?>">
                    <input type="hidden" name="column_id" value="<?= (int)$col['id'] ?>">
                    <input type="hidden" name="direction" value="down">
                    <button type="submit">▼</button>
                </form>
                <form method="post" class="inline-form" onsubmit="return confirm('Удалить колонку и все задачи в ней?');">
                    <input type="hidden" name="action" value="delete_column">
                    <input type="hidden" name="board_id" value="<?= (int)$board_id ?>">
                    <input type="hidden" name="column_id" value="<?= (int)$col['id'] ?>">
                    <button type="submit">Удалить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

</main>
</body>
</html>
