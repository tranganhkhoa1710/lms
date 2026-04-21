<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id || !is_numeric($course_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid course ID']);
    exit();
}

require_once(__DIR__ . '/../../config/Database.php');

try {
    $db = new Database();
    $conn = $db->connect();
    
    $stmt = $conn->prepare("SELECT ma_dang_ky FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ? AND trang_thai = 'Active'");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result) {
        echo json_encode(['enrollment_id' => $result['ma_dang_ky']]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Enrollment not found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
