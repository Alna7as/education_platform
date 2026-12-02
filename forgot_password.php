<?php
/**
 * صفحة استعادة كلمة المرور عبر واتساب
 * يكتب المستخدم رقم هاتفه ثم نفتح محادثة واتساب مع دعم المنصة برسالة جاهزة
 */

require_once 'config/config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'استعادة كلمة المرور - ' . APP_NAME;
$pageDescription = 'اكتب رقم هاتفك وسنساعدك عبر واتساب على استعادة كلمة المرور';

ob_start();
?>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Cairo', sans-serif; direction: rtl; text-align: right;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh; color: white; overflow-x: hidden;
        }
        .main-container { display: flex; min-height: 100vh; position: relative; }
        .left-side { flex: 1; display: flex; align-items: center; justify-content: center; padding: 40px; background: rgba(26, 26, 46, 0.9); backdrop-filter: blur(10px); position: relative; }
        .right-side { flex: 1; background: linear-gradient(135deg, #8b5cf6, #a855f7); display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; }
        .right-side::before { content: ''; position: absolute; inset: 0; background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>'); opacity: 0.3; }
        .illustration { max-width: 80%; height: auto; z-index: 2; position: relative; }
        .login-form-container { width: 100%; max-width: 400px; padding: 40px; background: rgba(255, 255, 255, 0.05); border-radius: 20px; backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3); }
        .login-title { text-align: center; margin-bottom: 30px; }
        .login-title h1 { font-size: 32px; font-weight: 700; color: #a855f7; margin-bottom: 12px; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3); }
        .login-title p { font-size: 16px; color: #cbd5e1; line-height: 1.6; font-weight: 400; }
        .form-group { margin-bottom: 25px; }
        .input-wrapper { position: relative; }
        .form-input { width: 100%; padding: 16px 20px 16px 50px; border: 2px solid rgba(255, 255, 255, 0.2); border-radius: 12px; background: rgba(255, 255, 255, 0.1); color: white; font-size: 16px; font-family: 'Cairo', sans-serif; transition: all 0.3s ease; backdrop-filter: blur(10px); }
        .form-input::placeholder { color: #94a3b8; }
        .form-input:focus { outline: none; border-color: #a855f7; background: rgba(255, 255, 255, 0.15); box-shadow: 0 0 0 4px rgba(168, 85, 247, 0.2); transform: translateY(-2px); }
        .input-icon { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 18px; transition: color 0.3s ease; }
        .form-input:focus + .input-icon { color: #a855f7; }
        .login-btn { width: 100%; padding: 16px; background: linear-gradient(135deg, #25d366, #1fa855); color: white; border: none; border-radius: 12px; font-size: 16px; font-weight: 700; cursor: pointer; transition: all 0.3s ease; margin-bottom: 10px; box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3); position: relative; overflow: hidden; }
        .login-btn::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: left 0.5s ease; }
        .login-btn:hover::before { left: 100%; }
        .login-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4); }
        .form-links { text-align: center; }
        .form-links a { color: #a855f7; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.3s ease; display: inline-block; margin: 0 10px; padding: 8px 12px; border-radius: 8px; }
        .form-links a:hover { background: rgba(168, 85, 247, 0.1); color: #c084fc; }
        .hint { font-size: 13px; color: #cbd5e1; margin-top: 8px; line-height: 1.6; }
        .error-message { background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.3); color: #fecaca; padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 10px; backdrop-filter: blur(10px); display: none; }
        @media (max-width: 768px) { .main-container { flex-direction: column; } .left-side { order: 2; padding: 20px; } .right-side { order: 1; min-height: 300px; padding: 20px; } .illustration { max-width: 200px; } .login-title h1 { font-size: 26px; } }
        @media (max-width: 480px) { .login-form-container { padding: 30px 20px; } }
    </style>

    <div class="main-container">
        <div class="left-side">
            <div class="login-form-container">
                <div class="login-title">
                    <h1>استعادة كلمة المرور</h1>
                    <p>اكتب رقم هاتفك ثم اضغط إرسال لفتح محادثة واتساب مع الدعم</p>
                </div>

                <div id="errorBox" class="error-message">رجاءً أدخل رقم هاتف صحيح يبدأ بـ 01 ويتكون من 11 رقمًا.</div>

                <form id="forgotForm">
                    <div class="form-group">
                        <div class="input-wrapper">
                            <input type="tel" id="phone" class="form-input" placeholder="رقم الهاتف" autocomplete="tel" required>
                            <i class="fas fa-phone input-icon"></i>
                        </div>
                        <div class="hint">مثال: 01xxxxxxxxx — سيتم إرسال طلبك للدعم على واتساب</div>
                    </div>

                    <button type="submit" class="login-btn">إرسال عبر واتساب</button>
                </form>

                <div class="form-links">
                    <a href="login.php">العودة إلى تسجيل الدخول</a>
                    <a href="register.php">إنشاء حساب جديد</a>
                </div>
            </div>
        </div>

        <div class="right-side">
            <img src="forgot.png" alt="استعادة كلمة المرور" class="illustration">
        </div>
    </div>

<?php
$pageContent = ob_get_clean();
include 'includes/header.php';
?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('forgotForm');
        const phoneInput = document.getElementById('phone');
        const errorBox = document.getElementById('errorBox');

        function normalizeDigits(value) {
            return value.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[^0-9]/g, '');
        }

        function isValidEgyptPhone(p) {
            const digits = p.replace(/\D/g, '');
            return /^01[0-9]{9}$/.test(digits);
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            let phone = normalizeDigits(phoneInput.value.trim());

            if (!isValidEgyptPhone(phone)) {
                errorBox.style.display = 'block';
                phoneInput.style.borderColor = '#ef4444';
                setTimeout(() => { phoneInput.style.borderColor = 'rgba(255, 255, 255, 0.2)'; }, 1200);
                return;
            } else {
                errorBox.style.display = 'none';
            }

            const support = '<?php echo defined('SUPPORT_WHATSAPP') ? SUPPORT_WHATSAPP : ''; ?>';
            if (!support) {
                alert('رقم دعم واتساب غير مُعد. يرجى التواصل مع الإدارة.');
                return;
            }

            const msg = `مرحباً، نسيت كلمة المرور وأحتاج لاستعادتها.\nرقم هاتفي: ${phone}`;
            const url = `https://wa.me/${support}?text=${encodeURIComponent(msg)}`;

            window.open(url, '_blank');
        });
    });
</script>


