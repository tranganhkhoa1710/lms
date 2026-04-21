<?php
/**
 * PushDecorator - Concrete Decorator
 * Thêm khả năng gửi push notification
 */
class PushDecorator extends RegistrationDecorator {

    public function __construct(CourseNotifier $notifier) {
        parent::__construct($notifier);
        $this->addChannel('push');
    }

    protected function addDecoratorBehavior(array $message, array $baseResult): array {
        // Gửi push notification
        $pushResult = $this->sendPushNotification($message);

        // Merge kết quả
        return [
            'success' => $baseResult['success'] && $pushResult['success'],
            'message' => $baseResult['message'] . ' | Push: ' . $pushResult['message'],
            'channels' => $this->getChannels(),
            'results' => [
                'base' => $baseResult,
                'push' => $pushResult
            ]
        ];
    }

    private function sendPushNotification(array $message): array {
        try {
            require_once __DIR__ . '/../../config/Database.php';
            $db = new Database();
            $connection = $db->connect();

            // Lấy device token của user
            $userId = $message['recipient_id'] ?? $message['recipient'];
            $query = "SELECT device_token FROM thiet_bi_dang_ky WHERE ma_nguoi_dung = ? AND device_token IS NOT NULL";
            
            $stmt = $connection->prepare($query);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                return [
                    'success' => false,
                    'message' => 'Không có device token'
                ];
            }

            $successCount = 0;
            $failCount = 0;

            while ($row = $result->fetch_assoc()) {
                $deviceToken = $row['device_token'];
                
                // Gửi push notification
                if ($this->sendToDevice($deviceToken, $message)) {
                    $successCount++;
                } else {
                    $failCount++;
                }
            }

            return [
                'success' => $successCount > 0,
                'message' => "Push gửi thành công: $successCount, thất bại: $failCount",
                'channel' => 'push',
                'stats' => [
                    'success' => $successCount,
                    'failed' => $failCount
                ]
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Gửi push tới device cụ thể
     * Có thể integrate với Firebase Cloud Messaging, Apple Push Notification, v.v.
     */
    private function sendToDevice(string $deviceToken, array $message): bool {
        try {
            // TODO: Integrate với push notification service
            // Example: Firebase Cloud Messaging (FCM), APNs, OneSignal, v.v.
            
            $payload = [
                'title' => $message['subject'] ?? 'Thông báo',
                'body' => $message['body'] ?? '',
                'data' => [
                    'course_id' => $message['course_id'] ?? '',
                    'type' => $message['type'] ?? 'registration'
                ]
            ];

            // Log push notification
            $logFile = __DIR__ . '/../../logs/push.log';
            if (!is_dir(dirname($logFile))) {
                mkdir(dirname($logFile), 0755, true);
            }

            $logEntry = date('Y-m-d H:i:s') . " | Device: " . substr($deviceToken, 0, 20) . "... | "
                      . "Payload: " . json_encode($payload) . "\n";
            file_put_contents($logFile, $logEntry, FILE_APPEND);

            // Giả sử thành công
            return true;

        } catch (Exception $e) {
            return false;
        }
    }
}
