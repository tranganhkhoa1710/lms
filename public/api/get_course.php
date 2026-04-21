<?php
header('Content-Type: application/json');
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$courseId = $_GET['id'] ?? 0;

if (!$courseId) {
    echo json_encode(['success' => false, 'message' => 'Invalid course ID']);
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$db = new Database();
$conn = $db->connect();

try {
    $stmt = $conn->prepare("SELECT ma_khoa_hoc, ma_khoa, ten_khoa_hoc FROM khoa_hoc WHERE ma_khoa_hoc = ?");
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $result = $stmt->get_result();
    $course = $result->fetch_assoc();

    if ($course) {
        echo json_encode([
            'success' => true,
            'courseId' => $course['ma_khoa_hoc'],
            'courseCode' => $course['ma_khoa'] ?? 'N/A',
            'courseName' => $course['ten_khoa_hoc']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Course not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
