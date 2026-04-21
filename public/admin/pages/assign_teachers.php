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

$course_id = $_GET['id'] ?? null;
$message = '';
$error = '';

if (!$course_id) {
    header('Location: course.php');
    exit();
}

try {
    // Lấy thông tin khóa học
    $courseStmt = $pdo->prepare("SELECT ma_khoa_hoc, ten_khoa_hoc, mo_ta FROM khoa_hoc WHERE ma_khoa_hoc = ?");
    $courseStmt->execute([$course_id]);
    $course = $courseStmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        header('Location: course.php');
        exit();
    }

    // Lấy danh sách tất cả giáo viên
    $teachersStmt = $pdo->prepare("SELECT ma_nguoi_dung, ho_ten, ten_dang_nhap FROM nguoi_dung WHERE vai_tro = 'Teacher' ORDER BY ho_ten");
    $teachersStmt->execute();
    $teachers = $teachersStmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy danh sách giáo viên đã được phân công cho khóa học này
    $assignedStmt = $pdo->prepare("SELECT ma_nguoi_dung FROM phan_cong_giang_vien WHERE ma_khoa_hoc = ?");
    $assignedStmt->execute([$course_id]);
    $assignedTeachers = $assignedStmt->fetchAll(PDO::FETCH_COLUMN);

    // Xử lý cập nhật phân công
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $selected_teachers = $_POST['teachers'] ?? [];

        try {
            // Bắt đầu transaction
            $pdo->beginTransaction();

            // Xóa tất cả phân công cũ cho khóa học này
            $deleteStmt = $pdo->prepare("DELETE FROM phan_cong_giang_vien WHERE ma_khoa_hoc = ?");
            $deleteStmt->execute([$course_id]);

            // Thêm phân công mới
            if (!empty($selected_teachers)) {
                $insertStmt = $pdo->prepare("INSERT INTO phan_cong_giang_vien (ma_khoa_hoc, ma_nguoi_dung) VALUES (?, ?)");
                foreach ($selected_teachers as $teacher_id) {
                    $insertStmt->execute([$course_id, $teacher_id]);
                }
            }

            // Commit transaction
            $pdo->commit();
            $message = 'Phân công giáo viên thành công!';

            // Cập nhật lại danh sách giáo viên đã được phân công
            $assignedStmt = $pdo->prepare("SELECT ma_nguoi_dung FROM phan_cong_giang_vien WHERE ma_khoa_hoc = ?");
            $assignedStmt->execute([$course_id]);
            $assignedTeachers = $assignedStmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Lỗi khi cập nhật phân công: ' . $e->getMessage();
        }
    }
} catch (Exception $e) {
    $error = 'Lỗi hệ thống: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phân công giáo viên - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #f9f9f9;
            transition: all 0.3s;
        }
        .checkbox-item:hover {
            background-color: #f0f0f0;
            border-color: #28a745;
        }
        .checkbox-item input[type="checkbox"] {
            margin-right: 10px;
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .checkbox-item label {
            cursor: pointer;
            flex: 1;
            margin: 0;
        }
        .checkbox-item .teacher-info {
            font-size: 14px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>LMS Admin</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="student.php" class="nav-link">Quản lý tài khoản</a>
                <a href="course.php" class="nav-link active">Khóa học</a>
                <a href="../auth/logout.php" class="nav-link logout">Dăng xuất</a>
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- HEADER -->
            <div class="header">
                <h1>Phân công giáo viên cho khóa học</h1>
            </div>

            <!-- CONTENT -->
            <div class="content">
                <div class="card">
                    <div class="card-header">
                        <h3>Khóa học: <strong><?php echo htmlspecialchars($course['ten_khoa_hoc']); ?></strong></h3>
                        <p style="color: #666; margin-top: 5px; font-size: 14px;">
                            <?php echo htmlspecialchars(substr($course['mo_ta'] ?? '', 0, 100)); ?>
                        </p>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($message)): ?>
                        <div class="alert alert-success" style="padding: 12px; margin-bottom: 20px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px;">
                            ✓ <?php echo htmlspecialchars($message); ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" style="padding: 12px; margin-bottom: 20px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 4px;">
                            ✗ <?php echo htmlspecialchars($error); ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST">
                            <h4>Chọn giáo viên để phân công cho khóa học này:</h4>
                            <p style="color: #666; font-size: 14px; margin-bottom: 15px;">
                                (<?php echo count($assignedTeachers); ?> giáo viên đã được phân công)
                            </p>
                            
                            <?php if (count($teachers) > 0): ?>
                            <div class="checkbox-group">
                                <?php foreach ($teachers as $teacher): ?>
                                <div class="checkbox-item">
                                    <input 
                                        type="checkbox" 
                                        name="teachers[]" 
                                        value="<?php echo htmlspecialchars($teacher['ma_nguoi_dung']); ?>"
                                        id="teacher_<?php echo htmlspecialchars($teacher['ma_nguoi_dung']); ?>"
                                        <?php echo in_array($teacher['ma_nguoi_dung'], $assignedTeachers) ? 'checked' : ''; ?>
                                    >
                                    <label for="teacher_<?php echo htmlspecialchars($teacher['ma_nguoi_dung']); ?>">
                                        <strong><?php echo htmlspecialchars($teacher['ho_ten']); ?></strong>
                                        <div class="teacher-info">
                                            Tài khoản: <?php echo htmlspecialchars($teacher['ten_dang_nhap']); ?>
                                        </div>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p style="color: #666; padding: 20px; text-align: center; background-color: #f9f9f9; border-radius: 4px;">
                                Không có giáo viên nào trong hệ thống.
                            </p>
                            <?php endif; ?>

                            <div style="margin-top: 25px; display: flex; gap: 10px;">
                                <button type="submit" class="btn-primary" style="padding: 12px 30px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold;">
                                    ✓ Lưu phân công
                                </button>
                                <a href="course.php" class="btn-secondary" style="padding: 12px 30px; background-color: #6c757d; color: white; text-decoration: none; border-radius: 4px; display: inline-block; font-size: 16px;">
                                    ✕ Quay lại
                                </a>
                            </div>
                        </form>

                        <!-- Info Box -->
                        <div style="margin-top: 30px; padding: 15px; background-color: #e7f3ff; border-left: 4px solid #2196F3; border-radius: 4px;">
                            <h4 style="margin-top: 0; color: #1976D2;">ℹ️ Ghi chú</h4>
                            <ul style="margin: 10px 0; padding-left: 20px;">
                                <li>Một khóa học có thể được phân công cho nhiều giáo viên</li>
                                <li>Khi lưu, những giáo viên bỏ chọn sẽ được bỏ phân công</li>
                                <li>Những giáo viên được chọn sẽ có quyền dạy khóa học này</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
