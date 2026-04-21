# 🎓 TÀI LIỆU MODULE SINH VIÊN - HỆ THỐNG QUẢN LÝ KHÓA HỌC

## 📚 Trang Chủ & Điều Hướng

### Điểm Vào

| File            | Đường Dẫn                  | Mục Đích                                 |
| --------------- | -------------------------- | ---------------------------------------- |
| Bảng Điều Khiển | `public/dashboard.php`     | Trang chủ sinh viên (hiển thị theo role) |
| Khám Phá Khóa   | `public/courses/index.php` | Danh sách tất cả khóa học có sẵn         |
| Ghi Danh        | `public/enrollments/`      | Quản lý khóa học & nộp bài tập           |
| Tài Khoản       | `public/profile.php`       | Hồ sơ sinh viên & thông tin cá nhân      |

---

## 🔐 Xác Thực & Phiên Làm Việc

### Quản Lý Phiên

```php
// Trên các trang sinh viên:
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: auth/login.php');
    exit();
}
```

**Chi Tiết Phiên:**

- Tên phiên: `student_session`
- Lưu: `user_id`, `role` = 'student', tên sinh viên
- Hết hạn: Khi đóng trình duyệt hoặc timeout
- Kiểm tra bằng: SessionHelper.php

### Đăng Nhập & Đăng Ký

```
public/auth/
├── login.php        → Đăng nhập sinh viên (email + mật khẩu)
├── register.php     → Tạo tài khoản mới (tự đăng ký)
├── logout.php       → Đăng xuất & xóa phiên
└── SessionHelper.php → Kiểm tra quyền & vai trò
```

### Chu Kỳ Xác Thực

```
1. Sinh viên vào trang login.php
2. Nhập email & mật khẩu
3. Hệ thống kiểm tra trong bảng nguoi_dung
4. Xác thực mật khẩu mã hóa (password_verify)
5. Tạo session 'student_session'
6. Chuyển hướng đến dashboard.php
```

---

## 🎯 Khám Phá & Ghi Danh Khóa Học

### Trang Liệt Kê Khóa Học

```
public/courses/index.php

Chức Năng:
├── Hiển thị tất cả khóa học có sẵn
├── Hiển thị: Tên, mô tả, trạng thái
├── Nút "Xem Chi Tiết" → courses/view.php
└── Nút "Ghi Danh" → Xử lý ghi danh ngay
```

### Xem Chi Tiết Khóa

```
public/courses/view.php

Thông Tin Hiển Thị:
├── Tên khóa học & mô tả đầy đủ
├── Giáo viên ghi danh (từ phan_cong_giang_vien)
├── Tổng số sinh viên
├── Hạn nộp (nếu có deadline)
├── Giá tiền (nếu có phí)
└── Nút ghi danh hoặc "Đã ghi danh"
```

### Ghi Danh Khóa Học (Quá Trình)

```
1. Sinh viên xem danh sách khóa (courses/index.php)
2. Nhấp "Ghi Danh" hoặc vào chi tiết (courses/view.php)
3. Xác nhân ghi danh (có thể yêu cầu thanh toán)
4. Hệ thống thêm vào bảng dang_ky_khoa_hoc
5. Sự kiện kích hoạt:
   - Đóng gói thông báo từ Notification Decorator Pattern
   - Gửi email đăng ký cơ bản
   - Có thể thêm SMS nếu cấu hình
   - Có thể gửi thông báo push
6. Khóa xuất hiện trong "Khóa Học Của Tôi"
```

---

## 📖 Xem Bài Học & Nội Dung

### Khóa Học Của Tôi

