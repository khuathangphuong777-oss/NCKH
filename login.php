<?php
require 'includes/bootstrap.php';
require 'includes/layout.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = mb_strtolower(post_str('email', 150));
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $u = q('SELECT id,password_hash,is_locked FROM users WHERE email=?', [$email])->fetch();
    if ($u && !$u['is_locked'] && password_verify($pass, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        header('Location: index.php'); exit;
    }
    $error = 'Sai email hoặc mật khẩu, hoặc tài khoản đã bị khóa.';
}
page_head('Đăng nhập'); ?>
<main class="page narrow">
  <h1>Đăng nhập</h1>
  <?php if ($error): ?><p class="msg error"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="card">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" required></label>
    <label>Mật khẩu <input type="password" name="password" required></label>
    <button>Đăng nhập</button>
  </form>
  <p>Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
</main>
<?php page_foot();
