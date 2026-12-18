<?php
session_start();
require_once 'api/db.php';

$error = '';
$nextPage = $_POST['next'] ?? $_GET['next'] ?? '';
if (!is_string($nextPage)) $nextPage = '';
if ($nextPage !== 'request.php' && !preg_match('/^request\.php\?product_id=[1-9][0-9]*$/D', $nextPage)) $nextPage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Заполните все поля';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Неверный email или пароль';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            session_write_close();

            if ($user['role'] === 'admin') {
                header('Location: admin/');
            } elseif ($nextPage !== '') {
                header('Location: ' . $nextPage);
            } else {
                header('Location: index.php');
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - MusicShop</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/animations.css">
    <link rel="stylesheet" href="css/shop.css">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">Music<span>Shop</span></a>
        <nav class="nav">
            <a href="index.php">Главная</a>
            <a href="catalog.php">Каталог</a>
            <a href="favorites.php">Избранное</a>
            <a href="request.php">Заявка</a>
        </nav>
        <div class="header-actions">
            <a href="cart.php" class="cart-btn" aria-label="Корзина" style="color:#fff;">
                Корзина
                <span class="cart-badge" id="cart-badge" style="display:none">0</span>
            </a>
            <div id="auth-area"></div>
        </div>
    </div>
</header>

<main class="container page-transition">
    <div class="auth-container animate-fade-in">
        <h2>Вход в аккаунт</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="next" value="<?php echo htmlspecialchars($nextPage, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="your@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" required placeholder="Введите пароль">
            </div>
            <button type="submit" class="btn btn-primary">Войти</button>
        </form>
        <p>Нет аккаунта? <a href="register.php<?php echo $nextPage !== '' ? '?next=' . rawurlencode($nextPage) : ''; ?>">Зарегистрироваться</a></p>
    </div>
</main>

</body>
</html>
