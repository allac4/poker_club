<?php
require 'db.php';
require 'auth.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Заполните все поля';
    } elseif (mb_strlen($password) < 6) {
        $error = 'Пароль минимум 6 символов';
    } else {
        try {
            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hash]);
            $userId = $pdo->lastInsertId();
            $stmt2 = $pdo->prepare("INSERT INTO players (user_id, name) VALUES (?, ?)");
            $stmt2->execute([$userId, $username]);
            $pdo->commit();
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Этот Email или Имя уже заняты';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Чек Проигрыш</title>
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
                <a href="login.php">Вход</a>
                <a href="register.php" class="btn-nav">Регистрация</a>
            </nav>
        </div>
    </header>

    <div class="auth-container reveal">
        <span class="auth-index">02 — Регистрация</span>
        <h1>Новый игрок</h1>
        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="auth-form">
            <input type="text" name="username" placeholder="Имя / Никнейм" required autocomplete="username">
            <input type="email" name="email" placeholder="Email" required autocomplete="email">
            <input type="password" name="password" placeholder="Пароль (мин. 6 символов)" required minlength="6" autocomplete="new-password">
            <button type="submit" class="btn">Создать аккаунт</button>
        </form>
        <a href="login.php" class="auth-link">Уже есть аккаунт? Войти →</a>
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