<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';
$user = null;

// Lấy thông tin giảng viên từ bảng nguoi_dung
$query = "SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, email, so_dien_thoai, vai_tro, tao_luc FROM nguoi_dung WHERE ma_nguoi_dung = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    $error = 'Lỗi chuẩn bị câu lệnh: ' . $conn->error;
} else {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        $error = 'Không tìm thấy thông tin giảng viên!';
    }
}

// Xử lý cập nhật hồ sơ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    
    if (empty($fullname) || empty($email)) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc!';
    } else {
        $updateQuery = "UPDATE nguoi_dung SET ho_ten = ?, email = ?, so_dien_thoai = ? WHERE ma_nguoi_dung = ?";
        $updateStmt = $conn->prepare($updateQuery);
        
        if (!$updateStmt) {
            $error = 'Lỗi chuẩn bị câu lệnh cập nhật: ' . $conn->error;
        } else {
            $updateStmt->bind_param("sssi", $fullname, $email, $phone, $user_id);
            
            if ($updateStmt->execute()) {
                $_SESSION['fullname'] = $fullname;
                $message = 'Cập nhật hồ sơ thành công!';
                $user['ho_ten'] = $fullname;
                $user['email'] = $email;
                $user['so_dien_thoai'] = $phone;
            } else {
                $error = 'Có lỗi xảy ra khi cập nhật hồ sơ: ' . $updateStmt->error;
            }
            $updateStmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - Giảng viên</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .profile-container {
        max-width: 600px;
        margin: 0 auto;
        background: white;
        padding: 40px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
        box-sizing: border-box;
    }

    .form-group input:focus {
        outline: none;
        border-color: #1e40af;
        box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
    }

    .read-only {
        background-color: #f5f5f5;
        cursor: not-allowed;
    }

    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 8px;
        font-weight: 500;
    }

    .alert-success {
        background-color: #d1fae5;
        color: #047857;
        border: 1px solid #6ee7b7;
    }

    .alert-error {
        background-color: #fee2e2;
        color: #dc2626;
        border: 1px solid #fca5a5;
    }

    .btn-group {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn-primary,
    .btn-cancel {
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        font-weight: 600;
        flex: 1;
    }

    .btn-primary {
        background-color: #1e40af;
        color: white;
    }

    .btn-primary:hover {
        background-color: #1e3a8a;
    }

    .btn-cancel {
        background-color: #e5e7eb;
        color: #333;
    }

    .btn-cancel:hover {
        background-color: #d1d5db;
    }
    </style>
</head>

<body>
    <div class="container">
        <?php include 'includes/teacher_sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>👤 Hồ sơ cá nhân</h1>
                <p>Cập nhật thông tin của bạn</p>
            </div>

            <div class="content">
                <div class="profile-container">
                    <?php if ($message): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if ($user): ?>
                    <form method="POST">
                        <div class="form-group">
                            <label>Mã số (ID)</label>
                            <input type="text" value="<?= htmlspecialchars($user['ma_nguoi_dung'] ?? '') ?>"
                                class="read-only" readonly>
                        </div>

                        <div class="form-group">
                            <label>Tên đăng nhập</label>
                            <input type="text" value="<?= htmlspecialchars($user['ten_dang_nhap'] ?? '') ?>"
                                class="read-only" readonly>
                        </div>

                        <div class="form-group">
                            <label for="fullname">Họ và tên *</label>
                            <input type="text" id="fullname" name="fullname"
                                value="<?= htmlspecialchars($user['ho_ten'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email"
                                value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Số điện thoại</label>
                            <input type="tel" id="phone" name="phone"
                                value="<?= htmlspecialchars($user['so_dien_thoai'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Vai trò</label>
                            <input type="text" value="<?= htmlspecialchars($user['vai_tro'] ?? 'Teacher') ?>"
                                class="read-only" readonly>
                        </div>

                        <div class="form-group">
                            <label>Ngày tạo tài khoản</label>
                            <input type="text" value="<?= htmlspecialchars($user['tao_luc'] ?? 'N/A') ?>"
                                class="read-only" readonly>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn-primary">💾 Cập nhật hồ sơ</button>
                            <a href="index.php" class="btn-cancel"
                                style="text-decoration: none; display: flex; align-items: center; justify-content: center;">
                                ❌ Hủy
                            </a>
                        </div>
                    </form>
                    <?php else: ?>
                    <p style="color: #dc2626; font-weight: 600;">Không thể tải thông tin hồ sơ. Vui lòng quay lại trang
                        chủ.</p>
                    <a href="index.php" class="btn-cancel"
                        style="text-decoration: none; display: inline-block; padding: 12px 24px; margin-top: 20px;">
                        ← Quay lại
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>