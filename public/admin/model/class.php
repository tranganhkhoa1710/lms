<?php
// 1. Cấu hình và Session
require_once 'includes/config.php';

// 2. Kiểm tra quyền truy cập
checkLogin();
checkAdmin();

// 3. Lấy ID từ URL
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: list_course.php");
    exit();
}

// 4. Xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_name = trim($_POST['course_name'] ?? '');
    $instructor_id = $_POST['instructor_id'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = trim($_POST['description'] ?? '');
    
    // Validate
    $errors = [];
    if (empty($course_name)) $errors[] = "Tên khóa học không được để trống!";
    if (empty($instructor_id)) $errors[] = "Vui lòng chọn giảng viên!";
    
    if (empty($errors)) {
        try {
            $sql = "UPDATE courses SET name = :name, instructor_id = :instructor_id, 
                    price = :price, description = :description WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $course_name,
                ':instructor_id' => $instructor_id,
                ':price' => $price,
                ':description' => $description,
                ':id' => $id
            ]);
            
            $_SESSION['success_message'] = "Cập nhật khóa học thành công!";
            header("Location: list_course.php");
            exit();
            
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Lỗi: " . $e->getMessage();
        }
    }
}

// 5. Lấy dữ liệu hiện tại để hiển thị lên form
try {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        header("Location: list_course.php");
        exit();
    }
} catch (PDOException $e) {
    $course = null;
}

// 6. Hiển thị giao diện
include 'includes/header.php';
?>

<h2>Chỉnh Sửa Khóa Học</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
            <p><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="form_course.php?id=<?php echo $id; ?>">
    <div class="form-group">
        <label>Tên Khóa Học:</label>
        <input type="text" name="course_name" class="form-control" 
               value="<?php echo htmlspecialchars($course['name'] ?? ''); ?>" required>
    </div>
    
    <div class="form-group">
        <label>Giảng Viên:</label>
        <select name="instructor_id" class="form-control" required>
            <option value="">-- Chọn Giảng Viên --</option>
            <?php
            $instructors = $pdo->query("SELECT * FROM instructors")->fetchAll();
            foreach ($instructors as $inst):
            ?>
                <option value="<?php echo $inst['id']; ?>" 
                        <?php echo ($inst['id'] == ($course['instructor_id'] ?? '')) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($inst['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label>Giá Khóa Học:</label>
        <input type="number" name="price" class="form-control" 
               value="<?php echo htmlspecialchars($course['price'] ?? ''); ?>" required>
    </div>
    
    <div class="form-group">
        <label>Mô Tả:</label>
        <textarea name="description" class="form-control" rows="4">
            <?php echo htmlspecialchars($course['description'] ?? ''); ?>
        </textarea>
    </div>
    
    <button type="submit" class="btn btn-primary">Cập Nhật</button>
    <a href="list_course.php" class="btn btn-secondary">Hủy</a>
</form>

<?php include 'includes/footer.php'; ?>