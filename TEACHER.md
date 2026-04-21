# 📚 TÀI LIỆU MODULE GIÁO VIÊN - HỆ THỐNG QUẢN LÝ KHÓA HỌC

## 🎓 Trang Chính & Điều Hướng

### Điểm Vào

| File            | Đường Dẫn                  | Mục Đích                                              |
| --------------- | -------------------------- | ----------------------------------------------------- |
| `index.php`     | `public/teacher/index.php` | Trang chủ giáo viên với danh sách khóa học            |
| `dashboard.php` | `public/dashboard.php`     | Bảng thống kê tổng quan (sinh viên, bài tập, bài học) |
| `login.php`     | `public/teacher/login.php` | Đăng nhập tài khoản giáo viên                         |

---

## 🔐 Xác Thực & Phiên

### Quản Lý Phiên Làm Việc

```php
// Một số trang giáo viên:
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit();
}
```

**Chi Tiết Phiên:**

- Tên phiên: `teacher_session`
- Lưu giữ `user_id`, `role` = 'teacher'
- Hết hạn sau khoảng thời gian nhất định
- SessionHelper.php kiểm tra quyền hạn

### Đăng Nhập & Đăng Xuất

```
public/teacher/
├── login.php        → Biểu mẫu đăng nhập giáo viên (GET/POST)
└── [logout xử lý]   → Hủy phiên & quay lại trang chủ
```

---

## 📖 Quản Lý Bài Học

### Thư Mục Bài Học

```
public/teacher/
├── add_lesson.php       → Tạo bài học mới cho khóa (GET/POST)
├── edit_lesson.php      → Sửa nội dung bài học (GET/POST)
├── course.php          → Xem chi tiết khóa học & danh sách bài (GET)
└── index.php           → Liệt kê tất cả khóa học của giáo viên (GET)
```

### Công Nghệ & Dữ Liệu

- **Bảng dữ liệu:** `bai_hoc` (lessons)
- **Cột chính:** ma_bai_hoc, ma_khoa_hoc, tieu_de, noi_dung, thu_tu
- **Kiểm soát truy cập:** Giáo viên chỉ quản lý bài học của khóa được phân công

### Quy Trình Thêm Bài Học

```
1. Vào public/teacher/course.php
2. Chọn khóa học muốn thêm bài
3. Nhấp "➕ Thêm Bài Học"
4. Điền tiêu đề, nội dung biểu mẫu
5. Tệp add_lesson.php xử lý INSERT + kiểm tra
6. Bài học xuất hiện trong danh sách
```

---

## ✏️ Quản Lý Bài Tập

### Thư Mục Bài Tập

```
public/teacher/
├── add_assignment.php    → Tạo bài tập mới (GET/POST)
└── submissions.php       → Quản lý liên kết nộp bài (GET/POST) ⭐ MỚI
```

### Bảng Dữ Liệu Bài Tập

- **Bảng:** `bai_tap` (assignments)
- **Cột chính:** ma_bai_tap, ma_khoa_hoc, tieu_de, mo_ta, han_nop, duong_dan_nop
- **Cột mới:** `duong_dan_nop` - Liên kết nộp bài (Google Drive/OneDrive)

### Tạo Bài Tập (add_assignment.php)

```php
INSERT INTO bai_tap (ma_khoa_hoc, tieu_de, mo_ta, han_nop)
VALUES (?, ?, ?, ?)

// Các tham số:
$ma_khoa_hoc    → Mã khóa học
$tieu_de        → Tiêu đề bài tập
$mo_ta          → Mô tả chi tiết
$han_nop        → Hạn nộp (datetime)
```

### Quản Lý Liên Kết Nộp Bài (submissions.php) ⭐ MỚI

```
Chức Năng:
1. Xem danh sách bài tập của khóa học
2. Nhập liên kết Google Drive cho từng bài
3. Lưu liên kết vào cơ sở dữ liệu (duong_dan_nop)

Truy Cập:
GET  → Hiển thị danh sách bài tập + biểu mẫu nhập liên kết
POST → Xác thực & lưu liên kết (filter_var URL validation)

Xác Thực Liên Kết:
✓ Kiểm tra định dạng URL hợp lệ
✓ Đảm bảo liên kết có thể truy cập
✓ Lưu vào cơ sở dữ liệu thành cột duong_dan_nop
```

**Ví Dụ Cách Sử Dụng:**

```
1. Tạo bài tập: "Viết bài luận về AI"
2. Vào submissions.php
3. Tìm bài tập v.v.a.
4. Nhấp "Nhập Liên Kết"
5. Dán liên kết Google Drive:
   https://drive.google.com/drive/...
6. Nhấp "Lưu Liên Kết"
7. Sinh viên sẽ thấy liên kết nộp bài
```

---

