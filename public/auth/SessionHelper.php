<?php
/**
 * SessionHelper - Hỗ trợ session từ 2 loại login
 * /admin/auth/login.php (admin_users table) và /public/auth/login.php (users table)
 */

class SessionHelper {
    /**
     * Lấy user_id từ session (hỗ trợ cả 2 loại login)
     */
    public static function getUserId() {
        return $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
    }

    /**
     * Lấy role từ session (hỗ trợ cả 2 loại login, trả về lowercase)
     */
    public static function getRole() {
        if (isset($_SESSION['role'])) {
            return strtolower($_SESSION['role']);
        } elseif (isset($_SESSION['admin_role'])) {
            return strtolower($_SESSION['admin_role']);
        }
        return null;
    }

    /**
     * Kiểm tra có phải admin không
     */
    public static function isAdmin() {
        $role = self::getRole();
        return $role === 'admin' || $role === 'superadmin';
    }

    /**
     * Kiểm tra có phải teacher không
     */
    public static function isTeacher() {
        return self::getRole() === 'teacher';
    }

    /**
     * Kiểm tra có phải student không
     */
    public static function isStudent() {
        return self::getRole() === 'student';
    }

    /**
     * Lấy fullname từ session
     */
    public static function getFullName() {
        return $_SESSION['fullname'] ?? $_SESSION['admin_name'] ?? 'Người dùng';
    }

    /**
     * Kiểm tra đăng nhập (generic, hỗ trợ cả 2 loại)
     */
    public static function requireLogin() {
        if (!self::getUserId()) {
            header('Location: auth/login.php');
            exit();
        }
    }

    /**
     * Kiểm tra quyền admin
     */
    public static function requireAdmin() {
        if (!self::isAdmin()) {
            header('Location: auth/login.php');
            exit();
        }
    }

    /**
     * Kiểm tra quyền teacher hoặc admin
     */
    public static function requireTeacherOrAdmin() {
        $role = self::getRole();
        if ($role !== 'teacher' && $role !== 'admin' && $role !== 'superadmin') {
            header('Location: auth/login.php');
            exit();
        }
    }
}
?>
