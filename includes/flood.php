<?php
/** Khoảng cách (mét) giữa hai tọa độ - công thức Haversine */
function distance_m(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 6371000 * 2 * asin(min(1, sqrt($a)));
}

/** Báo cáo còn hiệu lực: chờ/đã xác minh, chưa hết hạn, chưa bị cộng đồng báo hết ngập */
function active_reports(): array {
    $rows = q("SELECT r.id, r.lat, r.lng, r.level, r.description, r.address, r.image, r.status, r.is_sample,
                      r.observed_at, r.updated_at,
                      COALESCE(SUM(v.vote='flooded'),0) AS flooded,
                      COALESCE(SUM(v.vote='cleared'),0) AS cleared
               FROM reports r LEFT JOIN votes v ON v.report_id = r.id
               WHERE r.status IN ('pending','verified') AND r.expires_at > NOW()
               GROUP BY r.id ORDER BY r.observed_at DESC")->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        foreach (['id', 'level', 'flooded', 'cleared', 'is_sample'] as $k) $r[$k] = (int)$r[$k];
        $r['lat'] = (float)$r['lat'];
        $r['lng'] = (float)$r['lng'];
        if ($r['cleared'] >= CLEARED_VOTES_TO_HIDE && $r['cleared'] > $r['flooded']) continue;
        $out[] = $r;
    }
    return $out;
}

/** Gom báo cáo vào lưới lục giác để tạo vùng ngập tổng hợp */
function flood_zones(array $reports): array {
    $lat0 = 21.03; $lng0 = 105.85;
    $mx = 111320 * cos(deg2rad($lat0)); $my = 110540; $s = HEX_SIZE_M;
    $cells = [];
    foreach ($reports as $r) {
        // đổi tọa độ sang mét rồi sang tọa độ ô lục giác
        $x = ($r['lng'] - $lng0) * $mx;
        $y = ($r['lat'] - $lat0) * $my;
        $qf = (sqrt(3) / 3 * $x - $y / 3) / $s;
        $rf = (2 / 3 * $y) / $s;
        $sf = -$qf - $rf;
        $a = round($qf); $b = round($rf); $c = round($sf);
        $da = abs($a - $qf); $db = abs($b - $rf); $dc = abs($c - $sf);
        if ($da > $db && $da > $dc) $a = -$b - $c;
        elseif ($db > $dc) $b = -$a - $c;
        $cells[(int)$a . '_' . (int)$b][] = $r;
    }
    $zones = [];
    foreach ($cells as $key => $list) {
        [$a, $b] = array_map('intval', explode('_', $key));
        $cx = $s * sqrt(3) * ($a + $b / 2);
        $cy = $s * 1.5 * $b;
        $points = [];
        for ($i = 0; $i < 6; $i++) {
            $ang = deg2rad(60 * $i - 30);
            $points[] = [$lat0 + ($cy + $s * sin($ang)) / $my, $lng0 + ($cx + $s * cos($ang)) / $mx];
        }
        $zones[] = [
            'level'      => max(array_column($list, 'level')),
            'verified'   => in_array('verified', array_column($list, 'status'), true),
            'sample'     => (bool)min(array_column($list, 'is_sample')),
            'updated_at' => max(array_column($list, 'updated_at')),
            'confirms'   => array_sum(array_column($list, 'flooded')),
            'center'     => [$lat0 + $cy / $my, $lng0 + $cx / $mx],
            'points'     => $points,
            'report_ids' => array_column($list, 'id'),
        ];
    }
    return $zones;
}
