<?php
require 'db.php';
require 'auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Доступ запрещён']);
    exit;
}

$action = $_POST['action'] ?? '';

function ok($data = []) { echo json_encode(['ok'=>true] + $data, JSON_UNESCAPED_UNICODE); exit; }
function err($m) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>$m], JSON_UNESCAPED_UNICODE); exit; }

function getTournament(PDO $pdo, int $id): array {
    $st = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) err('Турнир не найден');
    return $t;
}

function computeRemaining(array $t): int {
    if (!empty($t['level_paused_at'])) {
        return max(0, (int)$t['level_remaining_sec']);
    }
    if (empty($t['level_started_at'])) {
        return max(0, (int)$t['level_remaining_sec'] ?: (int)$t['level_duration_sec'] ?: 600);
    }
    $started = strtotime($t['level_started_at']);
    $now = time();
    // защита от расхождения часов: если старт в будущем — считаем, что только что стартовали
    if ($started > $now) {
        $started = $now;
    }
    $elapsed = $now - $started;
    $rem = (int)$t['level_remaining_sec'] - $elapsed;
    return max(0, $rem);
}


function getLevels(PDO $pdo, int $tournamentId): array {
    $st = $pdo->prepare("SELECT * FROM tournament_levels WHERE tournament_id = ? ORDER BY level_number");
    $st->execute([$tournamentId]);
    return $st->fetchAll();
}

function getLevelByNum(PDO $pdo, int $tournamentId, int $num): ?array {
    $st = $pdo->prepare("SELECT * FROM tournament_levels WHERE tournament_id = ? AND level_number = ?");
    $st->execute([$tournamentId, $num]);
    return $st->fetch() ?: null;
}

