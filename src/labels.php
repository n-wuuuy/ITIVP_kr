<?php
require_once __DIR__ . '/config.php';
require_login();

$board_id = isset($_GET['board_id']) ? (int)$_GET['board_id'] : 0;
if (!$board_id) {
    header('Location: boards.php');
    exit;
}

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
    echo 'Нет прав для управления метками на этой доске';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $color = trim($_POST['color'] ?? '#888888');
    if ($name !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        $ins = $pdo->prepare('INSERT INTO labels (board_id, name, color) VALUES (?, ?, ?)');
        $ins->execute([$board_id, $name, $color]);
    }
    header('Location: labels.php?board_id=' . $board_id);
    exit;
}

$labelsStmt = $pdo->prepare('SELECT * FROM labels WHERE board_id = ? ORDER BY name');
$labelsStmt->execute([$board_id]);
$labels = $labelsStmt->fetchAll();

include __DIR__ . '/header.php';
?>
<h1>Метки для доски: <?= htmlspecialchars($board['name']) ?></h1>

<form method="post" class="simple-form" style="max-width:300px;">
    <label>
        Название метки
        <input type="text" name="name" required>
    </label>
    <label>
        Цвет (HEX)
        <input type="color" name="color" value="#888888">
    </label>
    <button type="submit">Добавить метку</button>
</form>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Цвет</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($labels as $lab): ?>
        <tr>
            <td><?= (int)$lab['id'] ?></td>
            <td><?= htmlspecialchars($lab['name']) ?></td>
            <td>
                <span class="task-label" style="background: <?= htmlspecialchars($lab['color']) ?>;">
                    <?= htmlspecialchars($lab['color']) ?>
                </span>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<p><a class="button" href="board_view.php?id=<?= (int)$board_id ?>">Назад к доске</a></p>
</main>
</body>
</html>
