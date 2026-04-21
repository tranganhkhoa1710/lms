<?php

class LecturerModel
{
    private $pdo;
    private $table = 'instructors';

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lấy tất cả giảng viên
     */
    public function getAll()
    {
        try {
            $sql = "SELECT i.*, 
                           COUNT(c.id) as course_count,
                           COUNT(s.id) as student_count
                    FROM {$this->table} i
                    LEFT JOIN courses c ON i.id = c.instructor_id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN students s ON e.student_id = s.id
                    GROUP BY i.id
                    ORDER BY i.created_at DESC";
            
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy danh sách giảng viên: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy giảng viên theo ID
     */
    public function getById($id)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Lỗi lấy giảng viên theo ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Lấy giảng viên theo email
     */
    public function getByEmail($email)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE email = :email";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Lỗi lấy giảng viên theo email: " . $e->getMessage());
            return null;
        }
    }

        /**
         * Thêm giảng viên mới
         */
        public function create($data)
        {
            try {
                // Kiểm tra email đã tồn tại
                $existing = $this->getByEmail($data['email']);
                if ($existing) {
                    return false;
                }
                
                $sql = "INSERT INTO {$this->table} (name, email, phone, created_at) VALUES (:name, :email, :phone, NOW())";
                $stmt = $this->pdo->prepare($sql);
                return $stmt->execute([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null
                ]);
            } catch (PDOException $e) {
                error_log("Lỗi thêm giảng viên: " . $e->getMessage());
                return false;
            }
        }
    }