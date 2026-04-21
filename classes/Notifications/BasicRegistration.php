<?php
/**
 * BasicRegistration - Concrete Component
 * Gửi thông báo đăng ký cơ bản
 */
class BasicRegistration implements CourseNotifier {
    private $db;
    private $connection;

    public function __construct() {
        require_once __DIR__ . '/../../config/Database.php';
        $this->db = new Database();
        $this->connection = $this->db->connect();
    }

    public function send(array $message): array {
        try {
            // Kiểm tra dữ liệu cơ bản
            if (empty($message['recipient']) || empty($message['body'])) {
                return [
                    'success' => false,
                    'message' => 'Thông tin người nhận hoặc nội dung trống',
                    'channel' => 'basic'
                ];
            }

            // Lưu notification vào database
            $query = "INSERT INTO thong_bao (ma_nguoi_dung, tieu_de, noi_dung, trang_thai, tao_luc) 
                     VALUES (?, ?, ?, 'Unread', NOW())";
            
            $stmt = $this->connection->prepare($query);
            
            // Kiểm tra xem prepare có thành công không
            if (!$stmt) {
                return [
                    'success' => false,
                    'message' => 'Lỗi chuẩn bị câu lệnh: ' . $this->connection->error,
                    'channel' => 'basic',
                    'debug' => $query
                ];
            }
            
            $recipient_id = $message['recipient_id'] ?? $message['recipient'];
            $subject = $message['subject'] ?? 'Thông báo từ khóa học';
            $body = $message['body'] ?? '';

            $stmt->bind_param(
                "iss",
                $recipient_id,
                $subject,
                $body
            );

            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Thông báo đã được lưu',
                    'channel' => 'basic',
                    'notification_id' => $this->connection->insert_id
                ];
            }

            return [
                'success' => false,
                'message' => 'Lỗi khi lưu thông báo',
                'channel' => 'basic'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage(),
                'channel' => 'basic'
            ];
        }
    }

    public function getChannels(): array {
        return ['database'];
    }
}
