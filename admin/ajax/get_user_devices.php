<?php
/**
 * AJAX - الحصول على أجهزة المستخدم
 * AJAX - Get User Devices
 */

// تضمين ملفات النظام
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/device_manager.php';
require_once '../../includes/functions.php';

// بدء الجلسة وإعدادات المخرجات
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
@ini_set('display_errors', 0);
@error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ob_start();
header('Content-Type: application/json; charset=UTF-8');

// الاتصال بقاعدة البيانات للتحقق من صلاحيات الأدمن اعتماداً على قاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

$currentUser = getCurrentUser($conn);
if (!$currentUser || $currentUser['role'] !== 'admin') {
    http_response_code(403);
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'غير مصرح بالوصول'], JSON_UNESCAPED_UNICODE);
    exit();
}

// التحقق من الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'])) {
    http_response_code(400);
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'طلب غير صحيح'], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    $deviceManager = new DeviceManager($conn);
    
    $userId = intval($_POST['user_id']);
    
    // تسجيل للتشخيص
    error_log("طلب أجهزة للمستخدم رقم: " . $userId);
    
    // الحصول على أجهزة المستخدم
    $devices = $deviceManager->getUserDevices($userId);
    
    // تسجيل النتيجة
    error_log("تم العثور على " . count($devices) . " جهاز للمستخدم " . $userId);
    
    // إرسال النتيجة
    http_response_code(200);
    ob_clean();
    echo json_encode([
        'success' => true,
        'devices' => $devices,
        'user_id' => $userId,
        'total_devices' => count($devices)
    ], JSON_UNESCAPED_UNICODE);
    exit();
    
} catch (Exception $e) {
    error_log("خطأ في الحصول على أجهزة المستخدم: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ في الخادم'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}
?>
