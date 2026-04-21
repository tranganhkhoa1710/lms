<?php
header('Content-Type: application/json');
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$courseId = $_POST['courseId'] ?? 0;

if (!$courseId) {
    echo json_encode(['success' => false, 'message' => 'Invalid course ID']);
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$db = new Database();
$conn = $db->connect();

try {
    // Verify course exists
    $courseCheckStmt = $conn->prepare("SELECT ma_khoa_hoc FROM khoa_hoc WHERE ma_khoa_hoc = ?");
    $courseCheckStmt->bind_param("i", $courseId);
    $courseCheckStmt->execute();
    $courseCheckResult = $courseCheckStmt->get_result();
    
    if ($courseCheckResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Khóa học không tồn tại']);
        exit();
    }
    
    // Check if already enrolled
    $checkStmt = $conn->prepare("SELECT ma_dang_ky FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ?");
    $checkStmt->bind_param("ii", $user_id, $courseId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Bạn đã đăng ký khóa học này rồi']);
        exit();
    }

    // Insert enrollment
    $stmt = $conn->prepare("INSERT INTO dang_ky_khoa_hoc (ma_nguoi_dung, ma_khoa_hoc, trang_thai) VALUES (?, ?, 'Active')");
    $stmt->bind_param("ii", $user_id, $courseId);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Đăng ký khóa học thành công',
            'enrollmentId' => $conn->insert_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi khi đăng ký khóa học']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
