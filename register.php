<?php
session_start();
require_once 'api/db.php';

$error = '';
$nextPage = $_POST['next'] ?? $_GET['next'] ?? '';
if (!is_string($nextPage)) $nextPage = '';
if ($nextPage !== 'request.php' && !preg_match('/^request\.php\?product_id=[1-9][0-9]*$/D', $nextPage)) $nextPage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Заполните все поля';
    } elseif ($password !== $confirm) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email уже зарегистрирован';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hash]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'user';
            session_write_close();
            header('Location: ' . ($nextPage ?: 'index.php'));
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
    <title>Регистрация - MusicShop</title>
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
        <h2>Регистрация</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($nextPage, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label>Имя пользователя</label>
                    <input type="text" name="username" required placeholder="Ваше имя" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="your@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required minlength="6" placeholder="Минимум 6 символов">
                </div>
                <div class="form-group">
                    <label>Подтвердите пароль</label>
                    <input type="password" name="confirm_password" required placeholder="Повторите пароль">
                </div>
                <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
        </form>
        <p>Уже есть аккаунт? <a href="login.php<?php echo $nextPage !== '' ? '?next=' . rawurlencode($nextPage) : ''; ?>">Войти</a></p>
    </div>
</main>

</body>
</html>
