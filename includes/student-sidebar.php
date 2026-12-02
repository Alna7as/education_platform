<?php
/**
 * Student Sidebar - منصة الخبير التعليمية
 * Modern sidebar with admin-style design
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

?>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Student Sidebar -->
<aside class="student-sidebar" id="appSidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <div class="logo-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="logo-glow"></div>
            </div>
            <div class="brand-text">
                <h3>الخبير التعليمية</h3>
                <p>منصة التعلم الذكي</p>
            </div>
        </div>
        <button class="sidebar-close" id="sidebarClose" aria-label="إغلاق القائمة الجانبية">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- User Profile Card -->
    <div class="user-profile-card">
        <div class="user-info">
            <h3 class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></h3>
            <p class="user-email"><?php echo htmlspecialchars($currentUser['email']); ?></p>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <div class="nav-section">
            <h4 class="nav-section-title">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active" data-section="dashboard">
                        <div class="nav-icon">
                            <i class="fas fa-tachometer-alt"></i>
                        </div>
                        <span class="nav-text">لوحة التحكم</span>
                        <div class="nav-indicator"></div>
                        <div class="nav-ripple"></div>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="courses.php" class="nav-link" data-section="courses">
                        <div class="nav-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <span class="nav-text">جميع الحصص</span>
                        <div class="nav-indicator"></div>
                        <div class="nav-ripple"></div>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="courses.php" class="nav-link" data-section="my-courses">
                        <div class="nav-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <span class="nav-text">حصصي</span>
                        <div class="nav-indicator"></div>
                        <div class="nav-ripple"></div>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="quiz-status.php" class="nav-link" data-section="quiz-status">
                        <div class="nav-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <span class="nav-text">حالتي في الامتحانات</span>
                        <div class="nav-indicator"></div>
                        <div class="nav-ripple"></div>
                    </a>
                </li>
            </ul>
        </div>


        <div class="nav-section">
            <h4 class="nav-section-title">
                <i class="fas fa-user-circle"></i>
                <span>الحساب</span>
            </h4>
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="cart.php" class="nav-link" data-section="cart">
                        <div class="nav-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <span class="nav-text">سلة التسوق</span>
                        <div class="nav-indicator"></div>
                        <div class="nav-ripple"></div>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="profile.php" class="nav-link" data-section="profile">
                        <div class="nav-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="nav-text">ملفي الشخصي</span>
                        <div class="nav-indicator"></div>
                        <div class="nav-ripple"></div>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <!-- Logout Button -->
        <div class="logout-section">
            <a href="logout.php" class="logout-btn">
                <div class="logout-icon">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <span class="logout-text">تسجيل الخروج</span>
                <div class="logout-ripple"></div>
            </a>
        </div>
    </div>
</aside>

<!-- Sidebar Styles -->
<style>
/* ===== SIDEBAR STYLES ===== */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 998;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    backdrop-filter: blur(5px);
}

.sidebar-overlay.active {
    opacity: 1;
    visibility: visible;
}

/* Active sidebar state */
.student-sidebar.active {
    transform: translateX(0);
}

/* Body state when sidebar is open */
body.sidebar-open {
    overflow: hidden;
}

.student-sidebar {
    position: fixed;
    top: 0;
    right: 0;
    width: 320px;
    height: 100vh;
    background: var(--header-bg, rgba(255, 255, 255, 0.95));
    backdrop-filter: blur(20px);
    border-left: 1px solid var(--border-color);
    z-index: 999;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: -10px 0 30px rgba(0, 0, 0, 0.06);
    transform: translateX(0);
    overflow: hidden;
}

.student-sidebar.open {
    transform: translateX(0);
}

/* Hidden state for mobile */
.student-sidebar.hidden {
    transform: translateX(100%);
}

/* Sidebar Header */
.sidebar-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    background: var(--surface, #f6f7f9);
    position: relative;
    overflow: hidden;
}

.sidebar-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, transparent 30%, rgba(139, 92, 246, 0.03) 50%, transparent 70%);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 1rem;
    position: relative;
    z-index: 1;
}

.brand-logo {
    position: relative;
    width: 50px;
    height: 50px;
    border-radius: 15px;
    background: var(--gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 25px rgba(139, 92, 246, 0.3);
    overflow: hidden;
}

.logo-icon {
    color: white;
    font-size: 1.5rem;
    z-index: 2;
    position: relative;
}

.logo-glow {
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.3) 0%, transparent 70%);
    animation: rotate 4s linear infinite;
}

