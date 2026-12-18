<?php
session_start();
require_once 'db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'register':
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            jsonResponse(['error' => 'Заполните все поля'], 400);
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            jsonResponse(['error' => 'Email уже зарегистрирован'], 400);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hash]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'user';

        jsonResponse(['success' => true, 'user' => ['id' => $_SESSION['user_id'], 'username' => $username, 'role' => 'user']]);
        break;

    case 'login':
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            jsonResponse(['error' => 'Заполните все поля'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            jsonResponse(['error' => 'Неверный email или пароль'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        jsonResponse(['success' => true, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']]]);
        break;

    case 'logout':
        session_destroy();
        jsonResponse(['success' => true]);
        break;

    case 'check':
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare('SELECT username, email, role, avatar_path FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            if (!$user) {
                session_destroy();
                jsonResponse(['logged_in' => false]);
            }
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            jsonResponse(['logged_in' => true, 'user' => ['id' => $_SESSION['user_id'], 'username' => $user['username'],
                'email' => $user['email'], 'role' => $user['role'], 'avatar_path' => $user['avatar_path']]]);
        } else {
            jsonResponse(['logged_in' => false]);
        }
        break;

    case 'update_profile':
        if (!isset($_SESSION['user_id'])) {
            jsonResponse(['error' => 'Необходима авторизация'], 401);
        }
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            jsonResponse(['error' => 'Обновите страницу и повторите попытку'], 403);
        }
        $username = trim($_POST['username'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

        if (empty($username) || empty($email) || mb_strlen($username) > 100) {
            jsonResponse(['error' => 'Заполните все поля'], 400);
        }

        try {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt->execute([$username, $email, $_SESSION['user_id']]);
            $_SESSION['username'] = $username;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') jsonResponse(['error' => 'Этот email уже используется'], 409);
            jsonResponse(['error' => 'Не удалось сохранить профиль'], 500);
        }
        jsonResponse(['success' => true]);
        break;

    case 'upload_avatar':
        if (empty($_SESSION['user_id'])) jsonResponse(['error' => 'Необходима авторизация'], 401);
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            jsonResponse(['error' => 'Обновите страницу и повторите попытку'], 403);
        }
        if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(['error' => 'Выберите изображение JPG, PNG или WebP размером до 2 МБ'], 400);
        }
        $file = $_FILES['avatar'];
        if ($file['size'] > 2 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
            jsonResponse(['error' => 'Изображение должно быть меньше 2 МБ'], 400);
        }
        $image = @getimagesize($file['tmp_name']);
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$image || !isset($allowed[$image[2]]) || $image[0] > 5000 || $image[1] > 5000) {
            jsonResponse(['error' => 'Поддерживаются только изображения JPG, PNG и WebP'], 400);
        }
        $directory = dirname(__DIR__) . '/uploads/avatars';
        if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
            jsonResponse(['error' => 'Не удалось создать каталог изображений'], 500);
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$image[2]];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            jsonResponse(['error' => 'Не удалось сохранить изображение'], 500);
        }
        $path = 'uploads/avatars/' . $filename;
        $stmt = $pdo->prepare('UPDATE users SET avatar_path = ? WHERE id = ?');
        $stmt->execute([$path, $_SESSION['user_id']]);
        jsonResponse(['success' => true, 'avatar_path' => $path]);
        break;

    case 'get_orders':
        if (!isset($_SESSION['user_id'])) {
            jsonResponse(['error' => 'Необходима авторизация'], 401);
        }

        $stmt = $pdo->prepare("
            SELECT o.*, GROUP_CONCAT(CONCAT(p.name, ' x', oi.quantity) SEPARATOR ', ') as items
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE o.user_id = ?
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse(['orders' => $stmt->fetchAll()]);
        break;

    default:
        jsonResponse(['error' => 'Неизвестное действие'], 400);
}
