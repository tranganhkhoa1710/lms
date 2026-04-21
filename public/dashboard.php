<?php
session_name('student_session');
session_start();

// Kiểm tra sinh viên đã đăng nhập
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

require_once __DIR__ . '/../config/Database.php';

$db = new Database();
$conn = $db->connect();  // lấy mysqli connection

$fullname = $_SESSION['fullname'] ?? $_SESSION['admin_name'] ?? 'Người dùng';

$user_data = [];
$total_hocvien   = 0;
$total_giangvien = 0;
$total_khoahoc   = 0;
$total_lop       = 0;

try {
    if ($role === 'admin') {
        $stmt = $conn->prepare("SELECT ten_dang_nhap, ten_admin, vai_tro FROM nguoi_quan_tri WHERE ma_admin = ? AND hoat_dong = 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc() ?: [];

        // Thống kê admin
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM nguoi_dung WHERE vai_tro = 'Student'");
        $total_hocvien = $res ? $res->fetch_assoc()['cnt'] : 0;

        $res = $conn->query("SELECT COUNT(*) AS cnt FROM nguoi_dung WHERE vai_tro = 'Teacher'");
        $total_giangvien = $res ? $res->fetch_assoc()['cnt'] : 0;

        $res = $conn->query("SELECT COUNT(*) AS cnt FROM khoa_hoc");
        $total_khoahoc = $res ? $res->fetch_assoc()['cnt'] : 0;

        $res = $conn->query("SELECT COUNT(*) AS cnt FROM dang_ky_khoa_hoc WHERE trang_thai = 'Active'");
        $total_lop = $res ? $res->fetch_assoc()['cnt'] : 0;

    } elseif ($role === 'teacher') {
        $stmt = $conn->prepare("SELECT ho_ten, email, so_dien_thoai FROM nguoi_dung WHERE ma_nguoi_dung = ? AND vai_tro = 'Teacher'");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc() ?: [];

        // Khóa học đang dạy
        $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM khoa_hoc WHERE tao_boi = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $total_khoahoc = $row['cnt'] ?? 0;

        // Tổng học viên đã đăng ký khóa học của giảng viên này
        $stmt = $conn->prepare("
            SELECT COUNT(DISTINCT e.ma_nguoi_dung) AS cnt
            FROM dang_ky_khoa_hoc e
            INNER JOIN khoa_hoc c ON e.ma_khoa_hoc = c.ma_khoa_hoc
            WHERE c.tao_boi = ? AND e.trang_thai = 'Active'
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $total_hocvien = $row['cnt'] ?? 0;

    } else { // student
        $stmt = $conn->prepare("
            SELECT ho_ten, email, so_dien_thoai, tao_luc
            FROM nguoi_dung 
            WHERE ma_nguoi_dung = ? AND vai_tro = 'Student'
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc() ?: [];

        // Số khóa học đã tham gia
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM dang_ky_khoa_hoc
            WHERE ma_nguoi_dung = ? AND trang_thai = 'Active'
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $total_khoahoc = $row['cnt'] ?? 0;
    }

} catch (Exception $e) {
    // Trong dev có thể hiển thị lỗi, production thì log và redirect hoặc thông báo thân thiện
    echo "<div style='color:red; padding:20px;'>Lỗi hệ thống: " . htmlspecialchars($e->getMessage()) . "</div>";
    // exit; // tùy bạn có muốn dừng hay không
}

// Không cần disconnect thủ công ở đây (mysqli tự đóng khi script kết thúc)
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>LMS</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="courses/" class="nav-link">Khóa học</a>
                
                <?php if ($role === 'student'): ?>
                <a href="enrollments/" class="nav-link">Khóa học của tôi</a>
                <?php endif; ?>

                <?php if ($role === 'admin'): ?>
                <a href="users/" class="nav-link">Quản lý người dùng</a>
                <a href="admin/courses/" class="nav-link">Quản lý khóa học</a>
                <?php endif; ?>

                <?php if ($role === 'teacher'): ?>
                <a href="teacher/courses/" class="nav-link">Khóa học của tôi</a>
                <a href="teacher/materials/" class="nav-link">Tài liệu & Bài tập</a>
                <?php endif; ?>

                <a href="profile.php" class="nav-link">Hồ sơ cá nhân</a>
                <a href="auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Dashboard</h1>
                <p>Xin chào, <?= htmlspecialchars($fullname) ?></p>
            </div>

            <div class="content">
                <div class="stats-container">
                    <?php if ($role === 'admin'): ?>
                        <div class="stat-card">
                            <h3>Tổng học viên</h3>
                            <p class="stat-number"><?= number_format($total_hocvien) ?></p>
                        </div>
                        <div class="stat-card">
                            <h3>Tổng giảng viên</h3>
                            <p class="stat-number"><?= number_format($total_giangvien) ?></p>
                        </div>
                        <div class="stat-card">
                            <h3>Tổng khóa học</h3>
                            <p class="stat-number"><?= number_format($total_khoahoc) ?></p>
                        </div>
                        <div class="stat-card">
                            <h3>Tổng lớp học</h3>
                            <p class="stat-number"><?= number_format($total_lop) ?></p>
                        </div>

                    <?php elseif ($role === 'teacher'): ?>
                        <div class="stat-card">
                            <h3>Khóa học đang dạy</h3>
                            <p class="stat-number"><?= number_format($total_khoahoc) ?></p>
                        </div>
                        <div class="stat-card">
                            <h3>Tổng học viên</h3>
                            <p class="stat-number"><?= number_format($total_hocvien) ?></p>
                        </div>

                    <?php else: // student ?>
                        <div class="stat-card">
                            <h3>Khóa học đã tham gia</h3>
                            <p class="stat-number"><?= number_format($total_khoahoc) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dashboard-info">
                    <h3>Thông tin tài khoản</h3>
                    <div class="info-box">
                        <?php if ($role === 'admin'): ?>
                            <p><strong>Tài khoản:</strong> <?= htmlspecialchars($user_data['username'] ?? 'N/A') ?></p>
                            <p><strong>Vai trò:</strong> <span class="badge badge-admin">Quản trị viên</span></p>

                        <?php elseif ($role === 'teacher'): ?>
                            <p><strong>Mã giảng viên:</strong> <?= htmlspecialchars($user_data['ma_gv'] ?? 'N/A') ?></p>
                            <p><strong>Họ tên:</strong> <?= htmlspecialchars($user_data['ho_ten'] ?? $fullname) ?></p>
                            <p><strong>Vai trò:</strong> <span class="badge badge-teacher">Giáo viên</span></p>

                        <?php else: // student ?>
                            <p><strong>Mã số sinh viên:</strong> <?= htmlspecialchars($user_data['mssv'] ?? 'N/A') ?></p>
                            <p><strong>Họ tên:</strong> <?= htmlspecialchars($user_data['ho_ten'] ?? $fullname) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($user_data['email'] ?? 'Chưa cập nhật') ?></p>
                            <p><strong>SĐT:</strong> <?= htmlspecialchars($user_data['phone'] ?? 'Chưa cập nhật') ?></p>
                            <p><strong>Vai trò:</strong> <span class="badge badge-student">Học sinh</span></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>