// Mobile Header JavaScript - تفاعل الهيدر للموبايل
document.addEventListener('DOMContentLoaded', function() {
    'use strict';
    
    // Get elements
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    // Prefer the application sidebar if present, fallback to any .sidebar
    const sidebar = document.querySelector('#appSidebar') || document.querySelector('.sidebar');
    const mobileOverlay = document.createElement('div');
    mobileOverlay.className = 'mobile-overlay';
    document.body.appendChild(mobileOverlay);
    
    // إخفاء الـ overlay افتراضياً
    mobileOverlay.style.display = 'none';
    
    // Check if required elements exist
    if (!mobileSidebarToggle || !sidebar) {
        console.log('Mobile header elements not found');
        return;
    }
    
    // Initialize mobile header functionality
    function initMobileHeader() {
        console.log('Initializing mobile header...');
        
        // Check if we're on mobile
        if (window.innerWidth > 768) {
            console.log('Desktop view - mobile header not needed');
            return;
        }
        
        // Add click handler for hamburger button
        if (mobileSidebarToggle) {
            mobileSidebarToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleMobileSidebar();
            });
        }
        
        // Add click handler for overlay
        mobileOverlay.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            closeMobileSidebar();
        });
        
        // منع إغلاق السايدبار عند النقر عليه
        if (sidebar) {
            sidebar.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        }
        
        // Add resize handler to handle desktop/mobile transitions
        window.addEventListener('resize', function() {
            handleResize();
        });
        
        // Initial check
        handleResize();
        
        // Add smooth scrolling for logo click
        const mobileLogo = document.querySelector('.mobile-logo');
        if (mobileLogo) {
            mobileLogo.addEventListener('click', function() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
        
        // Add ripple effect to hamburger button
        addRippleEffect(mobileSidebarToggle);
        
        // Add floating animation to logo
        addLogoAnimation();
        
        console.log('Mobile header initialized successfully!');
    }
    
    // Toggle mobile sidebar
    function toggleMobileSidebar() {
        console.log('Toggling mobile sidebar...');
        
        if (sidebar && mobileSidebarToggle) {
            const isOpen = sidebar.classList.contains('open') || sidebar.classList.contains('is-open');
            
            if (isOpen) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        }
    }
    
    // Open mobile sidebar
    function openMobileSidebar() {
        console.log('Opening mobile sidebar...');
        
        if (sidebar && mobileSidebarToggle) {
            // إظهار الـ overlay أولاً
            mobileOverlay.style.display = 'block';
            
            // إضافة الـ classes
            sidebar.classList.add('open');
            mobileSidebarToggle.classList.add('active');
            mobileOverlay.classList.add('active');
            document.documentElement.classList.add('sidebar-open');
            
            // منع التمرير في الخلفية
            document.body.style.overflow = 'hidden';
            
            console.log('Mobile sidebar opened');
        }
    }
    
    // Close mobile sidebar
    function closeMobileSidebar() {
        console.log('Closing mobile sidebar...');
        
        if (sidebar && mobileSidebarToggle) {
            // إزالة الـ classes
            sidebar.classList.remove('open');
            sidebar.classList.remove('is-open');
            mobileSidebarToggle.classList.remove('active');
            mobileOverlay.classList.remove('active');
            document.documentElement.classList.remove('sidebar-open');
            
            // إعادة التمرير
            document.body.style.overflow = '';
            
            // إخفاء الـ overlay بعد انتهاء الانتقال CSS
            setTimeout(() => {
                mobileOverlay.style.display = 'none';
            }, 220); // slightly more than CSS transition (200ms)
            
            console.log('Mobile sidebar closed');
        }
    }
    
    // Handle window resize
    function handleResize() {
        const isMobile = window.innerWidth <= 768;
        
        if (!isMobile) {
            // Desktop view - ensure sidebar is closed and overlay is hidden
            closeMobileSidebar();
        }
    }
    
    // Add ripple effect to button
    function addRippleEffect(button) {
        if (!button) return;
        
        button.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            // Add ripple styles if not already present
            if (!document.querySelector('#ripple-styles')) {
                const style = document.createElement('style');
                style.id = 'ripple-styles';
                style.textContent = `
                    .ripple {
                        position: absolute;
                        border-radius: 50%;
                        background: radial-gradient(circle, rgba(255,255,255,0.4) 0%, rgba(255,255,255,0.1) 70%);
                        transform: scale(0);
                        animation: ripple-animation 0.6s cubic-bezier(0.4, 0, 0.2, 1);
                        pointer-events: none;
                    }
                    @keyframes ripple-animation {
                        to {
                            transform: scale(4);
                            opacity: 0;
                        }
                    }
                `;
                document.head.appendChild(style);
            }
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    }
    
    // Add logo animation
    function addLogoAnimation() {
        const mobileLogo = document.querySelector('.mobile-logo');
        if (!mobileLogo) return;
        
        mobileLogo.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1) rotate(5deg)';
            this.style.transition = 'transform 0.3s ease';
        });
        
        mobileLogo.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
        });
        
        // Add click animation
        mobileLogo.addEventListener('click', function() {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1.1) rotate(5deg)';
                setTimeout(() => {
                    this.style.transform = 'scale(1) rotate(0deg)';
                }, 150);
            }, 100);
        });
    }
    
    // Add keyboard support
    document.addEventListener('keydown', function(e) {
        // ESC key to close sidebar
        if (e.key === 'Escape' && sidebar && (sidebar.classList.contains('open') || sidebar.classList.contains('is-open'))) {
            closeMobileSidebar();
        }
    });
    
    // Add touch gestures support for mobile
    let touchStartX = 0;
    let touchStartY = 0;
    
    document.addEventListener('touchstart', function(e) {
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });
    
    document.addEventListener('touchend', function(e) {
        if (!touchStartX || !touchStartY) return;
        
        const touchEndX = e.changedTouches[0].clientX;
        const touchEndY = e.changedTouches[0].clientY;
        
        const diffX = touchStartX - touchEndX;
        const diffY = touchStartY - touchEndY;
        
        // Swipe right to open sidebar (if sidebar is closed and touch starts from left edge)
        if (Math.abs(diffX) > Math.abs(diffY) && diffX < -50 && touchStartX < 50) {
            if (sidebar && !sidebar.classList.contains('open') && !sidebar.classList.contains('is-open')) {
                openMobileSidebar();
            }
        }
        
        // Swipe left to close sidebar (if sidebar is open)
        if (Math.abs(diffX) > Math.abs(diffY) && diffX > 50) {
            if (sidebar && (sidebar.classList.contains('open') || sidebar.classList.contains('is-open'))) {
                closeMobileSidebar();
            }
        }
        
        touchStartX = 0;
        touchStartY = 0;
    }, { passive: true });
    
    // Add CSS animations for sidebar
    if (!document.querySelector('#mobile-sidebar-animations')) {
        const style = document.createElement('style');
        style.id = 'mobile-sidebar-animations';
        style.textContent = `
            /* keyframes retained in case other components use them */
            @keyframes slideInFromRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutToRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Make functions globally available
    window.toggleMobileSidebar = toggleMobileSidebar;
    window.openMobileSidebar = openMobileSidebar;
    window.closeMobileSidebar = closeMobileSidebar;
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileHeader);
    } else {
        initMobileHeader();
    }
});
