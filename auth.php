<?php
require 'db.php';

class PdoSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        $st = $this->pdo->prepare("SELECT data FROM app_sessions WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? $row['data'] : '';
    }

    public function write(string $id, string $data): bool {
        $st = $this->pdo->prepare("
            INSERT INTO app_sessions (id, data, updated_at)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)
        ");
        $st->execute([$id, $data, time()]);
        return true;
    }

    public function destroy(string $id): bool {
        $st = $this->pdo->prepare("DELETE FROM app_sessions WHERE id = ?");
        $st->execute([$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false {
        $st = $this->pdo->prepare("DELETE FROM app_sessions WHERE updated_at < ?");
        $st->execute([time() - $max_lifetime]);
        return $st->rowCount();
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $handler = new PdoSessionHandler($pdo);
    session_set_save_handler($handler, true);
    session_set_cookie_params([
        'path' => '/',
        'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    ]);
    session_start();
}

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin() { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }
function requireLogin() { if (!isLoggedIn()) { header('Location: /login.php'); exit; } }
function requireAdmin() { if (!isAdmin()) { header('Location: /index.php'); exit; } }
