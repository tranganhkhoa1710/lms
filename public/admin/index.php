<?php 
session_start();

if (!isset($_SESSION['user_id'])){
    header('location:auth/login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="vỉewport" content="width=device-width, initial-scale=1.0">
    <title>LMS - Hệ thống quản lí khóa học</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2> Quản lý hệ thống </h2>
            </div>
            <nav class="sidebar-nav">
                <a href="pages/dashboard.php" class="nav-link active">Dashboard</a>
                <a href="pages/student.php" class="nav-link">Quản lý tài khoản</a>
                <a href="pages/course.php" class="nav-link">Khóa học</a>
                <a href="auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>
        <div class="main-content">
            <div class="header">
                <h1>Trang quản lý khóa học, sinh viên và giảng viên</h1>
            </div>
            <div class="content">
                <div class="welcome-container">
                    <h2>Hệ thống quản lý khóa học</h2>
                    <p>Hãy chọn chức năng</p>
                    <div class="quick-link">
                        <a href="pages/student.php" class="btn-primary">Đi đến lớp học</a>
                        <a href="pages/course.php" class="btn-secondary">Quản lý khóa học</a>
                    </div>
                </div>
            </div>
        </div>

        <script src="js/script.js"></script>
</body>

</html>