<?php
/**
 * معالج تحميل المحتوى الديناميكي
 * Dynamic Content Loader
 */

// تضمين ملفات الإعدادات
require_once '../config/config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'غير مصرح بالوصول']);
    exit();
}

// التحقق من وجود القسم المطلوب
if (!isset($_GET['section'])) {
    http_response_code(400);
    echo json_encode(['error' => 'القسم مطلوب']);
    exit();
}

$section = $_GET['section'];

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// الحصول على معلومات المستخدم الحالي
$currentUser = getCurrentUser($conn);

// تحميل المحتوى حسب القسم
switch ($section) {
    case 'dashboard':
        include '../includes/dashboard-content.php';
        break;
        
    case 'courses':
        include '../includes/courses-content.php';
        break;
        
    case 'profile':
        include '../includes/profile-content.php';
        break;
        
    default:
        echo '<div class="empty-state">
                <h3>القسم غير موجود</h3>
                <p>يرجى اختيار قسم صحيح</p>
              </div>';
        break;
}
?>