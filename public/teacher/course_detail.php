<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    header('Location: courses.php');
    exit();
}

// Xác thực rằng khóa học được phân công cho giáo viên
$checkAssignStmt = $conn->prepare("
    SELECT k.ma_khoa_hoc FROM khoa_hoc k 
    INNER JOIN phan_cong_giang_vien pc ON k.ma_khoa_hoc = pc.ma_khoa_hoc 
    WHERE k.ma_khoa_hoc = ? AND pc.ma_nguoi_dung = ?
");
$checkAssignStmt->bind_param("ii", $course_id, $user_id);
$checkAssignStmt->execute();
if (!$checkAssignStmt->get_result()->fetch_assoc()) {
    header('Location: courses.php');
    exit();
}
$checkAssignStmt->close();

// Lấy thông tin khóa học
$courseQuery = "SELECT ma_khoa_hoc, ten_khoa_hoc, mo_ta, ngay_bat_dau, ngay_ket_thuc FROM khoa_hoc WHERE ma_khoa_hoc = ?";
$courseStmt = $conn->prepare($courseQuery);
$courseStmt->bind_param("i", $course_id);
$courseStmt->execute();
$course = $courseStmt->get_result()->fetch_assoc();
$courseStmt->close();

// Lấy danh sách sinh viên
$studentsQuery = "SELECT DISTINCT nd.ma_nguoi_dung, nd.ho_ten, nd.email FROM nguoi_dung nd 
                  INNER JOIN dang_ky_khoa_hoc dk ON nd.ma_nguoi_dung = dk.ma_nguoi_dung 
                  WHERE dk.ma_khoa_hoc = ? AND nd.vai_tro = 'Student'";
$studentsStmt = $conn->prepare($studentsQuery);
$studentsStmt->bind_param("i", $course_id);
$studentsStmt->execute();
$students = $studentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$studentsStmt->close();

// Lấy danh sách bài giảng
$lessonsQuery = "SELECT * FROM bai_hoc WHERE ma_khoa_hoc = ? ORDER BY thu_tu";
$lessonsStmt = $conn->prepare($lessonsQuery);
$lessonsStmt->bind_param("i", $course_id);
$lessonsStmt->execute();
$lessons = $lessonsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lessonsStmt->close();

// Lấy danh sách bài tập
$assignmentsQuery = "SELECT * FROM bai_tap WHERE ma_khoa_hoc = ? ORDER BY han_nop";
$assignmentsStmt = $conn->prepare($assignmentsQuery);
$assignmentsStmt->bind_param("i", $course_id);
$assignmentsStmt->execute();
$assignments = $assignmentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$assignmentsStmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý khóa học - Giảng viên</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .course-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        .course-header h1 {
            margin: 0 0 10px 0;
            font-size: 32px;
        }
        .course-header p {
            margin: 5px 0;
            opacity: 0.9;
        }
        .tabs {
            display: flex;
            gap: 15px;
            border-bottom: 2px solid #ddd;
            margin-bottom: 20px;
            overflow-x: auto;
        }
        .tab-link {
            padding: 12px 20px;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .tab-link.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .info-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .info-value {
            font-size: 16px;
            color: #333;
            font-weight: 600;
        }
        .student-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .student-item {
            padding: 12px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .student-item:last-child {
            border-bottom: none;
        }
        .student-name {
            font-weight: 600;
            color: #333;
        }
        .student-email {
            font-size: 13px;
            color: #666;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .content-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .content-item:last-child {
            border-bottom: none;
        }
        .btn-small {
            padding: 6px 12px;
            margin: 0 5px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit {
            background-color: #ffc107;
            color: #333;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        .btn-add {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'includes/teacher_sidebar.php'; ?>

        <div class="main-content">
            <!-- Course Header -->
            <div class="course-header">
                <h1><?= htmlspecialchars($course['ten_khoa_hoc']) ?></h1>
                <p><?= htmlspecialchars($course['mo_ta'] ?? '') ?></p>
                <div style="margin-top: 15px; opacity: 0.9;">
                    📅 <?= date('d/m/Y', strtotime($course['ngay_bat_dau'])) ?> → <?= date('d/m/Y', strtotime($course['ngay_ket_thuc'])) ?>
                </div>
            </div>

            <!-- Thông tin chung -->
            <div class="card">
                <h3>📊 Tổng Quan</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Tổng số sinh viên</div>
                        <div class="info-value"><?= count($students) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Số bài giảng</div>
                        <div class="info-value"><?= count($lessons) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Số bài tập</div>
                        <div class="info-value"><?= count($assignments) ?></div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <a href="#" class="tab-link active" onclick="switchTab('students'); return false;">
                    👥 Sinh viên (<?= count($students) ?>)
                </a>
                <a href="#" class="tab-link" onclick="switchTab('lessons'); return false;">
                    📖 Bài giảng (<?= count($lessons) ?>)
                </a>
                <a href="#" class="tab-link" onclick="switchTab('assignments'); return false;">
                    📝 Bài tập (<?= count($assignments) ?>)
                </a>
            </div>

            <!-- Tab: Sinh viên -->
            <div id="students" class="tab-content active">
                <div class="card">
                    <h3>Danh sách sinh viên</h3>
                    <?php if (count($students) > 0): ?>
                        <ul class="student-list">
                            <?php foreach ($students as $student): ?>
                                <li class="student-item">
                                    <div>
                                        <div class="student-name"><?= htmlspecialchars($student['ho_ten']) ?></div>
                                        <div class="student-email"><?= htmlspecialchars($student['email']) ?></div>
                                    </div>
                                    <div>
                                        <span style="background-color: #e7f3ff; padding: 6px 12px; border-radius: 20px; font-size: 12px;">
                                            ID: <?= $student['ma_nguoi_dung'] ?>
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Chưa có sinh viên nào đăng ký khóa học này.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Bài giảng -->
            <div id="lessons" class="tab-content">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3>Danh sách bài giảng</h3>
                        <a href="add_lesson.php?course_id=<?= $course_id ?>" class="btn-add">➕ Thêm bài giảng</a>
                    </div>
                    <?php if (count($lessons) > 0): ?>
                        <div>
                            <?php foreach ($lessons as $lesson): ?>
                                <div class="content-item">
                                    <div>
                                        <div style="font-weight: 600; color: #333;">
                                            <?= htmlspecialchars($lesson['tieu_de']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: #666; margin-top: 5px;">
                                            🔗 <?= htmlspecialchars(substr($lesson['link_noi_dung'] ?? 'N/A', 0, 50)) ?>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="edit_lesson.php?id=<?= $lesson['ma_bai_hoc'] ?>" class="btn-small btn-edit">Sửa</a>
                                        <a href="delete_lesson.php?id=<?= $lesson['ma_bai_hoc'] ?>" class="btn-small btn-delete" onclick="return confirm('Bạn có chắc muốn xóa bài giảng này không?')">Xóa</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Chưa có bài giảng nào. <a href="add_lesson.php?course_id=<?= $course_id ?>" style="color: #667eea;">Thêm bài giảng</a></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Bài tập -->
            <div id="assignments" class="tab-content">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3>Danh sách bài tập</h3>
                        <a href="add_assignment.php?course_id=<?= $course_id ?>" class="btn-add">➕ Thêm bài tập</a>
                    </div>
                    <?php if (count($assignments) > 0): ?>
                        <div>
                            <?php foreach ($assignments as $assignment): ?>
                                <div class="content-item">
                                    <div>
                                        <div style="font-weight: 600; color: #333;">
                                            <?= htmlspecialchars($assignment['tieu_de']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: #666; margin-top: 5px;">
                                            📄 <?= htmlspecialchars(substr($assignment['mo_ta'] ?? 'Không có mô tả', 0, 100)) ?>...
                                        </div>
                                        <div style="font-size: 12px; color: #999; margin-top: 5px;">
                                            ⏰ Hạn nộp: <?= date('d/m/Y', strtotime($assignment['han_nop'])) ?>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="submissions.php?assignment_id=<?= $assignment['ma_bai_tap'] ?>" class="btn-small btn-view" style="background-color: #667eea; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; margin-right: 5px;">📬 Bài nộp</a>
                                        <a href="edit_assignment.php?id=<?= $assignment['ma_bai_tap'] ?>" class="btn-small btn-edit">Sửa</a>
                                        <a href="delete_assignment.php?id=<?= $assignment['ma_bai_tap'] ?>" class="btn-small btn-delete" onclick="return confirm('Bạn có chắc muốn xóa bài tập này không?')">Xóa</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Chưa có bài tập nào. <a href="add_assignment.php?course_id=<?= $course_id ?>" style="color: #667eea;">Thêm bài tập</a></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Back Button -->
            <div style="margin-top: 20px;">
                <a href="courses.php" style="padding: 12px 24px; background-color: #6c757d; color: white; text-decoration: none; border-radius: 6px; display: inline-block;">
                    ← Quay lại danh sách
                </a>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Ẩn tất cả tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Bỏ active khỏi tất cả links
            document.querySelectorAll('.tab-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Hiệu ứng từng cái
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
