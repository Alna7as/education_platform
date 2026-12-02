/**
 * Student Dashboard JavaScript
 * Interactive functionality for the student dashboard
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initializeSidebar();
    initializeHeader();
    initializeAnimations();
    initializeCards();
    initializeProgressBars();
    initializeTooltips();
    initializeThemeToggle();
    initializeFullscreenToggle();
    initializeNotifications();
});

/**
 * Initialize Sidebar Functionality
 */
function initializeSidebar() {
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const mainContent = document.querySelector('.main-content');
    const overlay = document.getElementById('sidebarOverlay');

    // التحقق من وجود العناصر
    if (!sidebar || !sidebarToggle) {
        console.warn('Sidebar elements not found');
        return;
    }

    // Toggle sidebar
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('active');
            document.body.classList.toggle('sidebar-open');
        });
    }

    // Close sidebar
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('open');
            if (overlay) overlay.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        });
    }

    // Close sidebar when clicking overlay
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        });
    }

    // Handle navigation clicks
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Remove active class from all links
            navLinks.forEach(l => l.classList.remove('active'));
            // Add active class to clicked link
            this.classList.add('active');
            
            // Add ripple effect
            createRippleEffect(e, this);
            
            // Add click animation
            this.style.transform = 'translateX(5px) scale(0.98)';
            setTimeout(() => {
                this.style.transform = 'translateX(5px) scale(1)';
            }, 150);
        });
    });

    // Auto-close sidebar on mobile when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target) && 
                sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                if (overlay) overlay.classList.remove('active');
                document.body.classList.remove('sidebar-open');
            }
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('open');
            if (overlay) overlay.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        }
    });

    // Initialize quick action buttons
    initializeQuickActions();
}

/**
 * Initialize Quick Action Buttons
 */
function initializeQuickActions() {
    const quickActionBtns = document.querySelectorAll('.quick-action-btn');
    
    quickActionBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const title = this.getAttribute('title');
            
            // Add click animation
            this.style.transform = 'translateY(-2px) scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'translateY(-2px) scale(1)';
            }, 150);
            
            // Handle different actions
            switch(title) {
                case 'الإعدادات':
                    console.log('Opening settings...');
                    // Add settings functionality here
                    break;
                case 'المساعدة':
                    console.log('Opening help...');
                    // Add help functionality here
                    break;
                case 'التواصل':
                    console.log('Opening contact...');
                    // Add contact functionality here
                    break;
            }
        });
    });
}

/**
 * Initialize Header Functionality
 */
function initializeHeader() {
    const header = document.querySelector('.student-header');
    const notificationBtn = document.getElementById('notificationBtn');
    const profileBtn = document.getElementById('profileBtn');

    // التحقق من وجود الهيدر
    if (!header) {
        console.warn('Header element not found');
        return;
    }

    // Add scroll effect to header
    let lastScrollTop = 0;
    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        if (scrollTop > lastScrollTop && scrollTop > 100) {
            // Scrolling down
            header.classList.add('header-hidden');
        } else {
            // Scrolling up
            header.classList.remove('header-hidden');
        }
        
        lastScrollTop = scrollTop;
    });


    // Notification dropdown
    if (notificationBtn) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = document.getElementById('notificationMenu');
            if (dropdown) {
                // Close profile dropdown first
                const profileMenu = document.getElementById('profileMenu');
                if (profileMenu) profileMenu.classList.remove('show');
                
                dropdown.classList.toggle('show');
                
                // تحميل الإشعارات عند فتح القائمة
                if (dropdown.classList.contains('show')) {
                    loadNotifications();
                }
            }
        });
    }

    // Profile dropdown
    if (profileBtn) {
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = document.getElementById('profileMenu');
            if (dropdown) {
                // Close notification dropdown first
                const notificationMenu = document.getElementById('notificationMenu');
                if (notificationMenu) notificationMenu.classList.remove('show');
                
                dropdown.classList.toggle('show');
            }
        });
    }

    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
        const dropdowns = document.querySelectorAll('.dropdown-menu.show');
        dropdowns.forEach(dropdown => {
            dropdown.classList.remove('show');
        });
    });
}

