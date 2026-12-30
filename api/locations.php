<?php
require '../includes/bootstrap.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_str('action', 10);
    // Mọi truy vấn đều kèm user_id: không xem/sửa được địa chỉ của người khác
    if ($action === 'delete') {
        q('DELETE FROM user_locations WHERE id=? AND user_id=?', [post_int('id', 1, PHP_INT_MAX), $u['id']]);
    } elseif ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        [$lat, $lng] = post_coords();
        $label = post_str('label', 60);
        if ($label === '') fail('Hãy đặt tên cho địa điểm.');
        $vals = [$label, post_str('address'), $lat, $lng, post_int('radius_m', 200, 5000), post_int('min_level', 1, 3),
                 isset($_POST['is_active']) ? 1 : 0];
        if ($id) {
            if (!q('SELECT 1 FROM user_locations WHERE id=? AND user_id=?', [$id, $u['id']])->fetch()) fail('Không tìm thấy địa chỉ.', 404);
            q('UPDATE user_locations SET label=?,address=?,lat=?,lng=?,radius_m=?,min_level=?,is_active=? WHERE id=? AND user_id=?',
              [...$vals, $id, $u['id']]);
            // Vị trí/bán kính đổi thì xóa lịch sử cũ của địa chỉ này để tính lại
            q('DELETE FROM user_notifications WHERE location_id=?', [$id]);
        } else {
            if (q('SELECT COUNT(*) FROM user_locations WHERE user_id=?', [$u['id']])->fetchColumn() >= MAX_LOCATIONS) fail('Tối đa ' . MAX_LOCATIONS . ' địa chỉ.');
            q('INSERT INTO user_locations (label,address,lat,lng,radius_m,min_level,is_active,user_id) VALUES (?,?,?,?,?,?,?,?)',
              [...$vals, $u['id']]);
            $id = (int)db()->lastInsertId();
        }
        $hasDefault = q('SELECT 1 FROM user_locations WHERE user_id=? AND is_default=1', [$u['id']])->fetch();
        if (isset($_POST['is_default']) || !$hasDefault) {
            q('UPDATE user_locations SET is_default = (id=?) WHERE user_id=?', [$id, $u['id']]);
        }
    } else fail('Thao tác không hợp lệ.');
    json_out(['ok' => true]);
}

// GET: danh sách địa chỉ kèm cảnh báo quanh từng địa chỉ
$reports = active_reports();
$locations = q('SELECT * FROM user_locations WHERE user_id=? ORDER BY is_default DESC, id', [$u['id']])->fetchAll();
foreach ($locations as &$l) {
    $l['lat'] = (float)$l['lat'];
    $l['lng'] = (float)$l['lng'];
    $l['alerts'] = [];
    if (!$l['is_active']) continue;
    foreach ($reports as $r) {
        $d = (int)round(distance_m($l['lat'], $l['lng'], $r['lat'], $r['lng']));
        if ($d > $l['radius_m'] || $r['level'] < $l['min_level']) continue;
        $l['alerts'][] = $r + ['distance_m' => $d];
        // INSERT IGNORE + khóa duy nhất (location_id, report_id) chống cảnh báo trùng
        q('INSERT IGNORE INTO user_notifications (user_id,location_id,report_id,level,distance_m) VALUES (?,?,?,?,?)',
          [$u['id'], $l['id'], $r['id'], $r['level'], $d]);
    }
    usort($l['alerts'], fn($a, $b) => $a['distance_m'] <=> $b['distance_m']);
}
unset($l);
$history = q('SELECT n.level,n.distance_m,n.created_at,l.label,r.address,r.description
              FROM user_notifications n
              JOIN user_locations l ON l.id=n.location_id
              JOIN reports r ON r.id=n.report_id
              WHERE n.user_id=? ORDER BY n.id DESC LIMIT 30', [$u['id']])->fetchAll();
json_out(['locations' => $locations, 'history' => $history]);
