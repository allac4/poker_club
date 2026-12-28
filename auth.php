<?php
require 'db.php';

class PdoSessionHandler {
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function open($savePath, $sessionName) { return true; }
    public function close() { return true; }
    public function read($id) {
        $st = $this->pdo->prepare("SELECT data FROM app_sessions WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? $row['data'] : '';
    }
    public function write($id, $data) {
        $st = $this->pdo->prepare("INSERT INTO app_sessions (id, data, updated_at) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)");
        $st->execute([$id, $data, time()]);
        return true;
    }
    public function destroy($id) {
        $st = $this->pdo->prepare("DELETE FROM app_sessions WHERE id = ?");
        $st->execute([$id]);
        return true;
    }
    public function gc($maxlifetime) {
        $st = $this->pdo->prepare("DELETE FROM app_sessions WHERE updated_at < ?");
        $st->execute([time() - $maxlifetime]);
        return true;
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $handler = new PdoSessionHandler($pdo);
    session_set_save_handler($handler, true);
    session_set_cookie_params(['path' => '/', 'samesite' => 'Lax']);
    session_start();
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin() { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }
function requireLogin() { if (!isLoggedIn()) { header('Location: /login.php'); exit; } }
function requireAdmin() { if (!isAdmin()) { header('Location: /index.php'); exit; } }
