<?php
require 'db.php';
require 'auth.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регламент — Чек Проигрыш</title>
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
                <a href="/rules.php" class="active">Регламент</a>
                <a href="/venue.php">Место</a>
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

    <div class="rules-page">
        <div class="rules-header reveal">
            <span class="rules-index">— Документы</span>
            <h1>Регламент<br>покер клуба<br><span class="accent">«Чек это проигрыш»</span></h1>
            <p class="rules-sub">«Техасский холдем»</p>
        </div>

        <section class="rule-block reveal">
            <span class="rule-num">01</span>
            <div class="rule-content">
                <h2>Общие положения</h2>
                <p>Покер — пространство для интеллектуального досуга, живого общения и комфортной игры в покер. Основной принцип — взаимное уважение при условии, что личная свобода одного не ущемляет комфорт другого.</p>
            </div>
        </section>

        <section class="rule-block reveal">
            <span class="rule-num">02</span>
            <div class="rule-content">
                <h2>Этикет и поведение</h2>

                <div class="rule-group">
                    <h3>Общение за столом</h3>
                    <ul>
                        <li>Старайтесь не подсказывать решения другим игрокам.</li>
                        <li>Старайтесь не смотреть карты других игроков, если вы вышли из раздачи.</li>
                        <li>Оскорбления и токсичные комментарии не приветствуются.</li>
                    </ul>
                </div>
                <div class="rule-group">
                    <h3>Поведение в игре</h3>
                    <ul>
                        <li>Действуйте в свою очередь.</li>
                        <li>Не затягивайте решения без причины.</li>
                        <li>Держите фишки и карты в зоне видимости.</li>
                    </ul>
                </div>
                <div class="rule-group">
                    <h3>Ставки</h3>
                    <ul>
                        <li>Объявляйте ставки чётко. Если вы повышаете ставку — её нужно озвучить. Если вы делаете ставку молча — это приравнивается к Call'у (уравнивание ставки предыдущего игрока).</li>
                    </ul>
                </div>
                <div class="rule-group">
                    <h3>Карты</h3>
                    <ul>
                        <li>Не показывайте карты до завершения раздачи.</li>
                        <li>Сбрасывайте карты так, чтобы дилер видел действие.</li>
                    </ul>
                </div>
                <div class="rule-group">
                    <h3>Технические моменты</h3>
                    <ul>
                        <li>Минимизируйте использование телефона за столом.</li>
                        <li>Предупреждайте перед длительным отсутствием.</li>
                    </ul>
                </div>
                <div class="rule-group">
                    <h3>Запреты</h3>
                    <ul>
                        <li>Игра на реальные деньги — строго запрещена по статьям УК РФ.</li>
                        <li>Оскорбления и агрессия по отношению к другим участникам.</li>
                        <li>Порча имущества — участник несёт материальную ответственность.</li>
                        <li>Нахождение в состоянии сильного алкогольного опьянения.</li>
                    </ul>
                </div>
                <div class="rule-group">
                    <h3>Приветствуется</h3>
                    <ul>
                        <li>Полная отдача игре в меру.</li>
                        <li>Отдых, расслабление, общение и обмен опытом.</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="rule-block reveal">
            <span class="rule-num">03</span>
            <div class="rule-content">
                <h2>Штрафные действия в отношении игрока</h2>
                <div class="penalty-list">
                    <div class="penalty-item">
                        <div class="penalty-fine">500 фишек</div>
                        <p>В общий банк вне ставок — если вы показываете карты соседним игрокам до конца раздачи (даже если игроки вышли из раздачи).</p>
                    </div>
                    <div class="penalty-item">
                        <div class="penalty-fine">Удаление на 5 минут</div>
                        <p>Если у вас натсовая комбинация (Натс — это сильнейшая комбинация карт, которая возможна в конкретный момент раздачи с учётом общих карт на столе и карманных карт игрока), вы не должны «чекать» или отвечать «кол» на ставку соперника. На действие чек вы должны делать ставку, на ставку (от соперника) вы должны делать «рейз» (увеличение ставки соперника) либо идти в «All In» (ставить все свои фишки в банк). В случае невыполнения — игрок удаляется со стола на 5 минут.</p>
                    </div>
                    <div class="penalty-item">
                        <div class="penalty-fine">1000 фишек</div>
                        <p>В общий банк вне ставок — если вы договариваетесь или уточняете действия у соперников (попросить чекнуть, узнать будет ли рейз).</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="rule-block reveal">
            <span class="rule-num">04</span>
            <div class="rule-content">
                <h2>Регламент проведения «Техасский холдем»</h2>
                <div class="rule-cards">
                    <div class="rule-card"><span class="rule-card-num">01</span><p>Всего проводится от двух до трёх турниров за вечер.</p></div>
                    <div class="rule-card"><span class="rule-card-num">02</span><p>Каждому игроку выдаётся стек в размере <strong>25 тысяч фишек</strong>.</p></div>
                    <div class="rule-card"><span class="rule-card-num">03</span><p>Проходит розыгрыш боксов (мест за столом), дилер выкладывает карты от туза до 10, каждый игрок вытягивает карту и занимает место согласно карте (Туз приравнивается к месту №1).</p></div>
                    <div class="rule-card"><span class="rule-card-num">04</span><p>Дилер разыгрывает Button (кнопка), каждому игроку в открытую по очереди выкладывает по одной карте, игрок с самой старшей картой за столом объявляется Button'ом.</p></div>
                </div>
            </div>
        </section>

        <section class="rule-block reveal">
            <span class="rule-num">05</span>
            <div class="rule-content">
                <h2>Блайнды</h2>
                <p>С течением времени начальные ставки будут расти, таблица блайндов:</p>
                <div class="blind-grid">
                    <?php
                    $levels = [
                        1 => [100, 200], 2 => [200, 400], 3 => [300, 600], 4 => [400, 800], 5 => [500, 1000],
                        6 => [1000, 2000], 7 => [2000, 4000], 8 => [3000, 6000], 9 => [4000, 8000], 10 => [5000, 10000],
                        11 => [10000, 15000], 12 => [15000, 20000], 13 => [20000, 30000], 14 => [30000, 40000], 15 => [40000, 50000],
                    ];
                    foreach ($levels as $num => [$sb, $bb]):
                    ?>
                        <div class="blind-cell">
                            <span class="blind-cell-level">Уровень <?= $num ?></span>
                            <span class="blind-cell-values"><?= number_format($sb,0,',',' ') ?> / <?= number_format($bb,0,',',' ') ?></span>
                            <span class="blind-cell-time">10 минут</span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p style="margin-top:24px">По итогу игры начисляется рейтинг в соответствии с вашим выбыванием со стола.</p>
            </div>
        </section>

        <section class="rule-block reveal">
            <span class="rule-num">06</span>
            <div class="rule-content">
                <h2>Система рейтинга</h2>

                <div class="rating-section">
                    <h3>Игра в один стол <small>(места сверху вниз)</small></h3>
                    <div class="rating-grid">
                        <?php
                        $one = [1=>150,2=>110,3=>85,4=>65,5=>50,6=>40,7=>30,8=>20,9=>15,10=>10,11=>5];
                        foreach ($one as $place => $pts): ?>
                            <div class="rating-cell">
                                <span class="rating-place"><?= $place ?></span>
                                <span class="rating-points"><?= $pts ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="rating-section">
                    <h3>Игра в два стола <small>(места сверху вниз – от 14 человек)</small></h3>
                    <div class="rating-grid rating-grid-two">
                        <?php
                        $two = [1=>280,2=>230,3=>190,4=>160,5=>140,6=>120,7=>100,8=>85,9=>70,10=>60,
                                11=>50,12=>45,13=>40,14=>35,15=>30,16=>25,17=>22,18=>20,19=>18,20=>15];
                        foreach ($two as $place => $pts): ?>
                            <div class="rating-cell">
                                <span class="rating-place"><?= $place ?></span>
                                <span class="rating-points"><?= $pts ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <p>После игры ваш рейтинг будет учтён в таблице.</p>
                <p>В течение двух месяцев собирается рейтинг игроков, в конце сезона проводится «Финальный стол» с топ-10 игроками сезона.</p>

                <div style="margin-top:32px">
                    <button class="btn" onclick="window.print()">Распечатать регламент</button>
                </div>
            </div>
        </section>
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
