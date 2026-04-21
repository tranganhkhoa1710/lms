<?php
session_name('teacher_session');
session_start();

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'teacher') {
    header('Location: index.php');
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu";
    } else {
        $db = new Database();
        $conn = $db->connect();

        // SỬA Ở ĐÂY: Bỏ cột trang_thai vì bảng không có
        $stmt = $conn->prepare("SELECT ma_nguoi_dung, ten_dang_nhap, mat_khau, ho_ten 
                               FROM nguoi_dung 
                               WHERE ten_dang_nhap = ? AND vai_tro = 'Teacher'");
        
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['mat_khau'])) {
            $_SESSION['user_id']   = $user['ma_nguoi_dung'];
            $_SESSION['username']  = $user['ten_dang_nhap'];
            $_SESSION['fullname']  = $user['ho_ten'];
            $_SESSION['role']      = 'teacher';

            header('Location: index.php');
            exit();
        } else {
            $error = "Tên đăng nhập hoặc mật khẩu không đúng!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập Giảng viên - LMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-box {
            background: white;
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #1e40af, #2563eb);
            color: white;
            padding: 35px 30px;
            text-align: center;
        }
        .login-header img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            margin-bottom: 15px;
        }
        .login-header h1 { font-size: 26px; font-weight: 700; }
        .login-body { padding: 40px 35px; }
        .form-group { margin-bottom: 22px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }
        .btn-login {
            width: 100%;
            padding: 15px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-login:hover { background: #1d4ed8; }
        .alert-danger {
            padding: 14px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-header">
            <img src="https://img.icons8.com/fluency/96/teacher.png" alt="Teacher">
            <h1>Giảng Viên</h1>
            <p>Teacher Portal</p>
        </div>

        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Tên đăng nhập</label>
                    <input type="text" name="username" placeholder="Nhập tên đăng nhập" required autofocus>
                </div>

                <div class="form-group">
                    <label>Mật khẩu</label>
                    <input type="password" name="password" placeholder="Nhập mật khẩu" required>
                </div>

                <button type="submit" class="btn-login">Đăng nhập</button>
            </form>

            <div style="text-align:center; margin-top:25px; color:#6b7280; font-size:14px;">
                Chỉ giảng viên được Admin cấp tài khoản mới có thể đăng nhập.<br>
                <a href="../auth/login.php">← Đăng nhập với vai trò khác</a>
            </div>
        </div>
    </div>
</body>
</html>