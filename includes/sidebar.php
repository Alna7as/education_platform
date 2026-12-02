<?php
/**
 * Sidebar للتنقل في لوحة التحكم
 * Dashboard Navigation Sidebar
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

// الحصول على إحصائيات المستخدم
$statsSql = "CALL GetUserDashboard(:user_id)";
$statsStmt = $conn->prepare($statsSql);
$statsStmt->bindParam(':user_id', $_SESSION['user_id']);
$statsStmt->execute();
$userStats = $statsStmt->fetch();
$statsStmt->closeCursor();
?>

<div class="student-sidebar" id="appSidebar">
    <div class="sidebar-header">
        <h3>القائمة الرئيسية</h3>
        <button class="sidebar-close" id="sidebarClose" aria-label="إغلاق القائمة الجانبية">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>
    
    <div class="user-info-section">
        <div class="user-info">
            <div class="user-avatar">
                <span><?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?></span>
            </div>
            <div class="user-details">
                <h3><?php echo htmlspecialchars($currentUser['name']); ?></h3>
                <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <a href="#" class="nav-link active" data-section="dashboard">
            <div class="nav-icon">
                <i class="fas fa-tachometer-alt"></i>
            </div>
            <span class="nav-text">لوحة التحكم</span>
        </a>
        <a href="#" class="nav-link" data-section="courses">
            <div class="nav-icon">
                <i class="fas fa-book"></i>
            </div>
            <span class="nav-text">حصصي</span>
        </a>
        <a href="courses.php" class="nav-link" target="_self" onclick="return handleNavClick(this)">
            <div class="nav-icon">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <span class="nav-text">جميع الكورسات</span>
        </a>
        <a href="cart.php" class="nav-link" onclick="return handleNavClick(this)">
            <div class="nav-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <span class="nav-text">السلة</span>
        </a>
        <a href="#" class="nav-link" data-section="profile">
            <div class="nav-icon">
                <i class="fas fa-user"></i>
            </div>
            <span class="nav-text">ملفي الشخصي</span>
        </a>
        <a href="logout.php" class="nav-link logout">
            <div class="nav-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <span class="nav-text">تسجيل الخروج</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-stats">
            <div class="stat-item" title="المستوى الحالي">
                <span class="stat-number"><?php echo $userStats['level'] ?? 1; ?></span>
                <span class="stat-label">المستوى</span>
            </div>
            <div class="stat-item" title="النقاط المكتسبة">
                <span class="stat-number"><?php echo $userStats['points'] ?? 0; ?></span>
                <span class="stat-label">النقاط</span>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Overlay for mobile with accessibility -->
<div class="sidebar-overlay" id="sidebarOverlay" 
     role="button" 
     aria-label="إغلاق القائمة الجانبية" 
     tabindex="0"
     title="انقر لإغلاق القائمة"></div>

<!-- Include Student Sidebar CSS -->
<link rel="stylesheet" href="includes/student-sidebar.css">

<style>
/* Additional styles for user info section */
.user-info-section {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
}

.user-info-section .user-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-info-section .user-avatar {
    width: 50px;
    height: 50px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
    color: white;
}

.user-info-section .user-details h3 {
    margin: 0;
    color: white;
    font-size: 1.1rem;
    font-weight: 600;
}

.user-info-section .user-details p {
    margin: 5px 0 0 0;
    color: rgba(255,255,255,0.8);
    font-size: 0.9rem;
}

/* Overlay for mobile */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 998;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    backdrop-filter: blur(5px);
}

.sidebar-overlay.active {
    opacity: 1;
    visibility: visible;
}

@media (max-width: 768px) {
    .sidebar-overlay {
        background: rgba(0,0,0,0.7);
        backdrop-filter: blur(10px);
    }
}

