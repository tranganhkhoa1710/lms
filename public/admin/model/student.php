<?php
class StudentModel
{
    private $pdo;
    private $table = 'students';

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lấy tất cả học viên
     */
    public function getAll($search = '', $page = 1, $perPage = PER_PAGE)
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $sql = "SELECT s.*, 
                           GROUP_CONCAT(c.name SEPARATOR ', ') as courses,
                           COUNT(e.id) as enrolled_courses
                    FROM {$this->table} s
                    LEFT JOIN enrollments e ON s.id = e.student_id
                    LEFT JOIN courses c ON e.course_id = c.id
                    WHERE s.name LIKE :search OR s.email LIKE :search
                    GROUP BY s.id
                    ORDER BY s.created_at DESC
                    LIMIT :offset, :perPage";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy danh sách học viên: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy học viên theo ID
     */
    public function getById($id)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Lỗi lấy học viên theo ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Lấy học viên theo email
     */
    public function getByEmail($email)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE email = :email";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Lỗi lấy học viên theo email: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Thêm học viên mới
     */
    public function create($data)
    {
        try {
            // Kiểm tra email đã tồn tại
            $existing = $this->getByEmail($data['email']);
            if ($existing) {
                return ['success' => false, 'message' => 'Email đã tồn tại!'];
            }

            $sql = "INSERT INTO {$this->table} 
                           (name, email, phone, address, gender, date_of_birth, created_at)
                    VALUES (:name, :email, :phone, :address, :gender, :date_of_birth, NOW())";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':name' => $data['name'],
                ':email' => $data['email'],
                ':phone' => $data['phone'] ?? '',
                ':address' => $data['address'] ?? '',
                ':gender' => $data['gender'] ?? '',
                ':date_of_birth' => $data['date_of_birth'] ?? null
            ]);
            
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            error_log("Lỗi thêm học viên: " . $e->getMessage());
            return ['success' => false, 'message' => 'Lỗi hệ thống!'];
        }
    }

    /**
     * Cập nhật học viên
     */
    public function update($id, $data)
    {
        try {
            $sql = "UPDATE {$this->table} 
                           SET name = :name,
                               email = :email,
                               phone = :phone,
                               address = :address,
                               gender = :gender,
                               date_of_birth = :date_of_birth
                           WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':name' => $data['name'],
                ':email' => $data['email'],
                ':phone' => $data['phone'] ?? '',
                ':address' => $data['address'] ?? '',
                ':gender' => $data['gender'] ?? '',
                ':date_of_birth' => $data['date_of_birth'] ?? null
            ]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Lỗi cập nhật học viên: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Xóa học viên
     */
    public function delete($id)
    {
        try {
            $sql = "DELETE FROM {$this->table} WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Lỗi xóa học viên: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Đăng ký khóa học
     */
    public function enroll($studentId, $courseId, $classId = null)
    {
        try {
            // Kiểm tra đã đăng ký chưa
            $sql = "SELECT id FROM enrollments WHERE student_id = :studentId AND course_id = :courseId";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['studentId' => $studentId, 'courseId' => $courseId]);
            
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Đã đăng ký khóa học này!'];
            }

            $sql = "INSERT INTO enrollments (student_id, course_id, class_id, enrolled_at, status)
                    VALUES (:student_id, :course_id, :class_id, NOW(), 'active')";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':student_id' => $studentId,
                ':course_id' => $courseId,
                ':class_id' => $classId
            ]);
            
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            error_log("Lỗi đăng ký khóa học: " . $e->getMessage());
            return ['success' => false, 'message' => 'Lỗi hệ thống!'];
        }
    }

    /**
     * Lấy danh sách khóa học đã đăng ký
     */
    public function getEnrolledCourses($studentId)
    {
        try {
            $sql = "SELECT c.*, e.enrolled_at, e.status
                    FROM courses c
                    INNER JOIN enrollments e ON c.id = e.course_id
                    WHERE e.student_id = :studentId AND e.status = 'active'
                    ORDER BY e.enrolled_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['studentId' => $studentId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học đã đăng ký: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Tìm kiếm học viên
     */
    public function search($keyword)
    {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE name LIKE :keyword OR email LIKE :keyword OR phone LIKE :keyword
                    LIMIT 10";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['keyword' => "%$keyword%"]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi tìm kiếm học viên: " . $e->getMessage());
            return [];
        }
    }
}