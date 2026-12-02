<?php
/**
 * صفحة الملف الشخصي - منصة الخبير التعليمية
 * Profile Page - Chemistry Expert Platform
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// تحديث نشاط الجهاز
require_once 'includes/device_activity_middleware.php';

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// الحصول على معلومات المستخدم الحالي
$currentUser = getCurrentUser($conn);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ملفي الشخصي - الخبير التعليمية</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Performance Optimization -->
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    <meta name="theme-color" content="#8B5CF6">
    
    <!-- Styles -->
    <link rel="stylesheet" href="auth.css">
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="student-dashboard.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/student-header.php'; ?>

    <!-- Sidebar -->
    <?php include 'includes/student-sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Profile Header Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <h1 class="welcome-title">
                    <span class="greeting">👤 ملفي الشخصي</span>
                    <span class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></span>
                </h1>
                <p class="welcome-subtitle">إدارة معلوماتك الشخصية وإعدادات الحساب</p>
                <div class="welcome-actions">
                    <button class="btn btn-primary" onclick="savePersonalInfo()">
                        <i class="fas fa-save"></i>
                        حفظ التغييرات
                    </button>
                    <button class="btn btn-outline" onclick="changePassword()">
                        <i class="fas fa-key"></i>
                        تغيير كلمة المرور
                    </button>
                </div>
            </div>
            <div class="welcome-illustration">
                <div class="illustration-circle">
                    <i class="fas fa-user-circle"></i>
                </div>
            </div>
        </div>

        <!-- Profile Content Grid -->
        <div class="content-grid">
            <!-- Personal Information Section -->
            <div class="content-section profile-section" data-aos="fade-up" data-aos-delay="100">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i>
                        المعلومات الشخصية
                    </h2>
                </div>
                
                <form class="profile-form" id="personalInfoForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">الاسم الكامل</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($currentUser['name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">البريد الإلكتروني</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">رقم الهاتف</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="birth_date">تاريخ الميلاد</label>
                            <input type="date" id="birth_date" name="birth_date" value="<?php echo $currentUser['birth_date'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">نبذة شخصية</label>
                        <textarea id="bio" name="bio" rows="4" placeholder="اكتب نبذة عن نفسك..."><?php echo htmlspecialchars($currentUser['bio'] ?? ''); ?></textarea>
                    </div>
                </form>
            </div>

            <!-- Change Password Section -->
            <div class="content-section password-section" data-aos="fade-up" data-aos-delay="200">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-key"></i>
                        تغيير كلمة المرور
                    </h2>
                </div>
                
                <form class="profile-form" id="passwordForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="current_password">كلمة المرور الحالية</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">كلمة المرور الجديدة</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">تأكيد كلمة المرور</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="student-dashboard.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

        // Profile functions
        function savePersonalInfo() {
            const form = document.getElementById('personalInfoForm');
            const formData = new FormData(form);
            formData.append('form_type', 'personal_info');
            
            fetch('ajax/update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('تم حفظ المعلومات بنجاح', 'success');
                } else {
                    showNotification(data.error || 'حدث خطأ أثناء الحفظ', 'error');
                }
            })
            .catch(error => {
                showNotification('حدث خطأ في الاتصال', 'error');
            });
        }

        function changePassword() {
            const form = document.getElementById('passwordForm');
            const formData = new FormData(form);
            formData.append('form_type', 'password');
            
            if (formData.get('new_password') !== formData.get('confirm_password')) {
                showNotification('كلمة المرور الجديدة غير متطابقة', 'error');
                return;
            }
            
            fetch('ajax/update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('تم تغيير كلمة المرور بنجاح', 'success');
                    form.reset();
                } else {
                    showNotification(data.error || 'حدث خطأ أثناء تغيير كلمة المرور', 'error');
                }
            })
            .catch(error => {
                showNotification('حدث خطأ في الاتصال', 'error');
            });
        }

        function showNotification(message, type) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            // Add to page
            document.body.appendChild(notification);
            
            // Show notification
            setTimeout(() => notification.classList.add('show'), 100);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
    </script>

    <!-- Profile Styles -->
    <style>
        /* Profile Form Styles */
        .profile-form {
            margin-top: 1.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group textarea {
            padding: 0.875rem 1rem;
            border: 2px solid rgba(139, 92, 246, 0.1);
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
            transform: translateY(-2px);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* Notification Styles */
        .notification {
            position: fixed;
            top: 100px;
            right: 2rem;
            background: white;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            box-shadow: 0 10px 30px rgba(139, 92, 246, 0.2);
            border: 1px solid rgba(139, 92, 246, 0.1);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 10000;
            transform: translateX(400px);
            opacity: 0;
            transition: all 0.3s ease;
        }

        .notification.show {
            transform: translateX(0);
            opacity: 1;
        }

        .notification-success {
            border-left: 4px solid var(--success-color);
        }

        .notification-success i {
            color: var(--success-color);
        }

        .notification-error {
            border-left: 4px solid var(--danger-color);
        }

        .notification-error i {
            color: var(--danger-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .notification {
                right: 1rem;
                left: 1rem;
                transform: translateY(-100px);
            }
            
            .notification.show {
                transform: translateY(0);
            }
        }
    </style>
</body>
</html>
