<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Введите логин и пароль';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'],
            ];
            header('Location: boards.php');
            exit;
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}

include __DIR__ . '/header.php';
?>
<h1>Вход</h1>
<p>Нет аккаунта? <a href="register.php">Зарегистрируйтесь</a>.</p>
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
    <button type="submit">Войти</button>
</form>
</main>
</body>
</html>
