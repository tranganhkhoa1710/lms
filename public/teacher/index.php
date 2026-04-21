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

// LẤY KHÓA HỌC ĐƯỢC PHÂN CÔNG
$myCourses = $courseObj->getAssignedCourses($user_id);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giảng viên Dashboard - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .course-card { /* giữ nguyên style cũ của bạn */ 
            background: white; border-radius: 12px; padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: all 0.3s;
        }
        .stat-card { background: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .stat-number { font-size: 32px; font-weight: 700; color: #1e40af; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'includes/teacher_sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>👨‍🏫 Dashboard Giảng Viên</h1>
                <p>Xin chào, <strong><?= htmlspecialchars($_SESSION['fullname'] ?? 'Giảng viên') ?></strong></p>
            </div>

            <div class="content">
                <div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:30px;">
                    <div class="stat-card">
                        <h3>Khóa học được phân công</h3>
                        <p class="stat-number"><?= count($myCourses) ?></p>
                    </div>
                </div>

                <h2>📚 Các khóa học được phân công</h2>

                <?php if (empty($myCourses)): ?>
                    <p><strong>Bạn chưa được phân công khóa học nào.</strong><br>
                    Vui lòng liên hệ Admin để được phân công.</p>
                <?php else: ?>
                    <div class="courses-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                        <?php foreach ($myCourses as $course): ?>
                            <div class="course-card">
                                <h3><?= htmlspecialchars($course['ten_khoa_hoc']) ?></h3>
                                <p style="color:#666; margin:10px 0;">
                                    <?= htmlspecialchars(substr($course['mo_ta'] ?? '', 0, 100)) ?>...
                                </p>
                                <div style="margin:15px 0; color:#10b981;">
                                    👥 <?= $courseObj->getTotalStudents($course['ma_khoa_hoc']) ?> học viên
                                </div>
                                <a href="course.php?id=<?= $course['ma_khoa_hoc'] ?>" 
                                   class="btn-primary" style="display:block; text-align:center; padding:10px;">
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