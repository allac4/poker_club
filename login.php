<?php
require 'db.php';
require 'auth.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header('Location: index.php');
        exit;
    }
    $error = 'Неверный email или пароль';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — Чек Проигрыш</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <header>
        <div class="header-inner">
            <a href="index.php" class="logo-wrap">
                <img src="img/logo.jpg" alt="Чек Проигрыш">
                <div class="brand-text"><strong>Чек</strong><span>Проигрыш</span></div>
            </a>
            <nav>
                <a href="index.php">Главная</a>
                <a href="rules.php">Регламент</a>
                <a href="venue.php">Место</a>
                <a href="login.php" class="active">Вход</a>
                <a href="register.php" class="btn-nav">Регистрация</a>
            </nav>
        </div>
    </header>

    <div class="auth-container reveal">
        <span class="auth-index">01 — Вход</span>
        <h1>С возвращением</h1>
        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="auth-form">
            <input type="email" name="email" placeholder="Email" required autocomplete="email">
            <input type="password" name="password" placeholder="Пароль" required autocomplete="current-password">
            <button type="submit" class="btn">Войти</button>
        </form>
        <a href="register.php" class="auth-link">Нет аккаунта? Зарегистрироваться →</a>
    </div>

    <footer>
        <div class="footer-inner">
            <span>© <?= date('Y') ?> Чек Проигрыш</span>
            <span>Ресторан <span class="accent">Малина</span> · Стерлитамак</span>
        </div>
    </footer>
</div>
<script src="js/animations.js"></script>
</body>
</html>