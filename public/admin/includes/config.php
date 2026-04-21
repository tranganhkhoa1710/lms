<?php

// ============================================
// 1. CẤU HÌNH LỖI (CHỈ DÙNG KHI PHÁT TRIỂN)
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// 2. BẮT ĐẦU SESSION (nếu chưa bắt đầu)
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// 3. CẤU HÌNH ĐƯỜNG DẪN
// ============================================
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/course-management/');
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('INCLUDE_PATH', BASE_PATH . '/includes/');

// ============================================
// 4. CẤU HÌNH DATABASE (PDO)
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'lms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Kết nối PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => true,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Trong production, không hiển thị lỗi chi tiết
    if (ini_get('display_errors')) {
        die("Kết nối CSDL thất bại: " . $e->getMessage());
    } else {
        die("Lỗi kết nối CSDL. Vui lòng liên hệ quản trị viên.");
    }
}

// ============================================
// 5. CẤU HÌNH SITE
// ============================================
define('SITE_NAME', 'Hệ Thống Quản Lý Khóa Học');
define('SITE_EMAIL', 'support@course-management.com');
define('ADMIN_EMAIL', 'admin@course-management.com');

// ============================================
// 6. CẤU HÌNH SESSION
// ============================================
define('SESSION_TIMEOUT', 3600); // 1 giờ
define('SESSION_NAME', 'COURSE_SESSION');

// ============================================
// 7. CẤU HÌNH UPLOAD
// ============================================
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// ============================================
// 8. HÀM TIỆN ÍCH (HELPER FUNCTIONS)
// ============================================

/**
 * Kiểm tra người dùng đã đăng nhập
 */
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "login.php");
        exit();
    }
}

/**
 * Kiểm tra người dùng có phải Admin không
 */
function checkAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: " . BASE_URL . "index.php");
        exit();
    }
}

/**
 * Kiểm tra người dùng có phải Instructor không
 */
function checkInstructor() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'instructor') {
        header("Location: " . BASE_URL . "index.php");
        exit();
    }
}

/**
 * Hiển thị thông báo (Success/Error)
 */