function startLevel(PDO $pdo, int $tid, int $levelNum): void {
    $lvl = getLevelByNum($pdo, $tid, $levelNum);
    $dur = $lvl ? (int)$lvl['duration_sec'] : 600;
    if ($dur <= 0) $dur = 600;
    // записываем время старта через PHP, чтобы часовой пояс совпадал с time()
    $now = date('Y-m-d H:i:s');
    $pdo->prepare("UPDATE tournaments SET current_level = ?, level_started_at = ?, level_paused_at = NULL, level_remaining_sec = ?, level_duration_sec = ? WHERE id = ?")
        ->execute([$levelNum, $now, $dur, $dur, $tid]);
}
function recalcPlaces(PDO $pdo, int $tid): void {
    $tot = (int)$pdo->query("SELECT COUNT(*) FROM tournament_registrations WHERE tournament_id = $tid")->fetchColumn();
    $rows = $pdo->query("SELECT id FROM tournament_results WHERE tournament_id = $tid ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    $eliminated = count($rows);
    foreach ($rows as $i => $id) {
        $place = max(1, $tot - $i);
        $pdo->prepare("UPDATE tournament_results SET place = ? WHERE id = ?")->execute([$place, $id]);
    }
}

switch ($action) {

    case 'create_table': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        if (!$tid) $tid = (int)$pdo->query("SELECT id FROM tournaments ORDER BY id LIMIT 1")->fetchColumn();
        $max = (int)$pdo->query("SELECT COALESCE(MAX(table_number),0) FROM poker_tables WHERE tournament_id = $tid")->fetchColumn();
        $st = $pdo->prepare("INSERT INTO poker_tables (tournament_id, table_number) VALUES (?, ?)");
        $st->execute([$tid, $max + 1]);
        ok(['id' => $pdo->lastInsertId()]);
    }

    case 'delete_table': {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM poker_tables WHERE id = ?")->execute([$id]);
        ok();
    }

    case 'add_player': {
        $tableId = (int)($_POST['table_id'] ?? 0);
        $playerId = (int)($_POST['player_id'] ?? 0);
        $seat = (int)($_POST['seat'] ?? 0);
        if ($seat < 1 || $seat > 11) err('Место 1–11');
        try {
            $st = $pdo->prepare("INSERT INTO table_seats (table_id, player_id, seat_number) VALUES (?, ?, ?)");
            $st->execute([$tableId, $playerId, $seat]);
            $pdo->prepare("UPDATE players SET tournaments_played = tournaments_played + 1 WHERE id = ?")->execute([$playerId]);
            ok();
        } catch (PDOException $e) {
            err('Место занято или игрок уже за столом');
        }
    }

    case 'remove_player': {
        $seatId = (int)($_POST['seat_id'] ?? 0);
        $pdo->prepare("DELETE FROM table_seats WHERE id = ?")->execute([$seatId]);
        ok();
    }

    case 'list_tables': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $st = $pdo->prepare("
            SELECT pt.id, pt.table_number,
                   (SELECT COUNT(*) FROM table_seats ts WHERE ts.table_id = pt.id) AS players_count
            FROM poker_tables pt
            WHERE pt.tournament_id = ?
            ORDER BY pt.table_number
        ");
        $st->execute([$tid]);
        ok(['tables' => $st->fetchAll()]);
    }

    case 'list_players': {
        $rows = $pdo->query("
            SELECT p.id, p.name, u.email FROM players p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.name
        ")->fetchAll();
        ok(['players' => $rows]);
    }

    case 'list_seats': {
        $tableId = (int)($_POST['table_id'] ?? 0);
        $st = $pdo->prepare("
            SELECT ts.id, ts.seat_number, ts.player_id, p.name AS player_name
            FROM table_seats ts
            JOIN players p ON ts.player_id = p.id
            WHERE ts.table_id = ?
            ORDER BY ts.seat_number
        ");
        $st->execute([$tableId]);
        ok(['seats' => $st->fetchAll()]);
    }

    case 'create_tournament': {
        $title = trim($_POST['title'] ?? '');
        $date  = trim($_POST['event_date'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        if ($title === '' || $date === '') err('Заполните название и дату');
        $ts = strtotime($date);
        if (!$ts) err('Некорректная дата');
        $st = $pdo->prepare("INSERT INTO tournaments (title, event_date, status, description) VALUES (?, ?, 'upcoming', ?)");
        $st->execute([$title, date('Y-m-d H:i:s', $ts), $desc]);
        $id = $pdo->lastInsertId();

        $ins = $pdo->prepare("INSERT INTO tournament_levels (tournament_id, level_number, small_blind, big_blind, duration_sec) VALUES (?, ?, ?, ?, ?)");
        $default = [
            [100,200],[200,400],[300,600],[400,800],[500,1000],
            [1000,2000],[2000,4000],[3000,6000],[4000,8000],[5000,10000],
            [10000,15000],[15000,20000],[20000,30000],[30000,40000],[40000,50000],
        ];
        foreach ($default as $i => $row) {
            $ins->execute([$id, $i+1, $row[0], $row[1], 600]);
        }
        ok(['id' => $id]);
    }

    case 'update_tournament': {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $date  = trim($_POST['event_date'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'upcoming';
        if (!in_array($status, ['upcoming','active','finished'], true)) $status = 'upcoming';
        $ts = strtotime($date);
        if ($title === '' || !$ts) err('Некорректные данные');
        $st = $pdo->prepare("UPDATE tournaments SET title=?, event_date=?, status=?, description=? WHERE id=?");
        $st->execute([$title, date('Y-m-d H:i:s', $ts), $status, $desc, $id]);
        ok();
    }

    case 'delete_tournament': {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM tournaments WHERE id = ?")->execute([$id]);
        ok();
    }

    case 'tournament_participants': {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("
            SELECT p.id, p.name, u.email, r.created_at
            FROM tournament_registrations r
            JOIN players p ON r.player_id = p.id
            JOIN users u ON p.user_id = u.id
            WHERE r.tournament_id = ?
            ORDER BY r.created_at
        ");
        $st->execute([$id]);
        ok(['participants' => $st->fetchAll()]);
    }

    case 'levels_list': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        ok(['levels' => getLevels($pdo, $tid)]);
    }

    case 'level_add': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $sb = max(1, (int)($_POST['small_blind'] ?? 100));
        $bb = max(1, (int)($_POST['big_blind'] ?? 200));
        $minutes = max(1, (int)($_POST['minutes'] ?? 10));
        $dur = $minutes * 60;

        $max = (int)$pdo->query("SELECT COALESCE(MAX(level_number),0) FROM tournament_levels WHERE tournament_id = $tid")->fetchColumn();
        $num = $max + 1;

        $st = $pdo->prepare("INSERT INTO tournament_levels (tournament_id, level_number, small_blind, big_blind, duration_sec) VALUES (?, ?, ?, ?, ?)");
        $st->execute([$tid, $num, $sb, $bb, $dur]);
        ok(['level_number' => $num]);
    }

    case 'level_update': {
        $id = (int)($_POST['id'] ?? 0);
        $sb = max(1, (int)($_POST['small_blind'] ?? 100));
        $bb = max(1, (int)($_POST['big_blind'] ?? 200));
        $minutes = max(1, (int)($_POST['minutes'] ?? 10));
        $dur = $minutes * 60;
        $st = $pdo->prepare("UPDATE tournament_levels SET small_blind=?, big_blind=?, duration_sec=? WHERE id=?");
        $st->execute([$sb, $bb, $dur, $id]);
        ok();
    }

    case 'level_delete': {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM tournament_levels WHERE id = ?")->execute([$id]);
        ok();
    }

    case 'timer_state': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        if (!$tid) $tid = (int)$pdo->query("SELECT id FROM tournaments ORDER BY id LIMIT 1")->fetchColumn();
        $t = getTournament($pdo, $tid);
        $cur = getLevelByNum($pdo, $tid, (int)$t['current_level']);
        $next = getLevelByNum($pdo, $tid, (int)$t['current_level'] + 1);
        $rem = computeRemaining($t);
        ok([
            'current_level' => (int)$t['current_level'],
            'remaining' => $rem,
            'duration' => (int)$t['level_duration_sec'],
            'is_running' => (bool)$t['level_started_at'],
            'is_paused' => (bool)$t['level_paused_at'],
            'level' => $cur,
            'next_level' => $next,
        ]);
    }

case 'timer_start': {
    $tid = (int)($_POST['tournament_id'] ?? 0);
    $t = getTournament($pdo, $tid);
    if (!empty($t['level_paused_at'])) {
        // возобновляем с сохранённого remaining
        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE tournaments SET level_started_at = ?, level_paused_at = NULL WHERE id = ?")
            ->execute([$now, $tid]);
    } elseif (empty($t['level_started_at'])) {
        startLevel($pdo, $tid, (int)$t['current_level']);
    }
    ok();
}

case 'timer_pause': {
    $tid = (int)($_POST['tournament_id'] ?? 0);
    $t = getTournament($pdo, $tid);
    $rem = computeRemaining($t);
    $now = date('Y-m-d H:i:s');
    $pdo->prepare("UPDATE tournaments SET level_remaining_sec = ?, level_paused_at = ?, level_started_at = NULL WHERE id = ?")
        ->execute([$rem, $now, $tid]);
    ok();
}

case 'timer_reset': {
    $tid = (int)($_POST['tournament_id'] ?? 0);
    $pdo->prepare("UPDATE tournaments SET current_level = 1, level_started_at = NULL, level_paused_at = NULL, level_remaining_sec = 600, level_duration_sec = 600 WHERE id = ?")
        ->execute([$tid]);
    ok();
}
    case 'timer_set_duration': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $minutes = max(1, (int)($_POST['minutes'] ?? 10));
        $dur = $minutes * 60;
        $pdo->prepare("UPDATE tournaments SET level_duration_sec = ?, level_remaining_sec = ?, level_started_at = NULL, level_paused_at = NULL WHERE id = ?")
            ->execute([$dur, $dur, $tid]);
        ok();
    }

    case 'level_next': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $t = getTournament($pdo, $tid);
        $next = (int)$t['current_level'] + 1;
        $lvl = getLevelByNum($pdo, $tid, $next);
        if (!$lvl) err('Уровни закончились');
        startLevel($pdo, $tid, $next);
        ok();
    }

    case 'level_prev': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $t = getTournament($pdo, $tid);
        $prev = max(1, (int)$t['current_level'] - 1);
        $lvl = getLevelByNum($pdo, $tid, $prev);
        if (!$lvl) err('Уровень не найден');
        $pdo->prepare("UPDATE tournaments SET current_level = ?, level_started_at = NULL, level_paused_at = NULL, level_remaining_sec = level_duration_sec WHERE id = ?")
            ->execute([$prev, $tid]);
        ok();
    }

    /* ===== ИГРОКИ ТУРНИРА И ВЫБЫВАНИЕ ===== */
    case 'tournament_players': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $st = $pdo->prepare("
            SELECT p.id, p.name, u.email,
                   tr.place,
                   tr.eliminated_at
            FROM tournament_registrations r
            JOIN players p ON r.player_id = p.id
            JOIN users u ON p.user_id = u.id
            LEFT JOIN tournament_results tr
                   ON tr.tournament_id = r.tournament_id AND tr.player_id = p.id
            WHERE r.tournament_id = ?
            ORDER BY (tr.place IS NULL) DESC, tr.place DESC, p.name
        ");
        $st->execute([$tid]);
        $players = $st->fetchAll();
        $total = count($players);
        ok(['players' => $players, 'total' => $total]);
    }

    case 'player_eliminate': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $pid = (int)($_POST['player_id'] ?? 0);
        if (!$tid || !$pid) err('Неверные данные');

        $chk = $pdo->prepare("SELECT id FROM tournament_results WHERE tournament_id = ? AND player_id = ?");
        $chk->execute([$tid, $pid]);
        if ($chk->fetchColumn()) err('Игрок уже выбыл');

        $tot = (int)$pdo->query("SELECT COUNT(*) FROM tournament_registrations WHERE tournament_id = $tid")->fetchColumn();
        $elim = (int)$pdo->query("SELECT COUNT(*) FROM tournament_results WHERE tournament_id = $tid")->fetchColumn();
        $place = max(1, $tot - $elim);

        $ins = $pdo->prepare("INSERT INTO tournament_results (tournament_id, player_id, place) VALUES (?, ?, ?)");
        $ins->execute([$tid, $pid, $place]);
        ok(['place' => $place]);
    }

    case 'player_restore': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        $pid = (int)($_POST['player_id'] ?? 0);
        $pdo->prepare("DELETE FROM tournament_results WHERE tournament_id = ? AND player_id = ?")->execute([$tid, $pid]);
        recalcPlaces($pdo, $tid);
        ok();
    }

    case 'award_rating': {
        $mode = ($_POST['mode'] ?? 'one') === 'two' ? 'two' : 'one';
        $tournamentId = (int)($_POST['tournament_id'] ?? 0);

        $sql = $tournamentId
            ? "SELECT ts.id, ts.player_id, ts.seat_number, pt.table_number
               FROM table_seats ts
               JOIN poker_tables pt ON ts.table_id = pt.id
               WHERE pt.tournament_id = ?
               ORDER BY pt.table_number, ts.seat_number"
            : "SELECT ts.id, ts.player_id, ts.seat_number, pt.table_number
               FROM table_seats ts
               JOIN poker_tables pt ON ts.table_id = pt.id
               ORDER BY pt.table_number, ts.seat_number";

        $st = $tournamentId ? $pdo->prepare($sql) : $pdo->query($sql);
        if ($tournamentId) $st->execute([$tournamentId]);
        $seats = $st->fetchAll();

        if (!$seats) err('Нет игроков за столами');

        $limit = $mode === 'one' ? 11 : 20;
        $places = array_slice($seats, 0, $limit);

        $pdo->beginTransaction();
        foreach ($places as $i => $s) {
            $place = $i + 1;
            $q = $pdo->prepare("SELECT points FROM rating_points WHERE place=? AND tables_mode=?");
            $q->execute([$place, $mode]);
            $pts = (int)($q->fetchColumn() ?: 0);
            if ($pts > 0) {
                $pdo->prepare("UPDATE players SET total_points = total_points + ? WHERE id = ?")
                    ->execute([$pts, $s['player_id']]);
                $pdo->prepare("UPDATE table_seats SET current_points = ? WHERE id = ?")
                    ->execute([$pts, $s['id']]);
            }
        }
        $pdo->commit();
        ok();
    }

    case 'rating_table': {
        $rows = $pdo->query("
            SELECT p.id, p.name, p.total_points, p.tournaments_played, u.email
            FROM players p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.total_points DESC, p.tournaments_played DESC
        ")->fetchAll();
        ok(['players' => $rows]);
    }
    /* ===== ЗАВЕРШЕНИЕ ТУРНИРА И НАЧИСЛЕНИЕ ОЧКОВ ===== */
    case 'finish_tournament': {
        $tid = (int)($_POST['tournament_id'] ?? 0);
        if (!$tid) err('Не указан турнир');

        $t = getTournament($pdo, $tid);
        if ($t['status'] === 'finished') err('Турнир уже завершён');

        // Сколько игроков записалось
        $total = (int)$pdo->query("SELECT COUNT(*) FROM tournament_registrations WHERE tournament_id = $tid")->fetchColumn();
        if ($total === 0) err('Нет участников');

        // Сколько уже выбыло
        $eliminated = (int)$pdo->query("SELECT COUNT(*) FROM tournament_results WHERE tournament_id = $tid")->fetchColumn();

        // Если остался один или меньше — всем не выбывшим ставим последние места
        $places = $total;
        $eliminated = (int)$pdo->query("SELECT COUNT(*) FROM tournament_results WHERE tournament_id = $tid")->fetchColumn();

        $left = $total - $eliminated; // ещё в игре

        if ($left > 0) {
            // Кто ещё не выбыл
            $st = $pdo->prepare("
                SELECT p.id
                FROM tournament_registrations r
                JOIN players p ON r.player_id = p.id
                LEFT JOIN tournament_results tr
                       ON tr.tournament_id = r.tournament_id AND tr.player_id = p.id
                WHERE r.tournament_id = ? AND tr.id IS NULL
                ORDER BY p.name
            ");
            $st->execute([$tid]);
            $inGame = $st->fetchAll(PDO::FETCH_COLUMN);

            // Они получают места с конца (если остался один — 1-е)
            foreach ($inGame as $i => $pid) {
                $place = max(1, $left - $i);
                $ins = $pdo->prepare("INSERT INTO tournament_results (tournament_id, player_id, place) VALUES (?, ?, ?)");
                $ins->execute([$tid, $pid, $place]);
            }
        }

        // Определяем режим: один стол или два
        $tablesCount = (int)$pdo->query("SELECT COUNT(*) FROM poker_tables WHERE tournament_id = $tid")->fetchColumn();
        $mode = ($tablesCount >= 2) ? 'two' : 'one';

        // Пересчитываем места: все выбывшие + доигравшие
        // Чем позже выбыл — тем выше место. Поэтому сортируем по id ASC (кто выбыл раньше — тот ниже).
        // Но места уже расставлены при eliminate: последний выбывший получает 1-е место.
        // Убедимся, что места уникальны и от 1 до N.
        $rows = $pdo->query("SELECT id FROM tournament_results WHERE tournament_id = $tid ORDER BY place ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Если есть дубли или пропуски — пересоберём места:
        // Первый выбывший → N, последний → 1.
        // Поскольку eliminate ставил place = total - eliminated на момент выбывания,
        // то к концу турнира у последнего выбывшего place = 1, у первого = total.
        // Значит всё уже корректно. Но подстрахуемся: если кто-то не выбыл, мы выше добавили с конца.

        $resStmt = $pdo->prepare("
            SELECT tr.player_id, tr.place
            FROM tournament_results tr
            WHERE tr.tournament_id = ?
            ORDER BY tr.place ASC
        ");
        $resStmt->execute([$tid]);
        $results = $resStmt->fetchAll();

        if (!$results) err('Нет результатов');

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare("UPDATE players SET total_points = total_points + ?, tournaments_played = tournaments_played + 1 WHERE id = ?");
            foreach ($results as $r) {
                $place = (int)$r['place'];
                $q = $pdo->prepare("SELECT points FROM rating_points WHERE place = ? AND tables_mode = ?");
                $q->execute([$place, $mode]);
                $pts = (int)($q->fetchColumn() ?: 0);
                if ($pts > 0) {
                    $upd->execute([$pts, $r['player_id']]);
                }
            }

            // Помечаем турнир завершённым
            $pdo->prepare("UPDATE tournaments SET status = 'finished' WHERE id = ?")->execute([$tid]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            err('Ошибка начисления: ' . $e->getMessage());
        }

        ok();
    }
    default:
        err('Неизвестное действие');
}