@keyframes rotate {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.brand-text h3 {
    color: var(--text-primary);
    font-size: 1.2rem;
    font-weight: 700;
    margin: 0;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.brand-text p {
    color: var(--text-secondary);
    font-size: 0.85rem;
    margin: 0;
    font-weight: 500;
}

/* Dark mode brand text */
[data-theme="dark"] .brand-text h3 {
    color: var(--text-primary);
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

[data-theme="dark"] .brand-text p {
    color: var(--text-secondary);
}

.sidebar-close {
    position: absolute;
    top: 1rem;
    left: 1rem;
    width: 35px;
    height: 35px;
    border-radius: 10px;
    background: var(--card-bg, rgba(255, 255, 255, 0.9));
    border: 1px solid var(--border-color);
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: var(--shadow-sm);
}

/* Dark mode sidebar close button */
[data-theme="dark"] .sidebar-close {
    background: var(--card-bg, rgba(26, 32, 44, 0.9));
    border-color: var(--border-color);
    color: var(--text-secondary);
    box-shadow: 0 8px 24px rgba(0,0,0,0.35);
}

.sidebar-close:hover {
    background: var(--danger-color);
    color: white;
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3);
}

/* User Profile Card */
.user-profile-card {
    margin: 1.5rem;
    background: var(--card-bg, rgba(255, 255, 255, 0.9));
    border-radius: 15px;
    padding: 1rem;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
    backdrop-filter: blur(10px);
}

.user-info {
    text-align: center;
    position: relative;
    z-index: 1;
}

.user-name {
    color: var(--text-primary);
    font-size: 1.1rem;
    font-weight: 700;
    margin: 0 0 0.5rem 0;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.user-email {
    color: var(--text-secondary);
    font-size: 0.85rem;
    margin: 0;
    font-weight: 500;
}

/* Dark mode user info */
[data-theme="dark"] .user-name {
    color: var(--text-primary);
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

[data-theme="dark"] .user-email {
    color: var(--text-secondary);
}

/* Navigation */
.sidebar-nav {
    flex: 1;
    padding: 0 1.5rem;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(139, 92, 246, 0.3) transparent;
}

/* Dark mode sidebar scrollbar */
[data-theme="dark"] .sidebar-nav {
    scrollbar-color: rgba(139, 92, 246, 0.3) transparent;
}

.sidebar-nav::-webkit-scrollbar {
    width: 4px;
}

.sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(139, 92, 246, 0.3);
    border-radius: 2px;
}

/* Dark mode sidebar scrollbar */
[data-theme="dark"] .sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(139, 92, 246, 0.3);
}

[data-theme="dark"] .sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
}

.nav-section {
    margin-bottom: 2rem;
}

.nav-section-title {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--text-primary);
    font-size: 0.9rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 1.5rem;
    padding: 0.75rem 1rem;
    background: var(--light-color);
    border-radius: 12px;
    border: 1px solid var(--border-color);
    position: relative;
    overflow: hidden;
}

/* Dark mode nav section title */
[data-theme="dark"] .nav-section-title {
    background: var(--light-color);
    border-color: var(--border-color);
    color: var(--text-primary);
}

.nav-section-title::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(139, 92, 246, 0.1), transparent);
    animation: slide 3s infinite;
}

@keyframes slide {
    0% { left: -100%; }
    100% { left: 100%; }
}

.nav-section-title i {
    color: var(--primary-color);
    font-size: 1rem;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Dark mode nav section title icon */
[data-theme="dark"] .nav-section-title i {
    color: var(--primary-color);
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.nav-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-item {
    margin-bottom: 0.5rem;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.25rem;
    border-radius: 15px;
    color: var(--text-primary);
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    background: var(--card-bg, rgba(255, 255, 255, 0.8));
    border: 2px solid var(--border-color);
    margin-bottom: 0.75rem;
    box-shadow: var(--shadow-sm);
}

/* Dark mode nav link */
[data-theme="dark"] .nav-link {
    background: var(--card-bg, rgba(26, 32, 44, 0.8));
    border-color: var(--border-color);
    color: var(--text-primary);
}

.nav-link:hover {
    background: var(--light-color);
    color: var(--primary-color);
    transform: translateX(8px) translateY(-2px);
    border-color: var(--primary-color);
    box-shadow: var(--shadow-md);
}

/* Dark mode nav link hover */
[data-theme="dark"] .nav-link:hover {
    background: var(--light-color);
    color: var(--primary-color);
    border-color: var(--primary-color);
}

.nav-link.active {
    background: var(--gradient-primary);
    color: white;
    box-shadow: var(--shadow-lg);
    transform: translateX(8px) translateY(-2px);
    border-color: var(--primary-color);
}

.nav-link.active .nav-icon {
    background: rgba(255, 255, 255, 0.2);
    color: white;
}

.nav-icon {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    background: var(--light-color);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-color);
    font-size: 1.1rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    z-index: 1;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow-sm);
}

/* Dark mode nav icon */
[data-theme="dark"] .nav-icon {
    background: var(--light-color);
    border-color: var(--border-color);
    color: var(--primary-color);
}

.nav-link:hover .nav-icon {
    background: var(--primary-color);
    color: white;
    transform: scale(1.1);
    box-shadow: var(--shadow-md);
}

/* Dark mode nav icon hover */
[data-theme="dark"] .nav-link:hover .nav-icon {
    background: var(--primary-color);
    color: white;
}

.nav-text {
    flex: 1;
    font-weight: 600;
    font-size: 1rem;
    position: relative;
    z-index: 1;
    letter-spacing: 0.3px;
}