/**
 * Initialize Animations
 */
function initializeAnimations() {
    // التحقق من دعم Intersection Observer
    if (!('IntersectionObserver' in window)) {
        console.warn('IntersectionObserver not supported');
        return;
    }

    // Intersection Observer for scroll animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, observerOptions);

    // Observe elements for animation
    const animatedElements = document.querySelectorAll('.stat-card, .course-card, .activity-item, .notification-item');
    if (animatedElements.length > 0) {
        animatedElements.forEach(el => {
            observer.observe(el);
        });
    }

    // Stagger animation for stat cards
    const statCards = document.querySelectorAll('.stat-card');
    if (statCards.length > 0) {
        statCards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
        });
    }
}

/**
 * Initialize Cards
 */
function initializeCards() {
    const courseCards = document.querySelectorAll('.course-card');
    
    courseCards.forEach(card => {
        // Add hover effect
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });

        // Add click effect
        card.addEventListener('click', function(e) {
            if (!e.target.closest('.continue-btn, .enroll-btn')) {
                createRippleEffect(e, this);
            }
        });
    });
}

/**
 * Initialize Progress Bars
 */
function initializeProgressBars() {
    const progressBars = document.querySelectorAll('.progress-fill');
    
    if (progressBars.length === 0) {
        console.warn('No progress bars found');
        return;
    }
    
    const animateProgressBars = () => {
        progressBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            
            setTimeout(() => {
                bar.style.width = width;
            }, 100);
        });
    };

    // التحقق من دعم Intersection Observer
    if (!('IntersectionObserver' in window)) {
        // تشغيل الرسوم المتحركة مباشرة إذا لم يكن Intersection Observer مدعوماً
        animateProgressBars();
        return;
    }

    // Animate progress bars when they come into view
    const progressObserver = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateProgressBars();
                progressObserver.unobserve(entry.target);
            }
        });
    });

    progressBars.forEach(bar => {
        progressObserver.observe(bar);
    });
}

/**
 * Initialize Tooltips
 */
function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            showTooltip(this);
        });
        
        element.addEventListener('mouseleave', function() {
            hideTooltip();
        });
    });
}

/**
 * Initialize Theme Toggle
 */
function initializeThemeToggle() {
    const themeToggle = document.getElementById('themeToggle');
    
    if (!themeToggle) {
        console.warn('Theme toggle button not found');
        return;
    }
    
    themeToggle.addEventListener('click', function() {
        const html = document.documentElement;
        const isDark = html.getAttribute('data-theme') === 'dark';
        
        if (isDark) {
            html.removeAttribute('data-theme');
            localStorage.setItem('theme', 'light');
        } else {
            html.setAttribute('data-theme', 'dark');
            localStorage.setItem('theme', 'dark');
        }
        
        // Update theme toggle icon
        const icon = this.querySelector('i');
        if (icon) {
            icon.className = isDark ? 'fas fa-moon' : 'fas fa-sun';
        }
    });

    // Load saved theme
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        const icon = themeToggle.querySelector('i');
        if (icon) icon.className = 'fas fa-sun';
    }
}

/**
 * Initialize Fullscreen Toggle
 */
function initializeFullscreenToggle() {
    const fullscreenToggle = document.getElementById('fullscreenToggle');
    
    if (!fullscreenToggle) {
        console.warn('Fullscreen toggle button not found');
        return;
    }
    
    fullscreenToggle.addEventListener('click', function() {
        if (!document.fullscreenElement) {
            // Enter fullscreen
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.webkitRequestFullscreen) {
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) {
                document.documentElement.msRequestFullscreen();
            }
        } else {
            // Exit fullscreen
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        }
    });
    
    // Update icon based on fullscreen state
    document.addEventListener('fullscreenchange', updateFullscreenIcon);
    document.addEventListener('webkitfullscreenchange', updateFullscreenIcon);
    document.addEventListener('msfullscreenchange', updateFullscreenIcon);
    
    function updateFullscreenIcon() {
        const icon = fullscreenToggle.querySelector('i');
        if (icon) {
            if (document.fullscreenElement || document.webkitFullscreenElement || document.msFullscreenElement) {
                icon.className = 'fas fa-compress';
            } else {
                icon.className = 'fas fa-expand';
            }
        }
    }
}

