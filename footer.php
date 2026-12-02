<?php
/**
 * ملف الفوتر - منصة الخبير للكيمياء
 * Footer File - Chemistry Expert Platform
 * تصميم مطابق للصورة المعروضة
 */
?>

<style>
/* ===== أنماط الـ Waves مع تأثيرات بصرية متقدمة ===== */
.waves-section {
    position: relative;
    width: 100%;
    height: 80px;
    overflow: hidden;
    background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
    margin-top: 50px;
}

/* تأثيرات Particle في الخلفية */
.waves-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 200%;
    height: 100%;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120' preserveAspectRatio='none'%3E%3Cpath d='M985.66,92.83C906.67,72,823.78,31,743.84,14.19c-82.26-17.34-168.06-16.33-250.45.39-57.84,11.73-114,31.07-172,41.86A600.21,600.21,0,0,1,0,27.35V120H1200V95.8C1132.19,118.92,1055.71,111.31,985.66,92.83Z' fill='%23ffffff' fill-opacity='0.15'/%3E%3C/svg%3E") repeat-x;
    animation: wave 15s linear infinite;
}

.waves-section::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 200%;
    height: 100%;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120' preserveAspectRatio='none'%3E%3Cpath d='M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z' fill='%23ffffff' fill-opacity='0.1'/%3E%3C/svg%3E") repeat-x;
    animation: wave 12s linear infinite reverse, parallax 25s ease-in-out infinite reverse;
}

@keyframes wave {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

/* ===== أنماط الفوتر المطابق للتصميم ===== */
.site-footer {
    background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
    color: #ffffff;
    padding: 40px 0 20px;
    margin-top: 0;
    direction: rtl;
    font-family: 'Cairo', 'Noto Kufi Arabic', 'Arial', sans-serif;
    position: relative;
}

/* الحاوي الرئيسي */
.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* ===== القسم العلوي: العنوان والسوشيال ميديا ===== */
.footer-top-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

/* العنوان الرئيسي مع تأثيرات */
.footer-main-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: #ffffff;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
    position: relative;
    animation: titleGlow 3s ease-in-out infinite alternate;
}

.footer-main-title::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    opacity: 0;
    animation: titleShimmer 4s ease-in-out infinite;
}

@keyframes titleGlow {
    0% { text-shadow: 1px 1px 2px rgba(0,0,0,0.3), 0 0 10px rgba(255, 255, 255, 0.2); }
    100% { text-shadow: 1px 1px 2px rgba(0,0,0,0.3), 0 0 20px rgba(255, 255, 255, 0.4); }
}

@keyframes titleShimmer {
    0% { transform: translateX(-100%); opacity: 0; }
    50% { opacity: 1; }
    100% { transform: translateX(100%); opacity: 0; }
}

/* قسم السوشيال ميديا */
.footer-social-section {
    text-align: center;
}

.footer-social-header {
    font-size: 1.1rem;
    font-weight: 600;
    color: #ffffff;
    margin-bottom: 15px;
}

.footer-social {
    display: flex;
    justify-content: center;
    gap: 15px;
}

.social-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    color: #ffffff;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.social-icon:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-2px);
}

.social-icon svg {
    width: 20px;
    height: 20px;
}

/* ===== القسم السفلي: حقوق النشر والروابط ===== */
.footer-bottom-section {
    text-align: center;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 20px;
}

/* حقوق النشر */
.copyright {
    color: #e5e7eb;
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 15px;
}

/* روابط السياسات */
.footer-links {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.footer-link {
    color: #e5e7eb;
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.footer-link:hover {
    color: #ffffff;
    text-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
}

/* ===== قسم الشعارات ===== */
.footer-logos {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 20px;
}

.footer-logo-img {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
    border: 3px solid rgba(255, 255, 255, 0.4);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    background: rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: bold;
    color: #ffffff;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    position: relative;
    overflow: hidden;
}

/* تأثير Morphing للشعارات */
.footer-logo-img::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
    opacity: 0;
    transition: all 0.4s ease;
    border-radius: 12px;
}

.footer-logo-img::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.3) 0%, transparent 70%);
    transition: all 0.4s ease;
    transform: translate(-50%, -50%);
    border-radius: 50%;
}

.footer-logo-img:hover {
    border-color: rgba(255, 255, 255, 0.8);
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4), 0 0 30px rgba(255, 255, 255, 0.3);
    background: rgba(255, 255, 255, 0.2);
}

.footer-logo-img:hover::before {
    opacity: 1;
    animation: shimmer 1.5s ease-in-out infinite;
}

