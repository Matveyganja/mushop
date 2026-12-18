<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = $_SESSION['user_id'] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $ids = [];
    if ($userId) {
        $stmt = $pdo->prepare('SELECT product_id FROM favorites WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$userId]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
    jsonResponse(['logged_in' => (bool)$userId, 'ids' => $ids, 'csrf' => $_SESSION['csrf_token']]);
}

if ($method !== 'POST' || !$userId) {
    jsonResponse(['error' => 'Необходима авторизация'], 401);
}
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals($_SESSION['csrf_token'], $token)) {
    jsonResponse(['error' => 'Обновите страницу и повторите попытку'], 403);
}

$action = $_POST['action'] ?? '';
if ($action === 'merge') {
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    if (!is_array($ids) || count($ids) > 200) {
        jsonResponse(['error' => 'Некорректный список'], 400);
    }
    $insert = $pdo->prepare('INSERT IGNORE INTO favorites (user_id, product_id) SELECT ?, id FROM products WHERE id = ?');
    foreach ($ids as $id) {
        if (filter_var($id, FILTER_VALIDATE_INT) && (int)$id > 0) {
            $insert->execute([$userId, (int)$id]);
        }
    }
} elseif ($action === 'add' || $action === 'remove') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        jsonResponse(['error' => 'Некорректный товар'], 400);
    }
    if ($action === 'add') {
        $stmt = $pdo->prepare('INSERT IGNORE INTO favorites (user_id, product_id) SELECT ?, id FROM products WHERE id = ?');
        $stmt->execute([$userId, $id]);
    } else {
        $stmt = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $id]);
    }
} else {
    jsonResponse(['error' => 'Неизвестное действие'], 400);
}
$stmt = $pdo->prepare('SELECT product_id FROM favorites WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
jsonResponse(['ids' => array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))]);
