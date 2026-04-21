<?php
session_start();

if (isset($_SESSION['admin_id']) || isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit();
}

require_once __DIR__ . '/user.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($username) || empty($password) || empty($confirm_password) || empty($fullname) || empty($email)) {
        $errors[] = 'Vui lòng điền đầy đủ thông tin';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự';
    }

    if (empty($errors)) {
        $user = new User();

        if ($user->register($username, $password, $fullname, $email, 'Admin')) {
            $success = true;
        } else {
            $errors[] = 'Đăng ký thất bại (tài khoản hoặc email đã tồn tại)';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký Admin - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="register-box">
            <h1>Hệ thống quản lý khóa học</h1>
            <h2>Đăng ký tài khoản Admin</h2>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    Đăng ký thành công! <a href="login.php">Đăng nhập ngay</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Tài khoản *</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="fullname" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Mật khẩu *</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Xác nhận mật khẩu *</label>
                    <input type="password" name="confirm_password" required>
                </div>

                <button type="submit" class="btn-primary">Đăng ký</button>
            </form>

            <div class="login-footer">
                <p>Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
            </div>
        </div>
    </div>
</body>
</html>