<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../classes/Course.php';
require_once __DIR__ . '/../../classes/Enrollment.php';

$courseObj = new Course();
$enrollmentObj = new Enrollment();

$totalCourses = count($courseObj->getAllCourses());
$totalEnrollments = count($enrollmentObj->getAllEnrollments());
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 42px;
            font-weight: bold;
            color: #667eea;
        }
    </style>
</head>
<body>
<div class="container">
    <?php include 'includes/admin_sidebar.php'; ?>   <!-- Nếu chưa có sẽ lỗi sau, ta sẽ tạo tiếp -->

    <div class="main-content">
        <h1>👨‍💼 Admin Dashboard</h1>
        <p>Xin chào, <?= htmlspecialchars($_SESSION['fullname'] ?? 'Admin') ?>!</p>

        <div class="dashboard-grid">
            <div class="stat-card">
                <h3>Tổng số khóa học</h3>
                <div class="stat-number"><?= $totalCourses ?></div>
            </div>
            <div class="stat-card">
                <h3>Tổng số đăng ký</h3>
                <div class="stat-number"><?= $totalEnrollments ?></div>
            </div>
            <div class="stat-card">
                <h3>Quản lý người dùng</h3>
                <a href="users.php" class="btn-primary" style="display:inline-block; margin-top:10px;">
                    Quản lý Users & Phân quyền
                </a>
            </div>
            <div class="stat-card">
                <h3>Quản lý khóa học</h3>
                <a href="../courses/" class="btn-primary" style="display:inline-block; margin-top:10px;">
                    Quản lý Khóa học
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>