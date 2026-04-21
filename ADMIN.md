# 📋 TÀI LIỆU MODULE QUẢN TRỊ VIÊN (ADMIN) - HỆ THỐNG QUẢN LÝ KHÓA HỌC

## 📊 Bảng Điều Khiển & Điều Hướng Quản Trị

### Điểm Vào

| File            | Đường Dẫn                    | Mục Đích                                                 |
| --------------- | ---------------------------- | -------------------------------------------------------- |
| `index.php`     | `public/admin/index.php`     | Trang chủ quản trị với thanh điều hướng                  |
| `dashboard.php` | `public/admin/dashboard.php` | Bảng thống kê tổng quan (khóa học, ghi danh, người dùng) |

---

## 🔐 Xác Thực & Đăng Nhập

### Quản Lý Phiên Làm Việc

```
public/admin/auth/
├── login.php          → Form đăng nhập quản trị (GET/POST)
├── register.php       → Tạo tài khoản quản trị mới (GET/POST)
├── logout.php         → Đăng xuất & hủy phiên (GET)
└── user.php          → Model người dùng để xác thực
```

**Chi Tiết Quan Trọng:**

- Tên phiên: `admin_session`
- Kiểm tra vai trò admin trước khi cho phép truy cập
- Mã hóa mật khẩu & xác minh an toàn

---

## 👥 Quản Lý Tài Khoản Người Dùng

### Xóa & Đặt Lại Mật Khẩu

```
public/admin/actions/
├── delete_student.php     → Xóa tài khoản sinh viên/quản trị (GET/POST)
└── reset_password.php     → Đặt lại mật khẩu người dùng (GET/POST)
```

### Trang Quản Trị Hoạt Động Người Dùng

```
public/admin/pages/
├── create_account.php     → Tạo tài khoản người dùng mới (GET/POST)
├── edit_student.php       → Chỉnh sửa hồ sơ sinh viên (GET/POST)
├── student.php           → Trang quản lý sinh viên (GET)
└── teacher.php           → Trang quản lý giáo viên (GET)
```

### Các Model Dữ Liệu Người Dùng

```
public/admin/model/
├── student.php          → Model dữ liệu sinh viên
├── lecturer.php         → Model giáo viên/giảng viên
└── class.php           → Model lớp học/nhóm
```

---

## 📚 Quản Lý Khóa Học

### Các Hoạt Động Chính

```
public/admin/actions/
├── create_course.php    → Tạo khóa học mới (GET/POST)
├── edit_course.php      → Sửa thông tin khóa học (GET/POST)
└── delete_course.php    → Xóa khóa học + liên kết (GET)
```

**Các Thông Tin Quản Lý:**

- Mã khóa học, tên khóa học, mô tả
- Ngày bắt đầu & ngày kết thúc
- Giới hạn số sinh viên ghi danh

### Trang Quản Lý Khóa Học

```
public/admin/pages/
├── course.php          → Trang quản lý khóa học chính (GET)
└── assign_teachers.php → Phân công giáo viên cho khóa học (GET/POST)
```

### Mô Hình & Biểu Mẫu Khóa Học

```
public/admin/model/
└── course.php         → Các thao tác dữ liệu khóa học

public/admin/views/
└── forrm_course.php   → Mẫu biểu mẫu khóa học (tái sử dụng)
```

### Liệt Kê Sinh Viên

```
public/admin/views/
└── list_student.php   → Hiển thị danh sách sinh viên & ghi danh (GET)
```

---

## 💳 Quản Lý Thanh Toán & Ghi Danh

### Xử Lý Thanh Toán

```
public/admin/actions/
└── confirm_payment.php    → Xác nhận thanh toán sinh viên (POST)

public/admin/pages/
└── payment_confirmation.php → Xem xét & phê duyệt thanh toán (GET/POST)
```

**Tính Năng:**

- Xác minh thanh toán từ sinh viên
- Kích hoạt ghi danh sau thanh toán thành công
- Lưu lịch sử giao dịch

---

## 🔄 Cơ Sở Dữ Liệu

### Công Nghệ Sử Dụng

- **PHP 8.2** với MySQLi (câu lệnh chuẩn bị - an toàn SQL injection)
- **Cơ sở dữ liệu MariaDB**
- **Quản lý phiên** (admin_session)

### Các Bảng Chính

- `nguoi_dung` - Người dùng (sinh viên, giáo viên, quản trị)
- `khoa_hoc` - Thông tin khóa học
- `dang_ky_khoa_hoc` - Ghi danh sinh viên vào khóa
- `thanh_toan` - Thông tin thanh toán
- `bai_tap` - Bài tập/assignment
- `bai_hoc` - Bài học/lessons
- `phan_cong_giang_vien` - Phân công giáo viên

---

## 📱 Kiểm Soát Truy Cập & Bảo Mật

### Xác Thực Phiên Làm Việc

```php
// Mỗi trang quản trị bao gồm:
session_name('admin_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: auth/login.php');
    exit();
}
```

### Kiểm Tra Quyền Hạn