## 👥 Quản Lý Sinh Viên trong Khóa

### Xem Sinh Viên Ghi Danh

```
public/teacher/course.php

Hiển Thị:
- Danh sách sinh viên đã ghi danh khóa
- Email, mã sinh viên, ngày ghi danh
- Trạng thái thanh toán (đã thanh toán/chưa)
```

### Tương Tác Sinh Viên

- Xem danh sách đầy đủ khi vào chi tiết khóa
- Liên hệ qua email nếu cần
- Theo dõi ghi danh mới

---

## 📁 Cơ Sở Dữ Liệu

### Công Nghệ & Bảo Mật

- **PHP 8.2** MySQLi với câu lệnh chuẩn bị
- **MariaDB/MySQL**
- **Truy vấn an toàn** chống SQL injection

### Các Bảng Chính Của Giáo Viên

| Bảng                   | Mục Đích               | Cột Quan Trọng             |
| ---------------------- | ---------------------- | -------------------------- |
| `khoa_hoc`             | Thông tin khóa học     | ma_khoa_hoc, ten_khoa_hoc  |
| `bai_hoc`              | Danh sách bài học      | ma_bai_hoc, noi_dung       |
| `bai_tap`              | Bài tập & liên kết nộp | ma_bai_tap, duong_dan_nop  |
| `phan_cong_giang_vien` | Phân công giáo viên    | ma_giang_vien, ma_khoa_hoc |
| `dang_ky_khoa_hoc`     | Sinh viên ghi danh     | ma_sinh_vien, ma_khoa_hoc  |
| `thanh_toan`           | Thông tin thanh toán   | ma_sinh_vien, so_tien      |

---

## 🎨 Giao Diện & Kiểu Dáng

### Tệp CSS & Bố Cục

- **CSS chính:** `public/css/style.css`
- **Responsive:** Tự động thích ứng với màn hình di động
- **Màu sắc:** Gradient xanh lá & tím cho tiêu đề
- **Form:** Ngo ngang đầu vào có xác thực

### Các Thành Phần UI

- Thanh nav với tên khóa học được chọn
- Thẻ bài học hiển thị tiêu đề & ngày cập nhật
- Nút hành động (sửa, xóa, thêm)
- Cảnh báo thành công/lỗi màu xanh đỏ
- Biểu mẫu modal hoặc trang riêng

---

## 🔄 Kiểm Soát Truy Cập & Bảo Mật

### Xác Thực Khóa Học

```php
// Mỗi yêu cầu kiểm tra:
1. Giáo viên đăng nhập? (teacher_session)
2. Giáo viên được phân công khóa này?
   (SELECT COUNT(*) FROM phan_cong_giang_vien
    WHERE ma_giang_vien = ? AND ma_khoa_hoc = ?)
3. Khóa học tồn tại? (SELECT FROM khoa_hoc)
```

### Lỗi Truy Cập

- **403 Forbidden:** Giáo viên không được phân công khóa
- **401 Unauthorized:** Chưa đăng nhập giáo viên
- **404 Not Found:** Khóa học không tồn tại

---

## 📊 Các Quy Trình Chính

### 1️⃣ Bắt Đầu Dạy Khóa Mới

```
1. Đăng nhập public/teacher/login.php
2. Vào public/teacher/index.php
3. Xem danh sách khóa được phân công
4. Nhấp khóa muốn dạy → public/teacher/course.php
5. Xem danh sách bài học cũ (nếu có)
6. Bắt đầu tạo bài
```

### 2️⃣ Tạo Bài Học

```
1. Vào public/teacher/course.php (khóa cụ thể)
2. Nhấp "➕ Thêm Bài Học"
3. Điền tiêu đề + nội dung
4. Chọn thứ tự bài trong khóa
5. Nhấp "Tạo Bài Học"
6. Kiểm tra bài xuất hiện trong danh sách
```

### 3️⃣ Tạo & Quản Lý Bài Tập (Hệ Thống Liên Kết)

```
1. Vào public/teacher/course.php
2. Nhấp "✏️ Bài Tập" hoặc tab assignment
3. Nhấp "➕ Thêm Bài Tập"
4. Điền tiêu đề, mô tả, hạn nộp
5. Lưu bài tập
6. Vào public/teacher/submissions.php
7. Tìm bài tập vừa tạo
8. Nhập liên kết Google Drive:
   https://drive.google.com/...
9. Nhấp "Lưu Liên Kết"
10. Sinh viên sẽ thấy nút nộp bài với liên kết này
```

### 4️⃣ Theo Dõi Sinh Viên & Ghi Danh

```
1. Vào public/teacher/course.php
2. Tab "Sinh Viên" hoặc "Ghi Danh"
3. Xem danh sách sinh viên tham gia
4. Kiểm tra trạng thái thanh toán
5. Liên hệ nếu sinh viên chưa hoàn thành
```

