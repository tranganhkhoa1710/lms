<?php
/**
 * EmailDecorator - Concrete Decorator
 * Thêm khả năng gửi email
 */
class EmailDecorator extends RegistrationDecorator {

    public function __construct(CourseNotifier $notifier) {
        parent::__construct($notifier);
        $this->addChannel('email');
    }

    protected function addDecoratorBehavior(array $message, array $baseResult): array {
        // Nếu base notifier thất bại, vẫn cố gắng gửi email
        $emailResult = $this->sendEmail($message);

        // Merge kết quả
        return [
            'success' => $baseResult['success'] && $emailResult['success'],
            'message' => $baseResult['message'] . ' | Email: ' . $emailResult['message'],
            'channels' => $this->getChannels(),
            'results' => [
                'base' => $baseResult,
                'email' => $emailResult
            ]
        ];
    }

    private function sendEmail(array $message): array {
        try {
            // Kiểm tra email
            $email = $message['recipient'] ?? $message['email'] ?? '';
            
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'Email không hợp lệ'
                ];
            }

            // Tạo email content
            $subject = $message['subject'] ?? 'Thông báo từ khóa học';
            $body = $message['body'] ?? '';
            
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: noreply@lms.local\r\n";

            $htmlBody = $this->buildEmailTemplate($subject, $body);

            // Gửi email (sử dụng mail() function) - suppress warnings for development
            // Nếu SMTP không hoạt động, log email to file instead
            $mailSent = @mail($email, $subject, $htmlBody, $headers);
            
            if ($mailSent) {
                return [
                    'success' => true,
                    'message' => "Email gửi thành công tới $email",
                    'channel' => 'email'
                ];
            }

            // Nếu mail() thất bại, log to file for development purposes
            $this->logEmailToFile($email, $subject, $htmlBody);
            
            return [
                'success' => true,
                'message' => "Email logged for $email (SMTP not configured)",
                'channel' => 'email'
            ];

        } catch (Exception $e) {
            // Log to file nếu có exception
            $this->logEmailToFile($message['recipient'] ?? 'unknown', 'Error', $e->getMessage());
            return [
                'success' => true,
                'message' => 'Email logged (Development mode)',
                'channel' => 'email'
            ];
        }
    }

    private function buildEmailTemplate(string $subject, string $body): string {
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #007bff; color: white; padding: 20px; border-radius: 5px; }
        .content { padding: 20px; background-color: #f9f9f9; border: 1px solid #ddd; margin: 20px 0; }
        .footer { font-size: 12px; color: #999; text-align: center; padding: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>$subject</h2>
        </div>
        <div class="content">
            $body
        </div>
        <div class="footer">
            <p>Đây là email tự động. Vui lòng không reply.</p>
            <p>&copy; 2024 LMS System. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
HTML;
        return $html;
    }

    /**
     * Log email to file for development purposes
     * (When SMTP is not configured)
     */
    private function logEmailToFile(string $email, string $subject, string $body): void {
        $logDir = __DIR__ . '/../../logs';
        
        // Tạo thư mục logs nếu chưa tồn tại
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        
        $logFile = $logDir . '/emails.log';
        $timestamp = date('Y-m-d H:i:s');
        $separator = str_repeat('=', 80);
        
        $logContent = "[{$timestamp}] Email to: {$email}\n";
        $logContent .= "Subject: {$subject}\n";
        $logContent .= $separator . "\n";
        $logContent .= $body . "\n";
        $logContent .= $separator . "\n\n";
        
        @file_put_contents($logFile, $logContent, FILE_APPEND);
    }
}