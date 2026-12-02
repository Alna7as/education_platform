<?php
/**
 * Sidebar Component for Dashboard
 * Chemistry Teacher Educational Platform
 */

// Get current user data if not already set
if (!isset($user)) {
    $user = getCurrentUser();
}

// Get user statistics if not already set
if (!isset($userStats)) {
    $userStats = getUserStats($_SESSION['user_id']);
}

// Get study streak if not already set
if (!isset($studyStreak)) {
    $studyStreak = getStudyStreak($_SESSION['user_id']);
}
?>

<!-- Sidebar Styles -->
<style>
    .sidebar {
        background: var(--card-bg);
        border-left: 1px solid var(--border-color);
        padding: var(--spacing-xl);
        position: fixed;
        right: 0;
        top: 0;
        height: 100vh;
        width: 350px;
        overflow-y: auto;
        box-shadow: var(--shadow-xl);
        z-index: 1000;
        transition: all 0.3s ease;
    }

    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: var(--border-color);
        border-radius: 3px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: var(--primary-color);
        border-radius: 3px;
    }

    .sidebar::-webkit-scrollbar-thumb:hover {
        background: var(--primary-dark);
    }

    /* User Profile Section */
    .user-profile {
        text-align: center;
        margin-bottom: var(--spacing-xl);
        padding: var(--spacing-lg);
        background: var(--gradient-primary);
        border-radius: var(--border-radius-lg);
        position: relative;
        overflow: hidden;
        box-shadow: var(--shadow-lg);
    }

    .user-profile::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }

    .profile-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        margin: 0 auto var(--spacing-md);
        border: 3px solid rgba(255, 255, 255, 0.3);
        object-fit: cover;
        position: relative;
        z-index: 1;
        transition: transform 0.3s ease;
    }

    .profile-avatar:hover {
        transform: scale(1.05);
    }

    .user-status {
        display: inline-block;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: var(--spacing-xs) var(--spacing-sm);
        border-radius: var(--border-radius-xl);
        font-size: 0.75rem;
        margin-bottom: var(--spacing-md);
        font-weight: 600;
        backdrop-filter: blur(10px);
        position: relative;
        z-index: 1;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .user-info h3 {
        margin: 0 0 var(--spacing-xs) 0;
        color: white;
        font-size: 1.2rem;
        font-weight: 600;
        position: relative;
        z-index: 1;
    }

    .user-info p {
        margin: var(--spacing-xs) 0;
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.85rem;
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--spacing-xs);
    }

    .user-info i {
        font-size: 0.9rem;
        opacity: 0.8;
    }

    /* Quick Stats */
    .quick-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--spacing-md);
        margin-bottom: var(--spacing-xl);
    }

    .stat-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-md);
        padding: var(--spacing-md);
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        cursor: pointer;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--gradient-primary);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }

    .stat-card:hover::before {
        transform: scaleX(1);
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
        border-color: var(--primary-color);
    }

    .stat-card h4 {
        margin: 0 0 var(--spacing-xs) 0;
        color: var(--text-primary);
        font-size: 1.1rem;
        font-weight: 600;
    }

    .stat-card p {
        margin: 0;
        color: var(--text-secondary);
        font-size: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--spacing-xs);
    }

    .stat-card i {
        font-size: 0.8rem;
        color: var(--primary-color);
    }

    /* Navigation Tabs */
    .nav-tabs {
        display: flex;
        flex-direction: column;
        gap: var(--spacing-xs);
    }

    .nav-tab {
        display: flex;
        align-items: center;
        gap: var(--spacing-sm);
        padding: var(--spacing-md);
        border-radius: var(--border-radius-md);
        color: var(--text-secondary);
        text-decoration: none;
        transition: all 0.3s ease;
        font-size: 0.9rem;
        font-weight: 500;
        position: relative;
        overflow: hidden;
        cursor: pointer;
    }

    .nav-tab::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: var(--gradient-primary);
        transition: left 0.3s ease;
        z-index: -1;
    }

    .nav-tab:hover::before,
    .nav-tab.active::before {
        left: 0;
    }

    .nav-tab:hover, .nav-tab.active {
        color: white;
        transform: translateX(-5px);
    }

    .nav-tab i {
        font-size: 1.1rem;
        width: 20px;
        text-align: center;
        transition: transform 0.3s ease;
    }

    .nav-tab:hover i {
        transform: scale(1.1);
    }

    /* Sidebar Toggle Button */
    .sidebar-toggle {
        position: fixed;
        top: var(--spacing-md);
        right: 360px;
        background: var(--primary-color);
        color: white;
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        cursor: pointer;
        z-index: 1001;
        display: none;
        align-items: center;
        justify-content: center;
        box-shadow: var(--shadow-md);
        transition: all 0.3s ease;
    }

    .sidebar-toggle:hover {
        background: var(--primary-dark);
        transform: scale(1.1);
    }

    .sidebar-toggle i {
        font-size: 1.1rem;
    }

    /* Responsive Sidebar */
    @media (max-width: 1200px) {
        .sidebar {
            width: 300px;
        }
        
        .sidebar-toggle {
            right: 310px;
        }
    }

    @media (max-width: 1024px) {
        .sidebar {
            transform: translateX(100%);
            width: 100%;
            max-width: 350px;
        }
        
        .sidebar.active {
            transform: translateX(0);
        }
        
        .sidebar-toggle {
            display: flex;
            right: var(--spacing-md);
        }
        
        .sidebar-toggle.active {
            right: 360px;
        }
    }

    @media (max-width: 768px) {
        .sidebar {
            padding: var(--spacing-lg);
        }
        
        .quick-stats {
            grid-template-columns: 1fr;
            gap: var(--spacing-sm);
        }
        
        .user-profile {
            padding: var(--spacing-md);
        }
        
        .profile-avatar {
            width: 70px;
            height: 70px;
        }
    }