---

## 🔗 Kiến Trúc Nộp Bài (Hệ Thống MỚI)

### Loại Bỏ Tệp Tải Lên (Đã Cũ)

❌ Không còn xử lý tệp server-side
❌ Không còn thư mục tải lên trên máy chủ
❌ Không còn xảy ra lỗi MIME type

### Hệ Thống Liên Kết MỚI (Hiện Tại)

✅ Giáo viên quản lý liên kết Google Drive
✅ Sinh viên nhấp liên kết để nộp bài
✅ Dữ liệu lưu trong cơ sở dữ liệu
✅ Không yêu cầu xử lý tệp phức tạp

### Luồng Dữ Liệu

```
Giáo Viên Nhập Liên Kết
         ↓
   (submissions.php xác thực)
         ↓
   UPDATE bai_tap SET duong_dan_nop = ?
         ↓
     Lưu Cơ Sở Dữ Liệu
         ↓
Sinh Viên Xem Bài Tập
         ↓
   Nhấp Nút "Nộp Bài"
         ↓
   Chuyển hướng → Google Drive
         ↓
  Nộp Bài Trên Drive
```

---

## 📝 Xác Thực & Xử Lý Lỗi

### Xác Thực Biểu Mẫu

- Kiểm tra các trường bắt buộc không trống
- Tiêu đề bài không có HTML độc hại
- Hạn nộp phải là ngày/giờ hợp lệ
- Liên kết phải là URL đúng định dạng

### Xử Lý Lỗi

```php
// Nếu chuẩn bị câu lệnh thất bại:
if (!$stmt = $conn->prepare($query)) {
    die("Lỗi chuẩn bị: " . $conn->error);
}

// Nếu ràng buộc duy nhất bị vi phạm:
if ($conn->errno === 1062) {
    echo "Bài tập hoặc khóa học đã tồn tại!";
}
```

---

## 🚀 Yêu Cầu & Cài Đặt

### Điều Kiện Tiên Quyết

- PHP 8.2 trở lên
- MariaDB/MySQL 5.7+
- Máy chủ web (Apache/Nginx)
- Phiên (Session) được bật
- Tài khoản Google Drive (tùy chọn, nếu sử dụng Drive)

### Dữ Liệu Cơ Sở

- Bảng `bai_hoc` với cột: ma_bai_hoc, ma_khoa_hoc, tieu_de, noi_dung
- Bảng `bai_tap` với cột: ma_bai_tap, ma_khoa_hoc, tieu_de, mo_ta, han_nop, duong_dan_nop
- Bảng `phan_cong_giang_vien` để phân quyền

### Chạy Migration

```sql
ALTER TABLE bai_tap ADD COLUMN duong_dan_nop VARCHAR(500)
DEFAULT NULL COMMENT 'Link nộp bài (Google Drive, OneDrive, ...)';
```

---

## 📋 Danh Sách Kiểm Tra Giáo Viên

### Lần Đầu Tiên

- [ ] Xác nhận được phân công khóa học
- [ ] Đăng nhập thành công tài khoản giáo viên
- [ ] Xem danh sách khóa trong index.php
- [ ] Vào chi tiết khóa (course.php)
- [ ] Tạo bài học đầu tiên
- [ ] Tạo bài tập đầu tiên
- [ ] Thêm liên kết nộp bài

### Hàng Ngày

- [ ] Kiểm tra bài học mới được tạo
- [ ] Cập nhật liên kết nộp bài nếu cần
- [ ] Xem danh sách sinh viên ghi danh
- [ ] Kiểm tra thông báo sinh viên mới
- [ ] Cập nhật nội dung bài học

---

## 💡 Mẹo & Thực Tiễn Tốt

- **Sắp xếp bài học:** Dùng thứ tự để tổ chức logic
- **Mô tả rõ:** Viết mô tả bài tập chi tiết giúp sinh viên hiểu
- **Hạn nộp hợp lý:** Cân nhân công việc của sinh viên
- **Liên kết Google Drive:** Chia sẻ với quyền "View" hoặc "Comment"
- **Giao tiếp:** Thông báo hạn nộp & yêu cầu sửa rõ ràng

---

## 🔗 File & Thư Mục Liên Quan

- **Cấu hình:** `config/Database.php`
- **Kiểm tra quyền:** `public/auth/SessionHelper.php`
- **CSS chung:** `public/css/style.css`
- **Xác thực sinh viên:** `dang_ky_khoa_hoc` table

---

**Cập Nhật Lần Cuối:** Tháng 4 năm 2026
**Phiên Bản:** 2.0 (Hệ Thống Liên Kết Nộp Bài)
**Trạng Thái:** ✅ Sẵn Sàng - Đã Kiểm Tra
