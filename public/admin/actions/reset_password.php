<?php
session_start();

// Kiểm tra đăng nhập - hỗ trợ cả admin từ /admin/ (admin_id) và /public/ (user_id)
$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: ../auth/login.php');
    exit();
}

// Kết nối database
require_once __DIR__ . '/../includes/config.php';

$id = $_GET['id'] ?? 0;
$source = $_GET['source'] ?? 'users';
$roleFilter = $_GET['role'] ?? 'Student';
$errorMsg = '';
$successMsg = '';
$user = null;

// Validate source
if (!in_array($source, ['nguoi_dung', 'nguoi_quan_tri'])) {
    $source = 'nguoi_dung';
}

// Validate role
if (!in_array($roleFilter, ['Student', 'Teacher', 'Admin'])) {
    $roleFilter = 'Student';
}

// Lấy thông tin người dùng
if ($id) {
    try {
        if ($source === 'nguoi_quan_tri') {
            $sql = "SELECT ma_admin as id, ten_dang_nhap as username, ten_admin as name FROM nguoi_quan_tri WHERE ma_admin = ?";
        } else {
            $sql = "SELECT ma_nguoi_dung as id, ten_dang_nhap as username, ho_ten as name FROM nguoi_dung WHERE ma_nguoi_dung = ?";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $errorMsg = "Người dùng không tồn tại";
        }
    } catch (Exception $e) {
        $errorMsg = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($newPassword) || empty($confirmPassword)) {
        $errorMsg = "Vui lòng nhập mật khẩu mới và xác nhận";
    } elseif (strlen($newPassword) < 6) {
        $errorMsg = "Mật khẩu phải có ít nhất 6 ký tự";
    } elseif ($newPassword !== $confirmPassword) {
        $errorMsg = "Mật khẩu xác nhận không khớp";
    } else {
        try {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            
            if ($source === 'nguoi_quan_tri') {
                $updateSql = "UPDATE nguoi_quan_tri SET mat_khau = ? WHERE ma_admin = ?";
            } else {
                $updateSql = "UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ?";
            }
            
            $updateStmt = $pdo->prepare($updateSql);
            if ($updateStmt->execute([$hashed, $id])) {
                $successMsg = "Đặt lại mật khẩu thành công! Mật khẩu mới: <strong>" . htmlspecialchars($newPassword) . "</strong>";
            } else {
                $errorMsg = "Lỗi khi cập nhật mật khẩu";
            }
        } catch (Exception $e) {
            $errorMsg = "Lỗi: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại Mật khẩu - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .reset-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .reset-container h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0,123,255,0.5);
        }
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn-submit {
            flex: 1;
            padding: 12px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-submit:hover {
            background-color: #218838;
        }
        .btn-back {
            flex: 1;
            padding: 12px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }
        .btn-back:hover {
            background-color: #5a6268;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .user-info {
            background-color: #e7f3ff;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #b3d9ff;
        }
        .user-info p {
            margin: 5px 0;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <h2>🔐 Đặt lại Mật khẩu</h2>

        <?php if (!$user): ?>
            <div class="alert alert-danger">
                Lỗi: Không thể tìm thấy người dùng này
            </div>
            <a href="../pages/student.php?role=<?php echo urlencode($roleFilter); ?>" class="btn-back" style="display: inline-block; padding: 10px 20px; text-decoration: none;">← Quay lại</a>
        <?php else: ?>
            <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger">
                <?php echo $errorMsg; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success">
                ✓ <?php echo $successMsg; ?>
            </div>
            <?php endif; ?>

            <div class="user-info">
                <p><strong>Tài khoản:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                <p><strong>Họ tên:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                <p><strong>Loại:</strong> <span style="background-color: <?php echo $source === 'admin_users' ? '#dc3545' : '#f0f0f0'; ?>; color: <?php echo $source === 'admin_users' ? 'white' : '#333'; ?>; padding: 3px 8px; border-radius: 3px; font-size: 12px;">
                    <?php echo $source === 'admin_users' ? 'Admin Panel' : 'Users'; ?>
                </span></p>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="new_password">Mật khẩu mới:</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Xác nhận mật khẩu:</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Xác nhận mật khẩu mới" required>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn-submit">💾 Cập nhật Mật khẩu</button>
                    <a href="../pages/student.php?role=<?php echo urlencode($roleFilter); ?>" class="btn-back">← Quay lại</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
