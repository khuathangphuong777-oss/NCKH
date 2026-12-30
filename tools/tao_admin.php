<?php
// Tạo tài khoản quản trị. Chỉ chạy được trong Terminal:
//   C:\xampp\php\php.exe tools\tao_admin.php email@cua-ban.com MatKhau123
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../includes/bootstrap.php';
[, $email, $pass] = array_pad($argv, 3, '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
    exit("Cách dùng: php tools/tao_admin.php email mat_khau (mật khẩu ít nhất 8 ký tự)\n");
}
q("INSERT INTO users (name,email,password_hash,role) VALUES ('Quản trị viên',?,?,'admin')
   ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role='admin', is_locked=0",
  [mb_strtolower($email), password_hash($pass, PASSWORD_DEFAULT)]);
echo "Đã tạo tài khoản quản trị: $email\n";
