<?php
require '../includes/bootstrap.php';
$reports = active_reports();
$broadcasts = q('SELECT title,area,level,expires_at FROM broadcasts WHERE expires_at > NOW() ORDER BY created_at DESC')->fetchAll();
json_out(['reports' => $reports, 'zones' => flood_zones($reports), 'broadcasts' => $broadcasts, 'cell_m' => HEX_SIZE_M]);
