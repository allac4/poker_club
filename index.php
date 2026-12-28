<?php
require 'db.php';
require 'auth.php';
$topPlayers = $pdo->query("
    SELECT p.id, p.name, p.total_points, p.tournaments_played
    FROM players p
    ORDER BY p.total_points DESC, p.tournaments_played DESC, p.name ASC
    LIMIT 10
")->fetchAll();

$totalTournaments = $pdo->query("SELECT COUNT(*) FROM tournaments WHERE status = 'finished'")->fetchColumn();
$totalPlayers = $pdo->query("SELECT COUNT(*) FROM players")->fetchColumn();
$totalPoints = $pdo->query("SELECT COALESCE(SUM(total_points), 0) FROM players")->fetchColumn();

$upcoming = $pdo->query("
    SELECT t.*,
           (SELECT COUNT(*) FROM tournament_registrations r WHERE r.tournament_id = t.id) AS reg_count
    FROM tournaments t
    WHERE t.event_date > NOW() AND t.status = 'upcoming'
    ORDER BY t.event_date ASC
    LIMIT 10
")->fetchAll();

$myRegs = [];
if (isLoggedIn()) {
    $st = $pdo->prepare("
        SELECT r.tournament_id
        FROM tournament_registrations r
        JOIN players p ON r.player_id = p.id
        WHERE p.user_id = ?
    ");
    $st->execute([$_SESSION['user_id']]);
    $myRegs = array_column($st->fetchAll(), 'tournament_id');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Чек Проигрыш — Покерный клуб</title>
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
                <a href="index.php" class="active">Главная</a>
                <a href="rules.php">Регламент</a>
                <a href="venue.php">Место</a>
                <?php if (isAdmin()): ?><a href="admin.php">Админка</a><?php endif; ?>
                <?php if (isLoggedIn()): ?>
                    <span class="user-info">Привет, <a href="profile.php"><?= htmlspecialchars($_SESSION['username']) ?></a></span>
                    <a href="logout.php" style="color:var(--accent)">Выход</a>
                <?php else: ?>
                    <a href="login.php">Вход</a>
                    <a href="register.php" class="btn-nav">Регистрация</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="grid">
        <div class="hero grid col-full">
            <div class="hero-text">
                <h1>Чек<br><span class="accent">Проигрыш</span></h1>
                <p>Профессиональный покерный клуб в Стерлитамаке. Играй с умом — забирай банк.</p>
                <div class="hero-meta">
                    <div><span>Город</span><strong>Стерлитамак</strong></div>
                    <div><span>Клуб</span><strong>Malina</strong></div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="img-frame reveal">
                    <span class="img-label">01 / Клуб</span>
                    <img src="img/banner1.jpg" alt="Покерный клуб">
                </div>
            </div>
        </div>

        <div class="section-header col-full reveal">
            <span class="index">01 — Статистика</span>
            <h2>Клуб в цифрах</h2>
        </div>
        <div class="stats col-full reveal-stagger">
            <div class="stat-item">
                <div class="stat-number" data-target="<?= $totalTournaments ?>">0</div>
                <div class="stat-label">Турниров сыграно</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" data-target="<?= $totalPlayers ?>">0</div>
                <div class="stat-label">Активных игроков</div>
            </div>
            <div class="stat-item">
                <div class="stat-number" data-target="<?= $totalPoints ?>">0</div>
                <div class="stat-label">Очков набрано</div>
            </div>
        </div>

        <div class="section-header col-full reveal" style="margin-top:100px">
            <span class="index">02 — Расписание</span>
            <h2>Ближайшие турниры</h2>
        </div>

        <div class="tournaments-grid col-full reveal">
            <?php if (empty($upcoming)): ?>
                <p style="color:var(--text-muted)">Нет запланированных турниров</p>
            <?php else: ?>
                <?php foreach ($upcoming as $t):
                    $isRegistered = in_array($t['id'], $myRegs);
                ?>
                    <div class="tournament-card">
                        <div class="tournament-card-head">
                            <span class="tournament-date"><?= date('d.m.Y · H:i', strtotime($t['event_date'])) ?></span>
                            <span class="tournament-count"><?= (int)($t['reg_count'] ?? 0) ?> записей</span>
                        </div>
                        <h3><?= htmlspecialchars($t['title']) ?></h3>
                        <?php if (!empty($t['description'])): ?>
                            <p class="tournament-desc"><?= htmlspecialchars($t['description']) ?></p>
                        <?php endif; ?>
                        <div class="tournament-card-foot">
                            <?php if (isLoggedIn()): ?>
                                <?php if ($isRegistered): ?>
                                    <button class="btn btn-outline" onclick="unregisterTournament(<?= $t['id'] ?>)">Отменить запись</button>
                                <?php else: ?>
                                    <button class="btn" onclick="registerTournament(<?= $t['id'] ?>)">Записаться</button>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-outline">Войти и записаться</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
<div class="section-header col-full reveal" style="margin-top:100px">
    <span class="index">03 — Рейтинг</span>
    <h2>Топ игроков</h2>
</div>

<div class="top-players col-full reveal">
    <?php if (empty($topPlayers)): ?>
        <p style="color:var(--text-muted)">Пока нет игроков с очками.</p>
    <?php else: ?>
        <div class="top-players-list">
            <?php foreach ($topPlayers as $i => $p): ?>
                <div class="top-player-row <?= $i === 0 ? 'top-player-first' : '' ?>">
                    <span class="top-place"><?= $i + 1 ?></span>
                    <span class="top-name"><?= htmlspecialchars($p['name']) ?></span>
                    <span class="top-tournaments"><?= (int)$p['tournaments_played'] ?> турн.</span>
                    <span class="top-points"><?= (int)$p['total_points'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
    <footer>
        <div class="footer-inner">
            <span>© <?= date('Y') ?> Чек Проигрыш</span>
            <span>Ресторан <span class="accent">Малина</span> · Стерлитамак</span>
        </div>
    </footer>
</div>
<script src="js/tournaments.js"></script>
<script src="js/animations.js"></script>
</body>
</html>
