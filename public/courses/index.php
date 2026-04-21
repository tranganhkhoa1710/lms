<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

require_once(__DIR__ . '/../../classes/Course.php');

$course = new Course();
$courses = $course->getAllCourses();
$search = $_GET['search'] ?? '';

if ($search) {
    $courses = array_filter($courses, function($c) use ($search) {
        return stripos($c['ten_khoa_hoc'], $search) !== false || 
               stripos($c['mo_ta'], $search) !== false;
    });
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khóa học - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .courses-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .courses-header h1 {
        flex: 1;
    }

    .search-and-actions {
        display: flex;
        gap: 15px;
        width: 100%;
        flex-wrap: wrap;
    }

    .search-box {
        flex: 1;
        min-width: 250px;
    }

    .search-box form {
        display: flex;
        gap: 8px;
    }

    .search-box input[type="text"] {
        flex: 1;
        padding: 10px 15px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
    }

    .search-box button {
        padding: 10px 20px;
        background-color: var(--accent);
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 500;
        transition: background-color 0.3s;
    }

    .search-box button:hover {
        background-color: var(--accent-hover);
    }

    .courses-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .course-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    .course-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .course-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .course-code {
        background: rgba(255, 255, 255, 0.25);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .course-title {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.3;
    }

    .course-content {
        padding: 20px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .course-description {
        color: var(--gray-600);
        font-size: 14px;
        line-height: 1.5;
        margin-bottom: 12px;
        flex: 1;
    }

    .course-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--gray-200);
        font-size: 13px;
    }

    .meta-item {
        display: flex;
        flex-direction: column;
    }

    .meta-label {
        color: var(--gray-400);
        font-weight: 500;
        margin-bottom: 3px;
    }

    .meta-value {
        color: var(--primary);
        font-weight: 600;
    }

    .course-instructor {
        color: var(--gray-600);
        font-size: 13px;
        margin-bottom: 12px;
    }

    .course-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .course-actions.teacher-only {
        grid-template-columns: 1fr 1fr;
    }

    .course-actions.admin-only {
        grid-template-columns: 1fr 1fr;
    }

    .btn-action {
        padding: 8px 12px;
        border: none;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        text-align: center;
        display: inline-block;
    }

    .btn-view {
        background-color: var(--accent);
        color: white;
    }

    .btn-view:hover {
        background-color: var(--accent-hover);
    }

    .btn-edit {
        background-color: var(--warning);
        color: white;
    }

    .btn-edit:hover {
        background-color: #d97706;
    }

    .btn-delete {
        background-color: var(--danger);
        color: white;
    }

    .btn-delete:hover {
        background-color: #dc2626;
    }

    .btn-enroll {
        background-color: var(--success);
        color: white;
        grid-column: 1 / -1;
    }

    .btn-enroll:hover {
        background-color: #059669;
    }

    .no-courses {
        text-align: center;
        padding: 60px 20px;
        color: var(--gray-400);
    }

    .no-courses h3 {
        font-size: 20px;
        margin-bottom: 10px;
        color: var(--gray-600);
    }

    .create-btn {
        padding: 10px 20px;
        background-color: var(--success);
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        text-decoration: none;
        display: inline-block;
        transition: background-color 0.3s;
    }

    .create-btn:hover {
        background-color: #059669;
    }

    @media (max-width: 768px) {
        .courses-grid {
            grid-template-columns: 1fr;
        }

        .courses-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .search-and-actions {
            flex-direction: column;
        }

        .search-box {
            width: 100%;
        }
    }
    </style>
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
                <div class="courses-header">
                    <h1>📚 Khóa học</h1>
                    <?php if ($role === 'admin' || $role === 'teacher'): ?>
                    <a href="create.php" class="create-btn">+ Tạo khóa học</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="content">
                <div class="search-and-actions">
                    <div class="search-box">
                        <form method="GET">
                            <input type="text" name="search"
                                placeholder="🔍 Tìm kiếm khóa học theo tên, mã hoặc mô tả..."
                                value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit">Tìm</button>
                        </form>
                    </div>
                </div>

                <?php if (count($courses) > 0): ?>
                <div class="courses-grid">
                    <?php foreach ($courses as $c): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <div class="course-code">
                                <?php echo htmlspecialchars($c['ma_khoa'] ?? 'N/A'); ?>
                            </div>
                            <div class="course-title">
                                <?php echo htmlspecialchars($c['ten_khoa_hoc']); ?>
                            </div>
                        </div>

                        <div class="course-content">
                            <p class="course-description">
                                <?php echo htmlspecialchars(substr($c['mo_ta'] ?? '', 0, 120)); ?>
                                <?php if (strlen($c['mo_ta'] ?? '') > 120): ?>...<?php endif; ?>
                            </p>

                            <div class="course-meta">
                                <div class="meta-item">
                                    <span class="meta-label">Bắt đầu</span>
                                    <span class="meta-value">
                                        <?php echo $c['ngay_bat_dau'] ? date('d/m/Y', strtotime($c['ngay_bat_dau'])) : 'N/A'; ?>
                                    </span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-label">Kết thúc</span>
                                    <span class="meta-value">
                                        <?php echo $c['ngay_ket_thuc'] ? date('d/m/Y', strtotime($c['ngay_ket_thuc'])) : 'N/A'; ?>
                                    </span>
                                </div>
                            </div>

                            <?php if ($c['ho_ten'] ?? false): ?>
                            <div class="course-instructor">
                                👨‍🏫 Giảng viên: <strong><?php echo htmlspecialchars($c['ho_ten']); ?></strong>
                            </div>
                            <?php endif; ?>

                            <div class="course-actions">
                                <a href="view.php?id=<?php echo $c['ma_khoa_hoc']; ?>" class="btn-action btn-view">
                                    👁️ Xem chi tiết
                                </a>

                                <?php if ($role === 'admin' || ($role === 'teacher' && $c['tao_boi'] == $user_id)): ?>
                                <a href="edit.php?id=<?php echo $c['ma_khoa_hoc']; ?>" class="btn-action btn-edit">
                                    ✏️ Sửa
                                </a>
                                <a href="delete.php?id=<?php echo $c['ma_khoa_hoc']; ?>" class="btn-action btn-delete"
                                    onclick="return confirm('Bạn chắc chắn muốn xóa khóa học này?');">
                                    🗑️ Xóa
                                </a>
                                <?php elseif ($role === 'student'): ?>
                                <button class="btn-action btn-enroll"
                                    onclick="enrollCourse(<?php echo $c['ma_khoa_hoc']; ?>)">
                                    ✅ Đăng ký khóa học
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="no-courses">
                    <h3>📭 Không tìm thấy khóa học</h3>
                    <p>Hiện chưa có khóa học nào. Vui lòng thử lại sau hoặc liên hệ quản trị viên.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>

    <script>
    function enrollCourse(courseId) {
        // Redirect directly to enrollment with notifications page
        window.location.href = '../enrollments/enroll-with-notifications.php?course_id=' + courseId;
    }
    </script>
</body>

</html>