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
$course_id = $_GET['course_id'] ?? null;
$message = '';
$error = '';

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
$courseQuery = "SELECT ma_khoa_hoc, ten_khoa_hoc FROM khoa_hoc WHERE ma_khoa_hoc = ?";
$courseStmt = $conn->prepare($courseQuery);
$courseStmt->bind_param("i", $course_id);
$courseStmt->execute();
$course = $courseStmt->get_result()->fetch_assoc();
$courseStmt->close();

// Lấy số thứ tự tiếp theo
$maxOrderStmt = $conn->prepare("SELECT MAX(thu_tu) as max_order FROM bai_hoc WHERE ma_khoa_hoc = ?");
$maxOrderStmt->bind_param("i", $course_id);
$maxOrderStmt->execute();
$maxOrderResult = $maxOrderStmt->get_result()->fetch_assoc();
$nextOrder = ($maxOrderResult['max_order'] ?? 0) + 1;
$maxOrderStmt->close();

// Xử lý form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['tieu_de'] ?? '');
    $link = trim($_POST['link_noi_dung'] ?? '');
    $order = intval($_POST['thu_tu'] ?? $nextOrder);

    // Validation
    if (empty($title)) {
        $error = 'Vui lòng nhập tiêu đề bài giảng';
    } elseif (empty($link)) {
        $error = 'Vui lòng nhập link nội dung';
    } elseif ($order <= 0) {
        $error = 'Thứ tự phải lớn hơn 0';
    } else {
        // Thêm bài giảng
        $insertStmt = $conn->prepare("
            INSERT INTO bai_hoc (ma_khoa_hoc, tieu_de, link_noi_dung, thu_tu) 
            VALUES (?, ?, ?, ?)
        ");
        $insertStmt->bind_param("issi", $course_id, $title, $link, $order);
        
        if ($insertStmt->execute()) {
            $message = 'Thêm bài giảng thành công!';
            // Redirect sau 1.5 giây
            header('Refresh: 1.5; url=course_detail.php?id=' . $course_id);
        } else {
            $error = 'Lỗi khi thêm bài giảng: ' . $conn->error;
        }
        $insertStmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm bài giảng - Giảng viên</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
        }
        .btn-primary {
            background-color: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background-color: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .alert {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .header-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .header-info h2 {
            margin: 0 0 8px 0;
            font-size: 24px;
        }
        .header-info p {
            margin: 0;
            opacity: 0.9;
            font-size: 14px;
        }
        .form-notes {
            background-color: #f0f4ff;
            border-left: 4px solid #667eea;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #444;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'includes/teacher_sidebar.php'; ?>

        <div class="main-content">
            <div class="form-container">
                <div class="header-info">
                    <h2>➕ Thêm bài giảng</h2>
                    <p>Khóa học: <?= htmlspecialchars($course['ten_khoa_hoc']) ?></p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-success">
                        ✅ <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        ❌ <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="tieu_de">📖 Tiêu đề bài giảng <span style="color: #dc3545;">*</span></label>
                        <input 
                            type="text" 
                            id="tieu_de" 
                            name="tieu_de" 
                            placeholder="Ví dụ: Giới thiệu về Python" 
                            value="<?= htmlspecialchars($_POST['tieu_de'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="link_noi_dung">🔗 Link nội dung <span style="color: #dc3545;">*</span></label>
                        <input 
                            type="url" 
                            id="link_noi_dung" 
                            name="link_noi_dung" 
                            placeholder="Ví dụ: https://youtube.com/watch?v=..." 
                            value="<?= htmlspecialchars($_POST['link_noi_dung'] ?? '') ?>"
                            required
                        >
                        <div class="form-notes" style="margin-top: 8px;">
                            💡 Có thể là link YouTube, Google Drive, hoặc website khác
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="thu_tu">📊 Thứ tự bài giảng</label>
                        <input 
                            type="number" 
                            id="thu_tu" 
                            name="thu_tu" 
                            min="1" 
                            value="<?= htmlspecialchars($_POST['thu_tu'] ?? $nextOrder) ?>"
                        >
                        <div class="form-notes" style="margin-top: 8px;">
                            ℹ️ Thứ tự tiếp theo: <?= $nextOrder ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            ✅ Thêm bài giảng
                        </button>
                        <a href="course_detail.php?id=<?= $course_id ?>" class="btn btn-secondary">
                            ← Quay lại
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>