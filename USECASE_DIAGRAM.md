# 📊 USE CASE DIAGRAM - LMS SYSTEM

## 1️⃣ LMS ADMIN - QUẢN TRỊ HỆ THỐNG

```
                              ┌─────────────────────────┐
                              │   👨‍💼 ADMIN              │
                              └────────────┬────────────┘
                                           │
                        ┌──────────────────┴──────────────────┐
                        │                                     │
              ┌─────────▼─────────┐              ┌────────────▼──────────┐
              │ 1. Vào trang      │              │ 2. Chọn "Quản lý     │
              │    Quản trị       │              │    khóa học"         │
              │    hệ thống       │              │                      │
              └─────────┬─────────┘              └────────────┬──────────┘
                        │                                     │
                        └──────────────────┬──────────────────┘
                                           │
                              ┌────────────▼──────────────┐
                              │ 3. Hiển thị danh sách    │
                              │    tất cả khóa học       │
                              └────────────┬──────────────┘
                                           │
                        ┌──────────────────┴──────────────────┐
                        │                                     │
              ┌─────────▼──────────────┐   ┌────────────────▼──────────┐
              │ 4.1 Tạo khóa học      │   │ 4.2 Sửa thông tin khóa   │
              │ (nhập mã, tên, ...)   │   │     học                   │
              └────────────┬───────────┘   └────────────┬──────────────┘
                           │                            │
              ┌────────────▼──────────────┐   ┌─────────▼───────────────┐
              │ 4.3 Xóa khóa học        │   │ 4.4 Phân công giáo      │
              │ (xác nhận)               │   │     viên                 │
              └────────────┬──────────────┘   └────────────┬────────────┘
                           │                               │
                           └──────────────┬────────────────┘
                                          │
                           ┌──────────────▼────────────┐
                           │ 5. Quản lý người dùng    │
                           │    (Tạo, sửa, xóa)       │
                           └──────────────┬────────────┘
                                          │
                           ┌──────────────▼────────────┐
                           │ 6. Xem thống kê hệ       │
                           │    thống (Dashboard)      │
                           └──────────────┬────────────┘
                                          │
                           ┌──────────────▼────────────┐
                           │ 7. Hoàn tất quản lý       │
                           │    (Đăng xuất)            │
                           └──────────────────────────┘
```

---

## 2️⃣ LMS TEACHER - QUẢN LÝ BÀI HỌC VÀ BÀI TẬP

```
                          ┌──────────────────────┐
                          │  👨‍🏫 TEACHER           │
                          └────────────┬─────────┘
                                       │
                          ┌────────────▼──────────┐
                          │ 1. Đăng nhập hệ      │
                          │    thống              │
                          └────────────┬──────────┘
                                       │
                          ┌────────────▼──────────┐
                          │ 2. Xem danh sách     │
                          │    khóa học được     │
                          │    phân công          │
                          └────────────┬──────────┘
                                       │
                   ┌───────────────────┴───────────────────┐
                   │                                       │
         ┌─────────▼─────────────┐      ┌────────────────▼──────────┐
         │ 3.1 Tạo bài học      │      │ 3.2 Tạo bài tập          │
         │ (Tiêu đề, nội dung)  │      │ (Tiêu đề, mô tả, hạn)    │
         └────────────┬──────────┘      └────────────┬──────────────┘
                      │                              │
         ┌────────────▼──────────┐      ┌────────────▼──────────────┐
         │ 3.3 Sửa bài học      │      │ 3.4 Đặt liên kết nộp     │
         │ (Cập nhật nội dung)  │      │ (Đặt liên kết nộp)       │
         └────────────┬──────────┘      └────────────┬──────────────┘
                      │                              │
         ┌────────────▼──────────┐      ┌────────────▼──────────────┐
         │ 3.5 Xóa bài học      │      │ 3.6 Xóa bài tập          │
         │ (Xác nhận)            │      │ (Xác nhận)                │
         └────────────┬──────────┘      └────────────┬──────────────┘
                      │                              │
                      └───────────────┬──────────────┘
                                      │
                      ┌───────────────▼───────────┐
                      │ 4. Xem danh sách sinh     │
                      │    viên đã đăng ký        │
                      └───────────────┬───────────┘
                                      │
                      ┌───────────────▼───────────┐
                      │ 5. Cập nhật hồ sơ        │
                      │    cá nhân                │
                      └───────────────┬───────────┘
                                      │
                      ┌───────────────▼───────────┐
                      │ 6. Hoàn tất              │
                      │    (Đăng xuất)            │
                      └───────────────────────────┘
```

---

## 3️⃣ LMS STUDENT - ĐỀ HOÀN TẤP VÀ HỌC TẬP