```
public/enrollments/view-course.php

Tên Đối Số:
- ma_khoa_hoc → Xác định khóa học
- Kiểm tra xem sinh viên đã ghi danh chưa

Hiển Thị:
├── Tên khóa & giáo viên
├── Danh sách bài học (từ bảng bai_hoc)
│   ├── Tiêu đề bài
│   ├── Nội dung (có thể chứa HTML)
│   ├── Ngày tạo / cập nhật
│   └── Nút "Mở" để xem đầy đủ
├── Danh sách bài tập (từ bảng bai_tap)
│   ├── Tiêu đề bài tập
│   ├── Mô tả
│   ├── Hạn nộp
│   └── Nút "Nộp Bài"
└── Tổng số bài học & bài tập
```

### Xem Bài Học Chi Tiết

```
Khi nhấp vào bài học:

1. Hiển thị tiêu đề bài
2. Nội dung đầy đủ (có thể với hình ảnh/video)
3. Ngày tạo & tác giả (giáo viên)
4. Nút quay lại danh sách
5. Liên kết đến bài tiếp theo (nếu có)
```

---

## ✏️ Nộp Bài Tập (HỆ THỐNG MỚI - LIÊN KẾT)

### Quy Trình Nộp Bài Tập

```
public/enrollments/submit-assignment.php

Yêu Cầu GET:
- ma_bai_tap → ID bài tập
- ma_khoa_hoc → ID khóa học

Quy Trình:
1. Kiểm tra sinh viên đã ghi danh khóa chưa
2. Lấy chi tiết bài tập từ cơ sở dữ liệu
3. Lấy liên kết nộp bài (duong_dan_nop)
4. Hiển thị:
   - Tiêu đề bài tập
   - Mô tả chi tiết
   - Hạn nộp & tính thời gian còn lại
   - Cảnh báo nếu quá hạn (màu đỏ)
   - Nút "📤 Nộp Bài Tập"
5. Nhấp nút → Chuyển hướng tới Google Drive
6. Trên Drive: Tải lên hoặc dán link nộp bài
```

### Liên Kết Nộp Bài (Công Nghệ)

```
Cách Thức Hoạt Động:
├── Giáo viên nhập liên kết Google Drive vào submissions.php
├── Liên kết lưu trong cột: bai_tap.duong_dan_nop
├── Giá trị: VARCHAR(500) chứa URL đầy đủ
├── Ví dụ: https://drive.google.com/drive/folders/...
└── Sinh viên nhấp liên kết để truy cập & nộp bài

Lợi Ích:
✅ Không phải xử lý tệp phức tạp
✅ Lưu trữ ngoài máy chủ (Google Drive)
✅ Tự động sao lưu & quản lý quyền
✅ Sinh viên quen với công cụ tích hợp
✅ Dễ dàng chém hợp tác & nhận xét
```

### Ví Dụ Nộp Bài Tập

```
Scenario: Bài tập "Viết Bài Luận Về AI"
─────────────────────────────────────

1. Sinh viên đăng nhập vào dashboard
2. Vào "Khóa Học Của Tôi"
3. Chọn khóa "Trí Tuệ Nhân Tạo"
4. Xem danh sách bài tập
5. Thấy "Bài Luận Về AI" (hạn: ngày 25/04)
6. Nhấp nút "📤 Nộp Bài Tập"
7. Chiếu sang trang submit-assignment.php
8. Tính thời gian còn 2 ngày 5 giờ
9. Nhấp "Nộp Bài Tập" → mở Google Drive
10. Trên Drive: Tạo file Word/PDF
11. Tải lên thư mục hoặc dán link
12. Quay lại hệ thống (hoàn tất nộp bài)
```

---

## 🔔 Hệ Thống Thông Báo (Decorator Pattern)

### Khái Niệm Decorator Pattern

