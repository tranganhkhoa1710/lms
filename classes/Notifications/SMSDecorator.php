<?php
/**
 * SMSDecorator - Concrete Decorator
 * Thêm khả năng gửi SMS
 */
class SMSDecorator extends RegistrationDecorator {

    public function __construct(CourseNotifier $notifier) {
        parent::__construct($notifier);
        $this->addChannel('sms');
    }

    protected function addDecoratorBehavior(array $message, array $baseResult): array {
        // Gửi SMS
        $smsResult = $this->sendSMS($message);

        // Merge kết quả
        return [
            'success' => $baseResult['success'] && $smsResult['success'],
            'message' => $baseResult['message'] . ' | SMS: ' . $smsResult['message'],
            'channels' => $this->getChannels(),
            'results' => [
                'base' => $baseResult,
                'sms' => $smsResult
            ]
        ];
    }

    private function sendSMS(array $message): array {
        try {
            // Kiểm tra số điện thoại
            $phone = $message['phone'] ?? '';
            
            if (empty($phone) || !preg_match('/^0[0-9]{9,10}$/', $phone)) {
                return [
                    'success' => false,
                    'message' => 'Số điện thoại không hợp lệ'
                ];
            }

            // Nội dung SMS (tối đa 160 ký tự)
            $body = $message['body'] ?? '';
            $smsBody = mb_substr($body, 0, 160);

            // Gọi SMS API (ví dụ: Twilio, AWS SNS, v.v.)
            // Ở đây chỉ là mock - trong production cần integrate thực sự
            $smsResult = $this->callSMSProvider($phone, $smsBody);

            if ($smsResult) {
                return [
                    'success' => true,
                    'message' => "SMS gửi thành công tới $phone",
                    'channel' => 'sms'
                ];
            }

            return [
                'success' => false,
                'message' => 'Lỗi khi gửi SMS'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Mock SMS provider - trong production thay bằng thực sự như Twilio
     */
    private function callSMSProvider(string $phone, string $message): bool {
        // TODO: Integrate với SMS provider API
        // Example: Twilio, AWS SNS, Vonage, v.v.
        
        // Ở đây chỉ log để test
        $logFile = __DIR__ . '/../../logs/sms.log';
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }

        $logEntry = date('Y-m-d H:i:s') . " | To: $phone | Message: $message\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND);

        // Giả sử thành công
        return true;
    }
}
