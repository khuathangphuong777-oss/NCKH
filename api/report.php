<?php
require '../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Sai phương thức.', 405);
// Nếu ảnh quá lớn so với post_max_size thì PHP xóa sạch $_POST
if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) fail('Dữ liệu gửi lên quá lớn (ảnh tối đa 2 MB).', 413);
check_csrf();
$u = require_login();

[$lat, $lng] = post_coords();
$level = post_int('level', 1, 3);
$desc = post_str('description', 500);
if ($desc === '') fail('Hãy mô tả tình trạng ngập.');
$address = post_str('address');
$time = strtotime(post_str('observed_at', 30)) ?: time();
if ($time > time() + 300 || $time < time() - REPORT_TTL_HOURS * 3600) fail('Thời điểm phải nằm trong ' . REPORT_TTL_HOURS . ' giờ gần đây.');

$count = q('SELECT COUNT(*) FROM reports WHERE user_id=? AND created_at > NOW() - INTERVAL 1 HOUR', [$u['id']])->fetchColumn();
if ($count >= MAX_REPORTS_PER_HOUR) fail('Bạn đã gửi quá nhiều báo cáo, vui lòng thử lại sau.', 429);

$image = null;
$f = $_FILES['image'] ?? null;
if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) fail('Ảnh tối đa 2 MB.');
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); // kiểm tra nội dung thật
    if (!isset($types[$mime]) || !getimagesize($f['tmp_name'])) fail('Chỉ nhận ảnh JPG, PNG hoặc WEBP.');
    $image = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../uploads/' . $image)) fail('Không lưu được ảnh.', 500);
}

q('INSERT INTO reports (user_id,lat,lng,level,description,address,image,observed_at,expires_at) VALUES (?,?,?,?,?,?,?,?,?)',
  [$u['id'], $lat, $lng, $level, $desc, $address, $image,
   date('Y-m-d H:i:s', $time), date('Y-m-d H:i:s', $time + REPORT_TTL_HOURS * 3600)]);
json_out(['ok' => true, 'message' => 'Đã gửi. Báo cáo đang chờ xác minh.']);
