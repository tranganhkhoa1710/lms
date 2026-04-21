<?php
session_start();

require_once(__DIR__ . '/../auth/SessionHelper.php');
SessionHelper::requireTeacherOrAdmin();

require_once(__DIR__ . '/../../classes/Course.php');

$course = new Course();
$user_id = SessionHelper::getUserId();
$role = SessionHelper::getRole();
$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coursename = $_POST['coursename'] ?? '';
    $description = $_POST['description'] ?? '';
    $startdate = $_POST['startdate'] ?? '';
    $enddate = $_POST['enddate'] ?? '';

    if (empty($coursename) || empty($description) || empty($startdate) || empty($enddate)) {
        $errors[] = 'Vui lòng điền tất cả các trường bắt buộc';
    } else {
        $create = $course->createCourse($coursename, $description, $startdate, $enddate, 0, $user_id);
        if ($create) {
            header('Location: index.php?message=created');
            exit();
        } else {
            $errors[] = 'Lỗi khi tạo khóa học';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo khóa học - LMS</title>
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
                <a href="../enrollments/" class="nav-link">Khóa học của tôi</a>
                <?php if ($role === 'admin'): ?>
                <a href="../users/" class="nav-link">Quản lý người dùng</a>
                <?php endif; ?>
                <a href="../profile.php" class="nav-link">Hồ sơ cá nhân</a>
                <a href="../auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Tạo khóa học</h1>
            </div>

            <div class="content">
                <div class="form-container">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <form method="POST" class="form">
                        <div class="form-group">
                            <label>Tên khóa học <span class="required">*</span></label>
                            <input type="text" name="coursename" required>
                        </div>

                        <div class="form-group">
                            <label>Mô tả <span class="required">*</span></label>
                            <textarea name="description" rows="4" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Ngày bắt đầu <span class="required">*</span></label>
                            <input type="date" name="startdate" required>
                        </div>

                        <div class="form-group">
                            <label>Ngày kết thúc <span class="required">*</span></label>
                            <input type="date" name="enddate" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Tạo khóa học</button>
                            <a href="index.php" class="btn-secondary">Quay lại</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>

</html>