<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: auth/login.php');
    exit();
}

// Trang này đã bị ẩn - redirect về courses.php
header('Location: courses.php');
exit();
?>
$courses = [];
$error = '';
$success = '';

// Lấy danh sách khóa học được phân công cho giáo viên
$courseQuery = "SELECT k.ma_khoa_hoc, k.ten_khoa_hoc FROM khoa_hoc k
INNER JOIN phan_cong_giang_vien pc ON k.ma_khoa_hoc = pc.ma_khoa_hoc
WHERE pc.ma_nguoi_dung = ?";
$courseStmt = $conn->prepare($courseQuery);
if ($courseStmt) {
$courseStmt->bind_param("i", $user_id);
$courseStmt->execute();
$result = $courseStmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$courseStmt->close();
}

// Xác thực courseId - phải là một trong những khóa học được phân công
if ($courseId) {
$isAssigned = false;
foreach ($courses as $course) {
if ($course['ma_khoa_hoc'] == $courseId) {
$isAssigned = true;
break;
}
}
if (!$isAssigned) {
$courseId = null; // Bỏ qua nếu không được phân công
}
}

// Lấy danh sách bài giảng nếu chọn khóa học
if ($courseId) {
$lessonQuery = "SELECT LessonID, Title, ContentURL, OrderIndex FROM lessons WHERE CourseID = ? ORDER BY OrderIndex";
$lessonStmt = $conn->prepare($lessonQuery);
if ($lessonStmt) {
$lessonStmt->bind_param("i", $courseId);
$lessonStmt->execute();
$result = $lessonStmt->get_result();
$lessons = $result->fetch_all(MYSQLI_ASSOC);
$lessonStmt->close();
}

// Lấy danh sách bài tập
$assignmentQuery = "SELECT AssignmentID, Title, Description, Deadline FROM assignments WHERE CourseID = ? ORDER BY
Deadline";
$assignmentStmt = $conn->prepare($assignmentQuery);
if ($assignmentStmt) {
$assignmentStmt->bind_param("i", $courseId);
$assignmentStmt->execute();
$result = $assignmentStmt->get_result();
$assignments = $result->fetch_all(MYSQLI_ASSOC);
$assignmentStmt->close();
}
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bài Tập & Bài Giảng - Giảng viên</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
    .tabs {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        border-bottom: 2px solid #ddd;
        padding-bottom: 10px;
    }

    .tab-link {
        padding: 10px 20px;
        text-decoration: none;
        color: #333;
        font-weight: 600;
        border-bottom: 3px solid transparent;
        cursor: pointer;
        transition: all 0.3s;
    }

    .tab-link.active {
        color: #1e40af;
        border-bottom-color: #1e40af;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }

    .item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        border-bottom: 1px solid #eee;
    }

    .item-row:last-child {
        border-bottom: none;
    }

    .btn-action {
        padding: 6px 12px;
        margin: 0 5px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
    }

    .btn-edit {
        background-color: #ffc107;
        color: #333;
    }

    .btn-delete {
        background-color: #dc3545;
        color: white;
    }

    .btn-add {
        background-color: #28a745;
        color: white;
        padding: 12px 24px;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #999;
    }
    </style>
</head>

<body>
    <div class="container">
        <?php include 'includes/teacher_sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>✏️ Bài Tập & Bài Giảng</h1>
                <p>Quản lý bài giảng và bài tập trong các khóa học</p>
            </div>

            <div class="content">
                <?php if ($success): ?>
                <div
                    style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 4px; margin-bottom: 20px;">
                    ✅ <?= htmlspecialchars($success) ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div
                    style="background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 4px; margin-bottom: 20px;">
                    ❌ <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <!-- Chọn khóa học -->
                <div class="card">
                    <h3>Chọn Khóa Học</h3>
                    <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                        <select name="course_id" onchange="this.form.submit()"
                            style="padding: 10px; border: 1px solid #ddd; border-radius: 6px; flex: 1;">
                            <option value="">-- Chọn khóa học --</option>
                            <?php foreach ($courses as $course): ?>
                            <option value="<?= $course['ma_khoa_hoc'] ?>"
                                <?= ($courseId == $course['ma_khoa_hoc']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($course['ten_khoa_hoc']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <?php if ($courseId): ?>
                <!-- Tabs -->
                <div class="tabs">
                    <a href="?course_id=<?= $courseId ?>&tab=lessons"
                        class="tab-link <?= ($tab === 'lessons') ? 'active' : '' ?>">
                        📖 Bài Giảng (<?= count($lessons) ?>)
                    </a>
                    <a href="?course_id=<?= $courseId ?>&tab=assignments"
                        class="tab-link <?= ($tab === 'assignments') ? 'active' : '' ?>">
                        📝 Bài Tập (<?= count($assignments) ?>)
                    </a>
                </div>

                <!-- Tab Bài Giảng -->
                <div class="tab-content <?= ($tab === 'lessons') ? 'active' : '' ?>">
                    <div class="card">
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3>Danh Sách Bài Giảng</h3>
                            <button class="btn-add" onclick="alert('Chức năng thêm bài giảng sẽ được cập nhật')">
                                ➕ Thêm Bài Giảng
                            </button>
                        </div>

                        <?php if (count($lessons) > 0): ?>
                        <div>
                            <?php foreach ($lessons as $lesson): ?>
                            <div class="item-row">
                                <div>
                                    <h4 style="margin: 0 0 5px 0;"><?= htmlspecialchars($lesson['Title']) ?></h4>
                                    <p style="margin: 0; color: #666; font-size: 12px;">
                                        Bài <?= $lesson['OrderIndex'] ?>
                                        <?php if ($lesson['ContentURL']): ?>
                                        | <a href="<?= htmlspecialchars($lesson['ContentURL']) ?>" target="_blank"
                                            style="color: #1e40af;">Xem nội dung</a>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div>
                                    <button class="btn-action btn-edit"
                                        onclick="alert('Chức năng sửa bài giảng sẽ được cập nhật')">Sửa</button>
                                    <button class="btn-action btn-delete"
                                        onclick="alert('Chức năng xóa bài giảng sẽ được cập nhật')">Xóa</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <p>📖 Chưa có bài giảng nào</p>
                            <p>Hãy thêm bài giảng mới để bắt đầu</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tab Bài Tập -->
                <div class="tab-content <?= ($tab === 'assignments') ? 'active' : '' ?>">
                    <div class="card">
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3>Danh Sách Bài Tập</h3>
                            <button class="btn-add" onclick="alert('Chức năng thêm bài tập sẽ được cập nhật')">
                                ➕ Thêm Bài Tập
                            </button>
                        </div>

                        <?php if (count($assignments) > 0): ?>
                        <div>
                            <?php foreach ($assignments as $assignment): ?>
                            <div class="item-row">
                                <div style="flex: 1;">
                                    <h4 style="margin: 0 0 5px 0;"><?= htmlspecialchars($assignment['Title']) ?></h4>
                                    <p style="margin: 0 0 5px 0; color: #666; font-size: 14px;">
                                        <?= htmlspecialchars($assignment['Description']) ?>
                                    </p>
                                    <p style="margin: 0; color: #999; font-size: 12px;">
                                        📅 Hạn chót: <?= date('d/m/Y H:i', strtotime($assignment['Deadline'])) ?>
                                    </p>
                                </div>
                                <div style="white-space: nowrap;">
                                    <button class="btn-action btn-edit"
                                        onclick="alert('Chức năng sửa bài tập sẽ được cập nhật')">Sửa</button>
                                    <button class="btn-action btn-delete"
                                        onclick="alert('Chức năng xóa bài tập sẽ được cập nhật')">Xóa</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <p>📝 Chưa có bài tập nào</p>
                            <p>Hãy thêm bài tập mới để bắt đầu</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <p>👉 Vui lòng chọn một khóa học để xem bài giảng và bài tập</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>