</style>

<!-- Sidebar Toggle Button -->
<button class="sidebar-toggle" id="sidebarToggle">
    <i class="fas fa-bars"></i>
</button>

<!-- Sidebar Content -->
<div class="sidebar" id="sidebar">
    <!-- User Profile -->
    <div class="user-profile">
        <img src="assets/images/default-avatar.jpg" alt="صورة المستخدم" class="profile-avatar">
        <div class="user-status">مفعل</div>
        <div class="user-info">
            <h3><?php echo htmlspecialchars($user['name']); ?></h3>
            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
            <?php if (isset($user['phone'])): ?>
                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></p>
            <?php endif; ?>
            <p><i class="fas fa-flask"></i> طالب كيمياء</p>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="quick-stats">
        <div class="stat-card">
            <h4>0 ج.م</h4>
            <p><i class="fas fa-wallet"></i> رصيد المحفظة</p>
        </div>
        <div class="stat-card">
            <h4><?php echo $studyStreak; ?> يوم</h4>
            <p><i class="fas fa-calendar-check"></i> أيام المحاضرات</p>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="nav-tabs">
        <a href="#overview" class="nav-tab active" data-tab="overview">
            <i class="fas fa-chart-line"></i>
            <span>نظرة عامة</span>
        </a>
        <a href="#subscriptions" class="nav-tab" data-tab="subscriptions">
            <i class="fas fa-list-check"></i>
            <span>سجل الاشتراك</span>
        </a>
        <a href="#exams" class="nav-tab" data-tab="exams">
            <i class="fas fa-file-alt"></i>
            <span>الامتحانات الاونلاين</span>
        </a>
        <a href="#devices" class="nav-tab" data-tab="devices">
            <i class="fas fa-laptop"></i>
            <span>الأجهزة</span>
        </a>
        <a href="#financial" class="nav-tab" data-tab="financial">
            <i class="fas fa-coins"></i>
            <span>السجل المالي</span>
        </a>
        <a href="#attendance" class="nav-tab" data-tab="attendance">
            <i class="fas fa-calendar-alt"></i>
            <span>سجل الحضور</span>
        </a>
    </div>
</div>

<!-- Sidebar JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const navTabs = document.querySelectorAll('.nav-tab');

    // Sidebar Toggle Functionality
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarToggle.classList.toggle('active');
        });
    }

    // Navigation Tabs Functionality
    navTabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all tabs
            navTabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Get tab data
            const tabName = this.getAttribute('data-tab');
            
            // Handle tab switching (you can customize this)
            console.log('Switched to tab:', tabName);
            
            // Example: Load content based on tab
            // loadTabContent(tabName);
        });
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 1024) {
            if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('active');
                sidebarToggle.classList.remove('active');
            }
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 1024) {
            sidebar.classList.remove('active');
            sidebarToggle.classList.remove('active');
        }
    });
});

// Function to load tab content (customize as needed)
function loadTabContent(tabName) {
    // Example implementation
    const contentArea = document.querySelector('.main-content');
    
    // You can implement AJAX calls here to load different content
    // or show/hide different sections based on the tab
    
    console.log('Loading content for:', tabName);
}
</script>
