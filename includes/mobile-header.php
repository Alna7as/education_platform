<?php
/**
 * Mobile Header للموقع الرئيسي
 * Mobile Header for Main Site
 */

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// تضمين الدوال المطلوبة
require_once 'functions.php';

// الحصول على معلومات المستخدم الحالي
$database = new Database();
$conn = $database->getConnection();
$currentUser = getCurrentUser($conn);
?>

<header class="mobile-header">
    <div class="mobile-navbar">
        <!-- زر الهامبورجر -->
        <button class="mobile-sidebar-toggle" id="mobileSidebarToggle">
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
            <span class="hamburger-line"></span>
        </button>
        
        <!-- لوجو الموقع -->
        <div class="mobile-brand">
            <div class="mobile-logo">
                <img src="assets/image/alnahas.png" alt="منصة معلم الرياضيات" class="logo-image">
                <div class="logo-glow"></div>
            </div>
            <div class="mobile-brand-text">
                <h2>معلم الرياضيات</h2>
                <span class="brand-subtitle">منصة التعليم الذكي</span>
            </div>
        </div>
        
        <!-- معلومات المستخدم -->
        <div class="mobile-user-info">
            <div class="user-avatar">
                <span><?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?></span>
            </div>
            <div class="user-details">
                <span class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></span>
                <span class="user-status">متصل الآن</span>
            </div>
        </div>
    </div>
</header>