.footer-logo-img:hover::after {
    width: 100px;
    height: 100px;
    animation: pulse 1s ease-in-out infinite;
}

.footer-logo-img:hover img {
    filter: brightness(1.2) contrast(1.2) saturate(1.2);
    transform: scale(1.1);
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

@keyframes pulse {
    0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.3; }
    50% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.6; }
}

/* ===== التجاوب للشاشات الصغيرة ===== */
@media (max-width: 768px) {
    .waves-section {
        height: 60px;
        margin-top: 40px;
    }
    
    .site-footer {
        padding: 30px 0 15px;
    }
    
    .footer-container {
        padding: 0 15px;
    }
    
    .footer-top-section {
        flex-direction: column;
        text-align: center;
        gap: 25px;
    }
    
    .footer-main-title {
        font-size: 1.5rem;
    }
    
    .footer-social-header {
        font-size: 1rem;
    }
    
    .footer-social {
        gap: 12px;
    }
    
    .social-icon {
        width: 35px;
        height: 35px;
    }
    
    .social-icon svg {
        width: 18px;
        height: 18px;
    }
    
    .footer-links {
        gap: 15px;
    }
    
    .footer-logos {
        gap: 15px;
    }
    
    .footer-logo-img {
        width: 70px;
        height: 70px;
        font-size: 1.8rem;
    }
}

@media (max-width: 480px) {
    .waves-section {
        height: 50px;
        margin-top: 30px;
    }
    
    .footer-main-title {
        font-size: 1.3rem;
    }
    
    .footer-social-header {
        font-size: 0.95rem;
    }
    
    .footer-social {
        gap: 10px;
    }
    
    .social-icon {
        width: 32px;
        height: 32px;
    }
    
    .social-icon svg {
        width: 16px;
        height: 16px;
    }
    
    .footer-links {
        flex-direction: column;
        gap: 10px;
    }
    
    .footer-logos {
        gap: 12px;
    }
    
    .footer-logo-img {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
    }
}
</style>

<!-- قسم الـ Waves مع تأثيرات Particle -->
<div class="waves-section">
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>
</div>

	<footer class="site-footer">
    <div class="footer-container">
        <!-- القسم العلوي: العنوان والسوشيال ميديا -->
        <div class="footer-top-section">
            <!-- العنوان الرئيسي -->
            <div class="footer-main-title">
م/حسين سعد			</div>
			
            <!-- قسم السوشيال ميديا -->
            <div class="footer-social-section">
                <div class="footer-social-header">تابعنا على السوشيال ميديا</div>
			<div class="footer-social">
                    <a href="#" class="social-icon" title="إنستغرام">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
					</svg>
				</a>
				<a href="https://youtube.com/@ahmedshaban6857?si=Cv089NSctW_Te9PH" class="social-icon" title="يوتيوب">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
						<path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
					</svg>
				</a>
                    <a href="https://www.facebook.com/share/17LaTdogKq/" class="social-icon" title="فيسبوك">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
					</svg>
				</a>
                </div>
            </div>
			</div>
			
        <!-- القسم السفلي: حقوق النشر والروابط -->
        <div class="footer-bottom-section">
            <!-- حقوق النشر -->
            <p class="copyright">© <?php echo date("Y"); ?> أ. احمد شعبان . تم انشاء المنصة لتكون بجانبك في التعليم .</p>
            
            <!-- روابط السياسات -->
				<!-- <div class="footer-links">
					<a href="#" class="footer-link">سياسة الخصوصية</a>
					<a href="#" class="footer-link">شروط الاستخدام</a>
					<a href="#" class="footer-link">التعليمات</a>
				</div>	 -->
            
            <!-- الشعارات -->
            <div class="footer-logos">
                <div class="footer-logo-img" onclick="window.open('https://wa.me/201024620906', '_blank')" title="تواصل مع المطور عبر واتساب">
                    <img src="assets/image/alnahas.png" alt="يوسف النحاس - مطور الواجهة" style="width: 100%; height: 100%; object-fit: contain; border-radius: 9px; background: rgba(255,255,255,0.1); filter: brightness(1.1) contrast(1.1) saturate(1.1);">
                </div>
                <div class="footer-logo-img" onclick="window.open('https://wa.me/201128081520', '_blank')" title="تواصل مع المطور عبر واتساب">
                    <img src="assets/image/mustafa.jpg" alt="مصطفى عبد اللاه - مطور الخلفية" style="width: 100%; height: 100%; object-fit: cover; border-radius: 9px; filter: brightness(1.1) contrast(1.1) saturate(1.1);">
                </div>
				</div>
			</div>
		</div>
	</footer>

<!-- إضافة خط Cairo -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">