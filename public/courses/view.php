<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

require_once(__DIR__ . '/../../classes/Course.php');

$course = new Course();
$courseid = $_GET['id'] ?? 0;

if ($courseid <= 0) {
    header('Location: index.php');
    exit();
}

$coursedata = $course->getCourseById($courseid);

if (!$coursedata) {
    header('Location: index.php?error=notfound');
    exit();
}

$students = $course->getEnrolledStudents($courseid);
$totalstudents = $course->getTotalStudents($courseid);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết khóa học - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>LMS</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="../dashboard.php" class="nav-link">Dashboard</a>
                <a href="index.php" class="nav-link active">Khóa học</a>
                <a href="../enrollments/" class="nav-link">Khóa học của tôi </a>
                <?php if ($_SESSION['role'] == 'Admin'): ?>
                <a href="../users/" class="nav-link">Quản lý người dùng</a>
                <?php endif; ?>
                <a href="../profile.php" class="nav-link">Hồ sơ cá nhân</a>
                <a href="../auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="header">
                <h1><?php echo htmlspecialchars($coursedata['ten_khoa_hoc']); ?></h1>
            </div>

            <div class="content">
                <div class="course-details">
                    <h3>Thông tin khóa học</h3>
                    <div class="info-box">
                        <p><strong>Tên:</strong> <?php echo htmlspecialchars($coursedata['ten_khoa_hoc']); ?></p>
                        <p><strong>Mô tả:</strong> <?php echo htmlspecialchars($coursedata['mo_ta']); ?></p>
                        <p><strong>Ngày bắt đầu:</strong>
                            <?php echo date('d/m/Y', strtotime($coursedata['ngay_bat_dau'])); ?></p>
                        <p><strong>Ngày kết thúc:</strong>
                            <?php echo date('d/m/Y', strtotime($coursedata['ngay_ket_thuc'])); ?></p>
                        <p><strong>Tổng học sinh:</strong> <?php echo $totalstudents; ?></p>
                    </div>

                    <?php if ($_SESSION['role'] == 'Admin' || ($_SESSION['role'] == 'Teacher' && $coursedata['tao_boi'] == $_SESSION['user_id'])): ?>
                    <div class="action-buttons">
                        <a href="edit.php?id=<?php echo $courseid; ?>" class="btn-primary">Chỉnh sửa</a>
                        <a href="delete.php?id=<?php echo $courseid; ?>" class="btn-danger"
                            onclick="return confirm('Xóa khóa học này?');">Xóa</a>
                    </div>
                    <?php endif; ?>

                    <div class="students-list">
                        <h3>Danh sách học sinh (<?php echo $totalstudents; ?>)</h3>
                        <?php if (count($students) > 0): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Họ tên</th>
                                    <th>Email</th>
                                    <th>Điện thoại</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $s): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['ho_ten'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($s['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($s['so_dien_thoai'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p>Chưa có học sinh nào</p>
                        <?php endif; ?>
                    </div>

                    <div class="action-buttons">
                        <a href="index.php" class="btn-secondary">Quay lại</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>

</html>