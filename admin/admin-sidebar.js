// Enhanced Admin Sidebar Interactions - Mobile Responsive
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('adminSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    // Device detection
    const isMobile = () => window.innerWidth <= 768;
    const isTablet = () => window.innerWidth > 768 && window.innerWidth <= 1024;
    const isSmallMobile = () => window.innerWidth <= 480;
    const isExtraSmallMobile = () => window.innerWidth <= 360;
    
    // Enhanced toggle sidebar function
    function toggleSidebar() {
        if (isMobile()) {
            // Mobile behavior - full screen overlay
            sidebar.classList.toggle('active');
            sidebarOverlay.classList.toggle('active');
            
            // Prevent body scroll when sidebar is open
            if (sidebar.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        } else {
            // Desktop/Tablet behavior
            sidebar.classList.toggle('collapsed');
            sidebarOverlay.classList.toggle('active');
            
            // Toggle content margin
            const adminContent = document.querySelector('.admin-content');
            if (adminContent) {
                adminContent.classList.toggle('sidebar-collapsed');
            }
        }
        
        // Save state to localStorage
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        localStorage.setItem('sidebarActive', sidebar.classList.contains('active'));
    }
    
    // Enhanced close sidebar function
    function closeSidebar() {
        if (isMobile()) {
            // Mobile behavior
            sidebar.classList.remove('active');
            document.body.style.overflow = '';
        } else {
            // Desktop behavior
            sidebar.classList.add('collapsed');
            
            // Add collapsed class to content
            const adminContent = document.querySelector('.admin-content');
            if (adminContent) {
                adminContent.classList.add('sidebar-collapsed');
            }
        }
        
        sidebarOverlay.classList.remove('active');
        localStorage.setItem('sidebarCollapsed', 'true');
        localStorage.setItem('sidebarActive', 'false');
    }
    
    // Touch gesture support for mobile
    let touchStartX = 0;
    let touchStartY = 0;
    let touchEndX = 0;
    let touchEndY = 0;
    
    function handleTouchStart(e) {
        touchStartX = e.changedTouches[0].screenX;
        touchStartY = e.changedTouches[0].screenY;
    }
    
    function handleTouchEnd(e) {
        touchEndX = e.changedTouches[0].screenX;
        touchEndY = e.changedTouches[0].screenY;
        handleSwipe();
    }
    
    function handleSwipe() {
        const deltaX = touchEndX - touchStartX;
        const deltaY = touchEndY - touchStartY;
        const minSwipeDistance = 50;
        
        // Check if it's a horizontal swipe
        if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > minSwipeDistance) {
            if (isMobile()) {
                if (deltaX > 0 && !sidebar.classList.contains('active')) {
                    // Swipe right - open sidebar
                    toggleSidebar();
                } else if (deltaX < 0 && sidebar.classList.contains('active')) {
                    // Swipe left - close sidebar
                    closeSidebar();
                }
            }
        }
    }
    
    // Add touch event listeners for swipe gestures
    if (isMobile()) {
        document.addEventListener('touchstart', handleTouchStart, { passive: true });
        document.addEventListener('touchend', handleTouchEnd, { passive: true });
    }
    
    // Event listeners
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }
    
    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeSidebar);
    }
    
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }
    
    // Load sidebar state from localStorage
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed');
    const sidebarActive = localStorage.getItem('sidebarActive');
    
    if (sidebar) {
        if (isMobile()) {
            // On mobile, don't restore collapsed state
            if (sidebarActive === 'true') {
                sidebar.classList.add('active');
                sidebarOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        } else {
            // On desktop/tablet, restore collapsed state
            if (sidebarCollapsed === 'true') {
                sidebar.classList.add('collapsed');
                const adminContent = document.querySelector('.admin-content');
                if (adminContent) {
                    adminContent.classList.add('sidebar-collapsed');
                }
            }
        }
    }
    
    // Enhanced keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + B to toggle sidebar
        if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
            e.preventDefault();
            toggleSidebar();
        }
        
        // Escape key to close sidebar
        if (e.key === 'Escape' && (sidebar.classList.contains('active') || sidebar.classList.contains('collapsed'))) {
            closeSidebar();
        }
    });
    
    // Enhanced active state for nav items with touch support
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        // Click/touch event
        item.addEventListener('click', function(e) {
            // Get the href before preventing default
            const href = this.getAttribute('href');
            
            // Only prevent default if it's not a valid navigation link
            if (href && href !== '#' && href !== 'javascript:void(0)') {
                // Remove active class from all items
                navItems.forEach(nav => nav.classList.remove('active'));
                
                // Add active class to clicked item
                this.classList.add('active');
                
                // Close sidebar on mobile after navigation
                if (isMobile()) {
                    setTimeout(() => {
                        closeSidebar();
                    }, 150); // Small delay for better UX
                }
                
                // Allow natural navigation to proceed
                // Don't prevent default for valid links
            } else {
                // Prevent default only for invalid or placeholder links
                e.preventDefault();
            }
        });
        
        // Enhanced hover effects for desktop only
        if (!isMobile()) {
            item.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateX(-8px) scale(1.02)';
                }
            });
            
            item.addEventListener('mouseleave', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateX(0) scale(1)';
                }
            });
        }
        
        // Touch feedback for mobile
        if (isMobile()) {
            item.addEventListener('touchstart', function() {
                this.style.transform = 'scale(0.98)';
                this.style.opacity = '0.8';
            });
            
            item.addEventListener('touchend', function() {
                this.style.transform = 'scale(1)';
                this.style.opacity = '1';
            });
        }
    });
    
    // Add tooltip for keyboard shortcut
    if (sidebarToggle) {
        sidebarToggle.title = 'إخفاء/إظهار القائمة (Ctrl+B)';
    }
    
    // Enhanced window resize handler
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            if (isMobile()) {
                // Mobile view - ensure proper mobile behavior
                if (sidebar) {
                    sidebar.classList.remove('collapsed');
                }
                if (sidebarOverlay) {
                    sidebarOverlay.classList.remove('active');
                }
                document.body.style.overflow = '';
            } else {
                // Desktop/Tablet view - reset mobile classes
                if (sidebar) {
                    sidebar.classList.remove('active');
                }
                if (sidebarOverlay) {
                    sidebarOverlay.classList.remove('active');
                }
                document.body.style.overflow = '';
                
                // Restore desktop state
                const sidebarCollapsed = localStorage.getItem('sidebarCollapsed');
                if (sidebarCollapsed === 'true') {
                    sidebar.classList.add('collapsed');
                    const adminContent = document.querySelector('.admin-content');
                    if (adminContent) {
                        adminContent.classList.add('sidebar-collapsed');
                    }
                }
            }
        }, 100);
    });
    
    // Enhanced ripple effect for all interactive elements
    const interactiveElements = document.querySelectorAll('.sidebar-close, .nav-item, .stat-item');
    interactiveElements.forEach(element => {
        element.addEventListener('click', function(e) {
            // Create ripple effect
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            
            // Calculate position based on device type
            let x, y;
            if (e.type === 'click' && e.clientX && e.clientY) {
                // Mouse click
                x = e.clientX - rect.left - size / 2;
                y = e.clientY - rect.top - size / 2;
            } else {
                // Touch or center click
                x = rect.width / 2 - size / 2;
                y = rect.height / 2 - size / 2;
            }
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 800);
        });
    });
    
    // Performance optimization: Intersection Observer for animations
    if ('IntersectionObserver' in window) {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const navObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateX(0)';
                    }, index * 100);
                }
            });
        }, observerOptions);
        
        navItems.forEach(item => {
            item.style.opacity = '0';
            item.style.transform = 'translateX(20px)';
            item.style.transition = 'all 0.3s ease';
            navObserver.observe(item);
        });
    }
    
    // Accessibility improvements
    if (sidebarClose) {
        sidebarClose.setAttribute('aria-label', 'إغلاق القائمة الجانبية');
    }
    
    if (sidebarToggle) {
        sidebarToggle.setAttribute('aria-label', 'فتح/إغلاق القائمة الجانبية');
    }
    
    // Focus management for accessibility
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Tab' && sidebar.classList.contains('active')) {
            const focusableElements = sidebar.querySelectorAll('a, button, [tabindex]:not([tabindex="-1"])');
            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];
            
            if (e.shiftKey) {
                if (document.activeElement === firstElement) {
                    e.preventDefault();
                    lastElement.focus();
                }
            } else {
                if (document.activeElement === lastElement) {
                    e.preventDefault();
                    firstElement.focus();
                }
            }
        }
    });
});