```
                          ┌──────────────────────┐
                          │  👨‍🎓 STUDENT         │
                          └────────────┬─────────┘
                                       │
                          ┌────────────▼──────────┐
                          │ 1. Truy cập hệ       │
                          │    thống              │
                          └────────────┬──────────┘
                                       │
                          ┌────────────▼──────────┐
                          │ 2. Đăng nhập         │
                          │ (Tài khoản do admin  │
                          │  tạo)                │
                          └────────────┬──────────┘
                                      │
                      ┌───────────────▼───────────────┐
                      │ 3. Xem danh sách khóa học    │
                      │    có sẵn                     │
                      └───────────────┬───────────────┘
                                      │
                      ┌───────────────▼───────────────┐
                      │ 4. Xem chi tiết khóa học     │
                      │    (Mô tả, giáo viên)        │
                      └───────────────┬───────────────┘
                                      │
                      ┌───────────────▼───────────────┐
                      │ 5. Đăng ký khóa học          │
                      │ (Chọn kênh thông báo)        │
                      └───────────────┬───────────────┘
                                      │
                      ┌───────────────▼───────────────┐
                      │ 6. Truy cập khóa học         │
                      │    (Xem bài học)             │
                      └───────────────┬───────────────┘
                                      │
                  ┌───────────────────┴──────────────────┐
                  │                                      │
        ┌─────────▼──────────────┐      ┌───────────────▼──────────┐
        │ 7.1 Xem danh sách     │      │ 7.2 Nộp bài tập          │
        │     bài học            │      │                          │
        └────────────┬───────────┘      └───────────────┬──────────┘
                     │                                  │
        ┌────────────▼──────────────┐   ┌──────────────▼─────────┐
        │ 7.3 Đọc nội dung bài     │   │ 7.4 Xem trạng thái nộp│
        │     học                   │   │ (Đã nộp/Chưa nộp)     │
        └────────────┬──────────────┘   └──────────────┬─────────┘
                     │                                │
                     └───────────────┬────────────────┘
                                     │
                     ┌───────────────▼──────────────┐
                     │ 8. Hủy đăng ký khóa học    │
                     │ (Xác nhận)                  │
                     └───────────────┬──────────────┘
                                     │
                     ┌───────────────▼──────────────┐
                     │ 9. Cập nhật hồ sơ cá nhân   │
                     └───────────────┬──────────────┘
                                     │
                     ┌───────────────▼──────────────┐
                     │ 10. Hoàn tất              │
                     │ (Đăng xuất)                │
                     └────────────────────────────┘
```

---

## 📋 MERMAID USE CASE DIAGRAMS

### ADMIN USECASE DIAGRAM

```mermaid
graph TB
    Admin["👨‍💼 ADMIN"]

    Admin --> UC1["Quản lý khóa học"]
    Admin --> UC2["Quản lý người dùng"]
    Admin --> UC3["Xem Dashboard"]

    UC1 --> UC1A["Tạo khóa học"]
    UC1 --> UC1B["Sửa khóa học"]
    UC1 --> UC1C["Xóa khóa học"]
    UC1 --> UC1D["Phân công giáo viên"]

    UC2 --> UC2A["Tạo người dùng"]
    UC2 --> UC2B["Sửa thông tin"]
    UC2 --> UC2C["Xóa người dùng"]
    UC2 --> UC2D["Reset mật khẩu"]

    UC3 --> UC3A["Xem thống kê"]
    UC3 --> UC3B["Xem báo cáo"]

    System["🔧 Hệ thống"]
    UC1 -.->|Database| System
    UC2 -.->|Database| System
    UC3 -.->|Database| System
```

### TEACHER USECASE DIAGRAM

```mermaid
graph TB
    Teacher["👨‍🏫 TEACHER"]

    Teacher --> UC1["Quản lý bài học"]
    Teacher --> UC2["Quản lý bài tập"]
    Teacher --> UC3["Xem danh sách sinh viên"]
    Teacher --> UC4["Cập nhật hồ sơ"]

    UC1 --> UC1A["Tạo bài học"]
    UC1 --> UC1B["Sửa bài học"]
    UC1 --> UC1C["Xóa bài học"]

    UC2 --> UC2A["Tạo bài tập"]
    UC2 --> UC2B["Đặt liên kết nộp"]
    UC2 --> UC2C["Xóa bài tập"]

    UC3 --> UC3A["Xem danh sách"]
    UC3 --> UC3B["Xem chi tiết"]

    UC4 --> UC4A["Sửa thông tin"]
    UC4 --> UC4B["Đổi mật khẩu"]

    System["🔧 Hệ thống"]
    UC1 -.->|Database| System
    UC2 -.->|Drive Link| System
    UC3 -.->|Database| System
    UC4 -.->|Database| System
```

### STUDENT USECASE DIAGRAM

