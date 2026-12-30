<?php
require '../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Sai phương thức.', 405);
check_csrf();
$u = require_login();
$id = post_int('report_id', 1, PHP_INT_MAX);
$vote = post_str('vote', 10);
if (!in_array($vote, ['flooded', 'cleared'], true)) fail('Lựa chọn không hợp lệ.');
$r = q("SELECT user_id FROM reports WHERE id=? AND status IN ('pending','verified') AND expires_at > NOW()", [$id])->fetch();
if (!$r) fail('Báo cáo không còn hiệu lực.', 404);

// Khóa chính (report_id, user_id): mỗi người chỉ có 1 phiếu, bấm lại thì đổi phiếu
q('INSERT INTO votes (report_id,user_id,vote) VALUES (?,?,?) ON DUPLICATE KEY UPDATE vote=VALUES(vote), created_at=NOW()',
  [$id, $u['id'], $vote]);
// Người khác xác nhận còn ngập thì gia hạn hiệu lực
if ($vote === 'flooded' && (int)$r['user_id'] !== (int)$u['id']) {
    q('UPDATE reports SET expires_at = GREATEST(expires_at, NOW() + INTERVAL ' . (int)REPORT_TTL_HOURS . ' HOUR), updated_at=NOW() WHERE id=?', [$id]);
}
json_out(['ok' => true, 'message' => 'Đã ghi nhận xác nhận của bạn.']);
