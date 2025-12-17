<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    header('Location: boards.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if ($username === '' || $password === '' || $password_confirm === '') {
        $error = 'Заполните все поля';
    } elseif ($password !== $password_confirm) {
        $error = 'Пароли не совпадают';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким логином уже существует';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, "user")');
            $ins->execute([$username, $hash]);

            $userId = (int)$pdo->lastInsertId();
            $_SESSION['user'] = [
                'id' => $userId,
                'username' => $username,
                'role' => 'user',
            ];

            header('Location: boards.php');
            exit;
        }
    }
}

include __DIR__ . '/header.php';
?>
<h1>Регистрация</h1>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<form method="post" class="simple-form">
    <label>
        Логин
        <input type="text" name="username" required>
    </label>
    <label>
        Пароль
        <input type="password" name="password" required>
    </label>
    <label>
        Повторите пароль
        <input type="password" name="password_confirm" required>
    </label>
    <button type="submit">Зарегистрироваться</button>
</form>
<p>Уже есть аккаунт? <a href="login.php">Войдите</a>.</p>
</main>
</body>
</html>
