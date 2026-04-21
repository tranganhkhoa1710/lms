<?php


class CourseModel
{
    private $pdo;
    private $table = 'courses';

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lấy tất cả khóa học
     */
    public function getAll($search = '', $status = '', $page = 1, $perPage = PER_PAGE)
    {
        try {
            $offset = ($page - 1) * $perPage;
            
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating,
                           COUNT(r.id) as review_count
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE (:search = '' OR c.name LIKE :search OR c.description LIKE :search)
                    AND (:status = '' OR c.status = :status)
                    GROUP BY c.id
                    ORDER BY c.created_at DESC
                    LIMIT :offset, :perPage";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':search', $search, PDO::PARAM_STR);
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy danh sách khóa học: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy khóa học theo ID
     */
    public function getById($id)
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           i.email as instructor_email,
                           i.phone as instructor_phone,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating,
                           COUNT(r.id) as review_count
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.id = :id
                    GROUP BY c.id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học theo ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Lấy khóa học theo slug
     */
    public function getBySlug($slug)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE slug = :slug";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['slug' => $slug]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học theo slug: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Thêm khóa học mới
     */
    public function create($data)
    {
        try {
            // Tạo slug từ tên khóa học
            $slug = $this->createSlug($data['name']);
            
            // Kiểm tra slug đã tồn tại chưa
            $existing = $this->getBySlug($slug);
            if ($existing) {
                $slug .= '-' . time();
            }

            $sql = "INSERT INTO {$this->table} 
                           (name, slug, instructor_id, price, description, 
                            thumbnail, duration, level, category, status, created_at)
                    VALUES (:name, :slug, :instructor_id, :price, :description, 
                            :thumbnail, :duration, :level, :category, :status, NOW())";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':name' => $data['name'],
                ':slug' => $slug,
                ':instructor_id' => $data['instructor_id'],
                ':price' => $data['price'] ?? 0,
                ':description' => $data['description'] ?? '',
                ':thumbnail' => $data['thumbnail'] ?? '',
                ':duration' => $data['duration'] ?? 0,
                ':level' => $data['level'] ?? 'beginner',
                ':category' => $data['category'] ?? '',
                ':status' => $data['status'] ?? 'draft'
            ]);
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Lỗi thêm khóa học: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cập nhật khóa học
     */
    public function update($id, $data)
    {
        try {
            // Kiểm tra khóa học tồn tại
            $course = $this->getById($id);
            if (!$course) {
                return false;
            }

            $sql = "UPDATE {$this->table} 
                           SET name = :name,
                               instructor_id = :instructor_id,
                               price = :price,
                               description = :description,
                               thumbnail = :thumbnail,
                               duration = :duration,
                               level = :level,
                               category = :category,
                               status = :status,
                               updated_at = NOW()
                           WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':name' => $data['name'],
                ':instructor_id' => $data['instructor_id'],
                ':price' => $data['price'] ?? 0,
                ':description' => $data['description'] ?? '',
                ':thumbnail' => $data['thumbnail'] ?? '',
                ':duration' => $data['duration'] ?? 0,
                ':level' => $data['level'] ?? 'beginner',
                ':category' => $data['category'] ?? '',
                ':status' => $data['status'] ?? 'draft'
            ]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Lỗi cập nhật khóa học: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Xóa khóa học
     */
    public function delete($id)
    {
        try {
            // Kiểm tra khóa học có đang có học viên đăng ký không
            $sql = "SELECT COUNT(*) as count FROM enrollments WHERE course_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['id' => $id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                // Soft delete (đặt status = deleted)
                $sql = "UPDATE {$this->table} SET status = 'deleted', updated_at = NOW() WHERE id = :id";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute(['id' => $id]);
                return true;
            } else {
                // Hard delete
                $sql = "DELETE FROM {$this->table} WHERE id = :id";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute(['id' => $id]);
                return $stmt->rowCount() > 0;
            }
        } catch (PDOException $e) {
            error_log("Lỗi xóa khóa học: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Tạo slug từ tên
     */
    private function createSlug($string)
    {
        $string = strtolower(trim($string));
        $string = preg_replace('/[^a-z0-9-]/', '-', $string);
        $string = preg_replace('/-+/', '-', $string);
        return trim($string, '-');
    }

    /**
     * Tìm kiếm khóa học
     */
    public function search($keyword, $category = '', $level = '', $priceRange = '')
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.name LIKE :keyword OR c.description LIKE :keyword
                    AND (:category = '' OR c.category = :category)
                    AND (:level = '' OR c.level = :level)
                    AND (:priceRange = '' OR (c.price >= :price_min AND c.price <= :price_max))
                    GROUP BY c.id
                    ORDER BY c.created_at DESC
                    LIMIT 20";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':keyword', "%$keyword%", PDO::PARAM_STR);
            $stmt->bindValue(':category', $category, PDO::PARAM_STR);
            $stmt->bindValue(':level', $level, PDO::PARAM_STR);
            $stmt->bindValue(':priceRange', $priceRange, PDO::PARAM_STR);
            
            if ($priceRange !== '') {
                $priceParts = explode('-', $priceRange);
                $stmt->bindValue(':price_min', $priceParts[0] ?? 0, PDO::PARAM_INT);
                $stmt->bindValue(':price_max', $priceParts[1] ?? 999999999, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi tìm kiếm khóa học: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học theo giảng viên
     */
    public function getByInstructor($instructorId)
    {
        try {
            $sql = "SELECT c.*, 
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.instructor_id = :instructor_id
                    GROUP BY c.id
                    ORDER BY c.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['instructor_id' => $instructorId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học theo giảng viên: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học theo category
     */
    public function getByCategory($category)
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.category = :category
                    GROUP BY c.id
                    ORDER BY c.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['category' => $category]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học theo category: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học theo level
     */
    public function getByLevel($level)
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.level = :level
                    GROUP BY c.id
                    ORDER BY c.created_at DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['level' => $level]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học theo level: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học hot nhất
     */
    public function getPopularCourses($limit = 10)
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.status = 'published'
                    GROUP BY c.id
                    ORDER BY enrolled_count DESC, average_rating DESC
                    LIMIT :limit";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học hot: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học mới nhất
     */
    public function getNewestCourses($limit = 10)
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.status = 'published'
                    GROUP BY c.id
                    ORDER BY c.created_at DESC
                    LIMIT :limit";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học mới: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học theo giá
     */
    public function getByPrice($minPrice = 0, $maxPrice = 999999999)
    {
        try {
            $sql = "SELECT c.*, 
                           i.name as instructor_name,
                           COUNT(e.id) as enrolled_count,
                           AVG(r.rating) as average_rating
                    FROM {$this->table} c
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    LEFT JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN reviews r ON c.id = r.course_id
                    WHERE c.price BETWEEN :minPrice AND :maxPrice
                    AND c.status = 'published'
                    GROUP BY c.id
                    ORDER BY c.price ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':minPrice', $minPrice, PDO::PARAM_INT);
            $stmt->bindValue(':maxPrice', $maxPrice, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Lỗi lấy khóa học theo giá: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách khóa học đã đăng ký
     */
    public function getEnrolledCourses($studentId)
    {
        try {
            $sql = "SELECT c.*, 
                           e.enrolled_at,
                           e.status,
                           i.name as instructor_name
                    FROM courses c
                    INNER JOIN enrollments e ON c.id = e.course_id
                    LEFT JOIN instructors i ON c.instructor_id = i.id
                    WHERE e.student_id = :studentId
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
     * Cập nhật trạng thái khóa học
     */
    public function updateStatus($id, $status)
    {
        try {
            $sql = "UPDATE {$this->table} SET status = :status, updated_at = NOW() WHERE id = :id";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':status' => $status
            ]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Lỗi cập nhật trạng thái khóa học: " . $e->getMessage());
            return false;
        }
    }
}