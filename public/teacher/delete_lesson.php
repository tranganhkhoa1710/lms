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
$lesson_id = $_GET['id'] ?? null;

if (!$lesson_id) {
    header('Location: courses.php');
    exit();
}

// Lấy thông tin bài giảng
$lessonStmt = $conn->prepare("SELECT ma_khoa_hoc FROM bai_hoc WHERE ma_bai_hoc = ?");
$lessonStmt->bind_param("i", $lesson_id);
$lessonStmt->execute();
$lesson = $lessonStmt->get_result()->fetch_assoc();
$lessonStmt->close();

if (!$lesson) {
    header('Location: courses.php');
    exit();
}

$course_id = $lesson['ma_khoa_hoc'];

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

// Xóa bài giảng
$deleteStmt = $conn->prepare("DELETE FROM bai_hoc WHERE ma_bai_hoc = ?");
$deleteStmt->bind_param("i", $lesson_id);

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
