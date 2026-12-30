<?php
require 'includes/bootstrap.php';
require 'includes/layout.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post_str('name', 100);
    $email = mb_strtolower(post_str('email', 150));
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Nhập họ tên và email hợp lệ.';
    elseif (strlen($pass) < 8) $error = 'Mật khẩu cần ít nhất 8 ký tự.';
    elseif (q('SELECT 1 FROM users WHERE email=?', [$email])->fetch()) $error = 'Email này đã được đăng ký.';
    else {
        q('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        header('Location: index.php'); exit;
    }
}
page_head('Đăng ký'); ?>
<main class="page narrow">
  <h1>Đăng ký</h1>
  <?php if ($error): ?><p class="msg error"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="card">
    <?= csrf_field() ?>
    <label>Họ tên <input name="name" required maxlength="100" value="<?= e(post_str('name')) ?>"></label>
    <label>Email <input type="email" name="email" required maxlength="150" value="<?= e(post_str('email')) ?>"></label>
    <label>Mật khẩu (ít nhất 8 ký tự) <input type="password" name="password" required minlength="8"></label>
    <button>Tạo tài khoản</button>
  </form>
</main>
<?php page_foot();
