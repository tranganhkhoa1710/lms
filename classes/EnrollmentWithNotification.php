<?php
/**
 * EnrollmentWithNotification
 * Mở rộng Enrollment với notification system sử dụng Decorator pattern
 */
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Notifications/CourseNotifier.php';
require_once __DIR__ . '/Notifications/BasicRegistration.php';
require_once __DIR__ . '/Notifications/RegistrationDecorator.php';
require_once __DIR__ . '/Notifications/EmailDecorator.php';
require_once __DIR__ . '/Notifications/SMSDecorator.php';
require_once __DIR__ . '/Notifications/PushDecorator.php';
require_once __DIR__ . '/Notifications/NotificationFactory.php';

class EnrollmentWithNotification {
    private $db;
    private $connection;
    private $notifier;

    public function __construct(CourseNotifier $notifier = null) {
        $this->db = new Database();
        $this->connection = $this->db->connect();
        
        // Nếu không có notifier, dùng email mặc định
        $this->notifier = $notifier ?? NotificationFactory::createEmailNotifier();
    }

    /**
     * Đăng ký khóa học với thông báo
     */
    public function enrollWithNotification($userId, $courseId, array $notificationChannels = ['email']): array {
        try {
            // Kiểm tra đã đăng ký chưa
            $enrolled = $this->isEnrolled($userId, $courseId);
            if ($enrolled) {
                return [
                    'success' => false,
                    'message' => 'Bạn đã đăng ký khóa học này rồi'
                ];
            }

            // Lấy thông tin user và course
            $userQuery = "SELECT ma_nguoi_dung, ho_ten, email, so_dien_thoai FROM nguoi_dung WHERE ma_nguoi_dung = ?";
            $userStmt = $this->connection->prepare($userQuery);
            $userStmt->bind_param("i", $userId);
            $userStmt->execute();
            $user = $userStmt->get_result()->fetch_assoc();

            $courseQuery = "SELECT ma_khoa_hoc, ten_khoa_hoc, mo_ta FROM khoa_hoc WHERE ma_khoa_hoc = ?";
            $courseStmt = $this->connection->prepare($courseQuery);
            $courseStmt->bind_param("i", $courseId);
            $courseStmt->execute();
            $course = $courseStmt->get_result()->fetch_assoc();

            if (!$user || !$course) {
                return [
                    'success' => false,
                    'message' => 'Người dùng hoặc khóa học không tồn tại'
                ];
            }

            // Thực hiện đăng ký
            $enrollQuery = "INSERT INTO dang_ky_khoa_hoc (ma_nguoi_dung, ma_khoa_hoc, trang_thai, ngay_dang_ky) 
                           VALUES (?, ?, 'Active', NOW())";
            $enrollStmt = $this->connection->prepare($enrollQuery);
            $enrollStmt->bind_param("ii", $userId, $courseId);

            if (!$enrollStmt->execute()) {
                return [
                    'success' => false,
                    'message' => 'Lỗi khi đăng ký khóa học'
                ];
            }

            $enrollmentId = $this->connection->insert_id;

            // Tạo notifier dựa trên channels
            $notifier = NotificationFactory::createCustomNotifier($notificationChannels);

            // Gửi thông báo
            $notificationData = [
                'recipient_id' => $userId,
                'recipient' => $user['email'],
                'phone' => $user['so_dien_thoai'],
                'subject' => "Đăng ký khóa học: " . $course['ten_khoa_hoc'],
                'body' => "Chúc mừng, bạn đã đăng ký thành công khóa học: <strong>" . $course['ten_khoa_hoc'] . "</strong><br><br>" .
                         "Mô tả: " . $course['mo_ta'] . "<br><br>" .
                         "Hãy bắt đầu học ngay hôm nay!",
                'course_id' => $courseId,
                'type' => 'enrollment'
            ];

            $notificationResult = $notifier->send($notificationData);

            return [
                'success' => true,
                'message' => 'Đăng ký khóa học thành công',
                'enrollment_id' => $enrollmentId,
                'notification' => $notificationResult
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Kiểm tra đã đăng ký chưa
     */
    private function isEnrolled($userId, $courseId): bool {
        $query = "SELECT ma_dang_ky FROM dang_ky_khoa_hoc WHERE ma_nguoi_dung = ? AND ma_khoa_hoc = ? AND trang_thai = 'Active'";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("ii", $userId, $courseId);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Hủy đăng ký với thông báo
     */
    public function cancelEnrollmentWithNotification($enrollmentId): array {
        try {
            // Lấy thông tin enrollment
            $query = "SELECT e.*, u.email, u.ho_ten, c.ten_khoa_hoc 
                     FROM dang_ky_khoa_hoc e
                     INNER JOIN nguoi_dung u ON e.ma_nguoi_dung = u.ma_nguoi_dung
                     INNER JOIN khoa_hoc c ON e.ma_khoa_hoc = c.ma_khoa_hoc
                     WHERE e.ma_dang_ky = ?";
            
            $stmt = $this->connection->prepare($query);
            $stmt->bind_param("i", $enrollmentId);
            $stmt->execute();
            $enrollment = $stmt->get_result()->fetch_assoc();

            if (!$enrollment) {
                return [
                    'success' => false,
                    'message' => 'Đăng ký không tồn tại'
                ];
            }

            // Cập nhật trạng thái
            $updateQuery = "UPDATE dang_ky_khoa_hoc SET trang_thai = 'Cancelled' WHERE ma_dang_ky = ?";
            $updateStmt = $this->connection->prepare($updateQuery);
            $updateStmt->bind_param("i", $enrollmentId);

            if (!$updateStmt->execute()) {
                return [
                    'success' => false,
                    'message' => 'Lỗi khi hủy đăng ký'
                ];
            }

            // Gửi thông báo hủy
            $notificationData = [
                'recipient_id' => $enrollment['ma_nguoi_dung'],
                'recipient' => $enrollment['email'],
                'subject' => "Hủy đăng ký khóa học: " . $enrollment['ten_khoa_hoc'],
                'body' => "Bạn đã hủy đăng ký khóa học: <strong>" . $enrollment['ten_khoa_hoc'] . "</strong><br><br>" .
                         "Nếu bạn muốn đăng ký lại, vui lòng truy cập hệ thống của chúng tôi.",
                'type' => 'cancellation'
            ];

            $this->notifier->send($notificationData);

            return [
                'success' => true,
                'message' => 'Hủy đăng ký thành công'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }
}