```
Mục Đích: Bọc (decorate) thông báo cơ bản
          với các tính năng bổ sung

Cấu Trúc:
┌─────────────────────────────┐
│   BasicRegistration         │ ← Thông báo cơ bản
│   (nội dung đơn giản)       │
└─────────────────────────────┘
            ↓
┌─────────────────────────────┐
│   + EmailDecorator          │ ← Thêm gửi email
│   (BasicRegistration)       │
└─────────────────────────────┘
            ↓
┌─────────────────────────────┐
│   + SMSDecorator            │ ← Thêm gửi SMS
│   (EmailDecorator)          │
└─────────────────────────────┘
            ↓
┌─────────────────────────────┐
│   + PushDecorator           │ ← Thêm thông báo push
│   (SMSDecorator)            │
└─────────────────────────────┘

Kết Quả: Thông báo có Email + SMS + Push + Cơ bản
```

### Các Loại Decorator

| Decorator           | Chức Năng                     | Công Nghệ      |
| ------------------- | ----------------------------- | -------------- |
| `BasicRegistration` | Thông báo ghi danh tiêu chuẩn | In/Lưu log     |
| `EmailDecorator`    | Gửi email xác nhận ghi danh   | SMTP/Mail API  |
| `SMSDecorator`      | Gửi SMS thông báo             | Twilio/SMS API |
| `PushDecorator`     | Gửi thông báo push mobile     | Firebase       |

### Khi Nào Thông Báo Được Gửi

```
Sự Kiện: Sinh viên ghi danh khóa

1. Tạo đối tượng BasicRegistration
2. Bọc với EmailDecorator
3. Bọc với SMSDecorator (tùy cấu hình)
4. Bọc với PushDecorator (tùy cấu hình)
5. Gọi send() → kích hoạt toàn bộ chuỗi
6. Kết qua: Email + SMS + Push được gửi

Sinh viên nhận thông báo qua:
✉️ Email: Hộp thư chính
📱 SMS: Tin nhắn điện thoại
🔔 Push: Thông báo ứng dụng
```

### Tệp Thông Báo

```
public/classes/Notifications/
├── BasicRegistration.php        → Thông báo cơ bản
├── RegistrationDecorator.php    → Base decorator
├── EmailDecorator.php           → Gửi email
├── SMSDecorator.php             → Gửi SMS
├── PushDecorator.php            → Gửi push
├── CourseNotifier.php           → Gửi thông báo khóa học
└── NotificationFactory.php      → Tạo thông báo tập hợp
```

---

## 🎯 Tương Tác Khóa Học

### Hủy Ghi Danh Khóa Học

```
public/enrollments/cancel.php

Chức Năng:
1. Sinh viên nhấp "Hủy Ghi Danh"
2. Yêu cầu xác nhận
3. Xóa bản ghi từ: dang_ky_khoa_hoc
4. Có thể hoàn lại tiền (tùy chính sách)
5. Gửi email xác nhận hủy đăng ký
```

### Xóa Khóa Học

```
public/enrollments/delete.php

Chức Năng:
1. Xóa toàn bộ khóa học (cần quyền admin)
2. Hoặc: Xóa khóa học khỏi danh sách sinh viên
3. Tùy theo cài đặt hệ thống
```

---

## 📋 Hồ Sơ & Quản Lý Tài Khoản

### Xem & Chỉnh Sửa Hồ Sơ

```
public/profile.php

Thông Tin Hiển Thị:
├── Tên sinh viên
├── Email & số điện thoại
├── Mã sinh viên (unique)
├── Ngày tạo tài khoản
├── Danh sách khóa học ghi danh
├── Lịch sử thanh toán
└── Nút "Sửa Hồ Sơ" & "Thay Đổi Mật Khẩu"

Quyền Hạn:
✓ Sinh viên chỉ xem/sửa hồ sơ của chính mình
✗ Không thể xem hồ sơ sinh viên khác
```

### Thay Đổi Mật Khẩu

```
Quy Trình:
1. Nhấp "Thay Đổi Mật Khẩu"
2. Nhập mật khẩu cũ (xác thực)
3. Nhập mật khẩu mới 2 lần (phải giống nhau)
4. Yêu cầu độ mạnh mật khẩu
5. Lưu vào cơ sở dữ liệu (mã hóa)
6. Thông báo thành công
```

