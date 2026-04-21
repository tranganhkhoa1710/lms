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

// Lấy danh sách khóa học
$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Đếm tổng số khóa học
    $countSql = "SELECT COUNT(*) as total FROM khoa_hoc WHERE ten_khoa_hoc LIKE :search";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute([':search' => "%$search%"]);
    $countData = $countStmt->fetch(PDO::FETCH_ASSOC);
    $totalCourses = $countData['total'] ?? 0;
    $totalPages = ceil($totalCourses / $limit);

    // Lấy danh sách khóa học với tên giáo viên phân công
    $sql = "SELECT k.ma_khoa_hoc AS CourseID, k.ma_khoa AS CourseCode, k.ten_khoa_hoc AS CourseName, 
            k.mo_ta AS Description, k.ngay_bat_dau AS StartDate, k.ngay_ket_thuc AS EndDate,
            GROUP_CONCAT(DISTINCT nd.ho_ten SEPARATOR ', ') AS TeacherNames
            FROM khoa_hoc k
            LEFT JOIN phan_cong_giang_vien p ON k.ma_khoa_hoc = p.ma_khoa_hoc
            LEFT JOIN nguoi_dung nd ON p.ma_nguoi_dung = nd.ma_nguoi_dung
            WHERE k.ten_khoa_hoc LIKE ?
            GROUP BY k.ma_khoa_hoc, k.ma_khoa, k.ten_khoa_hoc, k.mo_ta, k.ngay_bat_dau, k.ngay_ket_thuc
            ORDER BY k.ma_khoa_hoc DESC
            LIMIT " . intval($offset) . ", " . intval($limit);
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$search%"]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $courses = [];
    $totalCourses = 0;
    $totalPages = 0;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Khóa học - Admin LMS</title>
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
                <a href="course.php" class="nav-link active">Khóa học</a>
                <a href="../auth/logout.php" class="nav-link logout">Dăng xuất</a>
            </nav>
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- HEADER -->
            <div class="header">
                <h1>Quản lý Khóa học</h1>
            </div>

            <!-- CONTENT -->
            <div class="content">
                <div class="card">
                    <div class="card-header">
                        <h3>Danh sách Khóa học (Tổng: <?php echo $totalCourses; ?>)</h3>
                    </div>
                    <div class="card-body">
                        <!-- Top Actions -->
                        <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; gap: 10px;">
                                <a href="../actions/create_course.php" class="btn-primary" style="padding: 10px 20px; background-color: #28a745; color: white; text-decoration: none; border-radius: 4px; font-weight: bold;">+ Thêm Khóa học</a>
                            </div>
                        </div>

                        <!-- Search Bar -->
                        <form method="GET" style="margin-bottom: 20px;">
                            <div style="display: flex; gap: 10px;">
                                <input type="text" name="search" placeholder="Tìm kiếm theo tên khóa học..." 
                                       value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                <button type="submit" class="btn-primary">Tìm kiếm</button>
                            </div>
                        </form>

                        <!-- Table -->
                        <?php if (count($courses) > 0): ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Mã khóa học</th>
                                    <th>Tên khóa học</th>
                                    <th>Giáo viên phân công</th>
                                    <th>Ngày bắt đầu</th>
                                    <th>Ngày kết thúc</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['CourseID']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($course['CourseCode'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($course['CourseName']); ?></td>
                                    <td>
                                        <?php if (!empty($course['TeacherNames'])): ?>
                                            <span style="color: #28a745; font-weight: 500;">✓ <?php echo htmlspecialchars($course['TeacherNames']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #dc3545; font-style: italic;">⚠ Chưa phân công</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $course['StartDate'] ? date('d/m/Y', strtotime($course['StartDate'])) : 'N/A'; ?></td>
                                    <td><?php echo $course['EndDate'] ? date('d/m/Y', strtotime($course['EndDate'])) : 'N/A'; ?></td>
                                    <td>
                                        <a href="../pages/assign_teachers.php?id=<?php echo $course['CourseID']; ?>" class="btn-success" style="padding: 5px 10px; font-size: 12px; text-decoration: none; background-color: #28a745; color: white; border-radius: 3px; display: inline-block; margin-right: 3px;">Phân công</a>
                                        <a href="../actions/edit_course.php?id=<?php echo $course['CourseID']; ?>" class="btn-primary" style="padding: 5px 10px; font-size: 12px; text-decoration: none; background-color: #007bff; color: white; border-radius: 3px; display: inline-block; margin-right: 3px;">Sửa</a>
                                        <a href="../actions/delete_course.php?id=<?php echo $course['CourseID']; ?>" class="btn-danger" style="padding: 5px 10px; font-size: 12px; text-decoration: none; background-color: #dc3545; color: white; border-radius: 3px; display: inline-block;" onclick="return confirm('Bạn có chắc muốn xóa?');">Xóa</a>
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
                                        <a href="course.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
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
                        <p style="text-align: center; padding: 20px; color: #666;">Không tìm thấy khóa học nào.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>
