<?php
session_name('student_session');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = $_POST['course_id'] ?? null;
$assignment_id = $_POST['assignment_id'] ?? null;

if (!$assignment_id || !$course_id || !is_numeric($assignment_id) || !is_numeric($course_id)) {
    http_response_code(400);
    die("Invalid parameters");
}

// File upload configuration
$upload_dir = __DIR__ . '/../../uploads/submissions/';
$max_file_size = 50 * 1024 * 1024; // 50 MB
$allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif'];

// Create upload directory if it doesn't exist
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Validate uploaded file
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = 'Lỗi khi tải file. Vui lòng thử lại.';
    header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
    exit();
}

$file = $_FILES['file'];
$file_name = $file['name'];
$file_tmp = $file['tmp_name'];
$file_size = $file['size'];

// Validate file size
if ($file_size > $max_file_size) {
    $_SESSION['error'] = 'File quá lớn! Kích thước tối đa là 50 MB.';
    header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
    exit();
}

// Validate file extension
$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
if (!in_array($file_extension, $allowed_extensions)) {
    $_SESSION['error'] = 'Định dạng file không được hỗ trợ. Vui lòng chọn: PDF, Word, Excel, PowerPoint, Text, Archive hoặc Hình ảnh.';
    header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
    exit();
}

// Validate MIME type (comprehensive check with common variants)
$allowed_mimes = [
    // PDF
    'application/pdf',
    // Word documents
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-word.document.macroEnabled.12',
    'application/x-msword',
    // Excel spreadsheets
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/x-msexcel',
    'application/x-excel',
    'application/excel',
    'application/x-csv',
    'text/csv',
    // PowerPoint presentations
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/x-mspowerpoint',
    // Text files
    'text/plain',
    // Archives
    'application/zip',
    'application/x-zip-compressed',
    'application/x-rar-compressed',
    'application/x-rar',
    'application/rar',
    // Images
    'image/jpeg',
    'image/jpg',
    'image/png',
    'image/gif',
    'image/webp',
    'image/x-icon'
];

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file_tmp);
finfo_close($finfo);

if (!in_array($mime_type, $allowed_mimes)) {
    $_SESSION['error'] = 'Loại file không hợp lệ. MIME type: ' . htmlspecialchars($mime_type);
    header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
    exit();
}

require_once(__DIR__ . '/../../config/Database.php');

$db = new Database();
$conn = $db->connect();

// Check assignment and course exist
$assignmentStmt = $conn->prepare("SELECT ma_bai_tap FROM bai_tap WHERE ma_bai_tap = ? AND ma_khoa_hoc = ?");
$assignmentStmt->bind_param("ii", $assignment_id, $course_id);
$assignmentStmt->execute();
if ($assignmentStmt->get_result()->num_rows === 0) {
    http_response_code(404);
    die("Assignment not found");
}

// Check student is enrolled
$enrollmentStmt = $conn->prepare("SELECT * FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ?");
$enrollmentStmt->bind_param("ii", $user_id, $course_id);
$enrollmentStmt->execute();
if ($enrollmentStmt->get_result()->num_rows === 0) {
    http_response_code(403);
    die("Not enrolled in this course");
}

// Create unique filename
$timestamp = time();
$random_string = substr(md5(rand()), 0, 8);
$new_filename = $user_id . '_' . $assignment_id . '_' . $timestamp . '_' . $random_string . '.' . $file_extension;
$file_path = $upload_dir . $new_filename;
$relative_path = './uploads/submissions/' . $new_filename;

// Move uploaded file
if (!move_uploaded_file($file_tmp, $file_path)) {
    $_SESSION['error'] = 'Không thể lưu file. Vui lòng thử lại.';
    header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
    exit();
}

// Check if submission already exists
$checkStmt = $conn->prepare("SELECT ma_bai_nop FROM bai_nop WHERE ma_bai_tap = ? AND ma_nguoi_dung = ?");
$checkStmt->bind_param("ii", $assignment_id, $user_id);
$checkStmt->execute();
$existing = $checkStmt->get_result()->fetch_assoc();

if ($existing) {
    // Delete old file if it exists
    $oldStmt = $conn->prepare("SELECT duong_dan_file FROM bai_nop WHERE ma_bai_nop = ?");
    $oldStmt->bind_param("i", $existing['ma_bai_nop']);
    $oldStmt->execute();
    $old_file = $oldStmt->get_result()->fetch_assoc();
    
    if ($old_file && file_exists($old_file['duong_dan_file'])) {
        unlink($old_file['duong_dan_file']);
    }

    // Update submission
    $updateStmt = $conn->prepare(
        "UPDATE bai_nop SET ten_file = ?, duong_dan_file = ?, ngay_nop = NOW() WHERE ma_bai_nop = ?"
    );
    $updateStmt->bind_param("ssi", $file_name, $file_path, $existing['ma_bai_nop']);
    
    if ($updateStmt->execute()) {
        $_SESSION['success'] = 'Cập nhật bài nộp thành công!';
        header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
        exit();
    } else {
        // Delete the file we just uploaded
        unlink($file_path);
        $_SESSION['error'] = 'Lỗi khi cập nhật bài nộp. Vui lòng thử lại.';
        header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
        exit();
    }
} else {
    // Insert new submission
    $insertStmt = $conn->prepare(
        "INSERT INTO bai_nop (ma_bai_tap, ma_nguoi_dung, ten_file, duong_dan_file, ngay_nop) VALUES (?, ?, ?, ?, NOW())"
    );
    $insertStmt->bind_param("iiss", $assignment_id, $user_id, $file_name, $file_path);
    
    if ($insertStmt->execute()) {
        $_SESSION['success'] = 'Nộp bài thành công!';
        header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
        exit();
    } else {
        // Delete the file we just uploaded
        unlink($file_path);
        $_SESSION['error'] = 'Lỗi khi nộp bài. Vui lòng thử lại.';
        header('Location: submit-assignment.php?course_id=' . $course_id . '&assignment_id=' . $assignment_id);
        exit();
    }
}
?>