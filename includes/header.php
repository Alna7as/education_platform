<?php
// التحقق من تسجيل الدخول
$isLoggedIn = isLoggedIn();
$currentUser = null;
if ($isLoggedIn && isset($conn)) {
    $currentUser = getCurrentUser($conn);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'م/ حسين سعد - منصة تعليم الرياضيات'; ?></title>
    <meta name="description" content="<?php echo isset($pageDescription) ? $pageDescription : 'م/ حسين سعد - منصة تعليم الرياضيات التفاعلية: شروحات، تمارين ومسائل بطرق ممتعة وسهلة'; ?>">
    <meta name="keywords" content="رياضيات, تعليم, تفاعلي, منصة, دروس, تمارين, مسائل">
    
    <!-- Performance: preconnect & dns-prefetch for external resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="home-landing.css">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/image/favicon.png">
    
    <!-- Page-specific styles -->
    <?php if (isset($pageStyles)): ?>
        <?php echo $pageStyles; ?>
    <?php endif; ?>
    
    <!-- Header Styles -->
    <style>
        /* Header Styles - موحد للثلاث ملفات */
        .site-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(108, 99, 255, 0.1);
            transition: all 0.3s ease;
            /* تأثير مقصوص من الطرفين - تصميم أكثر جمالاً */
            clip-path: polygon(
                0% 0%, 
                100% 0%, 
                100% 85%, 
                90% 100%, 
                80% 85%, 
                70% 100%, 
                60% 85%, 
                50% 100%, 
                40% 85%, 
                30% 100%, 
                20% 85%, 
                10% 100%, 
                0% 85%
            );
        }
        
        .site-header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 2px 20px rgba(108, 99, 255, 0.1);
            /* تأثير مقصوص أكثر وضوحاً عند التمرير */
            clip-path: polygon(
                0% 0%, 
                100% 0%, 
                100% 80%, 
                90% 100%, 
                80% 80%, 
                70% 100%, 
                60% 80%, 
                50% 100%, 
                40% 80%, 
                30% 100%, 
                20% 80%, 
                10% 100%, 
                0% 80%
            );
        }
        
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 30px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
            position: relative;
        }
        
        /* تأثير الظل للهيدر المقصوص */
        .site-header::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            right: 0;
            height: 10px;
            background: linear-gradient(180deg, rgba(0, 102, 102, 0.1), transparent);
            clip-path: polygon(
                0% 0%, 
                100% 0%, 
                100% 80%, 
                90% 100%, 
                80% 80%, 
                70% 100%, 
                60% 80%, 
                50% 100%, 
                40% 80%, 
                30% 100%, 
                20% 80%, 
                10% 100%, 
                0% 80%
            );
            z-index: -1;
        }
        
        .brand-section {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .brand-link {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        
        .brand-logo {
            width: 40px;
            height: 40px;
            border-radius: 8px;
        }
        
        .brand-name {
            font-size: 1.8rem;
            font-weight: 800;
            color: #6C63FF;
            text-decoration: none;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header-btn-outline, .header-btn-primary {
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-width: 140px;
            text-align: center;
            letter-spacing: 0.5px;
        }
        
        .header-btn-outline::before, .header-btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s ease;
        }
        
        .header-btn-outline:hover::before, .header-btn-primary:hover::before {
            left: 100%;
        }
        
        .header-btn-outline {
            color: #6C63FF;
            border-color: #6C63FF;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(108, 99, 255, 0.1);
        }
        
        .header-btn-outline:hover {
            background: linear-gradient(135deg, #6C63FF, #FFD700);
            color: white;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(108, 99, 255, 0.3);
            border-color: transparent;
        }
        
        .header-btn-primary {
            background: linear-gradient(135deg, #6C63FF, #FFD700);
            color: white;
            border-color: transparent;
            box-shadow: 0 6px 20px rgba(108, 99, 255, 0.3);
        }
        
        .header-btn-primary:hover {
            background: linear-gradient(135deg, #5A52E0, #E6C200);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 30px rgba(108, 99, 255, 0.4);
        }
        
        /* تأثيرات إضافية للأزرار */
        .header-btn-outline:active, .header-btn-primary:active {
            transform: translateY(-1px) scale(1.02);
            transition: all 0.1s ease;
        }
        
        .header-btn-outline svg, .header-btn-primary svg {
            transition: transform 0.3s ease;
        }
        
        .header-btn-outline:hover svg, .header-btn-primary:hover svg {
            transform: scale(1.1);
        }
        
        .header-btn-outline:hover svg {
            transform: translateX(-2px) scale(1.1);
        }
        
        .header-btn-primary:hover svg {
            transform: translateX(2px) scale(1.1);
        }

        /* Responsive Design للهيدر */
        @media (max-width: 1024px) {
            .header-content {
                padding: 15px 25px;
            }
            
            .brand-name {
                font-size: 1.6rem;
            }
            
            .header-btn-outline, .header-btn-primary {
                padding: 11px 20px;
                font-size: 0.9rem;
                min-width: 130px;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                padding: 12px 18px;
                flex-wrap: wrap;
            }
            
            /* تأثير مقصوص مبسط للهواتف المحمولة */
            .site-header {
                clip-path: polygon(
                    0% 0%, 
                    100% 0%, 
                    100% 90%, 
                    80% 100%, 
                    60% 90%, 
                    40% 100%, 
                    20% 90%, 
                    0% 100%
                );
            }
            
            .site-header.scrolled {
                clip-path: polygon(
                    0% 0%, 
                    100% 0%, 
                    100% 85%, 
                    80% 100%, 
                    60% 85%, 
                    40% 100%, 
                    20% 85%, 
                    0% 100%
                );
            }
            
            .brand-section {
                flex: 1;
                min-width: 120px;
            }
            
            .brand-name {
                font-size: 1.4rem;
            }
            
            .header-actions {
                gap: 8px;
                flex-wrap: wrap;
            }
            
            .header-btn-outline, .header-btn-primary {
                padding: 8px 16px;
                font-size: 0.8rem;
                min-width: 110px;
            }
            
            .theme-toggle {
                width: 40px;
                height: 40px;
                min-width: 40px;
                padding: 8px;
            }
        }
        
        @media (max-width: 640px) {
            .header-content {
                padding: 10px 15px;
                flex-direction: column;
                gap: 12px;
                align-items: center;
            }
            
            .brand-section {
                order: 1;
            }
            
            .header-actions {
                order: 2;
                justify-content: center;
                width: 100%;
            }
            
            .brand-name {
                font-size: 1.3rem;
            }
            
            .header-btn-outline, .header-btn-primary {
                padding: 10px 20px;
                font-size: 0.85rem;
                min-width: 120px;
                flex: 1;
                max-width: 140px;
            }
        }
        
        @media (max-width: 480px) {
            .header-content {
                padding: 8px 12px;
                gap: 10px;
            }
            
            /* تأثير مقصوص مبسط جداً للهواتف الصغيرة */
            .site-header {
                clip-path: polygon(
                    0% 0%, 
                    100% 0%, 
                    100% 95%, 
                    70% 100%, 
                    30% 95%, 
                    0% 100%
                );
            }
            
            .site-header.scrolled {
                clip-path: polygon(
                    0% 0%, 
                    100% 0%, 
                    100% 90%, 
                    70% 100%, 
                    30% 90%, 
                    0% 100%
                );
            }
            
            .header-actions {
                flex-direction: row;
                gap: 8px;
                flex-wrap: wrap;
            }
            
            .header-btn-outline, .header-btn-primary {
                padding: 8px 14px;
                font-size: 0.75rem;
                min-width: 100px;
                flex: 1;
                max-width: 120px;
            }
            
            .theme-toggle {
                width: 36px;
                height: 36px;
                min-width: 36px;
                padding: 6px;
                flex: 0 0 auto;
            }
            
            .brand-name {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 360px) {
            .header-content {
                padding: 6px 10px;
                gap: 8px;
            }
            
            .header-actions {
                gap: 6px;
            }
            
            .header-btn-outline, .header-btn-primary {
                padding: 6px 12px;
                font-size: 0.7rem;
                min-width: 90px;
                max-width: 110px;
            }
            
            .theme-toggle {
                width: 32px;
                height: 32px;
                min-width: 32px;
                padding: 4px;
            }
            
            .brand-name {
                font-size: 1.1rem;
            }
        }

        /* تحسينات إضافية للهيدر */
        @media (max-width: 768px) {
            .container {
                padding-top: 140px; /* زيادة المسافة العلوية للهواتف */
            }
        }

        @media (max-width: 640px) {
            .container {
                padding-top: 160px; /* زيادة المسافة أكثر للشاشات الصغيرة */
            }
        }

        @media (max-width: 480px) {
            .container {
                padding-top: 140px; /* تقليل المسافة للهواتف الصغيرة جداً */
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="site-header">
        <div class="header-content">
            <!-- Logo and Brand -->
            <div class="brand-section">
                <a href="index.php" class="brand-link">
                    <img src="assets/image/alnahas.png" alt="م/ حسين سعد" class="brand-logo">
                    <span class="brand-name">م/ حسين سعد</span>
                </a>
            </div>
            <!-- Header Actions -->
            <div class="header-actions">
                <!-- Theme Toggle -->
                <button class="theme-toggle header-btn-outline" id="themeToggle" data-theme-toggle aria-label="تبديل الوضع">
                    <i class="fas fa-moon" id="themeIcon"></i>
                </button>

                <?php if ($isLoggedIn): ?>
                    <!-- User Menu -->
                    <div class="user-menu">
                        <a href="dashboard.php" class="header-btn-primary">
                            <i class="fas fa-user"></i>
                            لوحة التحكم
                        </a>
                        <a href="logout.php" class="header-btn-outline">
                            <i class="fas fa-sign-out-alt"></i>
                            تسجيل الخروج
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Auth Buttons -->
                    <div class="auth-buttons">
                        <a href="login.php" class="header-btn-outline">
                            <i class="fas fa-sign-in-alt"></i>
                            تسجيل الدخول
                        </a>
                        <a href="register.php" class="header-btn-primary">
                            <i class="fas fa-user-plus"></i>
                            إنشاء حساب
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Page-specific content will be included here -->
    <?php if (isset($pageContent)): ?>
        <?php echo $pageContent; ?>
    <?php endif; ?>

    <!-- JavaScript Files -->
    <script src="theme.js" defer></script>
    <script src="home-landing.js" defer></script>
    
    <!-- Header JavaScript -->
    <script>
        // Header scroll effect
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.site-header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Theme toggle initialization - ensure it works with both scripts
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme toggle if theme.js hasn't already done it
            const themeToggle = document.querySelector('[data-theme-toggle]');
            const themeIcon = document.getElementById('themeIcon');
            
            if (themeToggle && !themeToggle.hasAttribute('data-initialized')) {
                themeToggle.setAttribute('data-initialized', 'true');
                
                // Get current theme from localStorage
                const storageKey = 'site-theme';
                let currentTheme = localStorage.getItem(storageKey) || 'light';
                
                // Update icon based on current theme
                if (themeIcon) {
                    if (currentTheme === 'dark') {
                        themeIcon.className = 'fas fa-sun';
                        themeToggle.setAttribute('aria-label', 'التبديل إلى الوضع الفاتح');
                    } else {
                        themeIcon.className = 'fas fa-moon';
                        themeToggle.setAttribute('aria-label', 'التبديل إلى الوضع الداكن');
                    }
                }
            }
        });

        // Enhanced Button Hover Effects
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.header-btn-outline, .header-btn-primary').forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px) scale(1.05)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Add ripple effect to header buttons
            document.querySelectorAll('.header-btn-outline, .header-btn-primary').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });

        // Add ripple effect CSS
        const rippleStyle = document.createElement('style');
        rippleStyle.textContent = `
            .header-btn-outline, .header-btn-primary {
                position: relative;
                overflow: hidden;
            }
            .ripple {
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            }
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(rippleStyle);
    </script>
    
    <!-- Page-specific scripts -->
    <?php if (isset($pageScripts)): ?>
        <?php echo $pageScripts; ?>
    <?php endif; ?>
</body>
</html>
