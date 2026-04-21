<?php
// 1. Cấu hình và Session
require_once 'includes/config.php';

// 2. Kiểm tra quyền truy cập
checkLogin();

// 3. Xử lý xóa học viên (nếu có)
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $_SESSION['success_message'] = "Xóa học viên thành công!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Không thể xóa học viên này!";
    }
    header("Location: list_student.php");
    exit();
}

// 4. Lấy dữ liệu từ CSDL
try {
    $sql = "SELECT s.*, c.name as course_name 
            FROM students s 
            LEFT JOIN enrollments e ON s.id = e.student_id 
            LEFT JOIN courses c ON e.course_id = c.id 
            ORDER BY s.created_at DESC";
    $stmt = $pdo->query($sql);
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    $students = [];
}

// 5. Hiển thị giao diện
include 'includes/header.php';
?>

<h2>Danh Sách Học Viên</h2>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success">
        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
    </div>
<?php endif; ?>

<table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Tên Học Viên</th>
            <th>Email</th>
            <th>Khóa Học</th>
            <th>Ngày Đăng Ký</th>
            <th>Hành Động</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($students as $student): ?>
            <tr>
                <td><?php echo $student['id']; ?></td>
                <td><?php echo htmlspecialchars($student['name']); ?></td>
                <td><?php echo htmlspecialchars($student['email']); ?></td>
                <td><?php echo htmlspecialchars($student['course_name'] ?? 'Chưa đăng ký'); ?></td>
                <td><?php echo date('d/m/Y', strtotime($student['created_at'])); ?></td>
                <td>
                    <a href="edit_student.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info">Sửa</a>
                    <a href="list_student.php?delete_id=<?php echo $student['id']; ?>" 
                       class="btn btn-sm btn-danger" 
                       onclick="return confirm('Bạn có chắc muốn xóa học viên này?')">Xóa</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'includes/footer.php'; ?>