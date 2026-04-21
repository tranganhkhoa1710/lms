<?php
/**
 * Course Class - Quản lý khóa học (dựa trên bảng khoa_hoc trong lms.sql)
 */
require_once __DIR__ . '/../config/Database.php';

class Course {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->connect();  // mysqli connection
    }

    /**
     * Tạo khóa học mới
     * @param string $courseName - Tên khóa học
     * @param string $description - Mô tả
     * @param string $startDate - Ngày bắt đầu (YYYY-MM-DD)
     * @param string $endDate - Ngày kết thúc (YYYY-MM-DD)
     * @param int $createdBy - ID người tạo (ma_nguoi_dung)
     * @return bool|int - ID khóa học mới nếu thành công, false nếu thất bại
     */
    public function createCourse($courseName, $description, $startDate, $endDate, $createdBy) {
        $query = "INSERT INTO khoa_hoc (ten_khoa_hoc, mo_ta, ngay_bat_dau, ngay_ket_thuc, tao_boi) 
                  VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("ssssi", $courseName, $description, $startDate, $endDate, $createdBy);
        $result = $stmt->execute();
        
        if ($result) {
            return $this->conn->insert_id;
        }
        return false;
    }

    /**
     * Lấy tất cả khóa học
     * @return array
     */
    public function getAllCourses() {
        $query = "SELECT c.*, u.ho_ten AS CreatorName
                  FROM khoa_hoc c
                  LEFT JOIN nguoi_dung u ON c.tao_boi = u.ma_nguoi_dung
                  ORDER BY c.ma_khoa_hoc DESC";
        
        $result = $this->conn->query($query);
        if (!$result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lấy thông tin một khóa học theo ID
     * @param int $courseId
     * @return array|null
     */
    public function getCourseById($courseId) {
        $query = "SELECT c.*, u.ho_ten AS CreatorName
                  FROM khoa_hoc c
                  LEFT JOIN nguoi_dung u ON c.tao_boi = u.ma_nguoi_dung
                  WHERE c.ma_khoa_hoc = ?";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc() ?: null;
    }

    /**
     * Tìm kiếm khóa học theo từ khóa
     * @param string $keyword
     * @return array
     */
    public function searchCourses($keyword) {
        $search = "%{$keyword}%";
        $query = "SELECT c.*, u.ho_ten AS CreatorName
                  FROM khoa_hoc c
                  LEFT JOIN nguoi_dung u ON c.tao_boi = u.ma_nguoi_dung
                  WHERE c.ten_khoa_hoc LIKE ? OR c.mo_ta LIKE ?
                  ORDER BY c.ma_khoa_hoc DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("ss", $search, $search);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Cập nhật thông tin khóa học
     * @return bool
     */
    public function updateCourse($courseId, $courseName, $description, $startDate, $endDate) {
        $query = "UPDATE khoa_hoc 
                  SET ten_khoa_hoc = ?, mo_ta = ?, ngay_bat_dau = ?, ngay_ket_thuc = ?
                  WHERE ma_khoa_hoc = ?";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("ssssi", $courseName, $description, $startDate, $endDate, $courseId);
        return $stmt->execute();
    }

    /**
     * Xóa khóa học (cần xóa enrollment liên quan trước nếu có ràng buộc FK)
     * @param int $courseId
     * @return bool
     */
    public function deleteCourse($courseId) {
        $this->conn->begin_transaction();

        try {
            // Xóa các đăng ký (dang_ky_khoa_hoc) liên quan
            $this->conn->query("DELETE FROM dang_ky_khoa_hoc WHERE ma_khoa_hoc = $courseId");
            
            // Xóa các bài tập liên quan
            $this->conn->query("DELETE FROM bai_tap WHERE ma_khoa_hoc = $courseId");
            
            // Xóa các bài học liên quan
            $this->conn->query("DELETE FROM bai_hoc WHERE ma_khoa_hoc = $courseId");

            // Xóa khóa học
            $query = "DELETE FROM khoa_hoc WHERE ma_khoa_hoc = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("i", $courseId);
            $stmt->execute();

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }

    /**
     * Lấy tất cả khóa học của một giảng viên
     * @param int $userId - ID người dùng (vai trò Teacher hoặc Admin)
     * @return array
     */
    public function getCoursesByTeacher($userId) {
        $query = "SELECT * FROM khoa_hoc 
                  WHERE tao_boi = ? 
                  ORDER BY ma_khoa_hoc DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Đếm số học viên đã đăng ký khóa học
     * @param int $courseId
     * @return int
     */
    public function getTotalStudents($courseId) {
        $query = "SELECT COUNT(*) as count
                  FROM dang_ky_khoa_hoc
                  WHERE ma_khoa_hoc = ? AND trang_thai = 'Active'";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return 0;
        }
        
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return (int)($result['count'] ?? 0);
    }

    /**
     * Lấy danh sách học viên đã đăng ký khóa học
     * @param int $courseId
     * @return array
     */
    public function getEnrolledStudents($courseId) {
        $query = "SELECT u.ma_nguoi_dung, u.ten_dang_nhap, u.ho_ten, u.email, u.so_dien_thoai, e.ngay_dang_ky, e.trang_thai
                  FROM nguoi_dung u
                  INNER JOIN dang_ky_khoa_hoc e ON u.ma_nguoi_dung = e.ma_nguoi_dung
                  WHERE e.ma_khoa_hoc = ? AND u.vai_tro = 'Student'
                  ORDER BY e.ngay_dang_ky DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Kiểm tra học viên đã đăng ký khóa học chưa
     * @param int $userId
     * @param int $courseId
     * @return bool
     */
    public function isEnrolled($userId, $courseId) {
        $query = "SELECT 1 FROM dang_ky_khoa_hoc 
                  WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ? AND trang_thai = 'Active'";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("ii", $userId, $courseId);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Lấy chi tiết khóa học theo CourseID
     * @param int $courseId
     * @return array
     */
    public function getCourseByCourseId($courseId) {
        $query = "SELECT c.*, u.ho_ten AS ho_ten, u.email AS email
                  FROM khoa_hoc c
                  LEFT JOIN nguoi_dung u ON c.tao_boi = u.ma_nguoi_dung
                  WHERE c.ma_khoa_hoc = ?";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Lấy danh sách bài học theo khóa học
     * @param int $courseId
     * @return array
     */
    public function getLessonsByCourse($courseId) {
        $query = "SELECT ma_bai_hoc, ma_khoa_hoc, tieu_de, link_noi_dung, thu_tu
                  FROM bai_hoc
                  WHERE ma_khoa_hoc = ?
                  ORDER BY thu_tu ASC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lấy danh sách bài tập theo khóa học
     * @param int $courseId
     * @return array
     */
    public function getAssignmentsByCourse($courseId) {
        $query = "SELECT ma_bai_tap, ma_khoa_hoc, tieu_de, mo_ta, han_nop
                  FROM bai_tap
                  WHERE ma_khoa_hoc = ?
                  ORDER BY han_nop DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("i", $courseId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
        /**
     * Lấy danh sách khóa học được phân công cho giảng viên
     */
    public function getAssignedCourses($teacherId) {
        $query = "SELECT c.*, u.ho_ten AS CreatorName 
                  FROM khoa_hoc c
                  INNER JOIN phan_cong_giang_vien pc ON c.ma_khoa_hoc = pc.ma_khoa_hoc
                  LEFT JOIN nguoi_dung u ON c.tao_boi = u.ma_nguoi_dung
                  WHERE pc.ma_nguoi_dung = ?
                  ORDER BY c.ma_khoa_hoc DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return [];
        
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}