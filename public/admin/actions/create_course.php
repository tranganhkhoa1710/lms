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

$errorMsg = '';
$successMsg = '';

// Xử lý form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            // Check if course code already exists
            $checkSql = "SELECT ma_khoa FROM khoa_hoc WHERE ma_khoa = ?";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([$courseCode]);
            
            if ($checkStmt->rowCount() > 0) {
                $errorMsg = "Mã khóa học '" . htmlspecialchars($courseCode) . "' đã tồn tại. Vui lòng sử dụng mã khác.";
            } else {
                $sql = "INSERT INTO khoa_hoc (ma_khoa, ten_khoa_hoc, mo_ta, ngay_bat_dau, ngay_ket_thuc, tao_boi)
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$courseCode, $courseName, $description, $startDate, $endDate, $admin_id])) {
                    $successMsg = "✓ Thêm khóa học thành công! Đang chuyển hướng...";
                    header("refresh:2; url=../pages/course.php");
                } else {
                    $errorMsg = "Lỗi khi thêm khóa học";
                }
            }
        } catch (Exception $e) {
            $errorMsg = "Lỗi: " . $e->getMessage();
        }
    }
}

// Mẫu dữ liệu khóa học trong ngành CNTT
$sampleCourses = [
    ['code' => 'WEB001', 'name' => 'Lập trình Web cơ bản', 'desc' => 'Học HTML, CSS, JavaScript cơ bản'],
    ['code' => 'PYTHON001', 'name' => 'Python for Data Science', 'desc' => 'Lập trình Python để phân tích dữ liệu'],
    ['code' => 'DB001', 'name' => 'Database & SQL', 'desc' => 'Thiết kế và quản lý cơ sở dữ liệu'],
    ['code' => 'REACT001', 'name' => 'React JS Advanced', 'desc' => 'Phát triển ứng dụng React nâng cao'],
    ['code' => 'AWS001', 'name' => 'Cloud Computing với AWS', 'desc' => 'Triển khai ứng dụng trên AWS'],
    ['code' => 'MOBILE001', 'name' => 'Mobile App Development', 'desc' => 'Phát triển ứng dụng di động iOS/Android'],
];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm Khóa học - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .form-container {
        max-width: 700px;
        margin: 0 auto;
        padding: 30px;
        background-color: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 8px;
        max-height: 80vh;
        overflow-y: auto;
    }

    .form-container::-webkit-scrollbar {
        width: 8px;
    }

    .form-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }

    .form-container::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 4px;
    }

    .form-container::-webkit-scrollbar-thumb:hover {
        background: #555;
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

    .form-group input,
    .form-group textarea,
    .form-group select {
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

    .form-group input:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
    }

    .btn-group {
        display: flex;
        gap: 10px;
        margin-top: 30px;
    }

    .btn-submit {
        flex: 1;
        padding: 12px;
        background-color: #28a745;
        color: white;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-submit:hover {
        background-color: #218838;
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

    .samples {
        background-color: #e3f2fd;
        padding: 15px;
        border-radius: 4px;
        margin-top: 20px;
        border: 1px solid #90caf9;
    }

    .samples h4 {
        color: #1976d2;
        margin-top: 0;
    }

    .sample-item {
        padding: 8px;
        margin-bottom: 8px;
        background-color: white;
        border-left: 3px solid #1976d2;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .sample-item:hover {
        background-color: #f5f5f5;
    }

    .sample-item strong {
        color: #1976d2;
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="main-content">
            <div class="header">
                <h1>Thêm Khóa học mới</h1>
            </div>

            <div class="form-container">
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
                        <input type="text" id="courseCode" name="courseCode" placeholder="VD: WEB001" required>
                    </div>

                    <div class="form-group">
                        <label for="courseName">Tên khóa học: <span style="color: red;">*</span></label>
                        <input type="text" id="courseName" name="courseName" placeholder="VD: Lập trình Web cơ bản"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="description">Mô tả:</label>
                        <textarea id="description" name="description" placeholder="Mô tả về khóa học..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="startDate">Ngày bắt đầu: <span style="color: red;">*</span></label>
                        <input type="date" id="startDate" name="startDate" required>
                    </div>

                    <div class="form-group">
                        <label for="endDate">Ngày kết thúc: <span style="color: red;">*</span></label>
                        <input type="date" id="endDate" name="endDate" required>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn-submit">💾 Thêm Khóa học</button>
                        <a href="../pages/course.php" class="btn-back">← Quay lại</a>
                    </div>
                </form>

                <!-- Danh sách khóa học mẫu -->
                <div class="samples">
                    <h4>📚 Khóa học mẫu (Click để tự động điền):</h4>
                    <?php foreach ($sampleCourses as $course): ?>
                    <div class="sample-item"
                        onclick="fillCourse('<?php echo htmlspecialchars($course['code']); ?>', '<?php echo htmlspecialchars($course['name']); ?>', '<?php echo htmlspecialchars($course['desc']); ?>')">
                        <strong>[<?php echo htmlspecialchars($course['code']); ?>]
                            <?php echo htmlspecialchars($course['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($course['desc']); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    function fillCourse(code, name, desc) {
        document.getElementById('courseCode').value = code;
        document.getElementById('courseName').value = name;
        document.getElementById('description').value = desc;

        // Set dates to today and 3 months later
        let today = new Date();
        let endDate = new Date(today);
        endDate.setMonth(endDate.getMonth() + 3);

        document.getElementById('startDate').value = today.toISOString().split('T')[0];
        document.getElementById('endDate').value = endDate.toISOString().split('T')[0];
    }
    </script>
</body>

</html>