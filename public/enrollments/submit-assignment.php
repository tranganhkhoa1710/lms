<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;
$assignment_id = $_GET['assignment_id'] ?? null;

if (!$assignment_id || !$course_id || !is_numeric($assignment_id) || !is_numeric($course_id)) {
    header('Location: index.php');
    exit();
}

require_once(__DIR__ . '/../../config/Database.php');

$db = new Database();
$conn = $db->connect();

// Get assignment details
$assignmentStmt = $conn->prepare("
    SELECT ma_bai_tap, ma_khoa_hoc, tieu_de, mo_ta, han_nop, duong_dan_nop 
    FROM bai_tap 
    WHERE ma_bai_tap = ? AND ma_khoa_hoc = ?
");
$assignmentStmt->bind_param("ii", $assignment_id, $course_id);
$assignmentStmt->execute();
$assignment = $assignmentStmt->get_result()->fetch_assoc();

if (!$assignment) {
    header('Location: view-course.php?id=' . $course_id);
    exit();
}

// Check if student is enrolled
$enrollmentStmt = $conn->prepare("SELECT * FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ?");
$enrollmentStmt->bind_param("ii", $user_id, $course_id);
$enrollmentStmt->execute();
if ($enrollmentStmt->get_result()->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$deadline = strtotime($assignment['han_nop']);
$now = time();
$is_passed = $deadline < $now;
$time_remaining = $deadline - $now;
$days = floor($time_remaining / 86400);
$hours = floor(($time_remaining % 86400) / 3600);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nộp bài - <?php echo htmlspecialchars($assignment['tieu_de']); ?> | LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .submission-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }

        .submission-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .submission-header h1 {
            margin: 0 0 15px 0;
            font-size: 2.2em;
        }

        .submission-header p {
            margin: 5px 0;
            opacity: 0.95;
            font-size: 1.05em;
        }

        .deadline-info {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .deadline-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .deadline-item-value {
            font-weight: 600;
            font-size: 1.1em;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card h2 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            font-size: 1.3em;
        }

        .alert {
            padding: 20px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 4px solid;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-color: #dc3545;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-color: #ffc107;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-color: #17a2b8;
        }

        .alert-icon {
            font-size: 1.3em;
            flex-shrink: 0;
        }

        .submission-link-section {
            text-align: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f0f4f8 0%, #e8f1f8 100%);
            border-radius: 8px;
            border: 2px dashed #667eea;
        }

        .submission-link-label {
            display: block;
            color: #555;
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 1.05em;
        }

        .submission-link-button {
            display: inline-block;
            padding: 20px 50px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1em;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .submission-link-button:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.4);
        }

        .submission-link-hint {
            display: block;
            margin-top: 20px;
            color: #666;
            font-size: 0.95em;
        }

        .no-link-message {
            background: #fff3cd;
            padding: 30px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            text-align: center;
            color: #856404;
        }

        .description {
            line-height: 1.8;
            color: #555;
            white-space: pre-wrap;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 4px;
        }

        .tips {
            background: #f0f4f8;
            padding: 20px;
            border-radius: 4px;
            border-left: 4px solid #667eea;
        }

        .tips h3 {
            margin-top: 0;
            color: #333;
        }

        .tips ul {
            margin: 10px 0;
            padding-left: 20px;
            color: #555;
        }

        .tips li {
            margin: 8px 0;
            line-height: 1.6;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .assignment-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
        }

        .info-label {
            font-weight: 600;
            color: #666;
            font-size: 0.9em;
            display: block;
            margin-bottom: 8px;
        }

        .info-value {
            color: #333;
            font-size: 1.05em;
        }

        @media (max-width: 600px) {
            .assignment-info-grid {
                grid-template-columns: 1fr;
            }

            .deadline-info {
                flex-direction: column;
                gap: 15px;
            }

            .submission-link-button {
                padding: 15px 30px;
                font-size: 1em;
            }
        }
    </style>
</head>
<body>
    <div class="submission-container">
        <a href="view-course.php?id=<?= $course_id ?>" class="back-link">← Quay lại bài học</a>

        <div class="submission-header">
            <h1><?= htmlspecialchars($assignment['tieu_de']) ?></h1>
            <p>📋 Bài Tập - <?= htmlspecialchars($assignment['tieu_de']) ?></p>
            
            <div class="deadline-info">
                <div class="deadline-item">
                    <span>📅 Hạn nộp:</span>
                    <span class="deadline-item-value"><?= date('d/m/Y H:i', $deadline) ?></span>
                </div>
                <?php if (!$is_passed): ?>
                <div class="deadline-item">
                    <span>⏱️ Còn lại:</span>
                    <span class="deadline-item-value"><?= $days ?> ngày <?= $hours ?> giờ</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Deadline warning -->
        <?php if ($is_passed): ?>
        <div class="alert alert-danger">
            <span class="alert-icon">⏰</span>
            <div>
                <strong>Thời hạn nộp bài đã hết!</strong>
                <p style="margin: 5px 0 0 0;">Bạn không còn có thể nộp bài tập này. Vui lòng liên hệ với giảng viên nếu có vấn đề.</p>
            </div>
        </div>
        <?php elseif ($days === 0 && $hours <= 24): ?>
        <div class="alert alert-warning">
            <span class="alert-icon">⚠️</span>
            <div>
                <strong>Hạn nộp bài sắp tới!</strong>
                <p style="margin: 5px 0 0 0;">Bạn chỉ còn <?= $hours ?> giờ để nộp bài. Hãy hoàn thành càng sớm càng tốt.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Assignment Description -->
        <?php if (!empty($assignment['mo_ta'])): ?>
        <div class="card">
            <h2>📝 Mô Tả Bài Tập</h2>
            <div class="description">
                <?= htmlspecialchars($assignment['mo_ta']) ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Submission Link -->
        <div class="card">
            <h2>🔗 Nộp Bài Tập</h2>
            
            <?php if (!empty($assignment['duong_dan_nop'])): ?>
                <div class="submission-link-section">
                    <span class="submission-link-label">
                        👇 Nhấn vào nút dưới đây để nộp bài của bạn:
                    </span>
                    <a href="<?= htmlspecialchars($assignment['duong_dan_nop']) ?>" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="submission-link-button">
                        📤 Nộp Bài Tập
                    </a>
                    <span class="submission-link-hint">
                        (Link sẽ mở trong tab mới)
                    </span>
                </div>
            <?php else: ?>
                <div class="no-link-message">
                    ⚠️ <strong>Giảng viên chưa cập nhật link nộp bài!</strong><br>
                    Vui lòng quay lại sau hoặc liên hệ trực tiếp với giảng viên để biết thêm chi tiết.
                </div>
            <?php endif; ?>
        </div>

        <!-- Tips -->
        <div class="card">
            <div class="tips">
                <h3>💡 Lưu Ý Khi Nộp Bài</h3>
                <ul>
                    <li>✓ Kiểm tra kỹ nội dung bài tập trước khi nộp</li>
                    <li>✓ Đảm bảo file của bạn được tải lên hoàn toàn</li>
                    <li>✓ Nộp bài trước hạn để tránh rủi ro kết nối mạng</li>
                    <li>✓ Giữ lại bản sao file của bạn để làm bằng chứng</li>
                    <li>✓ Nếu có vấn đề kỹ thuật, liên hệ giảng viên ngay</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