---

## 💳 Thanh Toán & Ghi Danh Có Phí

### Quy Trình Thanh Toán

```
Nếu Khóa Học Có Phí:

1. Sinh viên chọn khóa học
2. Xem giá tiền (trong courses/view.php)
3. Nhấp "Ghi Danh & Thanh Toán"
4. Chuyển hướng sang trang thanh toán
5. Nhập thông tin thẻ/ví:
   ├── Số thẻ
   ├── Tên chủ thẻ
   ├── Ngày hết hạn
   └── CVC
6. Xác nhận thanh toán
7. Nếu thành công:
   - Lưu bản ghi thanh_toan
   - Tạo ghi danh trong dang_ky_khoa_hoc
   - Gửi email & thông báo
8. Khóa có sẵn để sinh viên truy cập
```

### Xem Lịch Sử Thanh Toán

```
public/profile.php

Hiển Thị:
├── Ngày thanh toán
├── Khóa học
├── Số tiền thanh toán
├── Trạng thái (Thành công/Chờ/Thất bại)
├── Phương thức (Thẻ/Ví/Chuyển khoản)
└── Hóa đơn (nếu có)
```

---

## 📁 Cơ Sở Dữ Liệu

### Công Nghệ & Bảo Mật

- **PHP 8.2** MySQLi với câu lệnh chuẩn bị
- **MariaDB/MySQL** 5.7+
- **Truy vấn an toàn** có parameterized queries

### Các Bảng Chính Của Sinh Viên

| Bảng                   | Mục Đích            | Liên Quan                 |
| ---------------------- | ------------------- | ------------------------- |
| `nguoi_dung`           | Thông tin sinh viên | Lưu email, mật khẩu, tên  |
| `khoa_hoc`             | Danh sách khóa học  | Tên, mô tả, giá           |
| `dang_ky_khoa_hoc`     | Ghi danh của SV     | Kết nối SV ↔ Khóa (M2M)   |
| `bai_hoc`              | Bài học trong khóa  | Tiêu đề, nội dung         |
| `bai_tap`              | Bài tập & liên kết  | duong_dan_nop chứa link   |
| `thanh_toan`           | Thanh toán ghi danh | Số tiền, ngày, trạng thái |
| `phan_cong_giang_vien` | Giáo viên của khóa  | Giáo viên ↔ Khóa          |

### Ví Dụ Truy Vấn An Toàn

```php
// Lấy khóa học của sinh viên hiện tại:
$query = "SELECT k.* FROM khoa_hoc k
          JOIN dang_ky_khoa_hoc d ON k.ma_khoa_hoc = d.ma_khoa_hoc
          WHERE d.ma_nguoi_dung = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
```

---

## 🎨 Giao Diện & Kiểu Dáng

### CSS & Bố Cục Đáp Ứng

- **Tệp chính:** `public/css/style.css`
- **Responsive Design:** Tự động căn chỉnh di động
- **Màu sắc:** Xanh lá + tím (gradient tiêu đề)
- **Typography:** Phông chữ rõ ràng, dễ đọc

### Các Thành Phần Giao Diện

| Thành Phần    | Ví Dụ                                        | Trạng Thái      |
| ------------- | -------------------------------------------- | --------------- |
| Thanh nav     | Khóa Học - Hồ Sơ - Đăng Xuất                 | Cố định top     |
| Thẻ khóa      | Tiêu đề + Giáo viên + "Xem Chi Tiết"         | Grid responsive |
| Nút hành động | "Ghi Danh", "Nộp Bài", "Hủy"                 | Màu xanh/đỏ     |
| Cảnh báo      | Thành công (xanh), Lỗi (đỏ), Cảnh báo (vàng) | Tự ẩn sau 5s    |
| Biểu mẫu      | Input email, mật khẩu, textarea nội dung     | Xác thực live   |

---

## 🔄 Kiểm Soát Truy Cập & Bảo Mật

