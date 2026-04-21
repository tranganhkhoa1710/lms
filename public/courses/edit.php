<?php
session_start();

require_once(__DIR__ . '/../auth/SessionHelper.php');
SessionHelper::requireTeacherOrAdmin();

require_once(__DIR__ . '/../../classes/Course.php');

$user_id = SessionHelper::getUserId();
$role = SessionHelper::getRole();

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

// Kiểm tra quyền
if ($role !== 'admin' && $coursedata['tao_boi'] != $user_id) {
    header('Location: index.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coursename = $_POST['coursename'] ?? '';
    $description = $_POST['description'] ?? '';
    $startdate = $_POST['startdate'] ?? '';
    $enddate = $_POST['enddate'] ?? '';

    if (empty($coursename) || empty($description) || empty($startdate) || empty($enddate)) {
        $errors[] = 'Vui lòng điền tất cả các trường bắt buộc';
    } else {
        $update = $course->updateCourse($courseid, $coursename, $description, $startdate, $enddate, 0);
        if ($update) {
            header('Location: view.php?id=' . $courseid . '&message=updated');
            exit();
        } else {
            $errors[] = 'Lỗi khi cập nhật khóa học';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chỉnh sửa khóa học - LMS</title>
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
                <a href="../enrollments/" class="nav-link">KHóa học của tôi</a>
                <?php if ($role === 'admin'): ?>
                <a href="../users/" class="nav-link">Quản lý người dùng</a>
                <?php endif; ?>
                <a href="../profile.php" class="nav-link">Hồ sơ cá nhân</a>
                <a href="../auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <div class="header">
                <h1>Chỉnh sửa khóa học</h1>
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
                            <input type="text" name="coursename" value="<?php echo htmlspecialchars($coursedata['ten_khoa_hoc'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Mô tả <span class="required">*</span></label>
                            <textarea name="description" rows="4" required><?php echo htmlspecialchars($coursedata['mo_ta'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Ngày bắt đầu <span class="required">*</span></label>
                            <input type="date" name="startdate" value="<?php echo $coursedata['ngay_bat_dau'] ?? ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Ngày kết thúc <span class="required">*</span></label>
                            <input type="date" name="enddate" value="<?php echo $coursedata['ngay_ket_thuc'] ?? ''; ?>" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Lưu thay đổi</button>
                            <a href="view.php?id=<?php echo $courseid; ?>" class="btn-secondary">Quay lại</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