/* Light Theme - Teal & Brown Professional */
body.light-theme {
    --sidebar-bg-gradient: linear-gradient(180deg, #e8f4f8 0%, #f0f8f0 100%);
    --sidebar-shadow: -5px 0 20px rgba(0, 0, 0, 0.08);
    --sidebar-text-primary: #2c3e50;
    --sidebar-text-secondary: #5d6d7e;
    --sidebar-text-white: #2c3e50;
    --sidebar-border: rgba(44, 62, 80, 0.15);
    --sidebar-hover-bg: rgba(26, 188, 156, 0.1);
    --sidebar-active-bg: rgba(26, 188, 156, 0.2);
    --sidebar-active-border: #1abc9c;
    --sidebar-hover-border: rgba(26, 188, 156, 0.4);
    --sidebar-avatar-bg: rgba(139, 69, 19, 0.15);
    --sidebar-logout-color: #e74c3c;
    --sidebar-logout-hover-bg: rgba(231, 76, 60, 0.1);
    --sidebar-logout-hover-color: #c0392b;
    --sidebar-logout-hover-border: #c0392b;
}

/* Light Theme - Brown Warm */
body.light-theme.brown-theme {
    --sidebar-bg-gradient: linear-gradient(180deg, #8b4513 0%, #a0522d 100%);
    --sidebar-shadow: -5px 0 20px rgba(139, 69, 19, 0.2);
    --sidebar-text-primary: rgba(255, 255, 255, 0.95);
    --sidebar-text-secondary: rgba(255, 255, 255, 0.8);
    --sidebar-text-white: white;
    --sidebar-border: rgba(255, 255, 255, 0.2);
    --sidebar-hover-bg: rgba(255, 255, 255, 0.1);
    --sidebar-active-bg: rgba(255, 255, 255, 0.2);
    --sidebar-active-border: #f4e4bc;
    --sidebar-hover-border: rgba(244, 228, 188, 0.5);
    --sidebar-avatar-bg: rgba(255, 255, 255, 0.2);
    --sidebar-logout-color: #ffebee;
    --sidebar-logout-hover-bg: rgba(244, 67, 54, 0.3);
    --sidebar-logout-hover-color: #ffcdd2;
    --sidebar-logout-hover-border: #ffcdd2;
}

.student-sidebar {
    width: 280px;
    height: 100vh;
    background: var(--sidebar-bg-gradient);
    position: fixed;
    right: 0;
    top: 0;
    z-index: 1000; /* أساسياً، والهيدر فوقه على الموبايل */
    display: flex;
    flex-direction: column;
    box-shadow: var(--sidebar-shadow);
}

.sidebar-header {
    padding: 30px 20px;
    border-bottom: 1px solid var(--sidebar-border);
}

.user-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-avatar {
    width: 50px;
    height: 50px;
    background: var(--sidebar-avatar-bg);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--sidebar-text-white);
}

.user-details h3 {
    margin: 0;
    color: var(--sidebar-text-white);
    font-size: 1.1rem;
    font-weight: 600;
}

.user-details p {
    margin: 5px 0 0 0;
    color: var(--sidebar-text-secondary);
    font-size: 0.9rem;
}

.sidebar-nav {
    flex: 1;
    padding: 20px 0;
}

.nav-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.nav-item {
    margin-bottom: 5px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 25px;
    color: var(--sidebar-text-primary);
    text-decoration: none;
    transition: all 0.3s ease;
    border-right: 3px solid transparent;
}

.nav-link:hover {
    background: var(--sidebar-hover-bg);
    color: var(--sidebar-text-white);
    border-right-color: var(--sidebar-hover-border);
}

.nav-link.active {
    background: var(--sidebar-active-bg);
    color: var(--sidebar-text-white);
    border-right-color: var(--sidebar-active-border);
}

.nav-link.logout {
    color: var(--sidebar-logout-color);
}

.nav-link.logout:hover {
    background: var(--sidebar-logout-hover-bg);
    color: var(--sidebar-logout-hover-color);
    border-right-color: var(--sidebar-logout-hover-border);
}

.nav-link[href]:not([href="#"]):hover {
    transform: translateX(-3px);
    background: var(--sidebar-hover-bg);
    color: var(--sidebar-text-white);
    border-right-color: var(--sidebar-hover-border);
}

.nav-link[href]:not([href="#"]):active {
    transform: translateX(-1px);
    background: var(--sidebar-active-bg);
}

.nav-link[href]:not([href="#"]):focus {
    outline: 2px solid var(--sidebar-active-border);
    outline-offset: 2px;
}

.nav-icon {
    font-size: 1.2rem;
    width: 20px;
    text-align: center;
}

.nav-text {
    font-size: 1rem;
    font-weight: 500;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid var(--sidebar-border);
}

.user-stats {
    display: flex;
    justify-content: space-around;
    gap: 15px;
}

.stat-item {
    text-align: center;
    flex: 1;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--sidebar-text-white);
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.8rem;
    color: var(--sidebar-text-secondary);
}

/* Theme Selector Styles */
.theme-selector {
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--sidebar-border);
}

.theme-options {
    display: flex;
    justify-content: center;
    gap: 8px;
}

