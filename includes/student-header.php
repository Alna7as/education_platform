<?php
/**
 * Student Header - منصة الخبير التعليمية
 * Clean and modern header design
 */

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// الحصول على معلومات المستخدم الحالي
$database = new Database();
$conn = $database->getConnection();
$currentUser = getCurrentUser($conn);

// الحصول على عدد الإشعارات غير المقروءة
$unreadNotificationsSql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0";
$unreadNotificationsStmt = $conn->prepare($unreadNotificationsSql);
$unreadNotificationsStmt->bindParam(':user_id', $_SESSION['user_id']);
$unreadNotificationsStmt->execute();
$unreadNotifications = $unreadNotificationsStmt->fetch()['count'] ?? 0;
?>

<!-- Student Header -->
<header class="main-header">
    <div class="header-wrapper">
        <!-- Left Section -->
        <div class="header-section header-left">
            <!-- Menu Toggle -->
            <button class="menu-toggle" id="sidebarToggle" aria-label="فتح القائمة">
                <span class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
            </button>
            
            <!-- Page Title -->
            <div class="page-title">
                <h1><?php echo isset($course) && isset($course['title']) ? htmlspecialchars($course['title']) : 'لوحة التحكم'; ?></h1>
            </div>
        </div>

        <!-- Right Section -->
        <div class="header-section header-right">
            <!-- Quick Actions -->
            <div class="quick-tools">
                <a href="courses.php" class="tool-btn" title="الكورسات">
                    <i class="fas fa-graduation-cap"></i>
                </a>
                
                <a href="cart.php" class="tool-btn" title="سلة التسوق">
                    <i class="fas fa-shopping-cart"></i>
                </a>
                
                <button class="tool-btn theme-switch" id="themeToggle" title="تبديل المظهر">
                    <i class="fas fa-moon"></i>
                </button>
            </div>

            <!-- Notifications -->
            <div class="notification-wrapper">
                <button class="notification-btn" id="notificationBtn" title="الإشعارات">
                    <i class="fas fa-bell"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="badge"><?php echo $unreadNotifications; ?></span>
                    <?php endif; ?>
                </button>
                
                <div class="notification-panel" id="notificationMenu">
                    <div class="panel-header">
                        <h3>الإشعارات</h3>
                        <button class="clear-btn" id="markAllRead">
                            <i class="fas fa-check"></i>
                            تعيين الكل كمقروء
                        </button>
                    </div>
                    <div class="notification-content" id="notificationList">
                        <div class="notification-item">
                            <div class="notification-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="notification-text">
                                <h4>مرحباً بك في المنصة</h4>
                                <p>ابدأ رحلة التعلم معنا</p>
                                <span class="time">الآن</span>
                            </div>
                        </div>
                    </div>
                    <div class="panel-footer">
                        <a href="#" class="view-all">عرض جميع الإشعارات</a>
                    </div>
                </div>
            </div>

            <!-- User Profile -->
            <div class="user-wrapper">
                <button class="user-profile" id="profileBtn">
                    <div class="avatar">
                        <img src="<?php echo !empty($currentUser['profile_image']) ? 'uploads/profiles/' . $currentUser['profile_image'] : 'assets/image/default-avatar.png'; ?>" 
                             alt="<?php echo htmlspecialchars($currentUser['name']); ?>" 
                             onerror="this.src='assets/image/default-avatar.png'">
                    </div>
                    <div class="user-details">
                        <span class="name"><?php echo htmlspecialchars($currentUser['name']); ?></span>
                        <span class="role">طالب</span>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                </button>
                
                <div class="user-menu" id="profileMenu">
                    <div class="menu-header">
                        <div class="menu-avatar">
                            <img src="<?php echo !empty($currentUser['profile_image']) ? 'uploads/profiles/' . $currentUser['profile_image'] : 'assets/image/default-avatar.png'; ?>" 
                                 alt="<?php echo htmlspecialchars($currentUser['name']); ?>" 
                                 onerror="this.src='assets/image/default-avatar.png'">
                        </div>
                        <div class="menu-info">
                            <h3><?php echo htmlspecialchars($currentUser['name']); ?></h3>
                            <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
                        </div>
                    </div>
                    
                    <div class="menu-items">
                        <a href="profile.php" class="menu-link">
                            <i class="fas fa-user"></i>
                            <span>ملفي الشخصي</span>
                        </a>
                        <a href="courses.php" class="menu-link">
                            <i class="fas fa-graduation-cap"></i>
                            <span>الكورسات</span>
                        </a>
                        <a href="cart.php" class="menu-link">
                            <i class="fas fa-shopping-cart"></i>
                            <span>سلة التسوق</span>
                        </a>
                        <hr class="menu-divider">
                        <a href="logout.php" class="menu-link logout">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>تسجيل الخروج</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Header Styles -->
