<?php
require_once __DIR__ . '/config.php';
require_login();

$board_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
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

if (!can_view_board($board_id)) {
    http_response_code(403);
    echo 'Нет доступа к этой доске';
    exit;
}

$colsStmt = $pdo->prepare('SELECT * FROM columns WHERE board_id = ? ORDER BY position');
$colsStmt->execute([$board_id]);
$columns = $colsStmt->fetchAll();

$tasksStmt = $pdo->prepare('SELECT t.*, u.username AS assignee_name
                            FROM tasks t
                            LEFT JOIN users u ON t.assigned_to = u.id
                            WHERE t.board_id = ?
                            ORDER BY t.position ASC, t.created_at ASC');
$tasksStmt->execute([$board_id]);
$allTasks = $tasksStmt->fetchAll();

$tasksByColumn = [];
foreach ($allTasks as $t) {
    $colId = $t['column_id'];
    if (!isset($tasksByColumn[$colId])) {
        $tasksByColumn[$colId] = [];
    }
    $tasksByColumn[$colId][] = $t;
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
<div class="board-header">
    <h1><?= htmlspecialchars($board['name']) ?></h1>
    <div>
        <a class="button secondary" href="boards.php">К списку досок</a>
    </div>
</div>
<?php if (!empty($board['description'])): ?>
    <p class="board-description"><?= nl2br(htmlspecialchars($board['description'])) ?></p>
<?php endif; ?>
<div class="board-participants">
    <span class="board-participants-label">Участники:</span>
    <?php if (!$members): ?>
        <span class="chip">Пока нет участников</span>
    <?php else: ?>
        <?php foreach ($members as $m): ?>
            <span class="chip">
                <?= htmlspecialchars($m['username']) ?>
                <?php if ($m['role'] === 'owner'): ?> (владелец)<?php endif; ?>
            </span>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if (can_manage_board($board_id)): ?>
<form method="post" action="column_save.php" class="inline-form">
    <input type="hidden" name="board_id" value="<?= (int)$board_id ?>">
    <input type="text" name="name" placeholder="Новая колонка" required>
    <button type="submit">Добавить колонку</button>
</form>
<?php endif; ?>

<div class="board-columns" id="board" data-board-id="<?= (int)$board_id ?>">
    <?php foreach ($columns as $col): ?>
        <div class="board-column" data-column-id="<?= (int)$col['id'] ?>">
            <div class="board-column-header" title="<?= htmlspecialchars($col['name']) ?>">
                <?= htmlspecialchars($col['name']) ?>
            </div>
            <div class="board-column-tasks" data-column-id="<?= (int)$col['id'] ?>">
                <?php if (!empty($tasksByColumn[$col['id']])): ?>
                    <?php foreach ($tasksByColumn[$col['id']] as $task): ?>
                        <div class="task-card" draggable="true" data-task-id="<?= (int)$task['id'] ?>" data-href="task_form.php?id=<?= (int)$task['id'] ?>">
                            <div class="task-card-title">
                                <?= htmlspecialchars($task['title']) ?>
                            </div>
                            <div class="task-card-meta">
                                <?php if ($task['assignee_name']): ?>
                                    Исп: <?= htmlspecialchars($task['assignee_name']) ?>
                                <?php else: ?>
                                    Не назначена
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (can_edit_tasks_on_board($board_id)): ?>
                <div style="margin-top:8px;">
                    <a class="button" href="task_form.php?board_id=<?= (int)$board_id ?>&column_id=<?= (int)$col['id'] ?>">+ Задача</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
(function() {
    const boardEl = document.getElementById('board');
    if (!boardEl) return;

    let draggedCard = null;

    boardEl.addEventListener('dragstart', function(e) {
        const card = e.target.closest('.task-card');
        if (!card) return;
        draggedCard = card;
        e.dataTransfer.effectAllowed = 'move';
    });

    boardEl.addEventListener('dragover', function(e) {
        const columnTasks = e.target.closest('.board-column-tasks');
        if (!columnTasks) return;
        e.preventDefault();
    });

    boardEl.addEventListener('drop', function(e) {
        const columnTasks = e.target.closest('.board-column-tasks');
        if (!columnTasks || !draggedCard) return;
        e.preventDefault();

        const afterElement = getDragAfterElement(columnTasks, e.clientY);
        if (afterElement == null) {
            columnTasks.appendChild(draggedCard);
        } else {
            columnTasks.insertBefore(draggedCard, afterElement);
        }

        const columnId = columnTasks.getAttribute('data-column-id');
        const order = Array.from(columnTasks.querySelectorAll('.task-card')).map(c => c.getAttribute('data-task-id'));

        const formData = new FormData();
        formData.append('column_id', columnId);
        formData.append('order', JSON.stringify(order));

        fetch('task_reorder.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });
    });

    function getDragAfterElement(container, y) {
        const draggableElements = [...container.querySelectorAll('.task-card:not(.dragging)')];

        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    boardEl.addEventListener('dragstart', e => {
        const card = e.target.closest('.task-card');
        if (!card) return;
        card.classList.add('dragging');
    });

    boardEl.addEventListener('dragend', e => {
        const card = e.target.closest('.task-card');
        if (!card) return;
        card.classList.remove('dragging');
        draggedCard = null;
    });

    boardEl.addEventListener('click', e => {
        const card = e.target.closest('.task-card');
        if (!card) return;
        const href = card.getAttribute('data-href');
        if (href) {
            window.location.href = href;
        }
    });
})();
</script>
</main>
</body>
</html>