### Xác Thực Ghi Danh

```php
// Mỗi trang sinh viên kiểm tra:
1. Session 'student_session' tồn tại?
   if (!isset($_SESSION['user_id']))
      → Chuyển hướng login.php

2. Vai trò là 'student'?
   if ($_SESSION['role'] !== 'student')
      → Lỗi 403 Forbidden

3. Sinh viên ghi danh khóa này chưa?
   SELECT FROM dang_ky_khoa_hoc
   WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ?

   Nếu không tồn tại → Từ chối truy cập
```

### Lỗi Truy Cập Thường Gặp

| Lỗi              | Nguyên Nhân                             | Giải Pháp                 |
| ---------------- | --------------------------------------- | ------------------------- |
| 401 Unauthorized | Chưa đăng nhập                          | Đăng nhập lại             |
| 403 Forbidden    | Không phải sinh viên hoặc chưa ghi danh | Kiểm tra vai trò/ghi danh |
| 404 Not Found    | Khóa học không tồn tại                  | Kiểm tra mã khóa học      |
| 500 Server Error | Lỗi cơ sở dữ liệu                       | Liên hệ quản trị viên     |

---

## 📊 Các Quy Trình Chính Của Sinh Viên

### 1️⃣ Đăng Ký Tài Khoản & Đăng Nhập

```
1. Vào public/auth/register.php
2. Điền form: email, tên, mật khẩu
3. Xác thực dữ liệu (server-side)
4. Lưu vào bảng nguoi_dung (mật khẩu mã hóa)
5. Chuyển hướng đến login
6. Nhập email + mật khẩu
7. Hệ thống xác minh (password_verify)
8. Tạo session 'student_session'
9. Chuyển hướng → dashboard.php
```

### 2️⃣ Khám Phá & Ghi Danh Khóa Học

```
1. Vào public/courses/index.php
   → Xem tất cả khóa học có sẵn
2. Nhấp "Xem Chi Tiết" → courses/view.php
3. Xem mô tả, giáo viên, giá tiền
4. Nhấp "Ghi Danh"
   → Nếu miễn phí: Ghi danh ngay
   → Nếu có phí: Chuyển sang thanh toán
5. Nếu cần thanh toán:
   - Nhập thông tin thẻ
   - Xác nhận thanh toán
   - Admin duyệt thanh toán
6. Ghi danh thành công
7. Nhận email + SMS + push thông báo
8. Khóa xuất hiện trong "Khóa Học Của Tôi"
```

### 3️⃣ Xem Bài Học & Bài Tập

```
1. Vào public/dashboard.php
2. Tab "Khóa Học Của Tôi" hoặc vào enrollments/
3. Chọn khóa học muốn học
4. Xem danh sách bài học + bài tập
5. Nhấp bài học → xem nội dung
6. Đọc nội dung, xem hình ảnh/video
7. Quay lại danh sách
8. Nhấp bài tập → xem mô tả, hạn nộp
```

### 4️⃣ Nộp Bài Tập (Qua Google Drive)

```
1. Chọn khóa học trong "Khóa Học Của Tôi"
2. Tìm bài tập cần nộp
3. Kiểm tra hạn nộp (còn bao lâu)
4. Nhấp "📤 Nộp Bài Tập"
5. Chuyển sang submit-assignment.php
6. Xem thông tin bài tập, hạn nộp
7. Nhấp "Nộp Bài Tập" → Mở Google Drive
8. Trên Drive:
   - Tạo file (Word, PDF, v.v.)
   - Tải lên vào thư mục
   - Hoặc dán link tài liệu đã chia sẻ
9. Quay lại LMS (hoàn tất)
```

### 5️⃣ Hủy Ghi Danh & Quản Lý Khóa

