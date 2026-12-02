<?php
/**
 * Middleware لتحديث نشاط الجهاز
 * Device Activity Middleware
 */

// التحقق من وجود جلسة نشطة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// التحقق من تسجيل الدخول ووجود بصمة الجهاز
if (isset($_SESSION['user_id'], $_SESSION['device_fingerprint'])) {
    try {
        // تضمين مدير الأجهزة إذا لم يكن موجوداً
        if (!class_exists('DeviceManager')) {
            require_once __DIR__ . '/device_manager.php';
        }
        
        // تضمين قاعدة البيانات إذا لم تكن موجودة
        if (!class_exists('Database')) {
            require_once __DIR__ . '/../config/database.php';
        }
        
        // إنشاء الاتصال ومدير الأجهزة
        $database = new Database();
        $conn = $database->getConnection();
        $deviceManager = new DeviceManager($conn);
        
        // تحديث آخر نشاط للجهاز
        $deviceManager->updateDeviceActivity($_SESSION['user_id'], $_SESSION['device_fingerprint']);
        
    } catch (Exception $e) {
        // تسجيل الخطأ دون إيقاف تشغيل الصفحة
        error_log("خطأ في middleware نشاط الجهاز: " . $e->getMessage());
    }
}
?>

