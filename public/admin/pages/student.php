<?php
session_start();

// Kiểm tra đăng nhập - hỗ trợ cả admin từ /admin/ (admin_id) và /public/ (user_id)
$admin_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
if (!$admin_id) {
    header('Location: ../auth/login.php');
    exit();
}

// Kết nối database
require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../includes/config.php';

// Lấy danh sách học viên
$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? 'Student'; // Lọc theo role: Student, Teacher, Admin
$deleted = $_GET['deleted'] ?? 0; // Kiểm tra xem có xóa thành công không
$view = $_GET['view'] ?? 'list'; // list hoặc create
$limit = 10;
$offset = ($page - 1) * $limit;

// Kiểm tra role hợp lệ
$validRoles = ['Student', 'Teacher', 'Admin'];
if (!in_array($roleFilter, $validRoles)) {
    $roleFilter = 'Student';
}

$students = [];
$totalStudents = 0;
$totalPages = 0;
$errorMsg = '';
$successMsg = '';

// Kiểm tra xóa thành công
if ($deleted == 1) {
    $successMsg = "✓ Xóa tài khoản thành công!";
}

// Xử lý tạo tài khoản mới
if ($view === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'Student';

    if (empty($username) || empty($fullname) || empty($email) || empty($password)) {
        $errorMsg = "Vui lòng điền đầy đủ thông tin bắt buộc (*)";
    } elseif (strlen($password) < 6) {
        $errorMsg = "Mật khẩu phải có ít nhất 6 ký tự";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = "Email không hợp lệ";
    } else {
        $check = $conn->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE ten_dang_nhap = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errorMsg = "Tên đăng nhập hoặc Email đã tồn tại!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO nguoi_dung 
                (ten_dang_nhap, mat_khau, ho_ten, email, so_dien_thoai, vai_tro) 
                VALUES (?, ?, ?, ?, ?, ?)");

            $stmt->bind_param("ssssss", $username, $hashedPassword, $fullname, $email, $phone, $role);

            if ($stmt->execute()) {
                $successMsg = "✅ Tạo tài khoản thành công!<br>
                                <strong>Tài khoản:</strong> " . htmlspecialchars($username) . "<br>
                                <strong>Họ tên:</strong> " . htmlspecialchars($fullname) . "<br>
                                <strong>Vai trò:</strong> " . htmlspecialchars($role);
            } else {
                $errorMsg = "Lỗi khi tạo tài khoản: " . $conn->error;
            }
        }
        $check->close();
    }
}

