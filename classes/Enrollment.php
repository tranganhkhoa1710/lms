<?php
/**
 * Enrollment Class - Handle course enrollment (dang_ky_khoa_hoc)
 */
require_once(__DIR__ . '/../config/Database.php');

class Enrollment {
    private $db;
    private $connection;

    public function __construct() {
        $this->db = new Database();
        $this->connection = $this->db->connect();
    }

    /**
     * Enroll a student in a course
     */
    public function enrollStudent($userid, $courseid) {
        $query = "INSERT INTO dang_ky_khoa_hoc (ma_nguoi_dung, ma_khoa_hoc, trang_thai) VALUES (?, ?, 'Active')";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("ii", $userid, $courseid);
        return $stmt->execute();
    }

    /**
     * Check if student is already enrolled
     */
    public function isEnrolled($userid, $courseid) {
        $query = "SELECT ma_dang_ky FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ? AND trang_thai = 'Active'";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("ii", $userid, $courseid);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Get enrolled courses for a student
     */
    public function getEnrolledCourses($userid) {
        $query = "SELECT c.*, u.ho_ten as CreatedByName, e.ma_dang_ky, e.ngay_dang_ky, e.trang_thai, 
                  su.ho_ten 
                  FROM khoa_hoc c 
                  INNER JOIN dang_ky_khoa_hoc e ON c.ma_khoa_hoc = e.ma_khoa_hoc 
                  LEFT JOIN nguoi_dung u ON c.tao_boi = u.ma_nguoi_dung 
                  LEFT JOIN nguoi_dung su ON e.ma_nguoi_dung = su.ma_nguoi_dung 
                  WHERE e.ma_nguoi_dung = ? AND e.trang_thai = 'Active'
                  ORDER BY e.ngay_dang_ky DESC";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("i", $userid);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get all enrollments
     */
    public function getAllEnrollments() {
        $query = "SELECT e.*, u.ho_ten, c.ten_khoa_hoc 
                  FROM dang_ky_khoa_hoc e 
                  INNER JOIN nguoi_dung u ON e.ma_nguoi_dung = u.ma_nguoi_dung 
                  INNER JOIN khoa_hoc c ON e.ma_khoa_hoc = c.ma_khoa_hoc 
                  ORDER BY e.ngay_dang_ky DESC";
        $result = $this->connection->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Cancel enrollment
     */
    public function cancelEnrollment($enrollmentid) {
        $query = "UPDATE dang_ky_khoa_hoc SET trang_thai = 'Cancelled' WHERE ma_dang_ky = ?";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("i", $enrollmentid);
        return $stmt->execute();
    }

    /**
     * Get enrollment by ID
     */
    public function getEnrollmentById($enrollmentid) {
        $query = "SELECT e.*, u.ho_ten as StudentName, c.ten_khoa_hoc as CourseName 
                  FROM dang_ky_khoa_hoc e 
                  INNER JOIN nguoi_dung u ON e.ma_nguoi_dung = u.ma_nguoi_dung 
                  INNER JOIN khoa_hoc c ON e.ma_khoa_hoc = c.ma_khoa_hoc 
                  WHERE e.ma_dang_ky = ?";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("i", $enrollmentid);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
?>
