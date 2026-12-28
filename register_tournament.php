<?php
require 'db.php';
require 'auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Войдите, чтобы записаться']);
    exit;
}

$action = $_POST['action'] ?? '';

$st = $pdo->prepare("SELECT id FROM players WHERE user_id = ?");
$st->execute([$_SESSION['user_id']]);
$playerId = $st->fetchColumn();

if (!$playerId) {
    echo json_encode(['ok'=>false,'error'=>'Профиль игрока не найден']);
    exit;
}

if ($action === 'register') {
    $tid = (int)($_POST['tournament_id'] ?? 0);
    $check = $pdo->prepare("SELECT status, event_date FROM tournaments WHERE id = ?");
    $check->execute([$tid]);
    $t = $check->fetch();
    if (!$t) { echo json_encode(['ok'=>false,'error'=>'Турнир не найден']); exit; }
    if ($t['status'] !== 'upcoming') { echo json_encode(['ok'=>false,'error'=>'Запись закрыта']); exit; }
    if (strtotime($t['event_date']) < time()) { echo json_encode(['ok'=>false,'error'=>'Турнир уже прошёл']); exit; }

    try {
        $ins = $pdo->prepare("INSERT INTO tournament_registrations (tournament_id, player_id) VALUES (?, ?)");
        $ins->execute([$tid, $playerId]);
        echo json_encode(['ok'=>true]);
    } catch (PDOException $e) {
        echo json_encode(['ok'=>false,'error'=>'Вы уже записаны']);
    }
    exit;
}

if ($action === 'unregister') {
    $tid = (int)($_POST['tournament_id'] ?? 0);
    $del = $pdo->prepare("DELETE FROM tournament_registrations WHERE tournament_id = ? AND player_id = ?");
    $del->execute([$tid, $playerId]);
    echo json_encode(['ok'=>true]);
    exit;
}

echo json_encode(['ok'=>false,'error'=>'Неизвестное действие']);