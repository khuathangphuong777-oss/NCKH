<?php
/** $base: '' cho trang ở thư mục gốc, '../' cho trang trong admin/ */
function page_head(string $title, string $base = '', string $bodyClass = ''): void {
    $u = current_user(); ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= csrf_token() ?>">
  <title><?= e($title) ?> - Đường Tránh Ngập</title>
  <link rel="stylesheet" href="<?= $base ?>assets/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
<header class="top">
  <a class="brand" href="<?= $base ?>index.php"><strong>Đường Tránh Ngập</strong><span>Biết nơi ngập - Tránh đường ngập - Di chuyển an toàn</span></a>
  <nav>
    <a href="<?= $base ?>index.php">Bản đồ</a>
    <?php if ($u): ?>
      <a href="<?= $base ?>account.php">Địa chỉ của tôi</a>
      <?php if ($u['role'] === 'admin'): ?><a href="<?= $base ?>admin/index.php">Quản trị</a><?php endif; ?>
      <form method="post" action="<?= $base ?>logout.php"><?= csrf_field() ?><button class="link">Đăng xuất (<?= e($u['name']) ?>)</button></form>
    <?php else: ?>
      <a href="<?= $base ?>login.php">Đăng nhập</a>
      <a href="<?= $base ?>register.php">Đăng ký</a>
    <?php endif; ?>
  </nav>
</header>
<?php }

function page_foot(array $scripts = [], string $base = ''): void {
    foreach ($scripts as $s) echo '<script src="' . $base . $s . '"></script>' . "\n";
    echo "</body>\n</html>";
}
