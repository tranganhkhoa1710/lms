<?php
session_start();

// Kiểm tra đăng nhập
$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: ../auth/login.php');
    exit();
}

// Kết nối database
require_once __DIR__ . '/../includes/config.php';

$courseId = $_GET['id'] ?? 0;
$errorMsg = '';

if ($courseId) {
    try {
        // Bắt đầu transaction
        $pdo->beginTransaction();
        
        // Xóa tất cả đăng ký (enrollment) liên quan
        $sql = "DELETE FROM dang_ky_khoa_hoc WHERE ma_khoa_hoc = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$courseId]);
        
        // Xóa tất cả bài tập liên quan
        $sql = "DELETE FROM bai_tap WHERE ma_khoa_hoc = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$courseId]);
        
        // Xóa tất cả bài học liên quan
        $sql = "DELETE FROM bai_hoc WHERE ma_khoa_hoc = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$courseId]);
        
        // Xóa khóa học
        $sql = "DELETE FROM khoa_hoc WHERE ma_khoa_hoc = ?";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$courseId])) {
            // Commit transaction
            $pdo->commit();
            // Redirect về trang course.php với thông báo thành công
            header('Location: ../pages/course.php?deleted=1');
            exit();
        } else {
            // Rollback nếu xóa khóa học thất bại
            $pdo->rollBack();
            $errorMsg = "Lỗi khi xóa khóa học";
        }
    } catch (Exception $e) {
        // Rollback nếu có lỗi
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMsg = "Lỗi: " . $e->getMessage();
    }
}

// Nếu có lỗi, hiển thị thông báo
if ($errorMsg) {
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Lỗi - Admin LMS</title>
        <link rel="stylesheet" href="../css/style.css">
        <style>
            .error-container {
                max-width: 500px;
                margin: 50px auto;
                padding: 30px;
                border: 1px solid #f5c6cb;
                border-radius: 8px;
                background-color: #f8d7da;
                text-align: center;
            }
            .error-container h2 {
                color: #721c24;
                margin-bottom: 20px;
            }
            .error-container p {
                color: #721c24;
                margin-bottom: 20px;
            }
            .btn-back {
                padding: 10px 20px;
                background-color: #6c757d;
                color: white;
                border: none;
                border-radius: 4px;
                text-decoration: none;
                cursor: pointer;
            }
            .btn-back:hover {
                background-color: #5a6268;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h2>❌ Lỗi</h2>
            <p><?php echo htmlspecialchars($errorMsg); ?></p>
            <a href="../pages/course.php" class="btn-back">← Quay lại</a>
        </div>
    </body>
    </html>
    <?php
}
?>
