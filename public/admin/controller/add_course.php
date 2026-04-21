<?php
// 1. Cấu hình và Session
require_once 'includes/config.php';

// 2. Kiểm tra quyền truy cập
checkLogin();
checkAdmin(); // Chỉ admin mới được thêm khóa học

// 3. Xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu từ form
    $course_name = trim($_POST['course_name'] ?? '');
    $instructor_id = $_POST['instructor_id'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = trim($_POST['description'] ?? '');
    
    // 4. Validate dữ liệu đầu vào
    $errors = [];
    
    if (empty($course_name)) {
        $errors[] = "Tên khóa học không được để trống!";
    }
    
    if (empty($instructor_id)) {
        $errors[] = "Vui lòng chọn giảng viên!";
    }
    
    if (!is_numeric($price) || $price < 0) {
        $errors[] = "Giá khóa học không hợp lệ!";
    }
    
    // 5. Nếu không có lỗi, thực hiện lưu vào CSDL
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO courses (name, instructor_id, price, description, created_at) 
                    VALUES (:name, :instructor_id, :price, :description, NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $course_name,
                ':instructor_id' => $instructor_id,
                ':price' => $price,
                ':description' => $description
            ]);
            
            // Chuyển hướng về trang danh sách với thông báo thành công
            $_SESSION['success_message'] = "Thêm khóa học thành công!";
            header("Location: list_course.php");
            exit();
            
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Lỗi: " . $e->getMessage();
            header("Location: form_course.php");
            exit();
        }
    }
}

// 6. Nếu không phải POST, load form
include 'includes/header.php';
?>

<h2>Thêm Khóa Học Mới</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <p><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="add_course.php">
    <div class="form-group">
        <label>Tên Khóa Học:</label>
        <input type="text" name="course_name" class="form-control" required>
    </div>
    
    <div class="form-group">
        <label>Giảng Viên:</label>
        <select name="instructor_id" class="form-control" required>
            <option value="">-- Chọn Giảng Viên --</option>
            <?php
            // Load danh sách giảng viên từ CSDL
            $instructors = $pdo->query("SELECT * FROM instructors")->fetchAll();
            foreach ($instructors as $inst):
            ?>
                <option value="<?php echo $inst['id']; ?>">
                    <?php echo htmlspecialchars($inst['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label>Giá Khóa Học:</label>
        <input type="number" name="price" class="form-control" required>
    </div>
    
    <div class="form-group">
        <label>Mô Tả:</label>
        <textarea name="description" class="form-control" rows="4"></textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Lưu Khóa Học</button>
    <a href="list_course.php" class="btn btn-secondary">Hủy</a>
</form>

<?php include 'includes/footer.php'; ?>