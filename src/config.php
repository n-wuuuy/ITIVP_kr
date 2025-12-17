<?php
session_start();

$host = 'db';
$db   = 'task_manager';
$user = 'task_user';
$pass = 'task_password';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function is_manager(): bool {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'manager';
}

function is_admin_or_manager(): bool {
    return is_admin() || is_manager();
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        echo 'Доступ запрещён';
        exit;
    }
}

function require_admin_or_manager(): void {
    require_login();
    if (!is_admin_or_manager()) {
        http_response_code(403);
        echo 'Доступ запрещён';
        exit;
    }
}

function get_board_role(int $board_id): ?string {
    if (!is_logged_in()) {
        return null;
    }
    if (is_admin()) {
        return 'admin';
    }
    $user = current_user();
    if (!$user) {
        return null;
    }
    static $cache = [];
    if (isset($cache[$board_id])) {
        return $cache[$board_id];
    }
    global $pdo;
    $stmt = $pdo->prepare('SELECT role FROM board_users WHERE board_id = ? AND user_id = ?');
    $stmt->execute([$board_id, $user['id']]);
    $row = $stmt->fetch();
    $cache[$board_id] = $row ? $row['role'] : null;
    return $cache[$board_id];
}

function can_view_board(int $board_id): bool {
    return get_board_role($board_id) !== null;
}

function can_manage_board(int $board_id): bool {
    $role = get_board_role($board_id);
    return $role === 'admin' || $role === 'owner';
}

function can_edit_tasks_on_board(int $board_id): bool {
    $role = get_board_role($board_id);
    return in_array($role, ['admin', 'owner', 'member'], true);
}
