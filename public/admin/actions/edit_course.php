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
$successMsg = '';
$course = null;

// Lấy thông tin khóa học
if ($courseId) {
    try {
        $sql = "SELECT ma_khoa_hoc AS CourseID, ma_khoa AS CourseCode, ten_khoa_hoc AS CourseName, mo_ta AS Description, ngay_bat_dau AS StartDate, ngay_ket_thuc AS EndDate FROM khoa_hoc WHERE ma_khoa_hoc = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$courseId]);
        $course = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$course) {
            $errorMsg = "Khóa học không tồn tại";
        }
    } catch (Exception $e) {
        $errorMsg = "Lỗi: " . $e->getMessage();
    }
}

// Xử lý form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $course) {
    $courseCode = $_POST['courseCode'] ?? '';
    $courseName = $_POST['courseName'] ?? '';
    $description = $_POST['description'] ?? '';
    $startDate = $_POST['startDate'] ?? '';
    $endDate = $_POST['endDate'] ?? '';

    if (empty($courseCode)) {
        $errorMsg = "Mã khóa học không được để trống";
    } elseif (empty($courseName)) {
        $errorMsg = "Tên khóa học không được để trống";
    } elseif (empty($startDate) || empty($endDate)) {
        $errorMsg = "Ngày bắt đầu và ngày kết thúc không được để trống";
    } else {
        try {
            // Check if new course code already exists (but allow if it's the same as current)
            if ($courseCode !== $course['CourseCode']) {
                $checkSql = "SELECT ma_khoa FROM khoa_hoc WHERE ma_khoa = ?";
                $checkStmt = $pdo->prepare($checkSql);
                $checkStmt->execute([$courseCode]);
                
                if ($checkStmt->rowCount() > 0) {
                    $errorMsg = "Mã khóa học '" . htmlspecialchars($courseCode) . "' đã tồn tại. Vui lòng sử dụng mã khác.";
                }
            }
            
            if (empty($errorMsg)) {
                $sql = "UPDATE khoa_hoc SET ma_khoa = ?, ten_khoa_hoc = ?, mo_ta = ?, ngay_bat_dau = ?, ngay_ket_thuc = ? WHERE ma_khoa_hoc = ?";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$courseCode, $courseName, $description, $startDate, $endDate, $courseId])) {
                    $successMsg = "✓ Cập nhật khóa học thành công! Đang chuyển hướng...";
                    header("refresh:2; url=../pages/course.php");
                } else {
                    $errorMsg = "Lỗi khi cập nhật khóa học";
                }
            }
        } catch (Exception $e) {
            $errorMsg = "Lỗi: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa Khóa học - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .form-container {
            max-width: 700px;
            margin: 0 auto;
            padding: 30px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            box-sizing: border-box;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0,123,255,0.5);
        }
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn-submit {
            flex: 1;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-submit:hover {
            background-color: #0056b3;
        }
        .btn-back {
            flex: 1;
            padding: 12px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }
        .btn-back:hover {
            background-color: #5a6268;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="main-content">
            <div class="header">
                <h1>Sửa Khóa học</h1>
            </div>

            <div class="form-container">
                <?php if (!$course): ?>
                    <div class="alert alert-danger">Khóa học không tồn tại</div>
                    <a href="../pages/course.php" class="btn-back" style="display: inline-block; padding: 10px 20px; text-decoration: none;">← Quay lại</a>
                <?php else: ?>
                    <?php if (!empty($errorMsg)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($errorMsg); ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($successMsg)): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($successMsg); ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label for="courseCode">Mã khóa học: <span style="color: red;">*</span></label>
                            <input type="text" id="courseCode" name="courseCode" value="<?php echo htmlspecialchars($course['ma_khoa'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="courseName">Tên khóa học: <span style="color: red;">*</span></label>
                            <input type="text" id="courseName" name="courseName" value="<?php echo htmlspecialchars($course['CourseName']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Mô tả:</label>
                            <textarea id="description" name="description"><?php echo htmlspecialchars($course['Description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="startDate">Ngày bắt đầu: <span style="color: red;">*</span></label>
                            <input type="date" id="startDate" name="startDate" value="<?php echo $course['StartDate']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="endDate">Ngày kết thúc: <span style="color: red;">*</span></label>
                            <input type="date" id="endDate" name="endDate" value="<?php echo $course['EndDate']; ?>" required>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn-submit">💾 Cập nhật Khóa học</button>
                            <a href="../pages/course.php" class="btn-back">← Quay lại</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
