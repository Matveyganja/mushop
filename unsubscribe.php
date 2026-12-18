<?php
require_once __DIR__ . '/api/db.php';
$token = $_GET['token'] ?? '';
$done = false;
if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare('UPDATE newsletter_subscribers SET is_active = 0 WHERE unsubscribe_token = ?');
    $stmt->execute([$token]);
    $done = $stmt->rowCount() > 0;
}
?><!doctype html>
<html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Отписка — MusicShop</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/shop.css"></head>
<body><main class="container unsubscribe-page"><div class="form-card">
<h1><?php echo $done ? 'Вы отписались от рассылки' : 'Ссылка уже использована или недействительна'; ?></h1>
<p>Вы можете в любой момент подписаться снова на главной странице.</p><a class="btn btn-primary" href="index.php">На главную</a>
</div></main></body></html>
