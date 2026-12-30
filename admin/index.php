<?php
require '../includes/bootstrap.php';
require '../includes/layout.php';
$admin = require_admin();
$labels = ['pending' => 'Chờ xác minh', 'verified' => 'Đã xác minh', 'rejected' => 'Từ chối', 'hidden' => 'Đã ẩn', 'resolved' => 'Đã hết ngập'];
$levels = [1 => 'Nhẹ', 2 => 'Trung bình', 3 => 'Nghiêm trọng'];
function log_admin(int $id, string $action): void { q('INSERT INTO admin_logs (admin_id,action) VALUES (?,?)', [$id, $action]); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_str('action', 20);
    if ($action === 'status') {
        $id = post_int('id', 1, PHP_INT_MAX);
        $new = post_str('status', 10);
        if (!isset($labels[$new])) fail('Trạng thái không hợp lệ.');
        $old = q('SELECT status FROM reports WHERE id=?', [$id])->fetchColumn();
        if ($old !== false && $old !== $new) {
            q('UPDATE reports SET status=? WHERE id=?', [$new, $id]);
            // Khôi phục/xác minh một báo cáo đã hết hạn thì cho hiệu lực lại
            if ($new === 'verified') q('UPDATE reports SET expires_at = GREATEST(expires_at, NOW() + INTERVAL ' . (int)REPORT_TTL_HOURS . ' HOUR) WHERE id=?', [$id]);
            q('INSERT INTO report_status_history (report_id,old_status,new_status,changed_by) VALUES (?,?,?,?)', [$id, $old, $new, $admin['id']]);
            log_admin($admin['id'], "Báo cáo #$id: $old -> $new");
        }
    } elseif ($action === 'user') {
        $id = post_int('id', 1, PHP_INT_MAX);
        if ($id === (int)$admin['id']) fail('Không thể tự khóa hoặc đổi quyền của chính mình.');
        $role = post_str('role', 10) === 'admin' ? 'admin' : 'user';
        $locked = isset($_POST['is_locked']) ? 1 : 0;
        q('UPDATE users SET role=?, is_locked=? WHERE id=?', [$role, $locked, $id]);
        log_admin($admin['id'], "Người dùng #$id: quyền $role, khóa $locked");
    } elseif ($action === 'broadcast') {
        $title = post_str('title', 150); $area = post_str('area', 150);
        if ($title === '' || $area === '') fail('Nhập nội dung và khu vực.');
        $hours = post_int('hours', 1, 72);
        q('INSERT INTO broadcasts (admin_id,title,area,level,expires_at) VALUES (?,?,?,?,?)',
          [$admin['id'], $title, $area, post_int('level', 1, 3), date('Y-m-d H:i:s', time() + $hours * 3600)]);
        log_admin($admin['id'], "Phát cảnh báo: $title ($area)");
    }
    header('Location: index.php?' . http_build_query($_GET)); exit;
}

