<?php
session_start();

if (isset($_SESSION['user_id']) || isset($_SESSION['admin_id'])) {
    header('Location: ../pages/dashboard.php');
    exit();
}

require_once __DIR__ . '/user.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập tài khoản và mật khẩu';
    } else {
        $user = new User();
        $loginResult = $user->login($username, $password);

        if ($loginResult) {
            // Lưu session
            $_SESSION['admin_id']       = $loginResult['admin_id'];
            $_SESSION['admin_username'] = $loginResult['admin_username'];
            $_SESSION['admin_name']     = $loginResult['admin_name'];
            $_SESSION['admin_role']     = $loginResult['admin_role'];
            $_SESSION['user_id']        = $loginResult['admin_id'];   // tương thích
            $_SESSION['role']           = 'admin';

            header('Location: ../pages/dashboard.php');
            exit();
        } else {
            $error = 'Tài khoản hoặc mật khẩu không đúng';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Admin - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h1>Quản lý LMS</h1>
            <h2>Đăng nhập Admin</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Tài khoản</label>
                    <input type="text" name="username" required autofocus>
                </div>

                <div class="form-group">
                    <label>Mật khẩu</label>
                    <input type="password" name="password" required>
                </div>

                <button type="submit" class="btn-primary">Đăng nhập</button>
            </form>

            <div class="login-footer">
                <p>Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
            </div>
        </div>
    </div>
</body>
</html>