/* Dark mode nav text */
[data-theme="dark"] .nav-text {
    color: var(--text-primary);
}

.nav-indicator {
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 0;
    background: var(--primary-color);
    border-radius: 2px;
    transition: height 0.3s ease;
}

/* Dark mode nav indicator */
[data-theme="dark"] .nav-indicator {
    background: var(--primary-color);
}

.nav-link:hover .nav-indicator,
.nav-link.active .nav-indicator {
    height: 20px;
}

.nav-badge {
    background: linear-gradient(135deg, var(--secondary-color) 0%, var(--accent-color) 100%);
    color: white;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.4rem 0.7rem;
    border-radius: 15px;
    min-width: 25px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
    position: relative;
    z-index: 1;
    border: 2px solid rgba(255, 255, 255, 0.3);
    animation: pulse-badge 2s infinite;
}

/* Dark mode nav badge */
[data-theme="dark"] .nav-badge {
    background: linear-gradient(135deg, var(--secondary-color) 0%, var(--accent-color) 100%);
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
}

@keyframes pulse-badge {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.nav-ripple {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(139, 92, 246, 0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s ease, height 0.6s ease;
    pointer-events: none;
}

/* Dark mode nav ripple */
[data-theme="dark"] .nav-ripple {
    background: rgba(139, 92, 246, 0.3);
}

.nav-link:active .nav-ripple {
    width: 200px;
    height: 200px;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 1.5rem;
    border-top: 1px solid var(--border-color);
    background: var(--surface, #f6f7f9);
}

/* Dark mode sidebar footer */
[data-theme="dark"] .sidebar-footer {
    background: var(--surface, #141922);
    border-top-color: var(--border-color);
}


.logout-section {
    text-align: center;
}

.logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    width: 100%;
    padding: 0.75rem 1rem;
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
    border: 1px solid rgba(239, 68, 68, 0.2);
    border-radius: 12px;
    color: var(--danger-color);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

/* Dark mode logout button */
[data-theme="dark"] .logout-btn {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(220, 38, 38, 0.15) 100%);
    border-color: rgba(239, 68, 68, 0.3);
    color: var(--danger-color);
}

.logout-btn:hover {
    background: var(--danger-color);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(239, 68, 68, 0.3);
}

.logout-icon {
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
}

.logout-text {
    font-weight: 600;
}

.logout-ripple {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(239, 68, 68, 0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s ease, height 0.6s ease;
    pointer-events: none;
}

/* Dark mode logout ripple */
[data-theme="dark"] .logout-ripple {
    background: rgba(239, 68, 68, 0.3);
}

.logout-btn:active .logout-ripple {
    width: 200px;
    height: 200px;
}

/* Responsive Design */
@media (min-width: 769px) {
    .student-sidebar {
        transform: translateX(0) !important;
    }
    
    .sidebar-overlay {
        display: none !important;
    }
}

@media (max-width: 768px) {
    .student-sidebar {
        width: 100%;
        transform: translateX(100%) !important;
    }
    
    .student-sidebar.open {
        transform: translateX(0) !important;
    }
    
    .sidebar-overlay {
        display: block !important;
    }
    
    .user-profile-card {
        margin: 1rem;
        padding: 0.75rem;
    }
    
    .nav-section-title {
        font-size: 0.8rem;
        padding: 0.5rem 0.75rem;
        margin-bottom: 1rem;
    }
    
    .nav-link {
        padding: 0.75rem 1rem;
        margin-bottom: 0.5rem;
    }
    
    .nav-icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .nav-text {
        font-size: 0.9rem;
    }
    
}

@media (max-width: 480px) {
    .sidebar-header {
        padding: 1rem;
    }
    
    .brand-logo {
        width: 40px;
        height: 40px;
    }
    
    .logo-icon {
        font-size: 1.2rem;
    }
    
    .brand-text h3 {
        font-size: 1rem;
    }
    
    .brand-text p {
        font-size: 0.8rem;
    }
    
    .user-profile-card {
        margin: 0.75rem;
        padding: 0.5rem;
    }
    
    .user-name {
        font-size: 1rem;
    }
    
    .user-email {
        font-size: 0.8rem;
    }
    
    .nav-link {
        padding: 0.5rem 0.75rem;
    }
    
    .nav-icon {
        width: 35px;
        height: 35px;
        font-size: 0.9rem;
    }
    
    .nav-text {
        font-size: 0.85rem;
    }
}

</style>

<!-- JavaScript للشريط الجانبي -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    // فتح الشريط الجانبي
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('active');
            document.body.classList.toggle('sidebar-open');
        });
    }

    // إغلاق الشريط الجانبي
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('open');
            if (sidebarOverlay) sidebarOverlay.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        });
    }

    // إغلاق الشريط الجانبي عند النقر على الـ overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        });
    }

    // إغلاق الشريط الجانبي عند الضغط على Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            sidebar.classList.remove('open');
            if (sidebarOverlay) sidebarOverlay.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        }
    });
});
</script>