```
1. Vào hồ sơ (public/profile.php)
2. Xem "Khóa Học Của Tôi"
3. Nếu muốn hủy: nhấp "Hủy Ghi Danh"
4. Xác nhận hủy (cảnh báo không thể khôi phục)
5. Hệ thống xóa bản ghi ghi danh
6. Email xác nhận hủy được gửi
7. Khóa biến mất khỏi danh sách
```

---

## 🚀 Yêu Cầu & Cài Đặt

### Điều Kiện Tiên Quyết

- PHP 8.2 trở lên
- MariaDB/MySQL 5.7+
- Máy chủ web (Apache/Nginx)
- JavaScript được bật (đối với xác thực client)
- Phiên (Session) được bật

### Dữ Liệu Cơ Sở Cần Thiết

- Bảng `nguoi_dung` với role 'student'
- Bảng `khoa_hoc` với thông tin khóa
- Bảng `dang_ky_khoa_hoc` để theo dõi ghi danh
- Bảng `bai_hoc` & `bai_tap` với nội dung
- Bảng `thanh_toan` (nếu có phí)

### Migration Cần Chạy

```sql
-- Thêm cột liên kết nộp bài
ALTER TABLE bai_tap ADD COLUMN duong_dan_nop VARCHAR(500)
DEFAULT NULL COMMENT 'Link nộp bài (Google Drive, OneDrive, ...)';
```

---

## 📋 Danh Sách Kiểm Tra Sinh Viên

### Lần Đầu Tiên

- [ ] Tạo tài khoản (public/auth/register.php)
- [ ] Đăng nhập với email & mật khẩu
- [ ] Xem bảng điều khiển (public/dashboard.php)
- [ ] Khám phá khóa học (public/courses/index.php)
- [ ] Ghi danh ít nhất một khóa
- [ ] Xem bài học trước tiên
- [ ] Nộp bài tập thử nghiệm
- [ ] Cập nhật hồ sơ (public/profile.php)

### Hàng Ngày / Hàng Tuần

- [ ] Kiểm tra các khóa học mới được ghi danh
- [ ] Xem bài học và ghi chú
- [ ] Nộp bài tập trước hạn
- [ ] Kiểm tra lịch sử thanh toán
- [ ] Xem thông báo từ giáo viên
- [ ] Cập nhật thông tin cế nhân nếu cần

---

## 💡 Mẹo & Thực Tiễn Tốt

- **Tạo Tài Khoản Mạnh:** Sử dụng mật khẩu độ dài 12+ ký tự, hỗn hợp chữ cái/số/ký tự đặc biệt
- **Ghi Danh Sớm:** Đừng đợi hạn nộp, ghi danh sớm để có thời gian học
- **Nộp Bài Đúng Hạn:** Hạn nộp bài quan trọng, nộp sớm để tránh quên
- **Google Drive:** Chia sẻ file/folder với quyền "Viewer" nếu giáo viên yêu cầu
- **Hanges Thường:** Kiểm tra thông báo từ giáo viên về thay đổi hạn nộp
- **Lưu Lại Bản Sao:** Lưu bản sao bài nộp cho mình để chuẩn bị thi

---

## 🔗 File & Thư Mục Liên Quan

- **Cấu hình:** `config/Database.php`
- **Kiểm tra quyền:** `public/auth/SessionHelper.php`
- **CSS:** `public/css/style.css`
- **JavaScript:** `public/js/script.js` (xác thực, thông báo)
- **Thư mục công khai:** `public/` (chứa tất cả)

---

## 🌟 Hỗ Trợ & Liên Hệ

Nếu gặp vấn đề:

- Kiểm tra email hộp thư rác (notificaiton)
- Liên hệ giáo viên qua LMS
- Có thể yêu cầu đặt lại mật khẩu
- Báo cáo lỗi cho quản trị viên

---

**Cập Nhật Lần Cuối:** Tháng 4 năm 2026
**Phiên Bản:** 2.0 (Hệ Thống Liên Kết Nộp Bài)
**Trạng Thái:** ✅ Sẵn Sàng - Đã Kiểm Tra
