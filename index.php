<?php
require 'includes/bootstrap.php';
require 'includes/layout.php';
$u = current_user();
page_head('Bản đồ ngập Hà Nội', '', 'map-page'); ?>
<div id="broadcasts"></div>
<div class="layout">
  <aside id="panel">
    <div class="tabs" role="tablist">
      <button data-tab="zones" class="active">Điểm ngập</button>
      <button data-tab="route">Tìm đường</button>
      <button data-tab="report">Báo ngập</button>
      <button data-tab="near">Quanh tôi</button>
    </div>
    <p id="msg" class="msg" hidden></p>

    <section id="tab-zones">
      <form class="search" id="searchForm"><input id="searchInput" placeholder="Tìm địa chỉ, đường phố..." required><button>Tìm</button></form>
      <ul class="results" id="searchResults"></ul>
      <div class="row">
        <label>Mức độ <select id="fLevel"><option value="1">Tất cả</option><option value="2">Trung bình trở lên</option><option value="3">Nghiêm trọng</option></select></label>
        <label>Trạng thái <select id="fStatus"><option value="">Tất cả</option><option value="verified">Đã xác minh</option><option value="pending">Chờ xác minh</option></select></label>
      </div>
      <div class="row">
        <label>Thời gian <select id="fTime"><option value="0">Còn hiệu lực</option><option value="1">1 giờ qua</option><option value="3">3 giờ qua</option></select></label>
        <label>Hiển thị <select id="fMode"><option value="zones">Vùng tổng hợp</option><option value="reports">Từng báo cáo</option></select></label>
      </div>
      <div id="detail"></div>
      <ul class="list" id="reportList"></ul>
    </section>

    <section id="tab-route" hidden>
      <p class="hint">Gõ địa chỉ hoặc bấm "Chọn trên bản đồ".</p>
      <div class="point" data-point="from">
        <label>Điểm đi <input placeholder="Ví dụ: Đại học Thủ đô Hà Nội"></label>
        <button type="button" class="ghost pick">Chọn trên bản đồ</button>
      </div>
      <div class="point" data-point="to">
        <label>Điểm đến <input placeholder="Ví dụ: Hồ Hoàn Kiếm"></label>
        <button type="button" class="ghost pick">Chọn trên bản đồ</button>
      </div>
      <button id="routeBtn">Tìm đường</button>
      <div id="routes"></div>
      <p class="warn">Kết quả chỉ để tham khảo. Dữ liệu ngập có thể thiếu hoặc cũ, không có tuyến nào được bảo đảm an toàn tuyệt đối. Hãy quan sát thực tế.</p>
    </section>

    <section id="tab-report" hidden>
      <?php if (!$u): ?>
        <p>Bạn cần <a href="login.php">đăng nhập</a> để gửi báo cáo.</p>
      <?php else: ?>
      <form id="reportForm" enctype="multipart/form-data">
        <p class="hint">Bấm lên bản đồ để chọn vị trí ngập, hoặc dùng GPS.</p>
        <button type="button" class="ghost" id="gpsBtn">Dùng vị trí hiện tại</button>
        <p id="picked">Chưa chọn vị trí</p>
        <input type="hidden" name="lat"><input type="hidden" name="lng">
        <label>Địa chỉ / đoạn đường <input name="address" maxlength="255"></label>
        <label>Mức độ <select name="level"><option value="1">Nhẹ</option><option value="2">Trung bình</option><option value="3">Nghiêm trọng</option></select></label>
        <label>Thời điểm thấy ngập <input type="datetime-local" name="observed_at"></label>
        <label>Mô tả <textarea name="description" required maxlength="500" rows="3"></textarea></label>
        <label>Ảnh (JPG/PNG/WEBP, tối đa 2 MB) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <button>Gửi báo cáo</button>
      </form>
      <?php endif; ?>
    </section>

    <section id="tab-near" hidden>
      <?php if (!$u): ?>
        <p><a href="login.php">Đăng nhập</a> để lưu địa chỉ và nhận cảnh báo quanh đó.</p>
      <?php else: ?>
        <p><a href="account.php">Quản lý địa chỉ</a></p>
        <div id="nearList"></div>
      <?php endif; ?>
    </section>

    <div class="legend">
      <span><i style="background:#f2c200"></i>Nhẹ</span><span><i style="background:#f07c00"></i>Trung bình</span><span><i style="background:#d7261e"></i>Nghiêm trọng</span>
      <p>Viền liền: đã xác minh. Viền đứt: chờ xác minh. Không tô màu nghĩa là chưa có dữ liệu, không chắc là không ngập.</p>
    </div>
  </aside>
  <div id="map"></div>
</div>
<script>window.LOGGED_IN = <?= $u ? 'true' : 'false' ?>;</script>
<?php page_foot(['assets/vendor/leaflet/leaflet.js', 'assets/js/common.js', 'assets/js/map.js']);
