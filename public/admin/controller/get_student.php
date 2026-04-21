<?php
// 1. Cấu hình và Session
require_once 'includes/config.php';

// 2. Kiểm tra quyền truy cập (chỉ admin mới được lấy dữ liệu)
checkLogin();

// 3. Thiết lập header JSON
header('Content-Type: application/json');

// 4. Xử lý logic
try {
    // Lấy tham số từ URL (nếu có)
    $search = $_GET['search'] ?? '';
    
    // Query với PDO Prepared Statement (an toàn)
    $sql = "SELECT * FROM students WHERE name LIKE :search ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['search' => "%$search%"]);
    $students = $stmt->fetchAll();
    
    // Trả về JSON
    echo json_encode([
        'success' => true,
        'data' => $students,
        'count' => count($students)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}