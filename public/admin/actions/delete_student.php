<?php
session_start();

// Kiểm tra đăng nhập - hỗ trợ cả admin từ /admin/ (admin_id) và /public/ (user_id)
$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: ../auth/login.php');
    exit();
}

// Kết nối database
require_once __DIR__ . '/../includes/config.php';

$id = $_GET['id'] ?? 0;
$source = $_GET['source'] ?? 'users'; // Mặc định là users table

// Validate source
if (!in_array($source, ['nguoi_dung', 'nguoi_quan_tri'])) {
    $source = 'nguoi_dung';
}

$errorMsg = '';
$role = $_GET['role'] ?? 'Student'; // Lưu role để quay lại trang đúng

if ($id) {
    try {
        if ($source === 'nguoi_quan_tri') {
            // Xóa admin
            $deleteSql = "DELETE FROM nguoi_quan_tri WHERE ma_admin = ?";
        } else {
            // Xóa từ nguoi_dung - phải xóa các bản ghi liên quan trước
            
            // 1. Tìm tất cả khóa học do người này tạo
            $getCoursesSql = "SELECT ma_khoa_hoc FROM khoa_hoc WHERE tao_boi = ?";
            $getCoursesStmt = $pdo->prepare($getCoursesSql);
            $getCoursesStmt->execute([$id]);
            $courses = $getCoursesStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // 2. Xóa các dữ liệu liên quan đến từng khóa học
            foreach ($courses as $courseId) {
                // Xóa đăng ký khóa học
                $sql = "DELETE FROM dang_ky_khoa_hoc WHERE ma_khoa_hoc = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$courseId]);
                
                // Xóa bài tập
                $sql = "DELETE FROM bai_tap WHERE ma_khoa_hoc = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$courseId]);
                
                // Xóa bài học
                $sql = "DELETE FROM bai_hoc WHERE ma_khoa_hoc = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$courseId]);
                
                // Xóa khóa học
                $sql = "DELETE FROM khoa_hoc WHERE ma_khoa_hoc = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$courseId]);
            }
            
            // 3. Xóa các đăng ký khóa học của người dùng này
            $deleteEnrollSql = "DELETE FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ?";
            $deleteEnrollStmt = $pdo->prepare($deleteEnrollSql);
            $deleteEnrollStmt->execute([$id]);
            
            // 4. Xóa tài khoản người dùng
            $deleteSql = "DELETE FROM nguoi_dung WHERE ma_nguoi_dung = ?";
        }

        $deleteStmt = $pdo->prepare($deleteSql);
        
        if ($deleteStmt->execute([$id])) {
            // Redirect về trang student.php với role filter
            header('Location: ../pages/student.php?role=' . urlencode($role) . '&deleted=1');
            exit();
        } else {
            $errorMsg = "Lỗi khi xóa tài khoản";
        }
    } catch (Exception $e) {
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
            <a href="../pages/student.php" class="btn-back">← Quay lại</a>
        </div>
    </body>
    </html>
    <?php
}
?>
