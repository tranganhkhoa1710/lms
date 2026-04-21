<?php
session_start();

// Kiểm tra đăng nhập
$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: ../auth/login.php');
    exit();
}

// Kết nối database
require_once __DIR__ . '/../includes/config.php';

$studentId = $_GET['id'] ?? 0;
$source = $_GET['source'] ?? 'nguoi_dung';
$roleFilter = $_GET['role'] ?? 'Student';
$errorMsg = '';
$successMsg = '';
$student = null;

// Lấy thông tin sinh viên
if ($studentId) {
    try {
        if ($source === 'nguoi_quan_tri') {
            // Lấy từ bảng nguoi_quan_tri
            $sql = "SELECT ma_admin AS id, ten_dang_nhap AS username, ho_ten AS fullname, email, '---' AS phone, vai_tro FROM nguoi_quan_tri WHERE ma_admin = ?";
        } else {
            // Lấy từ bảng nguoi_dung
            $sql = "SELECT ma_nguoi_dung AS id, ten_dang_nhap AS username, ho_ten AS fullname, email, so_dien_thoai AS phone, vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = ?";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            $errorMsg = "Người dùng không tồn tại";
        }
    } catch (Exception $e) {
        $errorMsg = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
    $fullname = $_POST['fullname'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';

    if (empty($fullname)) {
        $errorMsg = "Họ tên không được để trống";
    } elseif (empty($email)) {
        $errorMsg = "Email không được để trống";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = "Email không hợp lệ";
    } else {
        try {
            // Kiểm tra email đã tồn tại (nhưng cho phép nếu là email hiện tại)
            if ($email !== $student['email']) {
                $checkSql = $source === 'nguoi_quan_tri' 
                    ? "SELECT ma_admin FROM nguoi_quan_tri WHERE email = ? AND ma_admin != ?"
                    : "SELECT ma_nguoi_dung FROM nguoi_dung WHERE email = ? AND ma_nguoi_dung != ?";
                $checkStmt = $pdo->prepare($checkSql);
                $checkStmt->execute([$email, $studentId]);
                
                if ($checkStmt->rowCount() > 0) {
                    $errorMsg = "Email '" . htmlspecialchars($email) . "' đã được sử dụng bởi người dùng khác.";
                }
            }
            
            if (empty($errorMsg)) {
                if ($source === 'nguoi_quan_tri') {
                    $sql = "UPDATE nguoi_quan_tri SET ho_ten = ?, email = ? WHERE ma_admin = ?";
                } else {
                    $sql = "UPDATE nguoi_dung SET ho_ten = ?, email = ?, so_dien_thoai = ? WHERE ma_nguoi_dung = ?";
                }
                
                $stmt = $pdo->prepare($sql);
                
                if ($source === 'nguoi_quan_tri') {
                    $success = $stmt->execute([$fullname, $email, $studentId]);
                } else {
                    $success = $stmt->execute([$fullname, $email, $phone, $studentId]);
                }
                
                if ($success) {
                    $successMsg = "✓ Cập nhật thông tin thành công! Đang chuyển hướng...";
                    header("refresh:2; url=student.php?role=" . urlencode($roleFilter));
                } else {
                    $errorMsg = "Lỗi khi cập nhật thông tin người dùng";
                }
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
    <title>Sửa Người dùng - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .form-container {
        max-width: 700px;
        margin: 0 auto;
        padding: 30px;
        background-color: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 8px;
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

    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        font-family: Arial, sans-serif;
        box-sizing: border-box;
    }

    .form-group input:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
    }

    .form-group input[readonly] {
        background-color: #e9ecef;
        cursor: not-allowed;
    }

    .btn-group {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn-submit {
        flex: 1;
        padding: 12px;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-submit:hover {
        background-color: #0056b3;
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
    </style>
</head>

<body>
    <div class="container">
        <div class="main-content">
            <div class="header">
                <h1>Sửa Thông tin Người dùng</h1>
            </div>

            <div class="form-container">
                <?php if (!$student): ?>
                <div class="alert alert-danger">Người dùng không tồn tại</div>
                <a href="student.php?role=<?php echo urlencode($roleFilter); ?>" class="btn-back"
                    style="display: inline-block; padding: 10px 20px; text-decoration: none;">← Quay lại</a>
                <?php else: ?>
                <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($errorMsg); ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($successMsg)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($successMsg); ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="username">Tên đăng nhập:</label>
                        <input type="text" id="username" name="username"
                            value="<?php echo htmlspecialchars($student['username'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="fullname">Họ tên:</label>
                        <input type="text" id="fullname" name="fullname"
                            value="<?php echo htmlspecialchars($student['fullname'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email"
                            value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" required>
                    </div>

                    <?php if ($source !== 'nguoi_quan_tri'): ?>
                    <div class="form-group">
                        <label for="phone">Số điện thoại:</label>
                        <input type="text" id="phone" name="phone"
                            value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>">
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="role">Vai trò:</label>
                        <input type="text" id="role" name="role"
                            value="<?php echo htmlspecialchars($student['vai_tro'] ?? ''); ?>" readonly>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn-submit">💾 Lưu Thay đổi</button>
                        <a href="student.php?role=<?php echo urlencode($roleFilter); ?>" class="btn-back">← Quay lại</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>

</html>