<?php
require 'db.php';
require 'auth.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Место проведения — Чек Проигрыш</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<div class="container">
    <header>
        <div class="header-inner">
            <a href="/index.php" class="logo-wrap">
                <img src="/img/logo.jpg" alt="Чек Проигрыш">
                <div class="brand-text"><strong>Чек</strong><span>Проигрыш</span></div>
            </a>
            <nav>
                <a href="/index.php">Главная</a>
                <a href="/rules.php">Регламент</a>
                <a href="/venue.php" class="active">Место</a>
                <?php if (isAdmin()): ?><a href="/admin.php">Админка</a><?php endif; ?>
                <?php if (isLoggedIn()): ?>
                    <span class="user-info">Привет, <a href="/profile.php"><?= htmlspecialchars($_SESSION['username']) ?></a></span>
                    <a href="/logout.php" style="color:var(--accent)">Выход</a>
                <?php else: ?>
                    <a href="/login.php">Вход</a>
                    <a href="/register.php" class="btn-nav">Регистрация</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="venue-grid grid col-full">
        <div class="venue-text reveal">
            <span class="rules-index">— Локация</span>
            <h2>Ресторан<br><span class="accent">Малина</span></h2>
            <p style="font-weight:700; color:var(--text); text-transform:uppercase; letter-spacing:2px; font-size:0.8rem; margin-bottom:24px;">г. Стерлитамак</p>
            <p>Идеальное сочетание изысканной кухни и азартной атмосферы. Профессиональные столы, фишки Monte Carlo и удобные кресла для наших гостей.</p>
            <p>Приходите заранее, чтобы насладиться напитками и блюдами от шеф-повара перед началом игры. Для участников турнира действуют специальные условия по меню.</p>
            <img src="/img/logorestik.jpg" alt="Ресторан Малина" class="venue-logo">
        </div>
        <div class="venue-images reveal">
            <div class="img-frame">
                <span class="img-label">01 / Зал</span>
                <img src="/img/banner4.jpg" alt="Игровой зал">
            </div>
            <div class="img-frame">
                <span class="img-label">02 / Стол</span>
                <img src="/img/banner5.jpg" alt="Покерный стол">
            </div>
        </div>
    </div>

    <div class="grid" style="margin-top: 40px;">
        <div class="section-header col-full reveal">
            <span class="index">— Контакты</span>
            <h2>Как нас найти</h2>
        </div>
        <div class="col-full reveal" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; border-top: 1px solid var(--line-strong); padding-top: 40px;">
            <div>
                <span style="display:block; font-size:0.7rem; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px;">Адрес</span>
                <p style="font-size:1.1rem; font-weight:700;">г. Стерлитамак,<br>Ресторан «Малина»</p>
            </div>
            <div>
                <span style="display:block; font-size:0.7rem; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px;">Время работы</span>
                <p style="font-size:1.1rem; font-weight:700;">Турниры — по расписанию<br>Приём гостей — ежедневно</p>
            </div>
            <div>
                <span style="display:block; font-size:0.7rem; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px;">Связь</span>
                <p style="font-size:1.1rem; font-weight:700;">Telegram / WhatsApp<br>по вопросам турниров</p>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-inner">
            <span>© <?= date('Y') ?> Чек Проигрыш</span>
            <span>Ресторан <span class="accent">Малина</span> · Стерлитамак</span>
        </div>
    </footer>
</div>
<script src="/js/animations.js"></script>
</body>
</html>
