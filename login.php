<?php
/**
 * صفحة تسجيل الدخول - تصميم Glassmorphism مبتكر
 * Login Page - Innovative Glassmorphism Design
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';

// التحقق من تسجيل الدخول المسبق
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

// الحصول على رسائل الخطأ من الجلسة
$login_errors = $_SESSION['login_errors'] ?? [];
$login_email = $_SESSION['login_email'] ?? '';

// مسح رسائل الخطأ من الجلسة
unset($_SESSION['login_errors'], $_SESSION['login_email']);

// متغيرات الصفحة
$pageTitle = 'تسجيل الدخول - ' . APP_NAME;
$pageDescription = 'سجل دخولك إلى منصة تعليم الرياضيات التفاعلية';

// بدء الـ output buffering لالتقاط المحتوى
ob_start();
?>
    
    <!-- Page-specific styles -->
    <style>
        /* إعدادات أساسية */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', sans-serif;
            direction: rtl;
            text-align: right;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: white;
            overflow-x: hidden;
        }

        /* الحاوي الرئيسي */
        .main-container {
            display: flex;
            min-height: 100vh;
            position: relative;
        }

        /* الجانب الأيسر - الفورم */
        .left-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: rgba(26, 26, 46, 0.9);
            backdrop-filter: blur(10px);
            position: relative;
        }

        /* الجانب الأيمن - الصورة */
        .right-side {
            flex: 1;
            background: linear-gradient(135deg, #8b5cf6, #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .right-side::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        .illustration {
            max-width: 80%;
            height: auto;
            z-index: 2;
            position: relative;
        }

        /* فورم تسجيل الدخول */
        .login-form-container {
            width: 100%;
            max-width: 400px;
            padding: 40px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        /* العنوان */
        .login-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-title h1 {
            font-size: 36px;
            font-weight: 700;
            color: #a855f7;
            margin-bottom: 15px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .login-title p {
            font-size: 16px;
            color: #cbd5e1;
            line-height: 1.6;
            font-weight: 400;
        }

        /* الحقول */
        .form-group {
            margin-bottom: 25px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-input {
            width: 100%;
            padding: 16px 20px 16px 50px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 16px;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .form-input::placeholder {
            color: #94a3b8;
        }

        .form-input:focus {
            outline: none;
            border-color: #a855f7;
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 0 0 4px rgba(168, 85, 247, 0.2);
            transform: translateY(-2px);
        }

        /* أيقونات الحقول */
        .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 18px;
            transition: color 0.3s ease;
        }

        .form-input:focus + .input-icon {
            color: #a855f7;
        }

        /* زر تسجيل الدخول */
        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #8b5cf6, #a855f7);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(168, 85, 247, 0.3);
            position: relative;
            overflow: hidden;
        }

        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .login-btn:hover::before {
            left: 100%;
        }

        .login-btn:hover {
            background: linear-gradient(135deg, #a855f7, #c084fc);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(168, 85, 247, 0.4);
        }

        /* الروابط */
        .form-links {
            text-align: center;
        }

        .form-links a {
            color: #a855f7;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            margin: 0 10px;
            padding: 8px 12px;
            border-radius: 8px;
        }

        .form-links a:hover {
            background: rgba(168, 85, 247, 0.1);
            color: #c084fc;
        }

        /* سويتش الوضع الداكن/الفاتح */
        .theme-switch {
            position: absolute;
            top: 30px;
            left: 30px;
            z-index: 100;
        }

        .theme-toggle {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            padding: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .theme-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .theme-toggle i {
            color: white;
            font-size: 20px;
            transition: all 0.3s ease;
        }

        /* زر واتساب العائم */
        .whatsapp-float {
            position: fixed;
            bottom: 30px;
            left: 30px;
            z-index: 1000;
            background: #25d366;
            color: white;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4);
            transition: all 0.3s ease;
            animation: pulse 2s infinite;
        }

        .whatsapp-float:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 30px rgba(37, 211, 102, 0.6);
        }

        .whatsapp-float i {
            font-size: 24px;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(37, 211, 102, 0); }
            100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
        }

        /* رسائل الخطأ */
        .error-messages {
            margin-bottom: 20px;
        }

        .error-message {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fecaca;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 10px;
            backdrop-filter: blur(10px);
        }

        /* الوضع الفاتح */
        body.light-theme {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 50%, #cbd5e1 100%);
            color: #1e293b;
        }

        body.light-theme .left-side {
            background: rgba(255, 255, 255, 0.9);
        }

        body.light-theme .right-side {
            background: linear-gradient(135deg, #8b5cf6, #a855f7);
        }

        body.light-theme .login-form-container {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(168, 85, 247, 0.2);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        body.light-theme .login-title h1 {
            color: #8b5cf6;
        }

        body.light-theme .login-title p {
            color: #64748b;
        }

        body.light-theme .form-input {
            background: rgba(248, 250, 252, 0.8);
            border: 2px solid rgba(226, 232, 240, 0.8);
            color: #1e293b;
        }

        body.light-theme .form-input::placeholder {
            color: #64748b;
        }

        body.light-theme .form-input:focus {
            background: rgba(255, 255, 255, 0.95);
            border-color: #8b5cf6;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.2);
        }

        body.light-theme .input-icon {
            color: #64748b;
        }

        body.light-theme .form-input:focus + .input-icon {
            color: #8b5cf6;
        }

        body.light-theme .form-links a {
            color: #8b5cf6;
        }

        body.light-theme .form-links a:hover {
            background: rgba(139, 92, 246, 0.1);
            color: #7c3aed;
        }

        body.light-theme .theme-toggle {
            background: rgba(139, 92, 246, 0.1);
            border: 1px solid rgba(139, 92, 246, 0.2);
        }

        body.light-theme .theme-toggle:hover {
            background: rgba(139, 92, 246, 0.2);
        }

        body.light-theme .theme-toggle i {
            color: #8b5cf6;
        }

        body.light-theme .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #dc2626;
        }

        /* التجاوب */
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }

            .left-side {
                order: 2;
                padding: 20px;
            }

            .right-side {
                order: 1;
                min-height: 300px;
                padding: 20px;
            }

            .illustration {
                max-width: 200px;
            }

            .login-title h1 {
                font-size: 28px;
            }

            .whatsapp-float {
                bottom: 20px;
                left: 20px;
                width: 50px;
                height: 50px;
            }

            .whatsapp-float i {
                font-size: 20px;
            }
        }

        @media (max-width: 480px) {
            .login-form-container {
                padding: 30px 20px;
            }

            .theme-switch {
                top: 20px;
                left: 20px;
            }
        }
    </style>

    <!-- سويتش الوضع الداكن/الفاتح -->
    <div class="theme-switch">
        <button class="theme-toggle" onclick="toggleTheme()">
            <i class="fas fa-moon" id="themeIcon"></i>
        </button>
    </div>

    <!-- زر واتساب العائم -->
    <a href="https://wa.me/" target="_blank" class="whatsapp-float">
        <i class="fab fa-whatsapp"></i>
    </a>

    <!-- الحاوي الرئيسي -->
    <div class="main-container">
        <!-- الجانب الأيسر - الفورم -->
        <div class="left-side">
            <div class="login-form-container">
                <!-- العنوان -->
                <div class="login-title">
                    <h1>تسجيل الدخول</h1>
                    <p>ادخل على حسابك بإدخال رقم الهاتف وكلمة المرور</p>
                </div>

                <!-- رسائل الخطأ -->
                <?php if (!empty($login_errors)): ?>
                    <div class="error-messages">
                        <?php foreach ($login_errors as $error): ?>
                            <div class="error-message">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- نموذج تسجيل الدخول -->
                <form class="login-form" method="POST" action="process_login.php">
                    <!-- حقل رقم الهاتف -->
                    <div class="form-group">
                        <div class="input-wrapper">
                            <input 
                                type="tel" 
                                id="phone" 
                                name="email" 
                                class="form-input" 
                                placeholder="رقم الهاتف"
                                value="<?php echo htmlspecialchars($login_email); ?>"
                                required
                                autocomplete="tel"
                            >
                            <i class="fas fa-phone input-icon"></i>
                        </div>
                    </div>

                    <!-- حقل كلمة المرور -->
                    <div class="form-group">
                        <div class="input-wrapper">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-input" 
                                placeholder="كلمة المرور"
                                required
                                autocomplete="current-password"
                            >
                            <i class="fas fa-lock input-icon"></i>
                        </div>
                    </div>

                    <!-- زر تسجيل الدخول -->
                    <button type="submit" class="login-btn">
                        تسجيل الدخول
                    </button>
                </form>

                <!-- الروابط -->
                <div class="form-links">
                    <a href="forgot_password.php">
                        هل نسيت كلمة السر؟ اضغط هنا
                    </a>
                    <br><br>
                    <a href="register.php">
                        لا يوجد لديك حساب؟ أنشئ حسابك الآن
                    </a>
                </div>
            </div>
        </div>

        <!-- الجانب الأيمن - الصورة -->
        <div class="right-side">
            <img src="log.png" 
                 alt="تسجيل الدخول" 
                 class="illustration">
        </div>
    </div>


<?php
// التقاط المحتوى وإرساله للهيدر الموحد
$pageContent = ob_get_clean();

// تضمين الهيدر الموحد
include 'includes/header.php';
?>

<!-- JavaScript احترافي -->
<script>
    // دالة تبديل الوضع الداكن/الفاتح
    function toggleTheme() {
        const body = document.body;
        const themeIcon = document.getElementById('themeIcon');
        
        if (body.classList.contains('light-theme')) {
            // تحويل للوضع الداكن
            body.classList.remove('light-theme');
            themeIcon.className = 'fas fa-moon';
            localStorage.setItem('theme', 'dark');
        } else {
            // تحويل للوضع الفاتح
            body.classList.add('light-theme');
            themeIcon.className = 'fas fa-sun';
            localStorage.setItem('theme', 'light');
        }
    }

    // تحميل الوضع المحفوظ
    document.addEventListener('DOMContentLoaded', function() {
        const savedTheme = localStorage.getItem('theme');
        const themeIcon = document.getElementById('themeIcon');
        
        if (savedTheme === 'light') {
            document.body.classList.add('light-theme');
            themeIcon.className = 'fas fa-sun';
        }

        // تأثيرات الحقول
        const inputs = document.querySelectorAll('.form-input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // تأثير الزر
        const loginBtn = document.querySelector('.login-btn');
        if (loginBtn) {
            loginBtn.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(0) scale(0.98)';
            });
            
            loginBtn.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(-2px) scale(1)';
            });
        }

        // منع إرسال النموذج الفارغ
        const loginForm = document.querySelector('.login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                const phone = document.getElementById('phone').value.trim();
                const password = document.getElementById('password').value.trim();
                
                if (!phone || !password) {
                    e.preventDefault();
                    
                    // تأثير اهتزاز للحقول الفارغة
                    if (!phone) {
                        document.getElementById('phone').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            document.getElementById('phone').style.borderColor = 'rgba(255, 255, 255, 0.2)';
                        }, 1000);
                    }
                    
                    if (!password) {
                        document.getElementById('password').style.borderColor = '#ef4444';
                        setTimeout(() => {
                            document.getElementById('password').style.borderColor = 'rgba(255, 255, 255, 0.2)';
                        }, 1000);
                    }
                    
                    alert('يرجى ملء جميع الحقول المطلوبة');
                    return false;
                }
            });
        }

        // تأثيرات إضافية للواجهة
        const formContainer = document.querySelector('.login-form-container');
        if (formContainer) {
            formContainer.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            formContainer.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        }
    });
</script>
