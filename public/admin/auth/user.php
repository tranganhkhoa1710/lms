<?php
/**
 * Class User - Xử lý authentication cho ADMIN (MySQLi version)
 * Sử dụng bảng nguoi_quan_tri
 */

require_once __DIR__ . '/../../../config/Database.php';

class User
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->connect();   
    }

    /**
     * Kiểm tra username đã tồn tại
     */
    public function usernameExists(string $username): bool
    {
        $stmt = $this->conn->prepare("SELECT ma_admin FROM nguoi_quan_tri WHERE ten_dang_nhap = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        return $stmt->num_rows > 0;
    }

    /**
     * Kiểm tra email đã tồn tại
     */
    public function emailExists(string $email): bool
    {
        $stmt = $this->conn->prepare("SELECT ma_admin FROM nguoi_quan_tri WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        return $stmt->num_rows > 0;
    }

    /**
     * Đăng nhập Admin
     * @return array|false
     */
    public function login(string $username, string $password)
    {
        $stmt = $this->conn->prepare("SELECT ma_admin, ten_dang_nhap, mat_khau, ten_admin, email, vai_tro 
                                      FROM nguoi_quan_tri 
                                      WHERE ten_dang_nhap = ? AND hoat_dong = 1 LIMIT 1");
        
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row && password_verify($password, $row['mat_khau'])) {
            // Xóa mật khẩu trước khi trả về
            unset($row['mat_khau']);
            
            return [
                'admin_id'       => $row['ma_admin'],
                'admin_username' => $row['ten_dang_nhap'],
                'admin_name'     => $row['ten_admin'],
                'admin_email'    => $row['email'],
                'admin_role'     => $row['vai_tro']
            ];
        }

        return false;
    }

    /**
     * Đăng ký Admin mới
     */
    public function register(string $username, string $password, string $name, string $email, string $role = 'Admin'): bool
    {
        // Kiểm tra tồn tại
        if ($this->usernameExists($username) || $this->emailExists($email)) {
            return false;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->conn->prepare("INSERT INTO nguoi_quan_tri 
            (ten_dang_nhap, mat_khau, ten_admin, email, vai_tro, hoat_dong) 
            VALUES (?, ?, ?, ?, ?, 1)");

        $stmt->bind_param("sssss", $username, $hashed, $name, $email, $role);

        return $stmt->execute();
    }

    /**
     * Lấy thông tin Admin theo ID (tùy chọn)
     */
    public function getById(int $admin_id): ?array
    {
        $stmt = $this->conn->prepare("SELECT ma_admin, ten_dang_nhap, ten_admin, email, vai_tro 
                                      FROM nguoi_quan_tri 
                                      WHERE ma_admin = ? AND hoat_dong = 1");
        
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc() ?: null;
    }
}