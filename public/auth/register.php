<?php
// Registration is disabled for students
header('Location: login.php');
exit();

require_once __DIR__ . '/../../config/database.php'; // file kết nối PDO hoặc mysqli

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username     = trim($_POST['username'] ?? '');
    $fullname     = trim($_POST['fullname'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    // Validation cơ bản
    if (empty($username) || empty($fullname) || empty($email) || empty($password)) {
        $errors[] = 'Vui lòng điền đầy đủ các trường bắt buộc.';
    }

    if ($password !== $confirm_pass) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }

    if (empty($errors)) {
        try {
            // Tạo kết nối PDO trực tiếp nếu hàm getDBConnection không tồn tại
            $db_host = 'localhost';
            $db_name = 'lms';
            $db_user = 'root';
            $db_pass = '';
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Kiểm tra trùng username
            $stmt = $pdo->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE ten_dang_nhap = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = 'Tên đăng nhập đã tồn tại.';
            }

            // Kiểm tra trùng email
            $stmt = $pdo->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email này đã được sử dụng.';
            }

            if (empty($errors)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO nguoi_dung 
                    (ten_dang_nhap, ho_ten, email, so_dien_thoai, mat_khau, vai_tro, tao_luc)
                    VALUES (?, ?, ?, ?, ?, 'Student', NOW())
                ");

                $stmt->execute([
                    $username,
                    $fullname,
                    $email,
                    $phone ?: null,
                    $hashed_password
                ]);

                $success = true;
            }
        } catch (PDOException $e) {
            $errors[] = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <div class="login-container">
        <div class="login-box">
            <h1>LMS - Hệ thống quản lý khóa học</h1>
            <h2>Đăng ký tài khoản Học viên</h2>

            <?php if ($success): ?>
            <div class="alert alert-success">
                Đăng ký thành công! <a href="login.php">Đăng nhập ngay</a>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label>Tên đăng nhập <span class="required">*</span></label>
                    <input type="text" name="username" value="<?= htmlspecialchars($username ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Họ và tên <span class="required">*</span></label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($fullname ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($phone ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Mật khẩu <span class="required">*</span></label>
                    <input type="password" name="password" required>
                </div>

                <div class="form-group">
                    <label>Xác nhận mật khẩu <span class="required">*</span></label>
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