<style>
/* ===== MAIN HEADER ===== */
.main-header {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: #ffffff;
    border-bottom: 1px solid #e5e7eb;
    z-index: 1000;
    transition: all 0.3s ease;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

[data-theme="dark"] .main-header {
    background: #1f2937;
    border-bottom-color: #374151;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
}

.header-wrapper {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 100%;
    padding: 0 1.5rem;
    max-width: 100%;
}

.header-section {
    display: flex;
    align-items: center;
    gap: 1rem;
}

/* ===== LEFT SECTION ===== */
.menu-toggle {
    background: #6366f1;
    border: none;
    border-radius: 8px;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.menu-toggle:hover {
    background: #4f46e5;
    transform: scale(1.05);
}

.hamburger {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.hamburger span {
    width: 18px;
    height: 2px;
    background: white;
    border-radius: 1px;
    transition: all 0.2s ease;
}

.page-title h1 {
    font-size: 1.25rem;
    font-weight: 600;
    color: #1f2937;
    margin: 0;
}

[data-theme="dark"] .page-title h1 {
    color: #f9fafb;
}

/* ===== RIGHT SECTION ===== */
.quick-tools {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.tool-btn {
    width: 36px;
    height: 36px;
    border-radius: 6px;
    background: #f3f4f6;
    border: none;
    color: #6b7280;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
    font-size: 0.875rem;
}

.tool-btn:hover {
    background: #6366f1;
    color: white;
    transform: scale(1.05);
}

[data-theme="dark"] .tool-btn {
    background: #374151;
    color: #9ca3af;
}

[data-theme="dark"] .tool-btn:hover {
    background: #6366f1;
    color: white;
}

/* ===== NOTIFICATIONS ===== */
.notification-wrapper {
    position: relative;
}

.notification-btn {
    position: relative;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #f3f4f6;
    border: none;
    color: #6b7280;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 1rem;
}

.notification-btn:hover {
    background: #6366f1;
    color: white;
    transform: scale(1.05);
}

[data-theme="dark"] .notification-btn {
    background: #374151;
    color: #9ca3af;
}

[data-theme="dark"] .notification-btn:hover {
    background: #6366f1;
    color: white;
}

.badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ef4444;
    color: white;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.125rem 0.375rem;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
    border: 2px solid white;
}

.notification-panel {
    position: absolute;
    top: 100%;
    right: 0;
    width: 320px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    margin-top: 0.5rem;
    z-index: 1001;
    display: none;
    max-height: 400px;
    overflow: hidden;
}

[data-theme="dark"] .notification-panel {
    background: #1f2937;
    border-color: #374151;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
}

.notification-panel.show {
    display: block;
    animation: slideDown 0.2s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.panel-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

[data-theme="dark"] .panel-header {
    border-bottom-color: #374151;
}

.panel-header h3 {
    font-size: 1rem;
    font-weight: 600;
    color: #1f2937;
    margin: 0;
}

[data-theme="dark"] .panel-header h3 {
    color: #f9fafb;
}

.clear-btn {
    background: none;
    border: none;
    color: #6366f1;
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.25rem;
    transition: color 0.2s ease;
}

.clear-btn:hover {
    color: #4f46e5;
}

.notification-content {
    max-height: 250px;
    overflow-y: auto;
    padding: 0.5rem 0;
}

.notification-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 1.5rem;
    transition: background 0.2s ease;
    cursor: pointer;
}

.notification-item:hover {
    background: #f3f4f6;
}

[data-theme="dark"] .notification-item:hover {
    background: #374151;
}

.notification-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #6366f1;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.notification-icon i {
    color: white;
    font-size: 0.875rem;
}

.notification-text h4 {
    font-size: 0.875rem;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.25rem;
}

[data-theme="dark"] .notification-text h4 {
    color: #f9fafb;
}

.notification-text p {
    font-size: 0.8rem;
    color: #6b7280;
    margin-bottom: 0.25rem;
    line-height: 1.4;
}

[data-theme="dark"] .notification-text p {
    color: #9ca3af;
}

.notification-text .time {
    font-size: 0.75rem;
    color: #9ca3af;
}

.panel-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
    text-align: center;
}

[data-theme="dark"] .panel-footer {
    border-top-color: #374151;
}

.view-all {
    color: #6366f1;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: color 0.2s ease;
}

.view-all:hover {
    color: #4f46e5;
}

/* ===== USER PROFILE ===== */
.user-wrapper {
    position: relative;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: #f3f4f6;
    border: none;
    border-radius: 8px;
    padding: 0.5rem 0.75rem;
    cursor: pointer;
    transition: all 0.2s ease;
    color: #1f2937;
}

.user-profile:hover {
    background: #6366f1;
    color: white;
    transform: scale(1.02);
}

[data-theme="dark"] .user-profile {
    background: #374151;
    color: #f9fafb;
}

[data-theme="dark"] .user-profile:hover {
    background: #6366f1;
    color: white;
}

.avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    overflow: hidden;
    border: 2px solid #6366f1;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.user-details {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.name {
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.2;
}

