<?php
require_once __DIR__ . '/config.php';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Система управления задачами</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
    <div class="container">
        <div class="topbar-left">Система управления задачами</div>
        <nav class="topbar-right">
            <?php if ($user): ?>
                <?php
                $roleLabel = 'Пользователь';
                if ($user['role'] === 'admin') {
                    $roleLabel = 'Администратор';
                } elseif ($user['role'] === 'manager') {
                    $roleLabel = 'Менеджер';
                }
                ?>
                <span>Вы вошли как: <strong><?= htmlspecialchars($user['username']) ?></strong> (<?= $roleLabel ?>)</span>
                <a href="boards.php">Доски</a>
                <a href="tasks.php">Все задачи (таблица)</a>
                <a href="logout.php">Выход</a>
            <?php else: ?>
                <a href="login.php">Вход</a>
                <a href="register.php">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
