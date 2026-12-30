# Đường Tránh Ngập - Hướng dẫn cài đặt và chạy (Windows, XAMPP, VS Code)

## 1. Cài phần mềm (chỉ làm một lần)
1. **XAMPP** bản có PHP 8.1 trở lên: https://www.apachefriends.org (cài vào `C:\xampp`).
2. **Visual Studio Code**: https://code.visualstudio.com

## 2. Đặt mã nguồn đúng chỗ
1. Giải nén `duong-tranh-ngap.zip`.
2. Chép thư mục `duong-tranh-ngap` vào `C:\xampp\htdocs\`.
3. Kiểm tra có file `C:\xampp\htdocs\duong-tranh-ngap\index.php` (tránh bị lồng hai thư mục cùng tên).

## 3. Mở bằng VS Code
- `File > Open Folder...` > chọn `C:\xampp\htdocs\duong-tranh-ngap`.
- Nếu VS Code gợi ý cài tiện ích, bấm **Install** (PHP Intelephense và Database Client).

## 4. Khởi động máy chủ
1. Mở **XAMPP Control Panel**.
2. Bấm **Start** ở dòng **Apache** và dòng **MySQL**. Cả hai chuyển nền xanh là được.

Lần sau muốn chạy web chỉ cần làm bước 4 rồi mở địa chỉ ở bước 8.

## 5. Lập cơ sở dữ liệu
1. Mở trình duyệt: http://localhost/phpmyadmin
2. Bấm tab **Import (Nhập)** ở thanh trên cùng. Không cần tạo CSDL trước.
3. **Choose File** > chọn `C:\xampp\htdocs\duong-tranh-ngap\database\duong_tranh_ngap.sql`.
4. Kéo xuống bấm **Import / Go (Thực hiện)**.
5. Cột trái hiện CSDL `duong_tranh_ngap` với 8 bảng là thành công.

> Import lại file này sẽ **xóa hết dữ liệu cũ**.

| Bảng | Lưu gì |
|---|---|
| users | Tài khoản, mật khẩu đã băm, quyền |
| user_locations | Địa chỉ theo dõi, bán kính, ngưỡng cảnh báo |
| reports | Báo cáo ngập |
| votes | Xác nhận còn ngập / hết ngập |
| user_notifications | Lịch sử cảnh báo (chống trùng) |
| broadcasts | Cảnh báo do quản trị viên phát |
| report_status_history | Lịch sử đổi trạng thái báo cáo |
| admin_logs | Nhật ký quản trị |

## 6. Kết nối CSDL với code
Mở file `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'duong_tranh_ngap');
define('DB_USER', 'root');
define('DB_PASS', '');
```

XAMPP mặc định dùng đúng các giá trị này, nên thường **không phải sửa gì**. Chỉ sửa khi:
- Bạn đã đặt mật khẩu cho root: điền vào `DB_PASS`.
- MySQL chạy cổng khác (xem cột Port trong XAMPP): sửa `DB_PORT`.

**Code kết nối như thế nào:** hàm `db()` trong `includes/bootstrap.php` đọc các giá trị trên và tạo một kết nối PDO. Các trang gọi hàm `q()` để chạy truy vấn có tham số:

```php
require 'includes/bootstrap.php';
$rows = q('SELECT * FROM reports WHERE level >= ?', [2])->fetchAll();
```

### Xem CSDL ngay trong VS Code (không bắt buộc)
1. Bấm biểu tượng **Database** ở thanh bên trái (tiện ích Database Client).
2. **Create Connection** > chọn **MySQL**.
3. Host `127.0.0.1`, Port `3306`, Username `root`, Password để trống.
4. **Connect** > mở `duong_tranh_ngap` > bấm vào bảng để xem dữ liệu.

Bước này chỉ để **xem và sửa dữ liệu**. Web kết nối CSDL qua `config/config.php`, không phụ thuộc tiện ích.

## 7. Tạo tài khoản quản trị
Trong VS Code chọn `Terminal > New Terminal`, gõ (thay email và mật khẩu của bạn, mật khẩu ít nhất 8 ký tự):

```
C:\xampp\php\php.exe tools\tao_admin.php admin@gmail.com MatKhauCuaBan
```

## 8. Mở trang web
http://localhost/duong-tranh-ngap/

Không mở bằng cách bấm đúp file `.php` và không dùng Live Server, vì chúng không chạy được PHP.
Máy cần có Internet để tải nền bản đồ, tìm địa chỉ và tìm đường.

## 9. Kịch bản chạy thử / trình diễn
1. Xem bản đồ, đổi bộ lọc và chế độ "Từng báo cáo".
2. Đăng ký một tài khoản người dân.
3. **Địa chỉ của tôi**: thêm địa chỉ gần đường Xuân Thủy, bán kính 1 km, rồi xem cảnh báo.
4. **Báo ngập**: bấm lên bản đồ, gửi báo cáo kèm ảnh.
5. **Tìm đường**: chọn hai điểm ở hai phía một vùng ngập.
6. Đăng nhập quản trị (cửa sổ ẩn danh), vào **Quản trị** để xác minh báo cáo và phát cảnh báo.

## 10. Lỗi thường gặp
| Hiện tượng | Cách xử lý |
|---|---|
| "Không kết nối được CSDL" | Start MySQL; kiểm tra đã import; xem lại `config/config.php` |
| Apache không Start | Cổng 80 bị chiếm. Apache > Config > `httpd.conf`, đổi `Listen 80` thành `Listen 8080`, rồi mở `http://localhost:8080/duong-tranh-ngap/` |
| MySQL không Start | Thường do máy đã có MySQL khác chạy cổng 3306: tắt dịch vụ đó trong `services.msc` |
| Lỗi 404 | Sai vị trí hoặc tên thư mục trong `htdocs` |
| Lỗi cú pháp khi mở trang | PHP quá cũ, cần 8.1 trở lên |
| Trang trắng hoặc lỗi 500 | Xem `C:\xampp\apache\logs\error.log` |

## 11. Cấu trúc mã nguồn
```
index.php          Bản đồ, tìm đường, báo ngập, quanh tôi
account.php        Nhiều địa chỉ và lịch sử cảnh báo
login.php, register.php, logout.php
admin/index.php    Trang quản trị
api/               API trả về JSON
includes/          Kết nối CSDL, phân quyền, tính vùng ngập
config/config.php  Thông tin CSDL và quy tắc nghiệp vụ
assets/            CSS, JavaScript, Leaflet
database/          File SQL
uploads/           Ảnh người dùng gửi
tools/             Tạo tài khoản quản trị
```

## 12. Lưu ý
- 6 báo cáo có sẵn là **dữ liệu mẫu**, không phải tình trạng ngập thật.
- Quy tắc đang dùng (sửa trong `config/config.php`): báo cáo hết hạn sau 6 giờ; 3 người báo hết ngập (và nhiều hơn số báo còn ngập) thì ẩn khỏi bản đồ; ô lục giác bán kính 150 m; tối đa 5 báo cáo mỗi giờ.
- Vùng ngập được tính trực tiếp từ báo cáo mỗi lần tải, nên không có bảng `flood_areas` riêng. Cài đặt cảnh báo nằm trong `user_locations`.
- Tìm đường dùng máy chủ thử nghiệm của OSRM (tuyến ô tô). Web so sánh các tuyến dịch vụ trả về, không tự vẽ đường vòng né vùng ngập.
- Dịch vụ OpenStreetMap, Nominatim, OSRM miễn phí chỉ phù hợp để demo; triển khai thật cần xem điều khoản sử dụng.
- Trước khi đưa lên GitHub, không commit mật khẩu CSDL thật.