```mermaid
graph TB
    Student["👨‍🎓 STUDENT"]

    Student --> UC1["Đăng nhập"]
    Student --> UC2["Duyệt khóa học"]
    Student --> UC3["Đăng ký khóa học"]
    Student --> UC4["Truy cập khóa học"]
    Student --> UC5["Quản lý hồ sơ"]

    UC1 --> UC1A["Nhập tài khoản & mật khẩu"]
    UC1 --> UC1B["Vào Dashboard"]

    UC2 --> UC2A["Xem danh sách"]
    UC2 --> UC2B["Xem chi tiết"]

    UC3 --> UC3A["Chọn kênh thông báo"]
    UC3 --> UC3B["Xác nhận đăng ký"]

    UC4 --> UC4A["Xem bài học"]
    UC4 --> UC4B["Nộp bài tập"]
    UC4 --> UC4C["Xem trạng thái"]
    UC4 --> UC4D["Hủy đăng ký"]

    UC5 --> UC5A["Sửa thông tin"]
    UC5 --> UC5B["Đổi mật khẩu"]

    System["🔧 Hệ thống"]
    UC1 -.->|Database| System
    UC2 -.->|Database| System
    UC3 -.->|Notification| System
    UC4 -.->|Database| System
    UC5 -.->|Database| System
```

---

## 🔄 COMPLETE SYSTEM FLOW

```mermaid
graph TB
    Admin["👨‍💼 ADMIN"]
    Teacher["👨‍🏫 TEACHER"]
    Student["👨‍🎓 STUDENT"]
    System["🔧 HỆ THỐNG"]

    Admin -->|1. Tạo khóa học| System
    Admin -->|2. Phân công| Teacher

    Teacher -->|3. Tạo bài học & bài tập| System
    Teacher -->|4. Đặt liên kết nộp| System

    Student -->|5. Xem khóa học| System
    Student -->|6. Đăng ký| System
    Student -->|7. Truy cập bài học| System
    Student -->|8. Nộp bài tập| System

    System -->|Notifications| Student
    System -->|Data| Admin
    System -->|Data| Teacher

    style Admin fill:#87CEEB
    style Teacher fill:#90EE90
    style Student fill:#FFB6C1
    style System fill:#DDA0DD
```

---

## 📊 DETAILED FLOW COMPARISON

### ADMIN WORKFLOW

```
Đăng nhập
   ↓
Xem Dashboard
   ↓
Quản lý Khóa học
   ├─ Tạo
   ├─ Sửa
   ├─ Xóa
   └─ Phân công Giáo viên
   ↓
Quản lý Người dùng
   ├─ Tạo
   ├─ Sửa
   ├─ Xóa
   └─ Reset Mật khẩu
   ↓
Xem Thống kê
   ↓
Đăng xuất ✓
```

### TEACHER WORKFLOW

```
Đăng nhập
   ↓
Xem Khóa học được phân công
   ↓
Tạo Nội dung
   ├─ Bài học (Tiêu đề, Nội dung)
   └─ Bài tập (Tiêu đề, Mô tả, Hạn nộp)
   ↓
Đặt Liên kết Nộp
   ├─ External Link
   └─ OneDrive
   ↓
Xem Sinh viên đã đăng ký
   ↓
Đăng xuất ✓
```

### STUDENT WORKFLOW

```
Đăng nhập (Tài khoản do admin tạo)
   ↓
Xem Danh sách Khóa học
   ├─ Duyệt
   └─ Xem chi tiết
   ↓
Đăng ký Khóa học
   ├─ Chọn kênh thông báo
   └─ Xác nhận
   ↓
Truy cập Khóa học
   ├─ Xem Bài học
   ├─ Xem Bài tập
   ├─ Nộp Bài tập
   └─ Xem Trạng thái
   ↓
Hủy Đăng ký (nếu cần)
   ↓
Đăng xuất ✓
```

---

## 🎯 KEY USE CASES SUMMARY

| Role        | Main Tasks                                                                               | Tools                     | Output                               |
| ----------- | ---------------------------------------------------------------------------------------- | ------------------------- | ------------------------------------ |
| **ADMIN**   | • Create/Edit/Delete Courses<br>• Assign Teachers<br>• Manage Users<br>• View Statistics | Database                  | Course assignments<br>System reports |
| **TEACHER** | • Create Lessons<br>• Create Assignments<br>• Set submission links<br>• Monitor students | Database<br>External Link | Course content<br>Student tracking   |
| **STUDENT** | • Login<br>• Browse courses<br>• Enroll<br>• Submit assignments                          | Database<br>Notifications | Learning progress<br>Submissions     |

---

**Document Version:** 1.0  
**Created:** April 2026  
**System:** LMS (Learning Management System)