.role {
    font-size: 0.75rem;
    color: #6b7280;
    line-height: 1.2;
}

[data-theme="dark"] .role {
    color: #9ca3af;
}

.user-profile i {
    font-size: 0.75rem;
    transition: transform 0.2s ease;
}

.user-profile:hover i {
    transform: rotate(180deg);
}

.user-menu {
    position: absolute;
    top: 100%;
    right: 0;
    width: 280px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    margin-top: 0.5rem;
    z-index: 1001;
    display: none;
    overflow: hidden;
}

[data-theme="dark"] .user-menu {
    background: #1f2937;
    border-color: #374151;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
}

.user-menu.show {
    display: block;
    animation: slideDown 0.2s ease;
}

.menu-header {
    padding: 1.5rem;
    background: #6366f1;
    color: white;
    text-align: center;
}

.menu-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    overflow: hidden;
    margin: 0 auto 1rem;
    border: 3px solid rgba(255, 255, 255, 0.3);
}

.menu-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.menu-info h3 {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.menu-info p {
    font-size: 0.875rem;
    opacity: 0.9;
    margin: 0;
}

.menu-items {
    padding: 0.5rem 0;
}

.menu-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 1.5rem;
    color: #6b7280;
    text-decoration: none;
    transition: all 0.2s ease;
    font-size: 0.875rem;
}

.menu-link:hover {
    background: #f3f4f6;
    color: #6366f1;
}

[data-theme="dark"] .menu-link {
    color: #9ca3af;
}

[data-theme="dark"] .menu-link:hover {
    background: #374151;
    color: #6366f1;
}

.menu-link.logout {
    color: #ef4444;
}

.menu-link.logout:hover {
    background: #fef2f2;
    color: #dc2626;
}

[data-theme="dark"] .menu-link.logout:hover {
    background: #374151;
}

.menu-link i {
    width: 16px;
    text-align: center;
}

.menu-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 0.5rem 0;
    border: none;
}

[data-theme="dark"] .menu-divider {
    background: #374151;
}

/* ===== ANIMATIONS ===== */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideInRight {
    from { 
        opacity: 0;
        transform: translateX(20px);
    }
    to { 
        opacity: 1;
        transform: translateX(0);
    }
}

.hamburger.active span:nth-child(1) {
    transform: rotate(45deg) translate(5px, 5px);
}

.hamburger.active span:nth-child(2) {
    opacity: 0;
}

.hamburger.active span:nth-child(3) {
    transform: rotate(-45deg) translate(7px, -6px);
}

/* ===== IMPROVED HOVER EFFECTS ===== */
.tool-btn,
.notification-btn,
.user-profile,
.menu-toggle {
    position: relative;
    overflow: hidden;
}

.tool-btn::before,
.notification-btn::before,
.user-profile::before,
.menu-toggle::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.tool-btn:hover::before,
.notification-btn:hover::before,
.user-profile:hover::before,
.menu-toggle:hover::before {
    left: 100%;
}

/* ===== LOADING STATES ===== */
.loading {
    position: relative;
    pointer-events: none;
}

.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 16px;
    height: 16px;
    margin: -8px 0 0 -8px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 768px) {
    .header-wrapper {
        padding: 0 1rem;
    }
    
    .page-title {
        display: none;
    }
    
    .user-details {
        display: none;
    }
    
    .user-profile {
        padding: 0.5rem;
        min-width: 40px;
        justify-content: center;
    }
    
    .notification-panel,
    .user-menu {
        width: 280px;
        right: -40px;
    }
    
    .quick-tools {
        gap: 0.25rem;
    }
    
    .main-header {
        height: 60px;
    }
}

@media (max-width: 480px) {
    .header-wrapper {
        padding: 0 0.75rem;
    }
    
    .menu-toggle {
        width: 36px;
        height: 36px;
    }
    
    .tool-btn,
    .notification-btn,
    .user-profile {
        width: 36px;
        height: 36px;
        padding: 0;
    }
    
    .notification-panel,
    .user-menu {
        width: 260px;
        right: -30px;
    }
    
    .main-header {
        height: 56px;
    }
    
    .hamburger span {
        width: 16px;
    }
}

/* ===== ACCESSIBILITY IMPROVEMENTS ===== */
@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* ===== HIGH CONTRAST MODE ===== */
@media (prefers-contrast: high) {
    .main-header {
        border-bottom-width: 2px;
        border-bottom-color: currentColor;
    }
    
    .tool-btn,
    .notification-btn,
    .user-profile {
        border: 1px solid currentColor;
    }
}

/* ===== PRINT STYLES ===== */
@media print {
    .main-header {
        display: none;
    }
}
</style>

<!-- تضمين JavaScript للهيدر -->
<script src="includes/student-header.js"></script>