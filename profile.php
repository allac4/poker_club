<?php
require 'db.php';
require 'auth.php';
requireLogin();

$stmt = $pdo->prepare("SELECT * FROM players WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$player = $stmt->fetch();

$history = [];
if ($player) {
    $stmt = $pdo->prepare("
        SELECT t.title, t.event_date, ts.seat_number, ts.current_points
        FROM table_seats ts
        JOIN poker_tables pt ON ts.table_id = pt.id
        JOIN tournaments t ON pt.tournament_id = t.id
        WHERE ts.player_id = ?
        ORDER BY t.event_date DESC
        LIMIT 10
    ");
    $stmt->execute([$player['id']]);
    $history = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой профиль — Чек Проигрыш</title>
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
                <?php if (isAdmin()): ?><a href="admin.php">Админка</a><?php endif; ?>
                <span class="user-info">Привет, <a href="profile.php"><?= htmlspecialchars($_SESSION['username']) ?></a></span>
                <a href="logout.php" style="color:var(--accent)">Выход</a>
            </nav>
        </div>
    </header>

    <div class="grid" style="margin-top: 80px;">
        <div class="section-header col-full reveal">
            <span class="index">01 — Личный кабинет</span>
            <h2>Моя статистика</h2>
        </div>

        <div class="stats col-full reveal-stagger" style="grid-template-columns: 1fr 1fr;">
            <div class="stat-item">
                <div class="stat-number"><?= (int)($player['total_points'] ?? 0) ?></div>
                <div class="stat-label">Набрано очков</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?= (int)($player['tournaments_played'] ?? 0) ?></div>
                <div class="stat-label">Сыграно турниров</div>
            </div>
        </div>

        <div class="section-header col-full reveal" style="margin-top: 100px;">
            <span class="index">02 — История</span>
            <h2>Последние игры</h2>
        </div>

        <div class="table-wrap col-full reveal">
            <table>
                <thead>
                    <tr><th>Турнир</th><th>Дата</th><th>Место за столом</th><th>Очки</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="4" style="color:var(--text-muted)">Вы ещё не играли в турнирах</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?= htmlspecialchars($h['title']) ?></td>
                                <td><?= date('d.m.Y', strtotime($h['event_date'])) ?></td>
                                <td>#<?= (int)$h['seat_number'] ?></td>
                                <td class="status"><?= (int)$h['current_points'] ?> очк.</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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