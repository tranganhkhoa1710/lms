<?php
/**
 * Grade Class - Quản lý điểm số và chấm bài cho học viên
 */
require_once __DIR__ . '/../config/Database.php';

class Grade {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    /**
     * Lưu / Cập nhật điểm cho học viên
     * @param int $userId
     * @param int $courseId
     * @param int|null $assignmentId
     * @param float $score
     * @param string $note
     * @return bool
     */
    public function saveGrade($userId, $courseId, $assignmentId = null, $score, $note = '') {
        // Kiểm tra điểm đã tồn tại chưa (nếu có thì update)
        $query = "INSERT INTO grades (ma_nguoi_dung, ma_khoa_hoc, ma_bai_tap, diem_so, ghi_chu, ngay_cham) 
                  VALUES (?, ?, ?, ?, ?, NOW())
                  ON DUPLICATE KEY UPDATE 
                      diem_so = VALUES(diem_so), 
                      ghi_chu = VALUES(ghi_chu), 
                      ngay_cham = NOW()";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("iiids", $userId, $courseId, $assignmentId, $score, $note);
        return $stmt->execute();
    }

    /**
     * Lấy tất cả điểm của một khóa học
     */
    public function getGradesByCourse($courseId) {
        $query = "SELECT g.*, u.ho_ten, u.email, a.tieu_de as assignment_title
                  FROM grades g
                  LEFT JOIN nguoi_dung u ON g.ma_nguoi_dung = u.ma_nguoi_dung
                  LEFT JOIN bai_tap a ON g.ma_bai_tap = a.ma_bai_tap
                  WHERE g.ma_khoa_hoc = ?
                  ORDER BY g.ngay_cham DESC";

        $stmt = $this->conn->prepare($query);
        if (!$stmt) return [];

        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lấy điểm của một học viên theo khóa học
     */
    public function getStudentGrade($userId, $courseId, $assignmentId = null) {
        $query = "SELECT * FROM grades 
                  WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ?";
        
        if ($assignmentId !== null) {
            $query .= " AND ma_bai_tap = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iii", $userId, $courseId, $assignmentId);
        } else {
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $userId, $courseId);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}