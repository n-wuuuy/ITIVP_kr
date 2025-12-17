<?php
require_once __DIR__ . '/config.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$task = null;

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
    $stmt->execute([$id]);
    $task = $stmt->fetch();
    if (!$task) {
        http_response_code(404);
        echo 'Задача не найдена';
        exit;
    }
    $board_id = (int)$task['board_id'];
    $column_id = (int)$task['column_id'];
    if (!can_edit_tasks_on_board($board_id)) {
        http_response_code(403);
        echo 'Нет прав для редактирования задач на этой доске';
        exit;
    }
} else {
    $board_id = isset($_GET['board_id']) ? (int)$_GET['board_id'] : 0;
    $column_id = isset($_GET['column_id']) ? (int)$_GET['column_id'] : 0;
}

if (is_admin()) {
    $boardsStmt = $pdo->query('SELECT id, name FROM boards ORDER BY name');
} else {
    $boardsStmt = $pdo->prepare('SELECT b.id, b.name
                                 FROM boards b
                                 JOIN board_users bu ON bu.board_id = b.id AND bu.user_id = :uid
                                 ORDER BY b.name');
    $boardsStmt->execute(['uid' => current_user()['id']]);
}
$boards = $boardsStmt->fetchAll();

$columns = [];
if ($board_id) {
    $colsStmt = $pdo->prepare('SELECT id, name FROM columns WHERE board_id = ? ORDER BY position');
    $colsStmt->execute([$board_id]);
    $columns = $colsStmt->fetchAll();
}

$users = [];
if ($board_id) {
    $usersStmt = $pdo->prepare('SELECT u.id, u.username
                                FROM users u
                                JOIN board_users bu ON bu.user_id = u.id AND bu.board_id = ?
                                ORDER BY u.username');
    $usersStmt->execute([$board_id]);
    $users = $usersStmt->fetchAll();
}

include __DIR__ . '/header.php';
?>
<h1><?= $id ? 'Редактирование задачи' : 'Новая задача' ?></h1>
<form method="post" action="task_save.php" class="simple-form">
    <input type="hidden" name="id" value="<?= $id ? (int)$task['id'] : '' ?>">

    <label>
        Доска
        <select name="board_id" required onchange="this.form.submit()">
            <option value="">Выберите доску</option>
            <?php foreach ($boards as $b): ?>
                <option value="<?= (int)$b['id'] ?>" <?= $board_id == $b['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($b['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <?php if ($board_id): ?>
    <label>
        Колонка
        <select name="column_id" required>
            <?php foreach ($columns as $col): ?>
                <option value="<?= (int)$col['id'] ?>" <?= $column_id == $col['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($col['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php endif; ?>

    <label>
        Название
        <input type="text" name="title" required value="<?= $task ? htmlspecialchars($task['title']) : '' ?>">
    </label>

    <label>
        Описание
        <textarea name="description" rows="4"><?= $task ? htmlspecialchars($task['description']) : '' ?></textarea>
    </label>

    <label>
        Исполнитель
        <select name="assigned_to">
            <option value="">Не назначена</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= $task && $task['assigned_to'] == $u['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['username']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!$board_id): ?>
            <small style="color:#777;">Сначала выберите доску, чтобы назначать исполнителей.</small>
        <?php endif; ?>
    </label>

    <button type="submit">Сохранить</button>
    <a class="button" href="boards.php">Отмена</a>
</form>
</main>
</body>
</html>
