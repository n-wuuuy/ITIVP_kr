<?php
require_once __DIR__ . '/config.php';
require_login();

$user = current_user();

if (is_admin()) {
    $stmt = $pdo->query('SELECT t.*, c.username AS creator_name, a.username AS assignee_name,
                                b.name AS board_name, b.id AS board_id, col.name AS column_name
                         FROM tasks t
                         LEFT JOIN users c ON t.created_by = c.id
                         LEFT JOIN users a ON t.assigned_to = a.id
                         LEFT JOIN boards b ON t.board_id = b.id
                         LEFT JOIN columns col ON t.column_id = col.id
                         ORDER BY t.created_at DESC');
} else {
    $stmt = $pdo->prepare('SELECT t.*, c.username AS creator_name, a.username AS assignee_name,
                                  b.name AS board_name, b.id AS board_id, col.name AS column_name
                           FROM tasks t
                           LEFT JOIN users c ON t.created_by = c.id
                           LEFT JOIN users a ON t.assigned_to = a.id
                           LEFT JOIN boards b ON t.board_id = b.id
                           LEFT JOIN columns col ON t.column_id = col.id
                           LEFT JOIN board_users bu ON bu.board_id = b.id AND bu.user_id = :uid_board
                           WHERE bu.user_id IS NOT NULL OR t.assigned_to = :uid_tasks
                           ORDER BY t.created_at DESC');
    $stmt->execute([
        'uid_board' => $user['id'],
        'uid_tasks' => $user['id'],
    ]);
}

$tasks = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>
<h1>Задачи</h1>
<p style="margin-top:8px; font-size:13px; color:#555;">Создавайте и редактируйте задачи на странице нужной доски.</p>

<table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Описание</th>
            <th>Доска</th>
            <th>Статус</th>
            <th>Автор</th>
            <th>Исполнитель</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($tasks as $task): ?>
        <tr>
            <td><?= (int)$task['id'] ?></td>
            <td><?= htmlspecialchars($task['title']) ?></td>
            <td><?= nl2br(htmlspecialchars($task['description'])) ?></td>
            <td><?= htmlspecialchars($task['board_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($task['status'] ?? '-') ?></td>
            <td><?= htmlspecialchars($task['creator_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($task['assignee_name'] ?? 'Не назначена') ?></td>
            <td>
                <?php
                $canEdit = is_admin() || $user['id'] == $task['assigned_to'];
                ?>
                <?php if ($canEdit && !empty($task['board_id'])): ?>
                    <form method="post" action="task_status_update.php" class="inline-form">
                        <input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
                        <select name="column_id">
                            <?php
                            static $columnsCache = [];
                            $bid = (int)$task['board_id'];
                            if (!isset($columnsCache[$bid])) {
                                $cs = $pdo->prepare('SELECT id, name FROM columns WHERE board_id = ? ORDER BY position');
                                $cs->execute([$bid]);
                                $columnsCache[$bid] = $cs->fetchAll();
                            }
                            foreach ($columnsCache[$bid] as $col): ?>
                                <option value="<?= (int)$col['id'] ?>" <?= $task['column_id'] == $col['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($col['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">OK</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</main>
</body>
</html>