// Kiểm tra $pdo tồn tại
if (!isset($pdo)) {
    $errorMsg = "Lỗi: Kết nối database không khả dụng";
} else if ($view === 'list') {
    try {
        if ($roleFilter === 'Admin') {
            // Lấy admin từ cả nguoi_dung (vai_tro='Admin') và nguoi_quan_tri
            $countSql = "
                (SELECT COUNT(*) as total FROM nguoi_dung WHERE vai_tro = 'Admin')
                UNION ALL
                (SELECT COUNT(*) as total FROM nguoi_quan_tri WHERE hoat_dong = 1)
            ";
            $countStmt = $pdo->query("SELECT SUM(total) as total FROM ($countSql) as cnt");
            $countData = $countStmt->fetch(PDO::FETCH_ASSOC);
            $totalStudents = $countData['total'] ?? 0;
            $totalPages = ceil($totalStudents / $limit);

            // Lấy danh sách admin từ cả hai bảng
            $sql = "
                SELECT ma_nguoi_dung, ten_dang_nhap, mat_khau, ho_ten, email, so_dien_thoai, 'nguoi_dung' as source, tao_luc 
                FROM nguoi_dung 
                WHERE vai_tro = 'Admin'
                
                UNION ALL
                
                SELECT ma_admin, ten_dang_nhap, mat_khau, ten_admin, email, '---', 'nguoi_quan_tri' as source, tao_luc
                FROM nguoi_quan_tri 
                WHERE hoat_dong = 1
                
                ORDER BY tao_luc DESC
                LIMIT " . intval($offset) . ", " . intval($limit);
            $stmt = $pdo->query($sql);
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Đếm tổng số theo role
            $countSql = "SELECT COUNT(*) as total FROM nguoi_dung WHERE vai_tro = ?";
            $countStmt = $pdo->prepare($countSql);
            if (!$countStmt->execute([$roleFilter])) {
                throw new Exception("Lỗi execute count: " . json_encode($countStmt->errorInfo()));
            }
            $countData = $countStmt->fetch(PDO::FETCH_ASSOC);
            $totalStudents = $countData['total'] ?? 0;
            $totalPages = ceil($totalStudents / $limit);

            // Lấy danh sách từ nguoi_dung
            $sql = "SELECT ma_nguoi_dung, ten_dang_nhap, mat_khau, ho_ten, email, so_dien_thoai, tao_luc 
                    FROM nguoi_dung 
                    WHERE vai_tro = ?
                    ORDER BY tao_luc DESC
                    LIMIT " . intval($offset) . ", " . intval($limit);
            $stmt = $pdo->prepare($sql);
            if (!$stmt->execute([$roleFilter])) {
                throw new Exception("Lỗi execute nguoi_dung: " . json_encode($stmt->errorInfo()));
            }
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $errorMsg = "PDO Lỗi: " . $e->getMessage();
        error_log($errorMsg);
    } catch (Exception $e) {
        $errorMsg = "Lỗi: " . $e->getMessage();
        error_log($errorMsg);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Tài khoản - Admin LMS</title>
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
                <a href="student.php" class="nav-link active">Quản lý tài khoản</a>
                <a href="course.php" class="nav-link">Khóa học</a>
                <a href="../auth/logout.php" class="nav-link logout">Dăng xuất</a>
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- HEADER -->
            <div class="header">
                <h1>Quản lý tài khoản</h1>
            </div>

            <!-- CONTENT -->
            <div class="content">
                <?php if (!empty($errorMsg)): ?>
                <div
                    style="background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 4px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                    <strong>Lỗi:</strong> <?php echo htmlspecialchars($errorMsg); ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($successMsg)): ?>
                <div
                    style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 4px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                    <?php echo htmlspecialchars($successMsg); ?>
                </div>
                <?php endif; ?>

                <?php if ($view === 'create'): ?>
                    <!-- FORM TẠO TÀI KHOẢN MỚI -->
                    <div class="card">
                        <div class="card-header">
                            <h3>➕ Tạo Tài Khoản Người Dùng Mới</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" style="max-width: 600px;">
                                <input type="hidden" name="view" value="create">
                                
                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Tên đăng nhập <span style="color:red">*</span></label>
                                    <input type="text" name="username" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>

                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Họ và tên <span style="color:red">*</span></label>
                                    <input type="text" name="fullname" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>

                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Email <span style="color:red">*</span></label>
                                    <input type="email" name="email" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>

                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Số điện thoại</label>
                                    <input type="tel" name="phone" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>

                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Mật khẩu <span style="color:red">*</span></label>
                                    <input type="password" name="password" required minlength="6" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
                                </div>

                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Vai trò <span style="color:red">*</span></label>
                                    <select name="role" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
                                        <option value="Student">Học viên (Student)</option>
                                        <option value="Teacher">Giảng viên (Teacher)</option>
                                        <option value="Admin">Quản trị viên (Admin)</option>
                                    </select>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 30px;">
                                    <button type="submit" class="btn-primary" style="padding: 12px 30px; cursor: pointer;">✅ Tạo Tài Khoản</button>
                                    <a href="student.php?view=list&role=<?php echo $roleFilter; ?>" class="btn-secondary" style="padding: 12px 30px; text-decoration: none; background-color: #6c757d; color: white; border-radius: 4px; display: inline-block;">← Quay lại</a>
                                </div>
                            </form>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- DANH SÁCH TÀI KHOẢN -->
                    <!-- ROLE FILTER TABS -->
                    <div
                        style="margin-bottom: 20px; display: flex; gap: 10px; border-bottom: 2px solid #ddd; padding-bottom: 10px; flex-wrap: wrap;">
                        <a href="student.php?view=create"
                            style="padding: 10px 20px; border-radius: 4px 4px 0 0; background-color: #16a34a; color: white; text-decoration: none; font-weight: bold; border: 1px solid #ddd; border-bottom: none;">
                            ➕ Tạo Tài Khoản Mới
                        </a>
                        <a href="student.php?role=Student&page=1&view=list"
                            style="padding: 10px 20px; border-radius: 4px 4px 0 0; background-color: <?php echo ($roleFilter === 'Student') ? '#007bff' : '#f0f0f0'; ?>; color: <?php echo ($roleFilter === 'Student') ? 'white' : '#333'; ?>; text-decoration: none; font-weight: bold; border: 1px solid #ddd; border-bottom: none;">
                            👨‍🎓 Học viên (<?php echo ($roleFilter === 'Student') ? $totalStudents : ''; ?>)
                        </a>
                        <a href="student.php?role=Teacher&page=1&view=list"
                            style="padding: 10px 20px; border-radius: 4px 4px 0 0; background-color: <?php echo ($roleFilter === 'Teacher') ? '#28a745' : '#f0f0f0'; ?>; color: <?php echo ($roleFilter === 'Teacher') ? 'white' : '#333'; ?>; text-decoration: none; font-weight: bold; border: 1px solid #ddd; border-bottom: none;">
                            👨‍🏫 Giáo viên (<?php echo ($roleFilter === 'Teacher') ? $totalStudents : ''; ?>)
                        </a>
                        <a href="student.php?role=Admin&page=1&view=list"
                            style="padding: 10px 20px; border-radius: 4px 4px 0 0; background-color: <?php echo ($roleFilter === 'Admin') ? '#dc3545' : '#f0f0f0'; ?>; color: <?php echo ($roleFilter === 'Admin') ? 'white' : '#333'; ?>; text-decoration: none; font-weight: bold; border: 1px solid #ddd; border-bottom: none;">
                            🔐 Admin (<?php echo ($roleFilter === 'Admin') ? $totalStudents : ''; ?>)
                        </a>
                    </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Danh sách <?php 
                            $roleLabel = [
                                'Student' => 'Học viên',
                                'Teacher' => 'Giáo viên',
                                'Admin' => 'Admin'
                            ];
                            echo $roleLabel[$roleFilter] ?? 'Người dùng';
                        ?> (Tổng: <?php echo $totalStudents; ?>)</h3>
                    </div>
                    <div class="card-body">
                        <!-- Search Bar -->
                        <form method="GET" style="margin-bottom: 20px;">
                            <div style="display: flex; gap: 10px;">
                                <input type="text" name="search" placeholder="Tìm kiếm theo tên hoặc tài khoản..."
                                    value="<?php echo htmlspecialchars($search); ?>"
                                    style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                <button type="submit" class="btn-primary">Tìm kiếm</button>
                            </div>
                        </form>

                        <!-- Table -->
                        <?php if (count($students) > 0): ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tài khoản</th>
                                    <th>Họ tên</th>
                                    <th>Email</th>
                                    <th>Điện thoại</th>
                                    <th>Loại</th>
                                    <th>Ngày tạo</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): 
                                    $source = $student['source'] ?? 'nguoi_dung';
                                    $id = $student['ma_nguoi_dung'] ?? $student['ma_admin'] ?? 0;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string)$id); ?></td>
                                    <td><?php echo htmlspecialchars($student['ten_dang_nhap'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($student['ho_ten'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($student['so_dien_thoai'] !== '---' ? ($student['so_dien_thoai'] ?? 'N/A') : 'N/A'); ?>
                                    </td>
                                    <td>
                                        <span style="padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: bold;
                                        <?php 
                                            if ($source === 'nguoi_quan_tri') {
                                                echo "background-color: #dc3545; color: white;";
                                            } else {
                                                echo "background-color: #f0f0f0; color: #333;";
                                            }
                                        ?>">
                                            <?php echo $source === 'nguoi_quan_tri' ? 'Admin Panel' : 'Users'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($student['tao_luc'] ?? 'now')); ?></td>
                                    <td style="white-space: nowrap;">
                                        <a href="../actions/reset_password.php?id=<?php echo $id; ?>&source=<?php echo $source; ?>&role=<?php echo $roleFilter; ?>"
                                            class="btn-warning"
                                            style="padding: 5px 10px; font-size: 12px; background-color: #ffc107; color: #333; text-decoration: none; border-radius: 3px; display: inline-block; margin-right: 3px;">Reset
                                            MK</a>
                                        <a href="edit_student.php?id=<?php echo $id; ?>&source=<?php echo $source; ?>&role=<?php echo $roleFilter; ?>"
                                            class="btn-primary"
                                            style="padding: 5px 10px; font-size: 12px; display: inline-block; margin-right: 3px;">Sửa</a>
                                        <a href="../actions/delete_student.php?id=<?php echo $id; ?>&source=<?php echo $source; ?>&role=<?php echo $roleFilter; ?>"
                                            class="btn-danger"
                                            style="padding: 5px 10px; font-size: 12px; display: inline-block;"
                                            onclick="return confirm('Bạn có chắc muốn xóa?');">Xóa</a>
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
                                        <a href="student.php?page=<?php echo $i; ?>&role=<?php echo $roleFilter; ?>"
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
                        <p style="text-align: center; padding: 20px; color: #666;">Không tìm thấy
                            <?php echo $roleLabel[$roleFilter] ?? 'người dùng'; ?> nào.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>

</html>