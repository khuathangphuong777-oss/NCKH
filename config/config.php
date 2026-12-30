<?php
// THÔNG TIN KẾT NỐI CSDL. Mặc định của XAMPP: user "root", mật khẩu rỗng.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');          // đổi nếu MySQL trong XAMPP chạy cổng khác (vd 3307)
define('DB_NAME', 'duong_tranh_ngap');
define('DB_USER', 'root');
define('DB_PASS', '');

// Quy tắc nghiệp vụ (chỉnh theo ý nhóm)
const REPORT_TTL_HOURS = 6;          // báo cáo hết hiệu lực sau 6 giờ
const MAX_REPORTS_PER_HOUR = 5;      // chống spam
const CLEARED_VOTES_TO_HIDE = 3;     // số người báo "đã hết ngập" để bỏ khỏi bản đồ
const HEX_SIZE_M = 150;              // bán kính ô lục giác (mét)
const MAX_LOCATIONS = 10;
const HN_BOUNDS = ['south' => 20.56, 'north' => 21.39, 'west' => 105.28, 'east' => 106.03];
