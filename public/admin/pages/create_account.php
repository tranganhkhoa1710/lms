<?php
session_start();

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../../config/Database.php';

$db = new Database();
$conn = $db->connect();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'Student';

    if (empty($username) || empty($fullname) || empty($email) || empty($password)) {
        $error = "Vui lòng điền đầy đủ thông tin bắt buộc (*)";
    } elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải có ít nhất 6 ký tự";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ";
    } else {
        $check = $conn->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE ten_dang_nhap = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Tên đăng nhập hoặc Email đã tồn tại!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO nguoi_dung 
                (ten_dang_nhap, mat_khau, ho_ten, email, so_dien_thoai, vai_tro) 
                VALUES (?, ?, ?, ?, ?, ?)");

            $stmt->bind_param("ssssss", $username, $hashedPassword, $fullname, $email, $phone, $role);

            if ($stmt->execute()) {
                $success = "✅ Tạo tài khoản thành công!<br>
                            <strong>Tài khoản:</strong> " . htmlspecialchars($username) . "<br>
                            <strong>Họ tên:</strong> " . htmlspecialchars($fullname) . "<br>
                            <strong>Vai trò:</strong> " . htmlspecialchars($role);
            } else {
                $error = "Lỗi khi tạo tài khoản: " . $conn->error;
            }
        }
        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo Tài Khoản - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; }
        .container { max-width: 800px; margin: 40px auto; padding: 20px; }
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }
        .btn-submit {
            background: #28a745;
            color: white;
            padding: 14px 40px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger  { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1 style="text-align:center; margin-bottom:30px;">➕ Tạo Tài Khoản Người Dùng Mới</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Tên đăng nhập <span style="color:red">*</span></label>
                    <input type="text" name="username" required>
                </div>

                <div class="form-group">
                    <label>Họ và tên <span style="color:red">*</span></label>
                    <input type="text" name="fullname" required>
                </div>

                <div class="form-group">
                    <label>Email <span style="color:red">*</span></label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="tel" name="phone">
                </div>

                <div class="form-group">
                    <label>Mật khẩu <span style="color:red">*</span></label>
                    <input type="password" name="password" required minlength="6">
                </div>

                <div class="form-group">
                    <label>Vai trò <span style="color:red">*</span></label>
                    <select name="role" required>
                        <option value="Student">Học viên (Student)</option>
                        <option value="Teacher">Giảng viên (Teacher)</option>
                        <option value="Admin">Quản trị viên (Admin)</option>
                    </select>
                </div>

                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn-submit">✅ Tạo Tài Khoản</button>
                    <a href="student.php" style="margin-left:20px; color:#666; text-decoration:none;">← Quay lại Quản lý Tài khoản</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>