$stats = q("SELECT COUNT(*) total,
    COALESCE(SUM(created_at > NOW() - INTERVAL 1 DAY),0) fresh,
    COALESCE(SUM(status='verified' AND expires_at > NOW()),0) flooding,
    COALESCE(SUM(status='resolved'),0) resolved,
    COALESCE(SUM(status='pending'),0) pending FROM reports")->fetch();

$status = is_string($_GET['status'] ?? null) && isset($labels[$_GET['status']]) ? $_GET['status'] : '';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$sort = ($_GET['sort'] ?? '') === 'level' ? 'r.level DESC, r.id DESC' : 'r.id DESC'; // chỉ nhận giá trị cố định
$where = '1=1'; $params = [];
if ($status) { $where .= ' AND r.status=?'; $params[] = $status; }
if ($search !== '') { $where .= ' AND (r.address LIKE ? OR r.description LIKE ?)'; array_push($params, "%$search%", "%$search%"); }
$reports = q("SELECT r.*, u.name AS author,
    (SELECT COUNT(*) FROM votes v WHERE v.report_id=r.id AND v.vote='flooded') flooded,
    (SELECT COUNT(*) FROM votes v WHERE v.report_id=r.id AND v.vote='cleared') cleared
    FROM reports r LEFT JOIN users u ON u.id=r.user_id WHERE $where ORDER BY $sort LIMIT 100", $params)->fetchAll();
$users = q('SELECT id,name,email,role,is_locked FROM users ORDER BY id LIMIT 200')->fetchAll();
$logs = q('SELECT l.action,l.created_at,u.name FROM admin_logs l LEFT JOIN users u ON u.id=l.admin_id ORDER BY l.id DESC LIMIT 30')->fetchAll();

page_head('Quản trị', '../'); ?>
<main class="page">
  <h1>Quản trị</h1>
  <div class="stats">
    <?php foreach (['total' => 'Tổng báo cáo', 'fresh' => 'Mới trong 24 giờ', 'flooding' => 'Đang ngập (đã xác minh)', 'resolved' => 'Đã xử lý', 'pending' => 'Chờ xác minh'] as $k => $t): ?>
      <div class="card"><b><?= (int)$stats[$k] ?></b><span><?= $t ?></span></div>
    <?php endforeach; ?>
  </div>
  <h2>Bản đồ quản trị</h2>
  <label class="check"><input type="checkbox" id="showReports" checked> Hiện từng báo cáo</label>
  <div id="map" class="medium"></div>

  <h2>Báo cáo</h2>
  <form class="row" method="get">
    <input name="q" placeholder="Tìm địa chỉ, mô tả" value="<?= e($search) ?>">
    <select name="status"><option value="">Mọi trạng thái</option><?php foreach ($labels as $k => $v): ?><option value="<?= $k ?>" <?= $k === $status ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
    <select name="sort"><option value="">Mới nhất</option><option value="level" <?= ($_GET['sort'] ?? '') === 'level' ? 'selected' : '' ?>>Mức độ cao trước</option></select>
    <button>Lọc</button>
  </form>
  <div class="scroll"><table>
    <tr><th>#</th><th>Nội dung</th><th>Mức</th><th>Người gửi</th><th>Còn/Hết</th><th>Trạng thái</th><th>Thao tác</th></tr>
    <?php foreach ($reports as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><b><?= e($r['address']) ?></b><br><?= e($r['description']) ?>
        <br><small><?= e($r['observed_at']) ?> · <?= e($r['lat']) ?>, <?= e($r['lng']) ?><?= $r['is_sample'] ? ' · DỮ LIỆU MẪU' : '' ?></small>
        <?php if ($r['image']): ?><br><a href="../uploads/<?= e($r['image']) ?>" target="_blank">Xem ảnh</a><?php endif; ?></td>
      <td><?= $levels[$r['level']] ?></td>
      <td><?= e($r['author'] ?? 'Hệ thống') ?></td>
      <td><?= (int)$r['flooded'] ?> / <?= (int)$r['cleared'] ?></td>
      <td>
    <span class="<?= $r['status'] === 'pending' ? 'status-pending' : '' ?>">
        <?= $labels[$r['status']] ?>
    </span>
</td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <select name="status"><?php foreach ($labels as $k => $v): ?><option value="<?= $k ?>" <?= $k === $r['status'] ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
        <button>Lưu</button></form></td>
    </tr>
    <?php endforeach; ?>
  </table></div>

  <h2>Phát cảnh báo</h2>
  <form method="post" class="card narrow-card">
    <?= csrf_field() ?><input type="hidden" name="action" value="broadcast">
    <label>Nội dung <input name="title" required maxlength="150"></label>
    <label>Khu vực <input name="area" required maxlength="150"></label>
    <label>Mức độ <select name="level"><?php foreach ($levels as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select></label>
    <label>Hiệu lực (giờ) <input type="number" name="hours" value="3" min="1" max="72"></label>
    <button>Phát cảnh báo</button>
  </form>

  <h2>Người dùng</h2>
  <div class="scroll"><table>
    <tr><th>Tên</th><th>Email</th><th>Quyền / Khóa</th></tr>
    <?php foreach ($users as $x): ?>
    <tr><td><?= e($x['name']) ?></td><td><?= e($x['email']) ?></td><td>
      <?php if ((int)$x['id'] === (int)$admin['id']): ?>Bạn (quản trị)<?php else: ?>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="user"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
        <select name="role"><option value="user">Người dân</option><option value="admin" <?= $x['role'] === 'admin' ? 'selected' : '' ?>>Quản trị</option></select>
        <label class="check"><input type="checkbox" name="is_locked" <?= $x['is_locked'] ? 'checked' : '' ?>> Khóa</label>
        <button>Lưu</button></form>
      <?php endif; ?></td></tr>
    <?php endforeach; ?>
  </table></div>

  <h2>Nhật ký quản trị</h2>
  <ul class="list"><?php foreach ($logs as $l): ?><li><?= e($l['created_at']) ?> · <?= e($l['name']) ?> · <?= e($l['action']) ?></li><?php endforeach; ?></ul>
</main>
<?php page_foot(['assets/vendor/leaflet/leaflet.js', 'assets/js/common.js', 'assets/js/admin.js'], '../');