function showMessage($message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

/**
 * Lấy và xóa thông báo
 */
function getAndClearMessage() {
    $message = $_SESSION['message'] ?? null;
    $type = $_SESSION['message_type'] ?? 'success';
    unset($_SESSION['message'], $_SESSION['message_type']);
    return ['message' => $message, 'type' => $type];
}

/**
 * Kiểm tra CSRF Token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token ?? '');
}

/**
 * Format ngày tháng
 */
function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

/**
 * Format tiền tệ
 */
function formatCurrency($amount) {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

/**
 * Sanitize dữ liệu đầu vào
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Kiểm tra email hợp lệ
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Tạo slug từ tên
 */
function createSlug($string) {
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

// ============================================
// 9. CẤU HÌNH PHÂN TRANG
// ============================================
define('PER_PAGE', 10);

// ============================================
// 10. CẤU HÌNH BẢO MẬT
// ============================================
define('HASH_ALGORITHM', PASSWORD_BCRYPT);
define('HASH_COST', 12);

// ============================================
// 11. CẤU HÌNH LOG
// ============================================
define('LOG_FILE', BASE_PATH . '/logs/app.log');

function logMessage($message, $level = 'INFO') {
    $logEntry = "[" . date('Y-m-d H:i:s') . "] [$level] $message" . PHP_EOL;
    file_put_contents(LOG_FILE, $logEntry, FILE_APPEND);
}

// ============================================
// 12. CẤU HÌNH API
// ============================================
define('API_VERSION', 'v1');
define('API_TIMEOUT', 30);

// ============================================
// 13. CẤU HÌNH CACHE
// ============================================
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 3600); // 1 giờ

// ============================================
// 14. CẤU HÌNH EMAIL
// ============================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_SECURE', 'tls');

// ============================================
// 15. CẤU HÌNH SOCIAL LOGIN (Tùy chọn)
// ============================================
define('GOOGLE_CLIENT_ID', 'your-google-client-id');
define('GOOGLE_CLIENT_SECRET', 'your-google-client-secret');
define('FACEBOOK_APP_ID', 'your-facebook-app-id');
define('FACEBOOK_APP_SECRET', 'your-facebook-app-secret');

// ============================================
// 16. CẤU HÌNH GOOGLE MAPS (Tùy chọn)
// ============================================
define('GOOGLE_MAPS_API_KEY', 'your-google-maps-api-key');

// ============================================
// 17. CẤU HÌNH TELEGRAM BOT (Tùy chọn)
// ============================================
define('TELEGRAM_BOT_TOKEN', 'your-telegram-bot-token');
define('TELEGRAM_CHAT_ID', 'your-telegram-chat-id');

// ============================================
// 18. CẤU HÌNH ZALO OA (Tùy chọn)
// ============================================
define('ZALO_OA_ID', 'your-zalo-oa-id');
define('ZALO_OA_SECRET', 'your-zalo-oa-secret');

// ============================================
// 19. CẤU HÌNH BACKUP
// ============================================
define('BACKUP_ENABLED', true);
define('BACKUP_PATH', BASE_PATH . '/backups/');
define('BACKUP_SCHEDULE', '0 2 * * *'); // 2:00 AM hàng ngày

// ============================================
// 20. CẤU HÌNH RATE LIMITING
// ============================================
define('RATE_LIMIT', 100); // Số request mỗi phút
define('RATE_LIMIT_TIME', 60); // Thời gian tính bằng giây

// ============================================
// 21. CẤU HÌNH CORS (Tùy chọn)
// ============================================
define('ALLOWED_ORIGINS', ['http://localhost:3000', 'https://yourdomain.com']);

// ============================================
// 22. CẤU HÌNH ENCRYPTION
// ============================================
define('ENCRYPTION_KEY', 'your-32-character-encryption-key-here');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// ============================================
// 23. CẤU HÌNH TIMEZONE
// ============================================
date_default_timezone_set('Asia/Ho_Chi_Minh');

// ============================================
// 24. CẤU HÌNH LANGUAGE
// ============================================
define('DEFAULT_LANGUAGE', 'vi');
define('SUPPORTED_LANGUAGES', ['vi', 'en']);

// ============================================
// 25. CẤU HÌNH DEBUG MODE
// ============================================
define('DEBUG_MODE', true);

// ============================================
// 26. CẤU HÌNH PRODUCTION MODE
// ============================================
define('PRODUCTION_MODE', false);

// ============================================
// 27. CẤU HÌNH FEATURE FLAGS
// ============================================
define('FEATURE_REGISTRATION', true);
define('FEATURE_COURSE_REVIEW', true);
define('FEATURE_CERTIFICATE', true);
define('FEATURE_DISCOUNT', true);
define('FEATURE_REFERRAL', true);

// ============================================
// 29. CẤU HÌNH PERMISSIONS
// ============================================
define('PERMISSIONS', [
    'admin' => ['create', 'read', 'update', 'delete', 'manage_users', 'manage_courses', 'manage_settings'],
    'instructor' => ['create', 'read', 'update', 'delete_own_courses', 'manage_students'],
    'student' => ['read', 'enroll', 'review', 'view_progress'],
]);

// ============================================
// 30. CẤU HÌNH METADATA
// ============================================
define('APP_VERSION', '1.0.0');
define('APP_BUILD', '20240101');
define('APP_NAME', 'Course Management System');

// ============================================
// 31. CẤU HÌNH SECURITY HEADERS
// ============================================
define('X_FRAME_OPTIONS', 'SAMEORIGIN');
define('X_CONTENT_TYPE_OPTIONS', 'nosniff');
define('X_XSS_PROTECTION', '1; mode=block');

// ============================================
// 32. CẤU HÌNH FILE UPLOAD
// ============================================
define('UPLOAD_MAX_FILE_SIZE', 5242880); // 5MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
define('UPLOAD_ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// ============================================
// 33. CẤU HÌNH DATABASE CONNECTION POOL
// ============================================
define('DB_POOL_SIZE', 10);
define('DB_POOL_TIMEOUT', 30);

// ============================================
// 34. CẤU HÌNH REDIS (Tùy chọn)
// ============================================
define('REDIS_HOST', 'localhost');
define('REDIS_PORT', 6379);
define('REDIS_PASSWORD', '');
define('REDIS_DB', 0);

// ============================================
// 35. CẤU HÌNH ELASTICSEARCH (Tùy chọn)
// ============================================
define('ES_HOST', 'localhost:9200');
define('ES_INDEX', 'courses');

// ============================================
// 36. CẤU HÌNH QUEUE (Tùy chọn)
// ============================================
define('QUEUE_DRIVER', 'database');
define('QUEUE_CONNECTION', 'default');
define('QUEUE_TIMEOUT', 30);

// ============================================
// 37. CẤU HÌNH NOTIFICATION
// ============================================
define('NOTIFICATION_EMAIL', true);
define('NOTIFICATION_SMS', false);
define('NOTIFICATION_PUSH', true);

// ============================================
// 38. CẤU HÌNH ANALYTICS
// ============================================
define('GOOGLE_ANALYTICS_ID', 'UA-XXXXXXXX-X');
define('GOOGLE_TAG_MANAGER_ID', 'GTM-XXXXXXXX');

// ============================================
// 39. CẤU HÌNH SEO
// ============================================
define('SEO_TITLE', 'Hệ Thống Quản Lý Khóa Học');
define('SEO_DESCRIPTION', 'Quản lý khóa học, học viên, giảng viên chuyên nghiệp');
define('SEO_KEYWORDS', 'quan ly khoa hoc, lms, hoc truc tuyen');

// ============================================
// 40. CẤU HÌNH SOCIAL MEDIA
// ============================================
define('FACEBOOK_PAGE', 'https://facebook.com/yourpage');
define('TWITTER_HANDLE', '@yourhandle');
define('INSTAGRAM_HANDLE', '@yourhandle');
define('LINKEDIN_PAGE', 'https://linkedin.com/company/yourcompany');

// ============================================
// 41. CẤU HÌNH LEGAL
// ============================================
define('TERMS_URL', BASE_URL . 'terms.php');
define('PRIVACY_URL', BASE_URL . 'privacy.php');
define('COOKIE_POLICY_URL', BASE_URL . 'cookie-policy.php');

// ============================================
// 42. CẤU HÌNH SUPPORT
// ============================================
define('SUPPORT_EMAIL', 'support@course-management.com');
define('SUPPORT_PHONE', '+84 123 456 789');
define('SUPPORT_HOURS', '8:00 - 17:00 (Thứ 2 - Thứ 6)');

// ============================================
// 43. CẤU HÌNH MAINTENANCE MODE
// ============================================
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'Hệ thống đang bảo trì. Vui lòng quay lại sau.');

// ============================================
// 44. CẤU HÌNH API RATE LIMITING
// ============================================
define('API_RATE_LIMIT', 1000);
define('API_RATE_LIMIT_TIME', 3600);

// ============================================
// 45. CẤU HÌNH WEBHOOK
// ============================================
define('WEBHOOK_SECRET', 'your-webhook-secret-key');
define('WEBHOOK_URL', BASE_URL . 'webhook.php');

// ============================================
// 46. CẤU HÌNH CDN
// ============================================
define('CDN_URL', 'https://cdn.yourdomain.com');
define('CDN_ENABLED', false);

// ============================================
// 47. CẤU HÌNH IMAGE OPTIMIZATION
// ============================================
define('IMAGE_QUALITY', 85);
define('IMAGE_MAX_WIDTH', 1920);
define('IMAGE_MAX_HEIGHT', 1080);

// ============================================
// 48. CẤU HÌNH VIDEO
// ============================================
define('VIDEO_MAX_SIZE', 500 * 1024 * 1024); // 500MB
define('VIDEO_ALLOWED_FORMATS', ['mp4', 'avi', 'mov', 'wmv']);

// ============================================
// 49. CẤU HÌNH AUDIO
// ============================================
define('AUDIO_MAX_SIZE', 50 * 1024 * 1024); // 50MB
define('AUDIO_ALLOWED_FORMATS', ['mp3', 'wav', 'aac']);

// ============================================
// 50. CẤU HÌNH DOCUMENT
// ============================================
define('DOCUMENT_MAX_SIZE', 100 * 1024 * 1024); // 100MB
define('DOCUMENT_ALLOWED_FORMATS', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx']);

// ============================================
// 51. CẤU HÌNH ARCHIVE
// ============================================
define('ARCHIVE_MAX_SIZE', 200 * 1024 * 1024); // 200MB

?>