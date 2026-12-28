<?php
require 'db.php';
require 'auth.php';
requireAdmin();

$tournaments = $pdo->query("
    SELECT t.*,
           (SELECT COUNT(*) FROM tournament_registrations r WHERE r.tournament_id = t.id) AS reg_count,
           (SELECT COUNT(*) FROM poker_tables pt WHERE pt.tournament_id = t.id) AS tables_count,
           (SELECT COUNT(*) FROM tournament_levels l WHERE l.tournament_id = t.id) AS levels_count
    FROM tournaments t
    ORDER BY t.event_date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Чек Проигрыш</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <header>
        <div class="header-inner">
            <a href="index.php" class="logo-wrap">
                <img src="img/logo.jpg" alt="Логотип">
                <div class="brand-text"><strong>Чек</strong><span>Проигрыш</span></div>
            </a>
            <nav>
                <a href="index.php">Главная</a>
                <a href="rules.php">Регламент</a>
                <a href="venue.php">Место</a>
                <a href="admin.php" class="active">Админка</a>
                <a href="logout.php" style="color:var(--accent)">Выход</a>
            </nav>
        </div>
    </header>

    <div class="admin-header">
        <span class="index">— Панель управления</span>
        <h1>Админка</h1>
        <div class="admin-tabs">
            <button class="admin-tab active" data-tab="tournaments">Турниры</button>
            <button class="admin-tab" data-tab="rating">Рейтинг</button>
        </div>
    </div>

    <section class="admin-section active" id="tab-tournaments">
        <div class="section-header">
            <span class="index">01 — Турниры</span>
            <h2>Планирование</h2>
        </div>

        <div class="panel tournament-create-panel">
            <h3>Создать турнир</h3>
            <form class="tournament-form" onsubmit="createTournament(event)">
                <input type="text" name="title" placeholder="Название турнира" required>
                <input type="datetime-local" name="event_date" required>
                <input type="text" name="description" placeholder="Описание (необязательно)">
                <button type="submit" class="btn">Создать</button>
            </form>
        </div>

        <div class="tournaments-list">
            <?php foreach ($tournaments as $t): ?>
                <div class="tournament-row" data-id="<?= $t['id'] ?>">
                    <div class="tournament-row-head">
                        <div>
                            <h3><?= htmlspecialchars($t['title']) ?></h3>
                            <span class="tournament-meta-date"><?= date('d.m.Y · H:i', strtotime($t['event_date'])) ?></span>
                        </div>
                        <div class="tournament-stats">
                            <span><strong><?= (int)$t['reg_count'] ?></strong> записей</span>
                            <span><strong><?= (int)$t['tables_count'] ?></strong> столов</span>
                            <span><strong><?= (int)$t['levels_count'] ?></strong> уровней</span>
                            <span class="status-pill status-<?= $t['status'] ?>"><?= $t['status'] === 'upcoming' ? 'Ожидается' : ($t['status'] === 'active' ? 'Идёт' : 'Завершён') ?></span>
                        </div>
                    </div>

                    <form class="tournament-edit" onsubmit="updateTournament(event, <?= $t['id'] ?>)">
                        <input type="text" name="title" value="<?= htmlspecialchars($t['title']) ?>" required>
                        <input type="datetime-local" name="event_date" value="<?= date('Y-m-d\TH:i', strtotime($t['event_date'])) ?>" required>
                        <input type="text" name="description" value="<?= htmlspecialchars($t['description'] ?? '') ?>" placeholder="Описание">
                        <select name="status">
                            <option value="upcoming" <?= $t['status']==='upcoming'?'selected':'' ?>>Ожидается</option>
                            <option value="active" <?= $t['status']==='active'?'selected':'' ?>>Идёт</option>
                            <option value="finished" <?= $t['status']==='finished'?'selected':'' ?>>Завершён</option>
                        </select>
                        <button type="submit" class="btn btn-outline">Сохранить</button>
                    </form>

                    <div class="tournament-row-foot">
                        <button class="btn" onclick="openTableScreen(<?= $t['id'] ?>)">Открыть стол / таймер</button>
                        <button class="btn btn-outline" onclick="openLevels(<?= $t['id'] ?>)">Уровни и блайнды</button>
                        <button class="btn btn-outline" onclick="showParticipants(<?= $t['id'] ?>)">Участники</button>
                        <button class="btn btn-danger" onclick="deleteTournament(<?= $t['id'] ?>)">Удалить</button>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($tournaments)): ?>
                <p class="muted">Турниров пока нет.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="admin-section" id="tab-rating">
        <div class="section-header">
            <span class="index">02 — Рейтинг</span>
            <h2>Начисление и таблица</h2>
        </div>

        <div class="panel award-panel">
            <h3>Начислить очки по регламенту</h3>
            <p class="muted">Один стол — топ-11 (150…5), два стола — топ-20 (280…15).</p>
            <div class="btn-group">
                <button class="btn" onclick="awardRating('one')">Один стол</button>
                <button class="btn btn-outline" onclick="awardRating('two')">Два стола</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="rating-table">
                <thead>
                    <tr><th>#</th><th>Игрок</th><th>Турниров</th><th>Очки</th></tr>
                </thead>
                <tbody id="rating-tbody">
                    <tr><td colspan="4" class="muted">Загрузка…</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <div id="participants-modal" class="modal">
        <div class="modal-content">
            <div class="modal-head">
                <h3 id="modal-title">Участники</h3>
                <button class="modal-close" onclick="closeModal('participants-modal')">×</button>
            </div>
            <div id="modal-body" class="modal-body"></div>
        </div>
    </div>

    <div id="levels-modal" class="modal">
        <div class="modal-content modal-wide">
            <div class="modal-head">
                <h3>Уровни и блайнды</h3>
                <button class="modal-close" onclick="closeModal('levels-modal')">×</button>
            </div>
            <div id="levels-body" class="modal-body"></div>
        </div>
    </div>

    <div id="table-screen" class="table-screen">
        <div class="table-screen-inner">
            <div class="table-screen-head">
                <div>
                    <span class="index">— Экран турнира</span>
                    <h2 id="ts-title">Турнир</h2>
                </div>
                <button class="btn btn-outline" onclick="closeTableScreen()">Закрыть</button>
            </div>

            <div class="ts-layout">
                <div class="ts-main">
                    <div class="ts-level" id="ts-level">Уровень 1</div>
                    <div class="ts-timer" id="ts-timer">10:00</div>
                    <div class="ts-blinds" id="ts-blinds">100 / 200</div>
                    <div class="ts-next" id="ts-next">Следующий: 200 / 400</div>

                    <div class="ts-controls">
                        <button class="btn" onclick="timerAction('timer_start')">Старт</button>
                        <button class="btn btn-outline" onclick="timerAction('timer_pause')">Пауза</button>
                        <button class="btn btn-outline" onclick="timerAction('timer_reset')">Сброс</button>
                        <button class="btn btn-outline" onclick="timerAction('level_prev')">← Уровень</button>
                        <button class="btn btn-outline" onclick="timerAction('level_next')">Уровень →</button>
                        <div class="ts-duration">
                            <input type="number" id="ts-duration" value="10" min="1" step="1">
                            <span>мин</span>
                            <button class="btn btn-outline btn-sm" onclick="setTsDuration()">Задать</button>
                        </div>
                    </div>
                </div>

                <aside class="ts-players">
                    <div class="ts-players-head">
                        <h3>Игроки</h3>
                        <span class="ts-players-count" id="ts-players-count">0</span>
                    </div>
                    <div id="ts-players-list" class="ts-players-list">
                        <p class="muted">Загрузка…</p>
                    </div>
                </aside>
            </div>

            <div class="ts-results">
                <h3>Выбывшие — места</h3>
                <div id="ts-results-list" class="ts-results-list">
                    <p class="muted">Пока никто не выбыл.</p>
                </div>
            </div>

            <div class="ts-tables">
                <div class="ts-tables-head">
                    <h3>Столы</h3>
                    <button class="btn btn-sm" onclick="createTable()">+ Стол</button>
                </div>
                <div id="ts-tables-container" class="tables-container"></div>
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
<script src="js/admin.js"></script>
<script src="js/animations.js"></script>
</body>
</html>