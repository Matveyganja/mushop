<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function requireAdminAction() {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        jsonResponse(['error' => 'Доступ разрешён только администратору'], 403);
    }
}
function requireValidToken() {
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $provided)) {
        jsonResponse(['error' => 'Обновите страницу и повторите попытку'], 403);
    }
}
function cleanText($value, $max) {
    $value = trim((string)$value);
    return mb_substr($value, 0, $max, 'UTF-8');
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($action === 'token' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    jsonResponse(['csrf' => $_SESSION['csrf_token']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($action, ['requests', 'campaigns'], true)) {
    requireAdminAction();
    if ($action === 'requests') {
        $stmt = $pdo->query("SELECT r.*, p.name AS product_name FROM contact_requests r
            LEFT JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC LIMIT 300");
        jsonResponse(['requests' => $stmt->fetchAll()]);
    }
    $stmt = $pdo->query('SELECT id, subject, recipient_count, sent_count, status, created_at
        FROM newsletter_campaigns ORDER BY created_at DESC LIMIT 100');
    jsonResponse(['campaigns' => $stmt->fetchAll(),
        'subscribers' => (int)$pdo->query('SELECT COUNT(*) FROM newsletter_subscribers WHERE is_active = 1')->fetchColumn()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Метод не поддерживается'], 405);
}
requireValidToken();

switch ($action) {
    case 'subscribe':
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        if (!$email || empty($_POST['consent'])) {
            jsonResponse(['error' => 'Укажите корректный email и подтвердите согласие на рассылку'], 400);
        }
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email, unsubscribe_token, is_active)
            VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE is_active = 1, unsubscribe_token = VALUES(unsubscribe_token)");
        $stmt->execute([$email, $token]);
        jsonResponse(['success' => true, 'message' => 'Вы подписались на новости MusicShop']);
        break;

    case 'request':
        if (empty($_SESSION['user_id'])) {
            jsonResponse(['error' => 'Чтобы отправить заявку, войдите в аккаунт'], 401);
        }
        if (!empty($_POST['website'])) jsonResponse(['success' => true, 'message' => 'Заявка отправлена']);
        $name = cleanText($_POST['name'] ?? '', 120);
        $emailValue = $_POST['email'] ?? '';
        $emailInput = is_string($emailValue) ? trim($emailValue) : '';
        $email = filter_var($emailInput, FILTER_VALIDATE_EMAIL);
        $phoneValue = $_POST['phone'] ?? '';
        $phoneDigits = preg_replace('/\D+/', '', is_string($phoneValue) ? $phoneValue : '');
        if (strlen($phoneDigits) === 11 && ($phoneDigits[0] === '7' || $phoneDigits[0] === '8')) {
            $phoneDigits = substr($phoneDigits, 1);
        }
        $topic = cleanText($_POST['topic'] ?? 'Общий вопрос', 80);
        $message = cleanText($_POST['message'] ?? '', 2000);
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$name || !$email) {
            jsonResponse(['error' => 'Введите корректный email'], 400);
        }
        if (!preg_match('/^[3-9][0-9]{9}$/', $phoneDigits)) {
            jsonResponse(['error' => 'Введите российский номер: 10 цифр после кода +7'], 400);
        }
        if (mb_strlen($message, 'UTF-8') < 10) {
            jsonResponse(['error' => 'Сообщение должно содержать не менее 10 символов'], 400);
        }
        $phone = '+7 (' . substr($phoneDigits, 0, 3) . ') ' . substr($phoneDigits, 3, 3) . '-' . substr($phoneDigits, 6, 2) . '-' . substr($phoneDigits, 8, 2);
        if ($productId && $productId > 0) {
            $productCheck = $pdo->prepare('SELECT id FROM products WHERE id = ?');
            $productCheck->execute([$productId]);
            if (!$productCheck->fetch()) $productId = null;
        } else {
            $productId = null;
        }
        $stmt = $pdo->prepare("INSERT INTO contact_requests (user_id, name, email, phone, topic, message, product_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $name, $email, $phone, $topic, $message, $productId ?: null]);
        jsonResponse(['success' => true, 'message' => 'Заявка отправлена. Мы свяжемся с вами.']);
        break;

    case 'requests':
        requireAdminAction();
        $stmt = $pdo->query("SELECT r.*, p.name AS product_name FROM contact_requests r
            LEFT JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC LIMIT 300");
        jsonResponse(['requests' => $stmt->fetchAll()]);
        break;

    case 'request_status':
        requireAdminAction();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        if (!$id || !in_array($status, ['new', 'in_progress', 'closed'], true)) {
            jsonResponse(['error' => 'Некорректный статус'], 400);
        }
        $stmt = $pdo->prepare('UPDATE contact_requests SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        jsonResponse(['success' => true]);
        break;

    case 'send_newsletter':
        requireAdminAction();
        $subject = cleanText($_POST['subject'] ?? '', 140);
        $body = cleanText($_POST['message'] ?? '', 8000);
        if (!$subject || !$body) jsonResponse(['error' => 'Добавьте тему и текст рассылки'], 400);
        if (preg_match('/[\r\n]/', $subject)) jsonResponse(['error' => 'Тема содержит недопустимые символы'], 400);

        $from = getenv('MUSICSHOP_FROM_EMAIL') ?: 'no-reply@localhost';
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || $from === 'no-reply@localhost') {
            jsonResponse(['error' => 'Укажите отправителя в настройке MUSICSHOP_FROM_EMAIL и настройте почту Open Server'], 503);
        }
        $baseUrl = rtrim(getenv('MUSICSHOP_BASE_URL') ?: '', '/');
        if (!$baseUrl || !filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            jsonResponse(['error' => 'Укажите адрес сайта в настройке MUSICSHOP_BASE_URL'], 503);
        }
        $subscribers = $pdo->query('SELECT email, unsubscribe_token FROM newsletter_subscribers WHERE is_active = 1')->fetchAll();
        if (!$subscribers) jsonResponse(['error' => 'Пока нет активных подписчиков'], 400);

        $campaign = $pdo->prepare('INSERT INTO newsletter_campaigns (admin_id, subject, body, recipient_count, sent_count, status)
            VALUES (?, ?, ?, ?, 0, ?)');
        $campaign->execute([$_SESSION['user_id'], $subject, $body, count($subscribers), 'sending']);
        $campaignId = (int)$pdo->lastInsertId();

        $sent = 0;
        $safeSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'From: MusicShop <' . $from . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8'
        ];
        foreach ($subscribers as $subscriber) {
            $unsubscribe = $baseUrl . '/unsubscribe.php?token=' . rawurlencode($subscriber['unsubscribe_token']);
            $html = '<!doctype html><html lang="ru"><body style="font:16px/1.6 Arial,sans-serif;color:#272522">'
                . '<h2>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h2>'
                . '<p>' . nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')) . '</p>'
                . '<hr><p style="font-size:12px;color:#777">Вы получили письмо, потому что подписались на новости MusicShop. '
                . '<a href="' . htmlspecialchars($unsubscribe, ENT_QUOTES, 'UTF-8') . '">Отписаться</a></p></body></html>';
            if (@mail($subscriber['email'], $safeSubject, $html, implode("\r\n", $headers))) $sent++;
        }
        $status = $sent === count($subscribers) ? 'sent' : ($sent > 0 ? 'partial' : 'failed');
        $update = $pdo->prepare('UPDATE newsletter_campaigns SET sent_count = ?, status = ? WHERE id = ?');
        $update->execute([$sent, $status, $campaignId]);
        jsonResponse(['success' => $sent > 0, 'sent' => $sent, 'total' => count($subscribers),
            'message' => "Отправлено писем: {$sent} из " . count($subscribers)], $sent > 0 ? 200 : 503);
        break;

    case 'campaigns':
        requireAdminAction();
        $stmt = $pdo->query('SELECT id, subject, recipient_count, sent_count, status, created_at
            FROM newsletter_campaigns ORDER BY created_at DESC LIMIT 100');
        jsonResponse(['campaigns' => $stmt->fetchAll(),
            'subscribers' => (int)$pdo->query('SELECT COUNT(*) FROM newsletter_subscribers WHERE is_active = 1')->fetchColumn()]);
        break;

    default:
        jsonResponse(['error' => 'Неизвестное действие'], 400);
}
