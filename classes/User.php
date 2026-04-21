<?php
/**
 * AdminAuth Class - Quản lý đăng nhập và thông tin admin
 */
require_once __DIR__ . '/../config/Database.php';

class AdminAuth {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    /**
     * Đăng nhập admin
     */
   public function login($username, $password) {
    $query = "SELECT ma_admin, ten_dang_nhap, mat_khau, ten_admin, email, vai_tro, hoat_dong 
              FROM nguoi_quan_tri 
              WHERE ten_dang_nhap = ? AND hoat_dong = 1";
    
    $stmt = $this->conn->prepare($query);
    if (!$stmt) return false;
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Tạm thời so sánh trực tiếp (chỉ dùng để test)
        if ($password === $row['mat_khau'] || password_verify($password, $row['mat_khau'])) {
            unset($row['mat_khau']);
            unset($row['hoat_dong']);
            return $row;
        }
    }
    return false;
}
    /**
     * Kiểm tra username đã tồn tại
     */
    public function usernameExists($username) {
        $query = "SELECT ma_admin FROM nguoi_quan_tri WHERE ten_dang_nhap = ?";
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return false;
        
        $stmt->bind_param("s", $username);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Tạo admin mới
     */
    public function createAdmin($username, $password, $name, $email, $role = 'Admin') {
        if ($this->usernameExists($username)) {
            return false;
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $query = "INSERT INTO nguoi_quan_tri 
                  (ten_dang_nhap, mat_khau, ten_admin, email, vai_tro, hoat_dong) 
                  VALUES (?, ?, ?, ?, ?, 1)";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return false;

        $stmt->bind_param("sssss", $username, $password_hash, $name, $email, $role);
        return $stmt->execute();
    }

    /**
     * Phân quyền (change role)
     */
    public function changeRole($admin_id, $new_role) {
        $allowedRoles = ['SuperAdmin', 'Admin', 'Moderator'];

        if (!in_array($new_role, $allowedRoles)) {
            return false;
        }

        $query = "UPDATE nguoi_quan_tri 
                  SET vai_tro = ? 
                  WHERE ma_admin = ? AND hoat_dong = 1";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return false;

        $stmt->bind_param("si", $new_role, $admin_id);
        return $stmt->execute();
    }

    /**
     * Lấy thông tin admin theo ID
     */
    public function getAdminById($admin_id) {
        $query = "SELECT ma_admin, ten_dang_nhap, ten_admin, email, vai_tro 
                  FROM nguoi_quan_tri 
                  WHERE ma_admin = ? AND hoat_dong = 1";
        
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return null;
        
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Đổi mật khẩu
     */
    public function changePassword($admin_id, $new_password) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $query = "UPDATE nguoi_quan_tri SET mat_khau = ? WHERE ma_admin = ?";
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return false;
        
        $stmt->bind_param("si", $password_hash, $admin_id);
        return $stmt->execute();
    }

    /**
     * Vô hiệu hóa admin
     */
    public function deactivateAdmin($admin_id) {
        $query = "UPDATE nguoi_quan_tri SET hoat_dong = 0 WHERE ma_admin = ?";
        $stmt = $this->conn->prepare($query);
        if (!$stmt) return false;
        
        $stmt->bind_param("i", $admin_id);
        return $stmt->execute();
    }
}