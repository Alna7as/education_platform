<?php
/**
* ملف الإعدادات العامة - منصة معلم الرياضيات
* General Configuration File - Math Teacher Platform
*/

// إعدادات التطبيق
define('APP_NAME', 'منصة معلم الرياضيات');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/edu');

// إعدادات الجلسات
define('SESSION_LIFETIME', 3600); // ساعة واحدة
define('SESSION_NAME', 'MATH_TEACHER_SESSION');

// إعدادات الأمان
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 دقيقة

// إعدادات الملفات
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 ميجابايت
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// إعدادات البريد الإلكتروني
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('FROM_EMAIL', 'noreply@math-teacher.com');
define('FROM_NAME', 'منصة معلم الرياضيات');

// دعم واتساب
// ضع رقم واتساب للدعم بدون علامات زائد أو مسافات (مثال: 201234567890)
if (!defined('SUPPORT_WHATSAPP')) {
    define('SUPPORT_WHATSAPP', '201234567890');
}

// إعدادات التطوير
define('DEBUG_MODE', true);
define('LOG_ERRORS', true);
define('ERROR_LOG_FILE', 'logs/error.log');

// إنشاء مجلدات مطلوبة
$required_dirs = [
    'logs',
    'uploads',
    'uploads/experiments',
    'uploads/profiles',
    'cache'
];

foreach ($required_dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// إعداد معالج الأخطاء
if (LOG_ERRORS) {
    ini_set('log_errors', 1);
    ini_set('error_log', ERROR_LOG_FILE);
}

// إعداد الجلسات
ini_set('session.cookie_lifetime', SESSION_LIFETIME);
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
session_name(SESSION_NAME);

// دالة تسجيل الأخطاء
function logError($message, $file = '', $line = '') {
    if (LOG_ERRORS) {
        $timestamp = date('Y-m-d H:i:s');
        $log_message = "[$timestamp] $message";
        if ($file) $log_message .= " in $file";
        if ($line) $log_message .= " on line $line";
        $log_message .= PHP_EOL;
        
        file_put_contents(ERROR_LOG_FILE, $log_message, FILE_APPEND | LOCK_EX);
    }
}

// دالة تنظيف البيانات
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// دالة التحقق من صحة البريد الإلكتروني
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// دالة التحقق من صحة رقم الهاتف المصري
function validateEgyptianPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return preg_match('/^01[0-9]{9}$/', $phone);
}

// دالة التحقق من قوة كلمة المرور
function validatePassword($password) {
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return false;
    }
    
    // يجب أن تحتوي على حرف كبير وحرف صغير ورقم
    if (!preg_match('/[A-Z]/', $password) || 
        !preg_match('/[a-z]/', $password) || 
        !preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    return true;
}

// دالة إنشاء رمز عشوائي
function generateRandomCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

// دالة إرسال البريد الإلكتروني
function sendEmail($to, $subject, $message, $headers = '') {
    if (empty($headers)) {
        $headers = "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . FROM_EMAIL . "\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    return mail($to, $subject, $message, $headers);
}

// دالة إعادة التوجيه
function redirect($url) {
    header("Location: $url");
    exit();
}

// دالة عرض الرسائل
function showMessage($message, $type = 'info') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

// دالة الحصول على الرسائل
function getMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'info';
        unset($_SESSION['message'], $_SESSION['message_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

// دالة التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// دالة الحصول على معلومات المستخدم الحالي
function getCurrentUser($conn) {
    if (!isLoggedIn()) {
        return null;
    }
    
    $sql = "SELECT id, name, email, phone, role, points, level FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $_SESSION['user_id']);
    $stmt->execute();
    
    return $stmt->fetch();
}

// دالة تسجيل الخروج
function logout() {
    session_destroy();
    session_start();
}

// دالة التحقق من الصلاحيات
function hasPermission($permission) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // يمكن إضافة نظام صلاحيات أكثر تعقيداً هنا
    return true;
}

// دالة تنسيق التاريخ
function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

// دالة تنسيق الوقت
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'منذ لحظات';
    if ($time < 3600) return 'منذ ' . floor($time/60) . ' دقيقة';
    if ($time < 86400) return 'منذ ' . floor($time/3600) . ' ساعة';
    if ($time < 2592000) return 'منذ ' . floor($time/86400) . ' يوم';
    if ($time < 31536000) return 'منذ ' . floor($time/2592000) . ' شهر';
    
    return 'منذ ' . floor($time/31536000) . ' سنة';
}

// دالة تحويل النص إلى slug
function createSlug($text) {
    $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    return strtolower($text);
}

// دالة ضغط الصور
function compressImage($source, $destination, $quality = 80) {
    $info = getimagesize($source);
    
    if ($info['mime'] == 'image/jpeg') {
        $image = imagecreatefromjpeg($source);
    } elseif ($info['mime'] == 'image/gif') {
        $image = imagecreatefromgif($source);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($source);
    }
    
    imagejpeg($image, $destination, $quality);
    imagedestroy($image);
}

// دالة التحقق من نوع الملف
function isAllowedFileType($filename) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, ALLOWED_FILE_TYPES);
}

// دالة إنشاء thumbnail
function createThumbnail($source, $destination, $width = 150, $height = 150) {
    $info = getimagesize($source);
    $source_width = $info[0];
    $source_height = $info[1];
    
    if ($info['mime'] == 'image/jpeg') {
        $source_image = imagecreatefromjpeg($source);
    } elseif ($info['mime'] == 'image/png') {
        $source_image = imagecreatefrompng($source);
    } elseif ($info['mime'] == 'image/gif') {
        $source_image = imagecreatefromgif($source);
    }
    
    $thumbnail = imagecreatetruecolor($width, $height);
    imagecopyresampled($thumbnail, $source_image, 0, 0, 0, 0, $width, $height, $source_width, $source_height);
    
    imagejpeg($thumbnail, $destination, 90);
    imagedestroy($source_image);
    imagedestroy($thumbnail);
}

// بدء الجلسة
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// دالة تشفير كلمة المرور
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// دالة التحقق من كلمة المرور
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}


// دالة إنشاء كود التحقق
function generateVerificationCode($length = 6) {
    $characters = '0123456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

// دالة إنشاء رمز فريد
function generateUniqueCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

// تضمين ملف قاعدة البيانات
require_once __DIR__ . '/database.php';

?>
