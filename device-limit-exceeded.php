<?php
/**
 * صفحة تحذير تجاوز حد الأجهزة
 * Device Limit Exceeded Warning Page
 */

session_start();
require_once 'config/database.php';

// التحقق من وجود رسالة خطأ في الجلسة
$errorMessage = $_SESSION['device_limit_error'] ?? 'تم الوصول للحد الأقصى من الأجهزة المسموح بها';
$supportContact = $_SESSION['support_contact'] ?? 'الدعم الفني';

// مسح رسالة الخطأ من الجلسة
unset($_SESSION['device_limit_error']);
unset($_SESSION['support_contact']);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تجاوز حد الأجهزة - منصة معلم الكيمياء</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        /* متغيرات الألوان متوافقة مع التصميم العام */
        :root {
            --primary: #006666;
            --primary-light: #20B2AA;
            --primary-dark: #004d4d;
            --secondary: #B8860B;
            --secondary-light: #DAA520;
            --secondary-dark: #8B7500;
            --accent: #12d4c8;
            --warning: #ff6b6b;
            --success: #4CAF50;
            --text: #2c3e50;
            --text-secondary: #7f8c8d;
            --surface: rgba(255, 255, 255, 0.95);
            --surface-alt: #f8f9fa;
            --border: rgba(0, 102, 102, 0.15);
            --shadow: 0 20px 40px rgba(0, 102, 102, 0.1);
        }

        /* الوضع الداكن */
        [data-theme="dark"] {
            --primary: #12d4c8;
            --primary-light: #48D1CC;
            --primary-dark: #0aa0a0;
            --secondary: #DAA520;
            --secondary-light: #FFD700;
            --secondary-dark: #B8860B;
            --accent: #48D1CC;
            --text: #e7eef7;
            --text-secondary: #b8c4d6;
            --surface: rgba(26, 32, 44, 0.95);
            --surface-alt: rgba(20, 25, 34, 0.9);
            --border: rgba(18, 212, 200, 0.2);
            --shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        body {
            font-family: 'Cairo', 'Tajawal', sans-serif;
            color: var(--text);
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        /* خلفية مموهة للنافذة المنبثقة */
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                linear-gradient(135deg, 
                    rgba(0, 102, 102, 0.9) 0%, 
                    rgba(184, 134, 11, 0.8) 50%,
                    rgba(0, 102, 102, 0.9) 100%),
                radial-gradient(circle at 30% 40%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 70% 60%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
            backdrop-filter: blur(20px);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: backdropFadeIn 0.5s ease-out;
        }

        @keyframes backdropFadeIn {
            from {
                opacity: 0;
                backdrop-filter: blur(0px);
            }
            to {
                opacity: 1;
                backdrop-filter: blur(20px);
            }
        }

        /* تأثير الجسيمات المتحركة */
        .modal-backdrop::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 40% 60%, rgba(255, 255, 255, 0.06) 0%, transparent 50%),
                radial-gradient(circle at 60% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 30% 80%, rgba(255, 255, 255, 0.07) 0%, transparent 50%);
            animation: floatParticles 12s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes floatParticles {
            0%, 100% { 
                opacity: 0.4;
                transform: translateY(0px) scale(1) rotate(0deg);
            }
            25% { 
                opacity: 0.7;
                transform: translateY(-15px) scale(1.05) rotate(90deg);
            }
            50% { 
                opacity: 0.8;
                transform: translateY(-25px) scale(1.1) rotate(180deg);
            }
            75% { 
                opacity: 0.6;
                transform: translateY(-10px) scale(1.02) rotate(270deg);
            }
        }
        
        /* النافذة المنبثقة الرئيسية */
        .modal-dialog {
            background: var(--surface);
            backdrop-filter: blur(30px);
            border-radius: 28px;
            box-shadow: 
                0 30px 80px rgba(0, 102, 102, 0.3),
                0 10px 40px rgba(0, 0, 0, 0.2),
                inset 0 1px rgba(255, 255, 255, 0.1);
            border: 2px solid var(--border);
            padding: 0;
            max-width: 650px;
            width: 90%;
            max-height: 90vh;
            position: relative;
            overflow: hidden;
            transform: scale(0.7) translateY(50px);
            animation: modalSlideIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes modalSlideIn {
            to {
                transform: scale(1) translateY(0);
            }
        }

        /* تأثير الإضاءة المتحركة */
        .modal-dialog::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: conic-gradient(from 0deg, 
                var(--primary), 
                var(--secondary), 
                var(--primary), 
                var(--secondary));
            border-radius: 30px;
            z-index: -1;
            animation: rotateBorder 4s linear infinite;
        }

        @keyframes rotateBorder {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* محتوى النافذة */
        .modal-content {
            position: relative;
            z-index: 1;
            padding: 50px;
            text-align: center;
            background: var(--surface);
            border-radius: 26px;
        }

        /* تأثير الشعاع المتحرك */
        .modal-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.1), 
                transparent);
            transition: left 1s ease;
            border-radius: 26px;
        }

        .modal-dialog:hover .modal-content::before {
            left: 100%;
        }

        /* رأس النافذة */
        .modal-header {
            position: relative;
            margin-bottom: 30px;
        }

        .modal-close {
            position: absolute;
            top: -35px;
            right: -35px;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid var(--border);
            border-radius: 50%;
            color: var(--text);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .modal-close:hover {
            background: rgba(255, 107, 107, 0.2);
            transform: scale(1.1) rotate(90deg);
            border-color: #ff6b6b;
        }
        
        .warning-icon {
            font-size: 5rem;
            color: var(--warning);
            margin-bottom: 25px;
            animation: pulse 2.5s infinite;
            filter: drop-shadow(0 0 20px rgba(255, 107, 107, 0.3));
        }
        
        @keyframes pulse {
            0% { 
                transform: scale(1);
                filter: drop-shadow(0 0 20px rgba(255, 107, 107, 0.3));
            }
            50% { 
                transform: scale(1.1);
                filter: drop-shadow(0 0 30px rgba(255, 107, 107, 0.5));
            }
            100% { 
                transform: scale(1);
                filter: drop-shadow(0 0 20px rgba(255, 107, 107, 0.3));
            }
        }
        
        .warning-title {
            color: var(--text);
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 25px;
            background: linear-gradient(135deg, var(--text), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .warning-message {
            color: var(--text-secondary);
            font-size: 1.2rem;
            line-height: 1.7;
            margin-bottom: 35px;
        }
        
        .contact-info {
            background: var(--surface-alt);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid var(--border);
            padding: 25px;
            margin: 25px 0;
            box-shadow: 0 10px 25px rgba(0, 102, 102, 0.08);
        }
        
        .contact-info h5 {
            color: var(--text);
            margin-bottom: 20px;
            font-size: 1.3rem;
            font-weight: 700;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 15px 0;
            color: var(--text-secondary);
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .contact-item:hover {
            color: var(--primary);
            transform: translateY(-2px);
        }
        
        .contact-item i {
            margin-left: 12px;
            color: var(--primary);
            font-size: 1.2rem;
        }
        
        .btn-back {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            border-radius: 30px;
            padding: 15px 35px;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 25px rgba(0, 102, 102, 0.3);
        }
        
        .btn-back:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 15px 35px rgba(0, 102, 102, 0.4);
            color: white;
        }
        
        .device-tips {
            background: linear-gradient(145deg, var(--surface-alt), rgba(18, 212, 200, 0.05));
            border-radius: 16px;
            border: 1px solid var(--border);
            padding: 25px;
            margin: 25px 0;
            text-align: right;
            box-shadow: 0 10px 25px rgba(0, 102, 102, 0.08);
        }
        
        .device-tips h6 {
            color: var(--primary);
            margin-bottom: 20px;
            font-size: 1.2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .device-tips ul {
            list-style: none;
            padding: 0;
        }
        
        .device-tips li {
            margin: 12px 0;
            color: var(--text-secondary);
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .device-tips li:hover {
            color: var(--text);
            transform: translateX(-5px);
        }
        
        .device-tips li i {
            color: var(--primary);
            font-size: 1.1rem;
        }

        /* تحسينات للوضع الداكن */
        [data-theme="dark"] .modal-backdrop {
            background: 
                linear-gradient(135deg, 
                    rgba(18, 212, 200, 0.9) 0%, 
                    rgba(218, 165, 32, 0.8) 50%,
                    rgba(18, 212, 200, 0.9) 100%),
                radial-gradient(circle at 30% 40%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 70% 60%, rgba(255, 255, 255, 0.03) 0%, transparent 50%);
        }

        [data-theme="dark"] .modal-dialog {
            background: linear-gradient(145deg, rgba(26,32,44,0.95), rgba(20,25,34,0.9));
            box-shadow: 
                0 30px 80px rgba(18, 212, 200, 0.3),
                0 10px 40px rgba(0, 0, 0, 0.5),
                inset 0 1px rgba(255,255,255,0.05);
            border-color: rgba(18, 212, 200, 0.3);
        }

        [data-theme="dark"] .modal-content {
            background: linear-gradient(145deg, rgba(26,32,44,0.95), rgba(20,25,34,0.9));
        }

        [data-theme="dark"] .contact-info,
        [data-theme="dark"] .device-tips {
            background: linear-gradient(145deg, rgba(20,25,34,0.9), rgba(26,32,44,0.85));
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            border-color: rgba(18, 212, 200, 0.2);
        }

        [data-theme="dark"] .modal-close {
            background: rgba(20, 25, 34, 0.8);
            border-color: rgba(18, 212, 200, 0.3);
            color: var(--accent);
        }

        [data-theme="dark"] .modal-close:hover {
            background: rgba(255, 107, 107, 0.2);
            border-color: #ff6b6b;
            box-shadow: 0 0 20px rgba(255, 107, 107, 0.3);
        }

        /* تأثيرات متقدمة للأزرار */
        .btn-back {
            position: relative;
            overflow: hidden;
        }

        .btn-back::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.2), 
                transparent);
            transition: left 0.6s ease;
        }

        .btn-back:hover::before {
            left: 100%;
        }

        /* تحسين للشاشات الصغيرة */
        @media (max-width: 768px) {
            .warning-container {
                padding: 30px 20px;
                margin: 10px;
            }
            
            .warning-title {
                font-size: 1.8rem;
            }
            
            .warning-message {
                font-size: 1.1rem;
            }
        }

        /* تحسين زر تبديل الوضع */
        .theme-toggle-fixed {
            color: var(--text) !important;
            background: var(--surface) !important;
            border: 1px solid var(--border) !important;
        }

        .theme-toggle-fixed:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 6px 20px rgba(0,102,102,0.2);
            background: var(--surface-alt) !important;
        }

        [data-theme="dark"] .theme-toggle-fixed {
            background: var(--surface) !important;
            border-color: var(--border) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        [data-theme="dark"] .theme-toggle-fixed:hover {
            box-shadow: 0 6px 20px rgba(18,212,200,0.3);
        }
    </style>
</head>
<body>
    <div class="modal-backdrop" onclick="closeModal(event)">
        <div class="modal-dialog" onclick="event.stopPropagation()">
            <!-- زر الإغلاق -->
            <button class="modal-close" onclick="closeModal()" aria-label="إغلاق">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="modal-content">
                <div class="modal-header">
                    <div class="warning-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h1 class="warning-title">تجاوز حد الأجهزة المسموح</h1>
                </div>
                
                <p class="warning-message">
                    <?= htmlspecialchars($errorMessage) ?>
                </p>
        
        <div class="device-tips">
            <h6><i class="fas fa-lightbulb"></i> نصائح مهمة</h6>
            <ul>
                <li><i class="fas fa-check"></i> كل طالب مسموح له بجهاز واحد فقط افتراضياً</li>
                <li><i class="fas fa-check"></i> يمكن تغيير الجهاز بالتواصل مع الدعم الفني</li>
                <li><i class="fas fa-check"></i> الحساب محمي لضمان أمان المحتوى التعليمي</li>
                <li><i class="fas fa-check"></i> يمكن زيادة عدد الأجهزة بموافقة الإدارة</li>
            </ul>
        </div>
        <div class="mt-4">
            <a href="login.php" class="btn btn-back">
                <i class="fas fa-arrow-right"></i>
                العودة لتسجيل الدخول
            </a>
        </div>
        
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt"></i>
                        هذا النظام يحمي المحتوى التعليمي ويضمن الاستخدام العادل للمنصة
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- زر تبديل الوضع -->
    <button class="theme-toggle-fixed" type="button" data-theme-toggle aria-label="تبديل الوضع" 
            style="position: fixed; top: 20px; right: 20px; z-index: 1000; 
                   background: var(--surface); border: 1px solid var(--border); 
                   border-radius: 12px; padding: 12px; cursor: pointer; 
                   box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
                   transition: all 0.3s ease;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="12" r="5" stroke="currentColor" stroke-width="2"/>
            <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" stroke="currentColor" stroke-width="2"/>
        </svg>
    </button>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="theme.js"></script>
    
    <script>
        // تحكم في النافذة المنبثقة
        function closeModal(event) {
            if (event && event.target !== event.currentTarget) return;
            
            const modal = document.querySelector('.modal-backdrop');
            const dialog = document.querySelector('.modal-dialog');
            
            // تأثير الإغلاق
            dialog.style.animation = 'modalSlideOut 0.4s cubic-bezier(0.55, 0.055, 0.675, 0.19) forwards';
            modal.style.animation = 'backdropFadeOut 0.5s ease-out forwards';
            
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 400);
        }
        
        // إضافة تأثيرات الإغلاق إلى CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes modalSlideOut {
                to {
                    transform: scale(0.7) translateY(50px);
                    opacity: 0;
                }
            }
            
            @keyframes backdropFadeOut {
                to {
                    opacity: 0;
                    backdrop-filter: blur(0px);
                }
            }
        `;
        document.head.appendChild(style);
        
        // إغلاق بمفتاح Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
        
        // تأثيرات تفاعلية إضافية
        document.addEventListener('DOMContentLoaded', function() {
            const warningIcon = document.querySelector('.warning-icon');
            const modalDialog = document.querySelector('.modal-dialog');
            
            // تأثير نبضة للأيقونة
            setInterval(() => {
                warningIcon.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    warningIcon.style.transform = 'scale(1)';
                }, 200);
            }, 3000);
            
            // تأثير اهتزاز خفيف للنافذة
            setTimeout(() => {
                modalDialog.style.animation += ', modalShake 0.5s ease-in-out';
            }, 1000);
        });
        
        // إضافة تأثير الاهتزاز
        const shakeStyle = document.createElement('style');
        shakeStyle.textContent = `
            @keyframes modalShake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
        `;
        document.head.appendChild(shakeStyle);
    </script>
    
    <!-- WhatsApp Floating Button -->
    <div style="position: fixed; bottom: 20px; left: 20px; z-index: 1000;">
        <a href="https://wa.me/201024620906?text=مرحباً، أحتاج مساعدة في تسجيل الدخول - تجاوز حد الأجهزة" 
           target="_blank" 
           style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;
                  background: linear-gradient(135deg, #25D366, #128C7E); 
                  border-radius: 50%; color: white; text-decoration: none;
                  box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4);
                  transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                  border: none;"
           onmouseover="this.style.transform='translateY(-3px) scale(1.1)'; this.style.boxShadow='0 12px 35px rgba(37, 211, 102, 0.6)';"
           onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 8px 25px rgba(37, 211, 102, 0.4)';">
            <i class="fab fa-whatsapp" style="font-size: 24px;"></i>
        </a>
    </div>
</body>
</html>
