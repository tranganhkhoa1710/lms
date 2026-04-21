<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

require_once(__DIR__ . '/../../classes/Enrollment.php');

$user_id = $_SESSION['user_id'];
$enrollment = new Enrollment();
$enrollments = $enrollment->getEnrolledCourses($user_id);

$search = $_GET['search'] ?? '';

if ($search) {
    $enrollments = array_filter($enrollments, function($e) use ($search) {
        return stripos($e['ten_khoa_hoc'] ?? '', $search) !== false || 
               stripos($e['ho_ten'] ?? '', $search) !== false;
    });
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đăng ký - LMS</title>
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
                <a href="../courses/" class="nav-link">Khóa học</a>
                <a href="index.php" class="nav-link active">Khóa học của tôi</a>
                <?php if ($_SESSION['role'] == 'Admin'): ?>
                <a href="../users/" class="nav-link">Quản lý người dùng</a>
                <?php endif; ?>
                <a href="../profile.php" class="nav-link">Hồ sơ cá nhân</a>
                <a href="../auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Quản lý đăng ký</h1>
            </div>

            <div class="content">
                <div class="search-box">
                    <form method="GET">
                        <input type="text" name="search" placeholder="Tìm kiếm..."
                            value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit">Tìm</button>
                    </form>
                </div>

                <?php if (count($enrollments) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Khóa học</th>
                            <th>Học sinh</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $e): ?>
                        <tr>
                            <td>
                                <a href="view-course.php?id=<?php echo $e['ma_khoa_hoc']; ?>" style="color: #667eea; text-decoration: none; font-weight: 500;">
                                    <?php echo htmlspecialchars($e['ten_khoa_hoc'] ?? 'N/A'); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($e['ho_ten'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if ($_SESSION['role'] == 'Student'): ?>
                                <a href="cancel.php?id=<?php echo $e['ma_dang_ky']; ?>" class="btn-danger"
                                    onclick="return confirm('Hủy đăng ký?');">Hủy</a>
                                <?php elseif ($_SESSION['role'] == 'Admin'): ?>
                                <a href="delete.php?id=<?php echo $e['ma_dang_ky']; ?>" class="btn-danger"
                                    onclick="return confirm('Xóa?');">Xóa</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>Không có đăng ký nào</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>

</html>