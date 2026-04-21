<?php
/**
 * CourseNotifier Interface
 * Định nghĩa contract cho notification system
 */
interface CourseNotifier {
    /**
     * Gửi thông báo
     * @param array $message ['recipient', 'subject', 'body', 'type']
     * @return array ['success' => bool, 'message' => string]
     */
    public function send(array $message): array;

    /**
     * Lấy danh sách các channel được sử dụng
     */
    public function getChannels(): array;
}