/**
 * Initialize Notifications
 */
function initializeNotifications() {
    const notificationItems = document.querySelectorAll('.notification-item');
    
    if (notificationItems.length === 0) {
        console.warn('No notification items found');
        return;
    }
    
    notificationItems.forEach(item => {
        item.addEventListener('click', function() {
            // Mark as read
            this.classList.add('read');
            
            // Add click animation
            this.style.transform = 'scale(0.98)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
}

/**
 * Create Ripple Effect
 */
function createRippleEffect(event, element) {
    const ripple = document.createElement('span');
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = event.clientX - rect.left - size / 2;
    const y = event.clientY - rect.top - size / 2;
    
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';
    ripple.classList.add('ripple');
    
    element.style.position = 'relative';
    element.style.overflow = 'hidden';
    element.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 600);
}

/**
 * Show Tooltip
 */
function showTooltip(element) {
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = element.getAttribute('data-tooltip');
    
    document.body.appendChild(tooltip);
    
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
    
    setTimeout(() => {
        tooltip.classList.add('show');
    }, 10);
}

/**
 * Hide Tooltip
 */
function hideTooltip() {
    const tooltip = document.querySelector('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

/**
 * Load Notifications
 */
function loadNotifications() {
    const notificationList = document.getElementById('notificationList');
    if (!notificationList) return;
    
    // إنشاء إشعارات وهمية للاختبار
    const notifications = [
        {
            id: 1,
            title: 'مرحباً بك في المنصة',
            message: 'ابدأ رحلة التعلم معنا',
            icon: 'info-circle',
            time: 'الآن',
            isRead: false
        },
        {
            id: 2,
            title: 'كورس جديد متاح',
            message: 'كورس الكيمياء العضوية متاح الآن',
            icon: 'book',
            time: 'منذ ساعة',
            isRead: false
        },
        {
            id: 3,
            title: 'تم إكمال الدرس',
            message: 'تهانينا! لقد أكملت درس التفاعلات الكيميائية',
            icon: 'check-circle',
            time: 'منذ يومين',
            isRead: true
        }
    ];
    
    // عرض الإشعارات
    notificationList.innerHTML = notifications.map(notification => `
        <div class="notification-item ${notification.isRead ? 'read' : ''}" data-id="${notification.id}">
            <div class="notification-icon">
                <i class="fas fa-${notification.icon}"></i>
            </div>
            <div class="notification-content">
                <h4>${notification.title}</h4>
                <p>${notification.message}</p>
                <span class="notification-time">${notification.time}</span>
            </div>
        </div>
    `).join('');
    
    // إضافة مستمعي الأحداث للإشعارات
    notificationList.querySelectorAll('.notification-item').forEach(item => {
        item.addEventListener('click', function() {
            // تعيين الإشعار كمقروء
            this.classList.add('read');
            
            // إزالة البادج من زر الإشعارات
            const notificationBtn = document.getElementById('notificationBtn');
            if (notificationBtn) {
                const badge = notificationBtn.querySelector('.notification-badge');
                if (badge) {
                    const unreadCount = notificationList.querySelectorAll('.notification-item:not(.read)').length;
                    if (unreadCount === 0) {
                        badge.style.display = 'none';
                    } else {
                        badge.textContent = unreadCount;
                    }
                }
            }
        });
    });
}


/**
 * Utility Functions
 */

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Throttle function
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Format number with commas
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

// Format date
function formatDate(date) {
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(date).toLocaleDateString('ar-SA', options);
}

// Show loading state
function showLoading(element) {
    element.classList.add('loading');
}

// Hide loading state
function hideLoading(element) {
    element.classList.remove('loading');
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        hideNotification(notification);
    }, 5000);
    
    // Close button
    notification.querySelector('.notification-close').addEventListener('click', () => {
        hideNotification(notification);
    });
}

// Hide notification
function hideNotification(notification) {
    notification.classList.remove('show');
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 300);
}

// Export functions for global use
window.StudentDashboard = {
    showNotification,
    formatNumber,
    formatDate,
    showLoading,
    hideLoading
};
