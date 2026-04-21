<?php
session_name('student_session');
session_start();

// Nếu đã đăng nhập thì chuyển hướng
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    header('Location: ../dashboard.php');
    exit();
}

require_once __DIR__ . '/../../config/database.php';  // file chứa hàm getDBConnection()

if (!function_exists('getDBConnection')) {
    function getDBConnection() {
        $host = 'localhost';
        $db   = 'lms';
        $user = 'root';
        $pass = '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            return new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            throw new PDOException($e->getMessage(), (int)$e->getCode());
        }
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ tài khoản và mật khẩu';
    } else {
        try {
            $pdo = getDBConnection();

            // Tìm kiếm user trong bảng nguoi_dung
            $stmt = $pdo->prepare("
                SELECT 
                    ma_nguoi_dung,
                    ten_dang_nhap,
                    ho_ten,
                    mat_khau,
                    vai_tro
                FROM nguoi_dung 
                WHERE ten_dang_nhap = ?
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['mat_khau'])) {
                // Đăng nhập thành công
                $_SESSION['user_id']   = $user['ma_nguoi_dung'];
                $_SESSION['username']  = $user['ten_dang_nhap'];
                $_SESSION['fullname']  = $user['ho_ten'];
                $_SESSION['role']      = strtolower($user['vai_tro']);

                header('Location: ../dashboard.php');
                exit();
            } else {
                $error = 'Tài khoản hoặc mật khẩu không đúng';
            }
        } catch (PDOException $e) {
            $error = 'Lỗi hệ thống, vui lòng thử lại sau.';
            // Trong môi trường dev, có thể log lỗi: error_log($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <div class="login-container">
        <div class="login-box">
            <h1>LMS - Hệ thống quản lý khóa học</h1>
            <h2>Đăng nhập</h2>

            <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label>Tài khoản <span class="required">*</span></label>
                    <input type="text" name="username" required
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Mật khẩu <span class="required">*</span></label>
                    <input type="password" name="password" required>
                </div>

                <button type="submit" class="btn-primary">Đăng nhập</button>
            </form>

            <div class="login-footer">
                <!-- <p><a href="forgot-password.php">Quên mật khẩu?</a></p> -->
            </div>
        </div>
    </div>

    <!-- <script src="../js/script.js"></script> -->
</body>

</html>