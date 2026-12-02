<!-- Enhanced Admin Sidebar - Mobile Responsive -->
<div class="admin-sidebar" id="adminSidebar" role="navigation" aria-label="القائمة الجانبية الرئيسية">
    <div class="sidebar-header">
        <h3>القائمة الرئيسية</h3>
        <button class="sidebar-close" id="sidebarClose" aria-label="إغلاق القائمة الجانبية">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>
    <nav class="admin-nav" role="navigation" aria-label="القائمة الرئيسية">
        <a href="index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>" 
           aria-label="لوحة التحكم الرئيسية" title="لوحة التحكم الرئيسية">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-tachometer-alt"></i>
            </div>
            <span>لوحة التحكم</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="courses.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'courses.php' ? 'active' : ''; ?>" 
           aria-label="إدارة الدورات التعليمية" title="إدارة الدورات التعليمية">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-book"></i>
            </div>
            <span>إدارة الدورات</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="lessons.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'lessons.php' ? 'active' : ''; ?>" 
           aria-label="إدارة الدروس التعليمية" title="إدارة الدروس التعليمية">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-play-circle"></i>
            </div>
            <span>إدارة الدروس</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="quizzes.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'quizzes.php' ? 'active' : ''; ?>" 
           aria-label="إدارة الاختبارات والامتحانات" title="إدارة الاختبارات والامتحانات">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <span>إدارة الاختبارات</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="review_essay_answers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'review_essay_answers.php' ? 'active' : ''; ?>" 
           aria-label="مراجعة الأسئلة المقالية" title="مراجعة الأسئلة المقالية">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-pen-to-square"></i>
            </div>
            <span>مراجعة الأسئلة المقالية</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="proctoring.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'proctoring.php' ? 'active' : ''; ?>" 
           aria-label="مراقبة الاختبارات" title="مراقبة الاختبارات">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-shield-alt"></i>
            </div>
            <span>مراقبة الاختبارات</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>" 
           aria-label="إدارة المستخدمين والطلاب" title="إدارة المستخدمين والطلاب">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-users"></i>
            </div>
            <span>إدارة المستخدمين</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="device-management.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'device-management.php' ? 'active' : ''; ?>" 
           aria-label="إدارة الأجهزة المسجلة" title="إدارة الأجهزة المسجلة">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-mobile-alt"></i>
            </div>
            <span>إدارة الأجهزة</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="payments.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'payments.php' ? 'active' : ''; ?>" 
           aria-label="إدارة المدفوعات والمعاملات المالية" title="إدارة المدفوعات والمعاملات المالية">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-credit-card"></i>
            </div>
            <span>إدارة المدفوعات</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="payment-methods.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'payment-methods.php' ? 'active' : ''; ?>" 
           aria-label="إدارة طرق الدفع المتاحة" title="إدارة طرق الدفع المتاحة">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-wallet"></i>
            </div>
            <span>طرق الدفع</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        <a href="subscription-codes.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'subscription-codes.php' ? 'active' : ''; ?>" 
           aria-label="إدارة أكواد الاشتراك والخصومات" title="إدارة أكواد الاشتراك والخصومات">
            <div class="nav-icon" aria-hidden="true">
                <i class="fas fa-key"></i>
            </div>
            <span>أكواد الاشتراك</span>
            <div class="nav-indicator" aria-hidden="true"></div>
        </a>
        
       
    </nav>
    
    <div class="sidebar-footer">
        <div class="quick-stats">
            <div class="stat-item" title="آخر تسجيل دخول">
                <i class="fas fa-clock" aria-hidden="true"></i>
                <span>آخر تسجيل: اليوم</span>
            </div>
            <div class="stat-item" title="حالة الحماية">
                <i class="fas fa-shield-alt" aria-hidden="true"></i>
                <span>الحماية: مفعلة</span>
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

<!-- Include Enhanced Sidebar JavaScript -->
<script src="admin-sidebar.js"></script>

<!-- Additional Mobile Optimizations -->
<script>
// Prevent zoom on double tap for iOS
document.addEventListener('touchstart', function(event) {
    if (event.touches.length > 1) {
        event.preventDefault();
    }
});

let lastTouchEnd = 0;
document.addEventListener('touchend', function(event) {
    const now = (new Date()).getTime();
    if (now - lastTouchEnd <= 300) {
        event.preventDefault();
    }
    lastTouchEnd = now;
}, false);

// Viewport height fix for mobile browsers
function setViewportHeight() {
    const vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', `${vh}px`);
}

// Set viewport height on load and resize
setViewportHeight();
window.addEventListener('resize', setViewportHeight);
window.addEventListener('orientationchange', setViewportHeight);

// Add CSS custom property for viewport height
const style = document.createElement('style');
style.textContent = `
    :root {
        --vh: 1vh;
    }
    
    .admin-sidebar {
        height: 100vh;
        height: calc(var(--vh, 1vh) * 100);
    }
    
    @media (max-width: 768px) {
        .admin-sidebar {
            height: 100vh;
            height: calc(var(--vh, 1vh) * 100);
        }
    }
`;
document.head.appendChild(style);
</script>
