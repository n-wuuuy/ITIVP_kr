<?php
require_once __DIR__ . '/config.php';
require_login();

$user = current_user();

if (is_admin()) {
    $stmt = $pdo->query('SELECT b.*, u.username AS creator_name FROM boards b LEFT JOIN users u ON b.created_by = u.id ORDER BY b.created_at DESC');
} else {
    $stmt = $pdo->prepare('SELECT b.*, u.username AS creator_name, bu.role AS board_role
                           FROM boards b
                           JOIN board_users bu ON bu.board_id = b.id AND bu.user_id = :uid
                           LEFT JOIN users u ON b.created_by = u.id
                           ORDER BY b.created_at DESC');
    $stmt->execute(['uid' => $user['id']]);
}
$boards = $stmt->fetchAll();

include __DIR__ . '/header.php';
?>
<div class="board-header">
    <h1>Мои доски</h1>
    <a class="button" href="board_edit.php">Создать доску</a>
</div>

<div class="boards-grid">
    <?php foreach ($boards as $b): ?>
        <?php
        $canManage = is_admin() || (!is_admin() && !empty($b['board_role']) && $b['board_role'] === 'owner');
        ?>
        <div class="board-card">
            <a class="board-card-main" href="board_view.php?id=<?= (int)$b['id'] ?>">
                <div class="board-card-title"><?= htmlspecialchars($b['name']) ?></div>
                <?php if (!empty($b['description'])): ?>
                    <div class="board-card-desc">
                        <?= nl2br(htmlspecialchars($b['description'])) ?>
                    </div>
                <?php endif; ?>
            </a>
            <div class="board-card-footer">
                <span class="board-card-author">Автор: <?= htmlspecialchars($b['creator_name'] ?? '-') ?></span>
                <?php if ($canManage): ?>
                    <span class="board-card-links">
                        <a href="board_edit.php?id=<?= (int)$b['id'] ?>">Настроить</a>
                        |
                        <a href="board_users.php?board_id=<?= (int)$b['id'] ?>">Участники</a>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
</main>
</body>
</html>
