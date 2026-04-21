<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../auth/login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$assignment_id = $_GET['assignment_id'] ?? null;

if (!$assignment_id || !is_numeric($assignment_id)) {
    header('Location: course_detail.php');
    exit();
}

require_once __DIR__ . '/../../config/Database.php';
$conn = (new Database())->connect();

// Get assignment details
$stmt = $conn->prepare("SELECT * FROM bai_tap WHERE ma_bai_tap = ?");
$stmt->bind_param("i", $assignment_id);
$stmt->execute();
$assignment = $stmt->get_result()->fetch_assoc();

if (!$assignment) {
    header('Location: course_detail.php');
    exit();
}

// Check if teacher is assigned to this course
$checkStmt = $conn->prepare("SELECT * FROM phan_cong_giang_vien WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ?");
$checkStmt->bind_param("ii", $teacher_id, $assignment['ma_khoa_hoc']);
$checkStmt->execute();

if ($checkStmt->get_result()->num_rows === 0) {
    header('Location: course_detail.php');
    exit();
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submission_link = trim($_POST['submission_link'] ?? '');
    
    if (empty($submission_link)) {
        $message = '<div class="alert alert-error">⚠️ Vui lòng nhập link nộp bài</div>';
    } else if (!filter_var($submission_link, FILTER_VALIDATE_URL)) {
        $message = '<div class="alert alert-error">⚠️ Link không hợp lệ. Vui lòng nhập URL đầy đủ (ví dụ: https://...)</div>';
    } else {
        // Update submission link
        $updateStmt = $conn->prepare("UPDATE bai_tap SET duong_dan_nop = ? WHERE ma_bai_tap = ?");
        
        if (!$updateStmt) {
            $message = '<div class="alert alert-error">❌ Lỗi cơ sở dữ liệu: ' . htmlspecialchars($conn->error) . '</div>';
        } else {
            $updateStmt->bind_param("si", $submission_link, $assignment_id);
            
            if ($updateStmt->execute()) {
                $message = '<div class="alert alert-success">✓ Cập nhật link nộp bài thành công!</div>';
                $assignment['duong_dan_nop'] = $submission_link;
            } else {
                $message = '<div class="alert alert-error">❌ Có lỗi khi cập nhật link: ' . htmlspecialchars($updateStmt->error) . '</div>';
            }
        }
    }
}

$deadline = strtotime($assignment['han_nop']);
$now = time();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Nộp Bài - <?= htmlspecialchars($assignment['tieu_de']) ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .container {
        max-width: 900px;
        margin: 0 auto;
        padding: 20px;
    }

    .header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 8px;
        margin-bottom: 30px;
    }

    .header h1 {
        margin: 0 0 10px 0;
        font-size: 2em;
    }

    .header p {
        margin: 5px 0;
        opacity: 0.9;
    }

    .card {
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 25px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
        font-size: 1em;
    }

    input[type="text"],
    input[type="url"],
    textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1em;
        box-sizing: border-box;
        font-family: inherit;
    }

    input[type="text"]:focus,
    input[type="url"]:focus,
    textarea:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    textarea {
        resize: vertical;
        min-height: 100px;
    }

    .button-group {
        display: flex;
        gap: 10px;
    }

    button,
    a.btn {
        padding: 12px 24px;
        border: none;
        border-radius: 4px;
        font-size: 1em;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
    }

    .btn-primary {
        background: #667eea;
        color: white;
    }

    .btn-primary:hover {
        background: #5568d3;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
    }

    .btn-secondary {
        background: #999;
        color: white;
    }

    .btn-secondary:hover {
        background: #666;
    }

    .alert {
        padding: 15px 20px;
        border-radius: 4px;
        margin-bottom: 20px;
        border-left: 4px solid;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border-color: #28a745;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border-color: #dc3545;
    }

    .info-box {
        background: #f0f4f8;
        padding: 20px;
        border-left: 4px solid #667eea;
        border-radius: 4px;
        margin-bottom: 25px;
    }

    .info-box strong {
        color: #333;
    }

    .info-box p {
        margin: 8px 0;
        color: #555;
        line-height: 1.6;
    }

    .current-link {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 4px;
        border: 1px solid #ddd;
        margin-top: 20px;
    }

    .current-link h3 {
        margin-top: 0;
        color: #333;
    }

    .link-item {
        background: white;
        padding: 15px;
        border-radius: 4px;
        word-break: break-all;
        font-weight: 500;
        color: #667eea;
    }

    .link-item a {
        color: #667eea;
        text-decoration: none;
    }

    .link-item a:hover {
        text-decoration: underline;
    }

    .no-link {
        color: #999;
        font-style: italic;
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

    .assignment-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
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
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .info-value {
        color: #333;
        margin-top: 8px;
        font-size: 1.1em;
    }
    </style>
</head>

<body>
    <div class="container">
        <a href="course_detail.php?id=<?= $assignment['ma_khoa_hoc'] ?>" class="back-link">← Quay lại khóa học</a>

        <div class="header">
            <h1>📎 Quản Lý Link Nộp Bài</h1>
            <p><?= htmlspecialchars($assignment['tieu_de']) ?></p>
        </div>

        <?= $message ?>

        <div class="card">
            <div class="info-box">
                <strong>💡 Hướng dẫn:</strong>
                <p>Cung cấp link (Google Drive, OneDrive, Dropbox, v.v.) nơi sinh viên sẽ nộp bài tập của họ. Sinh viên
                    sẽ thấy link này khi vào trang nộp bài.</p>
                <p style="margin-bottom: 0;"><strong>Ví dụ:</strong> https://drive.google.com/drive/folders/1ABC...,
                    https://onedrive.live.com/?...</p>
            </div>

            <div class="assignment-info">
                <div class="info-item">
                    <div class="info-label">📝 Bài Tập</div>
                    <div class="info-value"><?= htmlspecialchars($assignment['tieu_de']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">📅 Hạn Nộp</div>
                    <div class="info-value"><?= date('d/m/Y H:i', $deadline) ?></div>
                </div>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="submission_link">🔗 Link Nộp Bài:</label>
                    <input type="url" id="submission_link" name="submission_link"
                        placeholder="https://drive.google.com/drive/folders/..."
                        value="<?= htmlspecialchars($assignment['duong_dan_nop'] ?? '') ?>" required>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-primary">💾 Lưu Link</button>
                    <a href="course_detail.php?id=<?= $assignment['ma_khoa_hoc'] ?>" class="btn-secondary">Hủy</a>
                </div>
            </form>

            <?php if (!empty($assignment['duong_dan_nop'])): ?>
            <div class="current-link">
                <h3>✓ Link Hiện Tại:</h3>
                <div class="link-item">
                    <a href="<?= htmlspecialchars($assignment['duong_dan_nop']) ?>" target="_blank"
                        rel="noopener noreferrer">
                        🔗 <?= htmlspecialchars($assignment['duong_dan_nop']) ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>