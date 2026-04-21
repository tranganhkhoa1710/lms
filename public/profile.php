<?php
session_name('student_session');
session_start();

// Kiểm tra sinh viên đã đăng nhập
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

require_once __DIR__ . '/../config/Database.php';

$db = new Database();
$conn = $db->connect();

$user_id = (int)$user_id;  // Đảm bảo user_id là số nguyên

$message = '';
$error   = '';

// Lấy thông tin sinh viên
$user_data = [];
$display_name_field = 'ho_ten';
$identifier_field   = 'email';

$stmt = $conn->prepare("SELECT ma_nguoi_dung, ho_ten, email, so_dien_thoai FROM nguoi_dung WHERE ma_nguoi_dung = ? AND vai_tro = 'Student'");
$stmt->bind_param("i", $user_id);

$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc() ?: [];

// Xử lý cập nhật form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');

    if (empty($fullname) || empty($email)) {
        $error = 'Vui lòng điền đầy đủ họ tên và email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Định dạng email không hợp lệ';
    } else {
        $success = false;

        if ($role === 'admin') {
            // Admin cập nhật ten_admin
            $stmt = $conn->prepare("UPDATE nguoi_quan_tri SET ten_admin = ?, email = ? WHERE ma_admin = ?");
            $stmt->bind_param("ssi", $fullname, $email, $user_id);
            $success = $stmt->execute();
        } elseif ($role === 'teacher') {
            $stmt = $conn->prepare("UPDATE nguoi_dung SET ho_ten = ?, email = ?, so_dien_thoai = ? WHERE ma_nguoi_dung = ? AND vai_tro = 'Teacher'");
            $stmt->bind_param("sssi", $fullname, $email, $phone, $user_id);
            $success = $stmt->execute();
        } else { // student
            $stmt = $conn->prepare("UPDATE nguoi_dung SET ho_ten = ?, email = ?, so_dien_thoai = ? WHERE ma_nguoi_dung = ? AND vai_tro = 'Student'");
            $stmt->bind_param("sssi", $fullname, $email, $phone, $user_id);
            $success = $stmt->execute();
        }

        if ($success) {
            $message = 'Cập nhật thông tin thành công';
            // Cập nhật lại dữ liệu hiển thị
            $user_data['ho_ten'] = $fullname;
            $user_data['email'] = $email;
            $user_data['so_dien_thoai'] = $phone;
        } else {
            $error = 'Cập nhật thất bại: ' . htmlspecialchars($conn->error);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - LMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>LMS</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="courses/" class="nav-link">Khóa học</a>
                <a href="enrollments/" class="nav-link">Khóa học của tôi</a>
                <a href="profile.php" class="nav-link active">Hồ sơ cá nhân</a>
                <a href="auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Hồ sơ cá nhân</h1>
                <p>Xin chào, <?= htmlspecialchars($user_data[$display_name_field] ?? $_SESSION['fullname'] ?? 'Người dùng') ?></p>
            </div>

            <div class="content">
                <?php if ($message): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($message) ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <div class="form-container">
                    <form method="POST" class="form">
                        <div class="form-group">
                            <label>Mã / Tài khoản (không thể thay đổi)</label>
                            <input type="text" value="<?= htmlspecialchars($user_data[$identifier_field] ?? 'N/A') ?>" disabled>
                        </div>

                        <div class="form-group">
                            <label>Họ và tên <span class="required">*</span></label>
                            <input type="text" name="fullname" value="<?= htmlspecialchars($user_data[$display_name_field] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Vai trò</label>
                            <input type="text" value="Học sinh" disabled>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Cập nhật thông tin</button>
                            <a href="dashboard.php" class="btn-secondary">Quay lại Dashboard</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>