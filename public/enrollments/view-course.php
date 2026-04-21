<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$course_id = $_GET['id'] ?? null;
if (!$course_id || !is_numeric($course_id)) {
    header('Location: index.php');
    exit();
}

require_once(__DIR__ . '/../../classes/Course.php');
require_once(__DIR__ . '/../../classes/Enrollment.php');

$course = new Course();
$enrollment = new Enrollment();

// Lấy chi tiết khóa học
$course_info = $course->getCourseByCourseId($course_id);
if (!$course_info) {
    header('Location: index.php');
    exit();
}

// Kiểm tra quyền truy cập (sinh viên phải đã đăng ký)
if (!$enrollment->isEnrolled($user_id, $course_id)) {
    header('Location: index.php');
    exit();
}

// Load bài học và bài tập
$lessons = $course->getLessonsByCourse($course_id);
$assignments = $course->getAssignmentsByCourse($course_id);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course_info['ten_khoa_hoc']); ?> - LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .course-detail-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 40px 20px;
        margin-bottom: 30px;
        border-radius: 8px;
    }

    .course-detail-header h1 {
        margin: 0 0 10px 0;
        font-size: 2.5em;
    }

    .course-detail-header .course-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-top: 15px;
        font-size: 0.95em;
    }

    .course-meta-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .course-content-wrapper {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 30px;
        margin-bottom: 30px;
    }

    @media (max-width: 1000px) {
        .course-content-wrapper {
            grid-template-columns: 1fr;
        }
    }

    .course-description {
        background: white;
        padding: 25px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        line-height: 1.6;
    }

    .course-description h3 {
        margin-top: 0;
        color: #333;
        border-bottom: 2px solid #667eea;
        padding-bottom: 10px;
    }

    .course-sidebar {
        background: white;
        padding: 25px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        height: fit-content;
    }

    .sidebar-item {
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }

    .sidebar-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .sidebar-item strong {
        color: #667eea;
        display: block;
        margin-bottom: 5px;
    }

    .sidebar-item p {
        margin: 0;
        color: #666;
        font-size: 0.95em;
    }

    .btn-cancel-course {
        background-color: #ef4444;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        width: 100%;
        margin-top: 15px;
        font-size: 0.95em;
    }

    .btn-cancel-course:hover {
        background-color: #dc2626;
    }

    .content-section {
        margin-bottom: 30px;
    }

    .content-section h3 {
        font-size: 1.5em;
        margin-bottom: 20px;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .lesson-item,
    .assignment-item {
        background: white;
        padding: 20px;
        margin-bottom: 15px;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border-left: 4px solid #667eea;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .lesson-item:hover,
    .assignment-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .lesson-item h4,
    .assignment-item h4 {
        margin: 0 0 10px 0;
        color: #333;
        font-size: 1.1em;
    }

    .lesson-item p,
    .assignment-item p {
        margin: 8px 0;
        color: #666;
        font-size: 0.95em;
        line-height: 1.5;
    }

    .lesson-item .lesson-meta {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.85em;
        color: #999;
    }

    .assignment-deadline {
        display: inline-block;
        background: #fef3c7;
        color: #92400e;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.85em;
        font-weight: 500;
    }

    .deadline-passed {
        background: #fee2e2;
        color: #7f1d1d;
    }

    .content-link {
        display: inline-block;
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        margin-top: 10px;
    }

    .content-link:hover {
        text-decoration: underline;
    }

    .empty-state {
        background: #f9fafb;
        padding: 40px;
        border-radius: 8px;
        text-align: center;
        color: #999;
        font-style: italic;
    }

    .tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        border-bottom: 2px solid #eee;
    }

    .tab-btn {
        padding: 12px 20px;
        background: none;
        border: none;
        cursor: pointer;
        font-size: 1em;
        color: #666;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
    }

    .tab-btn.active {
        color: #667eea;
        border-bottom-color: #667eea;
    }

    .tab-btn:hover {
        color: #667eea;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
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
                <a href="../courses/" class="nav-link">Khóa học</a>
                <a href="index.php" class="nav-link active">Khóa học của tôi</a>
                <a href="../profile.php" class="nav-link">Hồ sơ cá nhân</a>
                <a href="../auth/logout.php" class="nav-link logout">Đăng xuất</a>
            </nav>
        </div>

        <div class="main-content">
            <!-- Course Header -->
            <div class="course-detail-header">
                <h1><?php echo htmlspecialchars($course_info['ten_khoa_hoc']); ?></h1>
                <?php if ($course_info['ma_khoa']): ?>
                <p style="margin: 5px 0 0 0; opacity: 0.9;">
                    Mã khóa học: <strong><?php echo htmlspecialchars($course_info['ma_khoa']); ?></strong>
                </p>
                <?php endif; ?>
                <div class="course-meta">
                    <div class="course-meta-item">
                        👨‍🏫 <span><strong>Giáo viên:</strong>
                            <?php echo htmlspecialchars($course_info['ho_ten'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="course-meta-item">
                        📅 <span><strong>Bắt đầu:</strong>
                            <?php echo date('d/m/Y', strtotime($course_info['ngay_bat_dau'])); ?></span>
                    </div>
                    <div class="course-meta-item">
                        🏁 <span><strong>Kết thúc:</strong>
                            <?php echo date('d/m/Y', strtotime($course_info['ngay_ket_thuc'])); ?></span>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="course-content-wrapper">
                <div>
                    <!-- Course Description -->
                    <div class="course-description">
                        <h3>📖 Mô tả khóa học</h3>
                        <p><?php echo nl2br(htmlspecialchars($course_info['mo_ta'] ?? 'Chưa có mô tả')); ?></p>
                    </div>

                    <!-- Tabs for Lessons and Assignments -->
                    <div style="margin-top: 30px;">
                        <div class="tabs">
                            <button class="tab-btn active" onclick="switchTab('lessons')">
                                📚 Bài Học (<?php echo count($lessons); ?>)
                            </button>
                            <button class="tab-btn" onclick="switchTab('assignments')">
                                ✏️ Bài Tập (<?php echo count($assignments); ?>)
                            </button>
                        </div>

                        <!-- Lessons Tab -->
                        <div id="lessons" class="tab-content active">
                            <div class="content-section">
                                <?php if (count($lessons) > 0): ?>
                                <?php foreach ($lessons as $lesson): ?>
                                <div class="lesson-item">
                                    <h4><?php echo htmlspecialchars($lesson['tieu_de'] ?? $lesson['Title'] ?? 'N/A'); ?>
                                    </h4>
                                    <div class="lesson-meta">
                                        <span>Bài
                                            <?php echo htmlspecialchars($lesson['thu_tu'] ?? $lesson['OrderIndex'] ?? 'N/A'); ?></span>
                                        <?php if ($lesson['link_noi_dung'] ?? $lesson['ContentURL']): ?>
                                        <a href="<?php echo htmlspecialchars($lesson['link_noi_dung'] ?? $lesson['ContentURL']); ?>"
                                            target="_blank" class="content-link">
                                            🔗 Xem nội dung
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <div class="empty-state">
                                    📭 Khóa học này chưa có bài học nào
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Assignments Tab -->
                        <div id="assignments" class="tab-content">
                            <div class="content-section">
                                <?php if (count($assignments) > 0): ?>
                                <?php foreach ($assignments as $assignment): 
                                        $deadline_str = $assignment['han_nop'] ?? $assignment['Deadline'] ?? date('Y-m-d');
                                        $deadline = strtotime($deadline_str);
                                        $now = time();
                                        $is_passed = $deadline < $now;
                                    ?>
                                <div class="assignment-item">
                                    <h4><?php echo htmlspecialchars($assignment['tieu_de'] ?? $assignment['Title'] ?? 'N/A'); ?>
                                    </h4>
                                    <p><?php echo nl2br(htmlspecialchars($assignment['mo_ta'] ?? $assignment['Description'] ?? 'Chưa có mô tả')); ?>
                                    </p>
                                    <div>
                                        <span
                                            class="assignment-deadline <?php echo $is_passed ? 'deadline-passed' : ''; ?>">
                                            ⏰ Hạn chót: <?php echo date('d/m/Y H:i', $deadline); ?>
                                            <?php echo $is_passed ? ' (Đã quá hạn)' : ''; ?>
                                        </span>
                                    </div>
                                    <?php if ($_SESSION['role'] === 'student'): ?>
                                    <a href="submit-assignment.php?course_id=<?php echo $course_id; ?>&assignment_id=<?php echo htmlspecialchars($assignment['ma_bai_tap']); ?>"
                                        class="content-link">📤 Nộp bài</a>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <div class="empty-state">
                                    📭 Khóa học này chưa có bài tập nào
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="course-sidebar">
                    <div class="sidebar-item">
                        <strong>💰 Trạng thái</strong>
                        <p style="color: #10b981; font-weight: 500;">✅ Đã đăng ký</p>
                    </div>

                    <div class="sidebar-item">
                        <strong>👥 Số học viên</strong>
                        <p><?php echo count($course->getEnrolledStudents($course_id)); ?> người</p>
                    </div>

                    <div class="sidebar-item">
                        <strong> Liên hệ giáo viên</strong>
                        <p><a href="mailto:<?php echo htmlspecialchars($course_info['email']); ?>"
                                style="color: #667eea; text-decoration: none;">
                                <?php echo htmlspecialchars($course_info['email'] ?? 'N/A'); ?>
                            </a></p>
                    </div>

                    <button class="btn-cancel-course" onclick="cancelEnrollment(<?php echo $course_id; ?>)">
                        🚫 Hủy đăng ký
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    function switchTab(tabName) {
        // Hide all tabs
        const tabs = document.querySelectorAll('.tab-content');
        tabs.forEach(tab => tab.classList.remove('active'));

        const buttons = document.querySelectorAll('.tab-btn');
        buttons.forEach(btn => btn.classList.remove('active'));

        // Show selected tab
        document.getElementById(tabName).classList.add('active');
        event.target.classList.add('active');
    }

    function cancelEnrollment(courseId) {
        if (confirm('Bạn chắc chắn muốn hủy đăng ký khóa học này?')) {
            // Get enrollment ID via API then redirect to cancel
            const xhr = new XMLHttpRequest();
            xhr.open('GET', '../api/get_enrollment.php?course_id=' + courseId, true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        if (data.enrollment_id) {
                            window.location.href = 'cancel.php?id=' + data.enrollment_id;
                        } else {
                            alert('Không thể lấy thông tin đăng ký');
                        }
                    } catch (e) {
                        alert('Lỗi: ' + e.message);
                    }
                }
            };
            xhr.send();
        }
    }
    </script>
</body>

</html>