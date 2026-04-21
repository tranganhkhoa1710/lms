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
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <div class="container">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>LMS Admin</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="student.php" class="nav-link">Quản lý tài khoản</a>
                <a href="course.php" class="nav-link">Khóa học</a>
                <a href="../auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- HEADER -->
            <div class="header">
                <h1>Dashboard</h1>
                <div style="text-align: right; font-size: 14px; color: #666;">
                    Xin chào:
                    <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Admin'); ?></strong>
                </div>
            </div>

            <!-- CONTENT -->
            <div class="content">
                <div class="welcome-container">
                    <h2>Chào mừng đến Admin Dashboard</h2>
                    <p>Hệ thống quản lý khóa học</p>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3>Học viên</h3>
                            <div class="value">
                                <?php
                                try {
                                    $result = $pdo->query("SELECT COUNT(*) as total FROM nguoi_dung WHERE vai_tro = 'Student'");
                                    $data = $result->fetch(PDO::FETCH_ASSOC);
                                    echo $data['total'] ?? 0;
                                } catch (Exception $e) {
                                    echo "0";
                                }
                                ?>
                            </div>
                        </div>

                        <div class="stat-card">
                            <h3>Khóa học</h3>
                            <div class="value">
                                <?php
                                try {
                                    $result = $pdo->query("SELECT COUNT(*) as total FROM khoa_hoc");
                                    $data = $result->fetch(PDO::FETCH_ASSOC);
                                    echo $data['total'] ?? 0;
                                } catch (Exception $e) {
                                    echo "0";
                                }
                                ?>
                            </div>
                        </div>

                        <div class="stat-card">
                            <h3>Giảng viên</h3>
                            <div class="value">
                                <?php
                                try {
                                    $result = $pdo->query("SELECT COUNT(*) as total FROM nguoi_dung WHERE vai_tro = 'Teacher'");
                                    $data = $result->fetch(PDO::FETCH_ASSOC);
                                    echo $data['total'] ?? 0;
                                } catch (Exception $e) {
                                    echo "0";
                                }
                                ?>
                            </div>
                        </div>

                        <div class="stat-card">
                            <h3>Đăng ký</h3>
                            <div class="value">
                                <?php
                                try {
                                    $result = $pdo->query("SELECT COUNT(*) as total FROM dang_ky_khoa_hoc");
                                    $data = $result->fetch(PDO::FETCH_ASSOC);
                                    echo $data['total'] ?? 0;
                                } catch (Exception $e) {
                                    echo "0";
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="quick-link" style="margin-top: 30px;">
                        <a href="student.php" class="btn-primary">Quản lý Tài khoản</a>
                        <a href="course.php" class="btn-secondary">Quản lý Khóa học</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>

</html>