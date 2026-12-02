/**
 * Student Header JavaScript
 * وظائف الهيدر للطلاب - تصميم محسن
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeHeader();
});

function initializeHeader() {
    // Toggle notifications dropdown
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationMenu = document.getElementById('notificationMenu');
    
    if (notificationBtn && notificationMenu) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationMenu.classList.toggle('show');
            // إغلاق قائمة المستخدم إذا كانت مفتوحة
            const profileMenu = document.getElementById('profileMenu');
            if (profileMenu) profileMenu.classList.remove('show');
        });
    }

    // Toggle profile dropdown
    const profileBtn = document.getElementById('profileBtn');
    const profileMenu = document.getElementById('profileMenu');
    
    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            profileMenu.classList.toggle('show');
            // إغلاق قائمة الإشعارات إذا كانت مفتوحة
            if (notificationMenu) notificationMenu.classList.remove('show');
        });
    }

    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
        if (notificationMenu) notificationMenu.classList.remove('show');
        if (profileMenu) profileMenu.classList.remove('show');
    });

    // Theme toggle
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            toggleTheme();
        });
    }

    // Mark all notifications as read
    const markAllRead = document.getElementById('markAllRead');
    if (markAllRead) {
        markAllRead.addEventListener('click', function() {
            markAllNotificationsAsRead();
        });
    }

    // Sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            toggleSidebar();
        });
    }

    // Add smooth animations to hamburger menu
    if (sidebarToggle) {
        const hamburger = sidebarToggle.querySelector('.hamburger');
        if (hamburger) {
            sidebarToggle.addEventListener('click', function() {
                hamburger.classList.toggle('active');
            });
        }
    }
}

// تبديل المظهر
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    // تحديث أيقونة التبديل
    const themeIcon = document.querySelector('#themeToggle i');
    if (themeIcon) {
        themeIcon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
    
    showMessage(`تم التبديل إلى المظهر ${newTheme === 'dark' ? 'الداكن' : 'الفاتح'}`, 'success');
}

// تعيين جميع الإشعارات كمقروءة
function markAllNotificationsAsRead() {
    // إرسال طلب AJAX لتعيين جميع الإشعارات كمقروءة
    fetch('ajax/mark_all_notifications_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // إخفاء شارة الإشعارات
            const badge = document.querySelector('.badge');
            if (badge) badge.style.display = 'none';
            
            // إزالة فئة غير مقروء من الإشعارات
            const notificationItems = document.querySelectorAll('.notification-item');
            notificationItems.forEach(item => {
                item.classList.add('read');
            });
            
            showMessage('تم تعيين جميع الإشعارات كمقروءة', 'success');
        } else {
            showMessage('حدث خطأ أثناء تحديث الإشعارات', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('حدث خطأ في الاتصال', 'error');
    });
}

// تبديل الشريط الجانبي
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebar && mainContent) {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('sidebar-collapsed');
        
        // حفظ حالة الشريط الجانبي
        const isCollapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('sidebarCollapsed', isCollapsed);
    }
}

// تحميل حالة المظهر المحفوظة
function loadSavedTheme() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
        
        // تحديث أيقونة التبديل
        const themeIcon = document.querySelector('#themeToggle i');
        if (themeIcon) {
            themeIcon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
    }
}

// تحميل حالة الشريط الجانبي المحفوظة
function loadSavedSidebarState() {
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (sidebarCollapsed) {
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        
        if (sidebar && mainContent) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('sidebar-collapsed');
        }
    }
}

// تهيئة الحالات المحفوظة عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    loadSavedTheme();
    loadSavedSidebarState();
});

// إظهار الرسائل
function showMessage(message, type) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `message message-${type}`;
    messageDiv.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    messageDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 12px;
        color: white;
        font-weight: 600;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
    `;
    
    if (type === 'success') {
        messageDiv.style.background = 'linear-gradient(135deg, #10B981, #059669)';
    } else if (type === 'error') {
        messageDiv.style.background = 'linear-gradient(135deg, #EF4444, #DC2626)';
    } else if (type === 'warning') {
        messageDiv.style.background = 'linear-gradient(135deg, #F59E0B, #D97706)';
    } else if (type === 'info') {
        messageDiv.style.background = 'linear-gradient(135deg, #8B5CF6, #7C3AED)';
    }
    
    document.body.appendChild(messageDiv);
    
    setTimeout(() => {
        messageDiv.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            messageDiv.remove();
        }, 300);
    }, 3000);
}

// إضافة CSS للرسوم المتحركة
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
