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
    echo 'Нет прав для управления участниками этой доски';
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $username = trim($_POST['username'] ?? '');
        $role = $_POST['role'] ?? 'member';
        if ($username === '') {
            $error = 'Введите логин пользователя';
        } else {
            $uStmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $uStmt->execute([$username]);
            $u = $uStmt->fetch();
            if (!$u) {
                $error = 'Пользователь не найден';
            } else {
                $userId = (int)$u['id'];
                $exists = $pdo->prepare('SELECT 1 FROM board_users WHERE board_id = ? AND user_id = ?');
                $exists->execute([$board_id, $userId]);
                if ($exists->fetch()) {
                    $error = 'Пользователь уже на доске';
                } else {
                    if (!in_array($role, ['owner', 'member'], true)) {
                        $role = 'member';
                    }
                    $ins = $pdo->prepare('INSERT INTO board_users (board_id, user_id, role) VALUES (?, ?, ?)');
                    $ins->execute([$board_id, $userId, $role]);
                    header('Location: board_users.php?board_id=' . $board_id);
                    exit;
                }
            }
        }
    } elseif ($action === 'remove') {
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        if ($userId) {
            $del = $pdo->prepare('DELETE FROM board_users WHERE board_id = ? AND user_id = ?');
            $del->execute([$board_id, $userId]);
            header('Location: board_users.php?board_id=' . $board_id);
            exit;
        }
    } elseif ($action === 'update_role') {
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $role = $_POST['role'] ?? 'member';
        if ($userId && in_array($role, ['owner', 'member'], true)) {
            $upd = $pdo->prepare('UPDATE board_users SET role = ? WHERE board_id = ? AND user_id = ?');
            $upd->execute([$role, $board_id, $userId]);
            header('Location: board_users.php?board_id=' . $board_id);
            exit;
        }
    }
}

$membersStmt = $pdo->prepare('SELECT bu.user_id, bu.role, u.username
                              FROM board_users bu
                              JOIN users u ON u.id = bu.user_id
                              WHERE bu.board_id = ?
                              ORDER BY u.username');
$membersStmt->execute([$board_id]);
$members = $membersStmt->fetchAll();

include __DIR__ . '/header.php';
?>
<h1>Участники доски: <?= htmlspecialchars($board['name']) ?></h1>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="simple-form" style="max-width:320px;">
    <input type="hidden" name="action" value="add">
    <label>
        Логин пользователя
        <input type="text" name="username" required>
    </label>
    <label>
        Роль на доске
        <select name="role">
            <option value="member">Участник</option>
            <option value="owner">Владелец</option>
        </select>
    </label>
    <button type="submit">Добавить на доску</button>
</form>

<table class="table" style="margin-top:16px;">
    <thead>
        <tr>
            <th>Пользователь</th>
            <th>Роль</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($members as $m): ?>
        <tr>
            <td><?= htmlspecialchars($m['username']) ?></td>
            <td>
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="update_role">
                    <input type="hidden" name="user_id" value="<?= (int)$m['user_id'] ?>">
                    <select name="role">
                        <option value="member" <?= $m['role'] === 'member' ? 'selected' : '' ?>>Участник</option>
                        <option value="owner" <?= $m['role'] === 'owner' ? 'selected' : '' ?>>Владелец</option>
                    </select>
                    <button type="submit">OK</button>
                </form>
            </td>
            <td>
                <?php if ($m['role'] !== 'owner'): ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('Удалить пользователя с доски?');">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="user_id" value="<?= (int)$m['user_id'] ?>">
                        <button type="submit">Удалить</button>
                    </form>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<p><a class="button secondary" href="board_view.php?id=<?= (int)$board_id ?>">Назад к доске</a></p>
</main>
</body>
</html>
