<?php
require 'includes/bootstrap.php';
require 'includes/layout.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = post_str('name', 100);
    if ($name !== '') q('UPDATE users SET name=? WHERE id=?', [$name, $u['id']]);
    header('Location: account.php'); exit;
}
page_head('Địa chỉ của tôi'); ?>
<main class="page">
  <h1>Địa chỉ của tôi</h1>
  <p id="msg" class="msg" hidden></p>
  <div class="cols">
    <form id="locForm" class="card">
      <h2 id="formTitle">Thêm địa chỉ</h2>
      <input type="hidden" name="id"><input type="hidden" name="lat"><input type="hidden" name="lng">
      <label>Tên <input name="label" required maxlength="60" placeholder="Nhà riêng, Trường học..."></label>
      <label>Địa chỉ <input name="address" maxlength="255"></label>
      <button type="button" class="ghost" id="findBtn">Tìm địa chỉ trên bản đồ</button>
      <p class="hint">Hoặc bấm trực tiếp lên bản đồ.</p>
      <div id="map" class="small"></div>
      <label>Bán kính theo dõi <select name="radius_m"><option value="500">500 m</option><option value="1000" selected>1 km</option><option value="2000">2 km</option><option value="5000">5 km</option></select></label>
      <label>Cảnh báo từ mức <select name="min_level"><option value="1">Nhẹ</option><option value="2">Trung bình</option><option value="3">Nghiêm trọng</option></select></label>
      <label class="check"><input type="checkbox" name="is_active" checked> Bật theo dõi</label>
      <label class="check"><input type="checkbox" name="is_default"> Đặt làm mặc định</label>
      <button>Lưu</button> <button type="reset" class="ghost">Làm mới</button>
    </form>
    <div>
      <div id="locList"></div>
      <h2>Lịch sử cảnh báo</h2>
      <ul class="list" id="history"></ul>
    </div>
  </div>
  <h2>Hồ sơ</h2>
  <form method="post" class="card narrow-card">
    <?= csrf_field() ?>
    <label>Họ tên <input name="name" value="<?= e($u['name']) ?>" required maxlength="100"></label>
    <p class="hint">Email: <?= e($u['email']) ?></p>
    <button>Cập nhật</button>
  </form>
</main>
<?php page_foot(['assets/vendor/leaflet/leaflet.js', 'assets/js/common.js', 'assets/js/account.js']);
