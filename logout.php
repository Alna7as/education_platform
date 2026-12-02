<?php
/**
 * تسجيل الخروج - معمل الكيمياء
 * Logout - Chemistry Lab
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';

// تسجيل الخروج
logout();

// إعادة التوجيه لصفحة تسجيل الدخول
header('Location: login.php?logged_out=1');
exit();
?>
