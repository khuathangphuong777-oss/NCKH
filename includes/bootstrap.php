<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
require __DIR__ . '/../config/config.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES => false]
            );
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('Không kết nối được CSDL. Kiểm tra: MySQL trong XAMPP đã Start chưa, đã import database/duong_tranh_ngap.sql chưa, và thông tin trong config/config.php.');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $user = q('SELECT id,name,email,role FROM users WHERE id=? AND is_locked=0', [$_SESSION['uid']])->fetch() ?: null;
        }
    }
    return $user;
}

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void {
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        fail('Phiên làm việc đã hết hạn, hãy tải lại trang.', 403);
    }
}

function is_api(): bool { return str_contains($_SERVER['SCRIPT_NAME'], '/api/'); }

function json_out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $code = 400): never {
    if (is_api()) json_out(['error' => $msg], $code);
    http_response_code($code);
    exit(e($msg));
}

/** Kiểm tra quyền ở phía máy chủ */
function require_login(): array {
    $u = current_user();
    if (!$u) {
        if (is_api()) fail('Bạn cần đăng nhập.', 401);
        header('Location: login.php'); exit;
    }
    return $u;
}
function require_admin(): array {
    $u = current_user();
    if (!$u || $u['role'] !== 'admin') fail('Chỉ quản trị viên được truy cập.', 403);
    return $u;
}

function post_str(string $key, int $max = 255): string {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
function post_coords(): array {
    $lat = filter_var($_POST['lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $lng = filter_var($_POST['lng'] ?? null, FILTER_VALIDATE_FLOAT);
    $b = HN_BOUNDS;
    if ($lat === false || $lng === false || $lat < $b['south'] || $lat > $b['north'] || $lng < $b['west'] || $lng > $b['east']) {
        fail('Hãy chọn một vị trí trong phạm vi Hà Nội.');
    }
    return [$lat, $lng];
}
function post_int(string $key, int $min, int $max): int {
    $v = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($v === false) fail("Giá trị '$key' không hợp lệ.");
    return $v;
}

require __DIR__ . '/flood.php';
