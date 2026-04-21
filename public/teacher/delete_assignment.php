<?php
session_name('teacher_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];
$assignment_id = $_GET['id'] ?? null;

if (!$assignment_id) {
    header('Location: courses.php');
    exit();
}

// Lấy thông tin bài tập
$assignmentStmt = $conn->prepare("SELECT ma_khoa_hoc FROM bai_tap WHERE ma_bai_tap = ?");
$assignmentStmt->bind_param("i", $assignment_id);
$assignmentStmt->execute();
$assignment = $assignmentStmt->get_result()->fetch_assoc();
$assignmentStmt->close();

if (!$assignment) {
    header('Location: courses.php');
    exit();
}

$course_id = $assignment['ma_khoa_hoc'];

// Xác thực rằng khóa học được phân công cho giáo viên
$checkAssignStmt = $conn->prepare("
    SELECT k.ma_khoa_hoc FROM khoa_hoc k 
    INNER JOIN phan_cong_giang_vien pc ON k.ma_khoa_hoc = pc.ma_khoa_hoc 
    WHERE k.ma_khoa_hoc = ? AND pc.ma_nguoi_dung = ?
");
$checkAssignStmt->bind_param("ii", $course_id, $user_id);
$checkAssignStmt->execute();
if (!$checkAssignStmt->get_result()->fetch_assoc()) {
    header('Location: courses.php');
    exit();
}
$checkAssignStmt->close();

// Xóa bài tập (cũng xóa bài nộp liên quan)
$deleteSubmissionsStmt = $conn->prepare("DELETE FROM bai_nop WHERE ma_bai_tap = ?");
$deleteSubmissionsStmt->bind_param("i", $assignment_id);
$deleteSubmissionsStmt->execute();
$deleteSubmissionsStmt->close();

$deleteStmt = $conn->prepare("DELETE FROM bai_tap WHERE ma_bai_tap = ?");
$deleteStmt->bind_param("i", $assignment_id);

if ($deleteStmt->execute()) {
    $deleteStmt->close();
    $conn->close();
    
    // Redirect về trang quản lý khóa học
    header('Location: course_detail.php?id=' . $course_id);
    exit();
} else {
    $deleteStmt->close();
    $conn->close();
    
    // Lỗi xóa
    header('Location: course_detail.php?id=' . $course_id);
    exit();
}
?>