- Chỉ tài khoản quản trị mới truy cập được thư mục `admin/`
- Các hoạt động trên khóa học được xác minh quyền
- Xóa người dùng yêu cầu xác nhận từ quản trị

---

## 🎨 Giao Diện & Kiểu Dáng

### CSS & Responsive Design

- Tệp CSS chính: `public/css/style.css`
- Bố cục lưới đáp ứng (responsive)
- Tiêu đề với gradient màu
- Form với xác thực trực tuyến

### Các Thành Phần UI

- Thanh điều hướng sidebar
- Thẻ thống kê bảng điều khiển
- Bảng dữ liệu có nút hành động
- Cửa sổ xác nhận modal
- Thông báo cảnh báo (thành công/lỗi)

---

## 📊 Các Quy Trình Quản Trị Chính

### 1️⃣ Tạo Khóa Học Mới

```
1. Vào admin/pages/course.php
2. Nhấp "Tạo Khóa Học"
3. Điền biểu mẫu (mã, tên, ngày, mô tả)
4. Biểu mẫu xác thực ở admin/views/forrm_course.php
5. Lưu vào cơ sở dữ liệu (INSERT INTO khoa_hoc)
```

### 2️⃣ Phân Công Giáo Viên Cho Khóa Học

```
1. Vào admin/pages/assign_teachers.php
2. Chọn khóa học & giáo viên muốn phân công
3. Hệ thống kiểm tra nếu giáo viên đã được phân công
4. Lưu vào bảng phan_cong_giang_vien
5. Giáo viên có thể bắt đầu dạy
```

### 3️⃣ Quản Lý Tài Khoản Sinh Viên

```
1. Vào admin/pages/student.php
2. Tạo tài khoản: admin/pages/create_account.php
3. Sửa thông tin: admin/pages/edit_student.php
4. Xóa tài khoản: admin/actions/delete_student.php
5. Tất cả thao tác lưu giám sát
```

### 4️⃣ Xử Lý Thanh Toán Sinh Viên

```
1. Vào admin/pages/payment_confirmation.php
2. Xem danh sách thanh toán chờ xử lý
3. Kiểm tra thông tin thanh toán
4. Nhấp "Xác Nhận" → admin/actions/confirm_payment.php
5. Sinh viên được kích hoạt ghi danh
```

---

## 📝 Xác Thực Biểu Mẫu

### Xác Thực Phía Máy Chủ (An Toàn)

- Kiểm tra các trường bắt buộc không trống
- Xác thực định dạng email hợp lệ
- Kiểm tra độ mạnh mật khẩu
- Kiểm tra ràng buộc duy nhất (mã khóa học, email không trùng)

### Xử Lý Lỗi

- Thông báo lỗi tùy chỉnh cho người dùng
- Ghi nhật ký lỗi cơ sở dữ liệu an toàn
- Hiển thị lỗi thân thiện với người dùng
- Rollback giao dịch nếu thất bại

---

## 🔗 File & Thư Mục Liên Quan

- **Cấu Hình:** `config/Database.php` - Kết nối cơ sở dữ liệu
- **Xác Thực:** `public/auth/SessionHelper.php` - Kiểm tra quyền
- **Ghi Nhật Ký:** thư mục `logs/` - Lưu hoạt động
- **CSS:** `public/css/style.css` - Kiểu dáng chung

---

## ⚙️ Yêu Cầu & Cài Đặt

### Điều Kiện Tiên Quyết

- PHP 8.2 trở lên
- MariaDB hoặc MySQL 5.7+
- Máy chủ web (Apache hoặc Nginx)
- Hỗ trợ phiên (session) được bật

### Cơ Sở Dữ Liệu

- Chạy tất cả migrations trong thư mục `migrations/`
- Tạo tất cả bảng: khoa_hoc, nguoi_dung, dang_ky_khoa_hoc, v.v.
- Cấp quyền truy cập cho người dùng DB

---

## 🚀 Danh Sách Kiểm Tra Quản Trị

### Các Hoạt Động Hàng Ngày

- [ ] Tạo khóa học với mã duy nhất
- [ ] Đăng ký tài khoản giáo viên & sinh viên
- [ ] Phân công giáo viên cho các khóa học
- [ ] Quản lý ghi danh sinh viên
- [ ] Xử lý & xác nhận thanh toán
- [ ] Đặt lại mật khẩu khi sinh viên yêu cầu
- [ ] Giám sát hoạt động hệ thống

---

## 💡 Mẹo Sử Dụng

- **Backup dữ liệu:** Thực hiện thường xuyên trước khi xóa
- **Kiểm tra quyền:** Luôn xác minh người dùng trước khi thay đổi
- **Lưu nhật ký:** Tất cả hoạt động được ghi lại trong logs
- **Test trước:** Kiểm tra khóa học đã tạo trước khi công bố

---

**Cập Nhật Lần Cuối:** Tháng 4 năm 2026
**Phiên Bản:** 1.0
**Trạng Thái:** ✅ Sẵn Sàng Sản Xuất
