<?php
session_start();

// Kiểm tra đăng nhập - hỗ trợ cả admin từ /admin/ (admin_id) và /public/ (user_id)
$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: auth/login.php');
    exit();
}

// Kết nối database
require_once __DIR__ . '/../includes/config.php';

// Lấy danh sách giảng viên
$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Đếm tổng số giảng viên
    $countSql = "SELECT COUNT(*) as total FROM nguoi_dung WHERE vai_tro = 'Teacher' AND (ten_dang_nhap LIKE :search OR ho_ten LIKE :search)";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute([':search' => "%$search%"]);
    $countData = $countStmt->fetch(PDO::FETCH_ASSOC);
    $totalTeachers = $countData['total'] ?? 0;
    $totalPages = ceil($totalTeachers / $limit);

    // Lấy danh sách giảng viên
    $sql = "SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, email, so_dien_thoai, tao_luc 
            FROM nguoi_dung 
            WHERE vai_tro = 'Teacher' AND (ten_dang_nhap LIKE :search OR ho_ten LIKE :search)
            ORDER BY tao_luc DESC
            LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':search' => "%$search%",
        ':offset' => $offset,
        ':limit' => $limit
    ]);
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $teachers = [];
    $totalTeachers = 0;
    $totalPages = 0;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Giảng viên - Admin LMS</title>
    <link rel="stylesheet" href="../css/style.css">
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
                <a href="course.php" class="nav-link">Khóa học</a>
                <a href="../auth/logout.php" class="nav-link logout">Dăng xuất</a>
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- HEADER -->
            <div class="header">
                <h1>Quản lý Giảng viên</h1>
            </div>

            <!-- CONTENT -->
            <div class="content">
                <div class="card">
                    <div class="card-header">
                        <h3>Danh sách Giảng viên (Tổng: <?php echo $totalTeachers; ?>)</h3>
                    </div>
                    <div class="card-body">
                        <!-- Search Bar -->
                        <form method="GET" style="margin-bottom: 20px;">
                            <div style="display: flex; gap: 10px;">
                                <input type="text" name="search" placeholder="Tìm kiếm theo tên hoặc tài khoản..." 
                                       value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                <button type="submit" class="btn-primary">Tìm kiếm</button>
                            </div>
                        </form>

                        <!-- Table -->
                        <?php if (count($teachers) > 0): ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tài khoản</th>
                                    <th>Họ tên</th>
                                    <th>Email</th>
                                    <th>Điện thoại</th>
                                    <th>Ngày tạo</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string)$teacher['ma_nguoi_dung']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['ten_dang_nhap'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['ho_ten'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['so_dien_thoai'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($teacher['tao_luc'] ?? 'now')); ?></td>
                                    <td>
                                        <a href="edit_teacher.php?id=<?php echo $teacher['ma_nguoi_dung']; ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px;">Sửa</a>
                                        <a href="delete_teacher.php?id=<?php echo $teacher['ma_nguoi_dung']; ?>" class="btn-danger" style="padding: 5px 10px; font-size: 12px;" onclick="return confirm('Bạn có chắc muốn xóa?');">Xóa</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                        <div style="margin-top: 20px; text-align: center;">
                            <nav>
                                <ul class="pagination" style="justify-content: center;">
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li>
                                        <a href="teacher.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
                                           class="<?php echo ($i == $page) ? 'active' : ''; ?>"
                                           style="padding: 8px 12px; border: 1px solid #ddd; text-decoration: none; color: #333;">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <p style="text-align: center; padding: 20px; color: #666;">Không tìm thấy giảng viên nào.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