.theme-btn {
    background: var(--sidebar-avatar-bg);
    border: 2px solid transparent;
    border-radius: 8px;
    padding: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1.2rem;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.theme-btn:hover {
    background: var(--sidebar-hover-bg);
    border-color: var(--sidebar-hover-border);
    transform: scale(1.05);
}

.theme-btn.active {
    background: var(--sidebar-active-bg);
    border-color: var(--sidebar-active-border);
    box-shadow: 0 0 10px var(--sidebar-active-border);
    transform: scale(1.1);
}

.theme-btn.active span {
    filter: brightness(1.2);
}

.theme-btn span {
    font-size: 1.1rem;
}

/* Responsive */
@media (max-width: 768px) {
    .student-sidebar {
        width: 100%;
        height: calc(100vh - 70px); /* يبدأ تحت الهيدر */
        transform: translateX(100%);
        transition: transform 0.25s ease-in-out;
        z-index: 1090; /* تحت الهيدر وفوق المحتوى */
        top: 70px; /* أسفل الهيدر */
        right: 0; /* يدخل من اليمين */
        background: var(--sidebar-bg-gradient) !important; /* تأكيد الخلفية */
        box-shadow: var(--sidebar-shadow) !important; /* تأكيد الظل */
    }
    
    .student-sidebar.open {
        transform: translateX(0);
    }
    
    .sidebar-header {
        padding: 20px 15px;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        font-size: 1.2rem;
    }
    
    .user-details h3 {
        font-size: 1rem;
    }
    
    .user-details p {
        font-size: 0.8rem;
    }
    
    .nav-link {
        padding: 12px 20px;
        gap: 12px;
    }
    
    .nav-icon {
        font-size: 1.1rem;
        width: 18px;
    }
    
    .nav-text {
        font-size: 0.9rem;
    }
    
    .sidebar-footer {
        padding: 15px;
    }
    
    .stat-number {
        font-size: 1.3rem;
    }
    
    .stat-label {
        font-size: 0.75rem;
    }
    
    /* زر الهامبورجر مخفي الآن لأنه موجود في الهيدر */
    .sidebar-toggle {
        display: none;
    }
}

@media (max-width: 480px) {
    .sidebar-header {
        padding: 15px 10px;
    }
    
    .nav-link {
        padding: 10px 15px;
        gap: 10px;
    }
    
    .sidebar-footer {
        padding: 10px;
    }
    
    .sidebar-toggle {
        top: 15px;
        right: 15px;
        padding: 10px;
        border-radius: 10px;
    }
}
</style>

<script>
// Theme Management Script
(function() {
    'use strict';
    
    // Set theme function
    function setTheme(theme) {
        console.log('Setting theme:', theme); // Debug log
        
        if (['light', 'dark', 'brown'].includes(theme)) {
            // Remove all theme classes
            document.body.classList.remove('light-theme', 'dark-theme', 'brown-theme');
            
            // Add the new theme class
            if (theme === 'brown') {
                document.body.classList.add('light-theme', 'brown-theme');
            } else {
                document.body.classList.add(theme + '-theme');
            }
            
            // Update active button
            const themeButtons = document.querySelectorAll('.theme-btn');
            themeButtons.forEach(btn => {
                btn.classList.remove('active');
                if (btn.getAttribute('data-theme') === theme) {
                    btn.classList.add('active');
                }
            });
            
            // Save to localStorage
            localStorage.setItem('theme', theme);
            
            console.log('Theme set to:', theme); // Debug log
        }
    }
    
    // Get current theme function
    function getCurrentTheme() {
        if (document.body.classList.contains('brown-theme')) {
            return 'brown';
        } else if (document.body.classList.contains('light-theme')) {
            return 'light';
        } else {
            return 'dark';
        }
    }
    
    // Initialize when DOM is ready
    function init() {
        console.log('Initializing theme system...'); // Debug log
        
        // Initialize theme from localStorage or default to dark
        const savedTheme = localStorage.getItem('theme') || 'dark';
        setTheme(savedTheme);
        
        // Add click handlers to theme buttons
        const themeButtons = document.querySelectorAll('.theme-btn');
        console.log('Found theme buttons:', themeButtons.length); // Debug log
        
        themeButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const theme = this.getAttribute('data-theme');
                console.log('Button clicked, theme:', theme); // Debug log
                setTheme(theme);
            });
        });
        
        // Add click handlers to navigation links
        const navLinks = document.querySelectorAll('.nav-link');
        console.log('Found nav links:', navLinks.length); // Debug log
        
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                const dataSection = this.getAttribute('data-section');
                
                console.log('Nav link clicked:', href, dataSection); // Debug log
                
                // If it's a data-section link, prevent default and handle with AJAX
                if (dataSection && href === '#') {
                    e.preventDefault();
                    console.log('Handling section navigation:', dataSection);
                    // You can add AJAX loading here if needed
                } else if (href && href !== '#') {
                    // For regular links, let them work normally
                    console.log('Navigating to:', href);
                    
                    // Add loading indicator
                    this.style.opacity = '0.7';
                    this.style.pointerEvents = 'none';
                    
                    // Remove loading indicator after a short delay
                    setTimeout(() => {
                        this.style.opacity = '1';
                        this.style.pointerEvents = 'auto';
                    }, 1000);
                    
                    // Navigate to the page
                    window.location.href = href;
                }
            });
        });
        
        // Navigation click handler
        window.handleNavClick = function(link) {
            const href = link.getAttribute('href');
            console.log('handleNavClick called for:', href);
            
            if (href && href !== '#') {
                // Add loading indicator
                link.style.opacity = '0.7';
                link.style.pointerEvents = 'none';
                
                // Navigate to the page
                window.location.href = href;
                return false; // Prevent default
            }
            return true; // Allow default for # links
        };
        
        // Make functions globally available
        window.setTheme = setTheme;
        window.getCurrentTheme = getCurrentTheme;
        window.toggleTheme = function() {
            const currentTheme = getCurrentTheme();
            const themes = ['dark', 'light', 'brown'];
            const currentIndex = themes.indexOf(currentTheme);
            const nextIndex = (currentIndex + 1) % themes.length;
            setTheme(themes[nextIndex]);
        };
        
        console.log('Theme system initialized!'); // Debug log
    }
    
    // Run when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>