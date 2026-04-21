<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: auth/login.php');
    exit();
}

require_once __DIR__ . '/../../classes/Course.php';

$courseObj = new Course();
$user_id = $_SESSION['user_id'];

// Lấy khóa học được phân công cho giảng viên
$myCourses = $courseObj->getAssignedCourses($user_id);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khóa học của tôi - Giảng viên</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .course-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'includes/teacher_sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>📚 Khóa học của tôi</h1>
                <p>Các khóa học được Admin phân công cho bạn</p>
            </div>

            <div class="content">
                <?php if (empty($myCourses)): ?>
                    <div style="text-align:center; padding:80px 20px; background:white; border-radius:12px;">
                        <h3>Chưa có khóa học nào được phân công</h3>
                        <p>Vui lòng liên hệ Admin để được phân công giảng dạy.</p>
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                        <?php foreach ($myCourses as $course): ?>
                            <div class="course-card">
                                <h3><?= htmlspecialchars($course['ten_khoa_hoc']) ?></h3>
                                <p style="color:#555; margin:10px 0;">
                                    <?= htmlspecialchars(substr($course['mo_ta'] ?? '', 0, 120)) ?>...
                                </p>
                                <div style="margin:15px 0; color:#10b981; font-weight:600;">
                                    👥 <?= $courseObj->getTotalStudents($course['ma_khoa_hoc']) ?> học viên
                                </div>
                                <a href="course_detail.php?id=<?= $course['ma_khoa_hoc'] ?>" 
                                   class="btn-primary" style="display:block; text-align:center; padding:12px;">
                                    📋 Quản lý khóa học
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
