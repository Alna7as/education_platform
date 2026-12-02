<?php
// تضمين ملفات الإعدادات
require_once 'config/config.php';
require_once 'config/database.php';

// تهيئة قاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// تهيئة متغيرات الأخطاء والبيانات المحفوظة
$errors = [];
$saved_data = [];

// التحقق من وجود أخطاء من المعالج
if (isset($_SESSION['registration_errors'])) {
    $errors = $_SESSION['registration_errors'];
    unset($_SESSION['registration_errors']);
}

// التحقق من وجود البيانات المحفوظة
if (isset($_SESSION['registration_data'])) {
    $saved_data = $_SESSION['registration_data'];
    unset($_SESSION['registration_data']);
}

// متغيرات الصفحة
$pageTitle = 'إنشاء حساب جديد | منصة الرياضيات';
$pageDescription = 'انضم إلى منصة الرياضيات التعليمية وابدأ رحلة التعلم والإبداع';

// بدء الـ output buffering لالتقاط المحتوى
ob_start();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo htmlspecialchars($pageTitle); ?></title>
	<meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
	<link rel="stylesheet" href="whatsapp-float.css">
	<style>
		/* الألوان الأساسية - مخصصة لمنصة الرياضيات */
		:root {
			--primary: #6C63FF;
			--primary-light: #8B7FFF;
			--primary-dark: #5A52E5;
			--secondary: #FFD700;
			--secondary-light: #FFE55C;
			--secondary-dark: #E6C200;
			--accent: #FF6B6B;
			--accent-light: #FF8E8E;
			--accent-dark: #E55555;
			--white: #FFFFFF;
			--gray-light: #F8F9FA;
			--gray-dark: #6C757D;
			--success: #28a745;
			--danger: #dc3545;
			--warning: #ffc107;
			--bg: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			--card-bg: rgba(255, 255, 255, 0.95);
			--surface: rgba(255, 255, 255, 0.9);
			--text: #2D3748;
			--text-secondary: #718096;
			--border: rgba(108, 99, 255, 0.2);
		}

		* {
			margin: 0;
			padding: 0;
			box-sizing: border-box;
		}

		body {
			font-family: \'Cairo\', \'Tajawal\', sans-serif;
			background: var(--bg);
			color: var(--text);
			min-height: 100vh;
			position: relative;
			overflow-x: hidden;
		}

		/* خلفية متحركة */
		.animated-background {
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			height: 100%;
			z-index: 1;
			overflow: hidden;
		}

		.floating-shapes {
			position: absolute;
			width: 100%;
			height: 100%;
		}

		.shape {
			position: absolute;
			border-radius: 50%;
			background: rgba(255, 255, 255, 0.1);
			animation: float 20s infinite linear;
		}

		/* أشكال رياضية إضافية */
		.shape:nth-child(7) {
			width: 40px;
			height: 40px;
			top: 15%;
			left: 50%;
			animation-delay: 3s;
			border-radius: 0;
			transform: rotate(45deg);
			background: rgba(255, 215, 0, 0.2);
		}

		.shape:nth-child(8) {
			width: 30px;
			height: 30px;
			top: 70%;
			right: 50%;
			animation-delay: 7s;
			border-radius: 0;
			background: rgba(255, 107, 107, 0.2);
		}

		.shape:nth-child(9) {
			width: 50px;
			height: 50px;
			top: 40%;
			left: 70%;
			animation-delay: 11s;
			border-radius: 0;
			transform: rotate(30deg);
			background: rgba(108, 99, 255, 0.2);
		}

		.shape:nth-child(1) {
			width: 80px;
			height: 80px;
			top: 20%;
			left: 10%;
			animation-delay: 0s;
		}

		.shape:nth-child(2) {
			width: 120px;
			height: 120px;
			top: 60%;
			right: 15%;
			animation-delay: 5s;
		}

		.shape:nth-child(3) {
			width: 60px;
			height: 60px;
			top: 80%;
			left: 20%;
			animation-delay: 10s;
		}

		.shape:nth-child(4) {
			width: 100px;
			height: 100px;
			top: 30%;
			right: 30%;
			animation-delay: 15s;
		}

		.shape:nth-child(5) {
			width: 70px;
			height: 70px;
			top: 10%;
			right: 10%;
			animation-delay: 8s;
		}

		.shape:nth-child(6) {
			width: 90px;
			height: 90px;
			bottom: 20%;
			left: 30%;
			animation-delay: 12s;
		}

		@keyframes float {
			0% { transform: translateY(0px) rotate(0deg); opacity: 0.1; }
			50% { opacity: 0.3; }
			100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
		}

		/* الحاوي الرئيسي */
		.container {
			position: relative;
			z-index: 10;
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 120px 20px 20px; /* إضافة مسافة علوية للهيدر الثابت */
		}

		/* بطاقة التسجيل */
		.register-card {
			background: var(--card-bg);
			backdrop-filter: blur(25px);
			border-radius: 32px;
			box-shadow: 
				0 32px 64px rgba(0, 0, 0, 0.12),
				0 16px 32px rgba(108, 99, 255, 0.08),
				inset 0 1px 0 rgba(255, 255, 255, 0.1);
			padding: 48px;
			width: 100%;
			max-width: 600px;
			position: relative;
			overflow: hidden;
			animation: slideInUp 0.8s ease-out;
			border: 1px solid var(--border);
		}

		.register-card::before {
			content: \'\';
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			height: 4px;
			background: linear-gradient(90deg, var(--primary), var(--secondary), var(--primary-light), var(--secondary-light));
			animation: gradientShift 3s ease-in-out infinite;
		}

		@keyframes slideInUp {
			from {
				opacity: 0;
				transform: translateY(50px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		@keyframes gradientShift {
			0%, 100% { background-position: 0% 50%; }
			50% { background-position: 100% 50%; }
		}

		/* رأس البطاقة */
		.card-header {
			text-align: center;
			margin-bottom: 30px;
		}

		.logo {
			width: 80px;
			height: 80px;
			background: linear-gradient(135deg, var(--primary), var(--secondary));
			border-radius: 50%;
			margin: 0 auto 20px;
			display: flex;
			align-items: center;
			justify-content: center;
			animation: logoPulse 2s ease-in-out infinite;
			box-shadow: 0 10px 30px rgba(108, 99, 255, 0.3);
		}

		.logo svg {
			width: 40px;
			height: 40px;
			fill: white;
		}

		@keyframes logoPulse {
			0%, 100% { transform: scale(1); }
			50% { transform: scale(1.05); }
		}

		.card-title {
			font-size: 28px;
			font-weight: 800;
			color: var(--text);
			margin-bottom: 10px;
			animation: titleFade 1s ease-out 0.3s both;
		}

		.card-subtitle {
			font-size: 16px;
			color: var(--text-secondary);
			animation: titleFade 1s ease-out 0.5s both;
		}

		@keyframes titleFade {
			from {
				opacity: 0;
				transform: translateY(20px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		/* النموذج */
		.form-group {
			margin-bottom: 25px;
			animation: formSlide 0.8s ease-out 0.7s both;
		}

		@keyframes formSlide {
			from {
				opacity: 0;
				transform: translateX(30px);
			}
			to {
				opacity: 1;
				transform: translateX(0);
			}
		}

		.input-wrapper {
			position: relative;
		}

		.form-input {
			width: 100%;
			padding: 18px 24px;
			border: 2px solid var(--border);
			border-radius: 16px;
			font-size: 16px;
			background: var(--surface);
			color: var(--text);
			transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
			font-family: inherit;
			backdrop-filter: blur(10px);
		}

		.form-input:focus {
			outline: none;
			border-color: var(--primary);
			box-shadow: 
				0 0 0 4px rgba(0, 102, 102, 0.15),
				0 8px 25px rgba(0, 102, 102, 0.1);
			transform: translateY(-3px);
			background: var(--surface);
		}

		.form-label {
			position: absolute;
			top: 15px;
			right: 20px;
			color: var(--text-secondary);
			font-size: 16px;
			transition: all 0.3s ease;
			pointer-events: none;
			display: flex;
			align-items: center;
			gap: 8px;
		}

		.form-input:focus + .form-label,
		.form-input:not(:placeholder-shown) + .form-label {
			top: -10px;
			right: 15px;
			font-size: 12px;
			color: var(--primary);
			background: var(--surface);
			padding: 0 8px;
		}

		/* تخطيط النموذج */
		.form-row {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 20px;
		}

		.form-row.full {
			grid-template-columns: 1fr;
		}

		/* زر التسجيل */
		.register-btn {
			width: 100%;
			padding: 18px;
			background: linear-gradient(135deg, var(--primary), var(--secondary));
			color: white;
			border: none;
			border-radius: 16px;
			font-size: 18px;
			font-weight: 700;
			cursor: pointer;
			transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
			position: relative;
			overflow: hidden;
			animation: buttonSlide 0.8s ease-out 1s both;
			box-shadow: 
				0 8px 25px rgba(108, 99, 255, 0.3),
				0 4px 12px rgba(0, 0, 0, 0.1);
			text-transform: uppercase;
			letter-spacing: 0.5px;
		}

		.register-btn:hover {
			transform: translateY(-3px) scale(1.02);
			box-shadow: 
				0 15px 35px rgba(108, 99, 255, 0.4),
				0 8px 20px rgba(0, 0, 0, 0.15);
			background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
		}

		.register-btn::before {
			content: \'\';
			position: absolute;
			top: 0;
			left: -100%;
			width: 100%;
			height: 100%;
			background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
			transition: left 0.5s;
		}

		.register-btn:hover::before {
			left: 100%;
		}

		.register-btn:active {
			transform: translateY(0);
		}

		@keyframes buttonSlide {
			from {
				opacity: 0;
				transform: translateY(30px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		/* رابط تسجيل الدخول */
		.login-link {
			text-align: center;
			margin-top: 25px;
			animation: linkFade 0.8s ease-out 1.2s both;
		}

		.login-link a {
			color: var(--primary);
			text-decoration: none;
			font-weight: 600;
			transition: all 0.3s ease;
		}

		.login-link a:hover {
			color: var(--accent);
			text-decoration: underline;
		}

		@keyframes linkFade {
			from {
				opacity: 0;
			}
			to {
				opacity: 1;
			}
		}

		/* رسائل الخطأ */
		.alert {
			padding: 15px;
			border-radius: 12px;
			margin-bottom: 20px;
			animation: alertSlide 0.5s ease-out;
		}

		.alert-error {
			background: rgba(220, 53, 69, 0.1);
			border: 1px solid rgba(220, 53, 69, 0.2);
			color: #721c24;
		}

		@keyframes alertSlide {
			from {
				opacity: 0;
				transform: translateY(-20px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		/* شريط التقدم */
		.progress-bar {
			position: absolute;
			top: 0;
			left: 0;
			height: 4px;
			background: linear-gradient(90deg, var(--primary), var(--secondary));
			border-radius: 24px 24px 0 0;
			animation: progressFill 2s ease-out;
		}

		@keyframes progressFill {
			from { width: 0%; }
			to { width: 100%; }
		}

		/* تصميم متجاوب */
		@media (max-width: 768px) {
			.container {
				padding: 100px 20px 20px; /* تقليل المسافة العلوية للهواتف */
			}

			.register-card {
				margin: 20px;
				padding: 30px;
				max-width: none;
			}

			.card-title {
				font-size: 24px;
			}

			.form-row {
				grid-template-columns: 1fr;
				gap: 15px;
			}
		}

		@media (max-width: 480px) {
			.container {
				padding: 80px 15px 15px; /* تقليل المسافة أكثر للهواتف الصغيرة */
			}
		}

		/* تأثيرات إضافية */
		.register-card:hover {
			transform: translateY(-8px) scale(1.02);
			box-shadow: 
				0 40px 80px rgba(0, 0, 0, 0.15),
				0 20px 40px rgba(0, 102, 102, 0.1);
			border-color: var(--accent);
		}

		.form-input:hover {
			border-color: var(--accent);
		}

		/* تنسيق select box */
		select.form-input {
			appearance: none;
			background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3e%3cpolyline points=\'6,9 12,15 18,9\'%3e%3c/polyline%3e%3c/svg%3e");
			background-repeat: no-repeat;
			background-position: left 20px center;
			background-size: 20px;
			padding-left: 50px;
		}

		select.form-input:focus {
			background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23006666\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3e%3cpolyline points=\'6,9 12,15 18,9\'%3e%3c/polyline%3e%3c/svg%3e");
		}

		/* تحسين إمكانية الوصول */
		.form-input:focus,
		.register-btn:focus {
			outline: 2px solid var(--primary);
			outline-offset: 2px;
		}

		/* حالات التحميل */
		.loading {
			position: relative;
			pointer-events: none;
		}

		.loading::after {
			content: \'\';
			position: absolute;
			top: 50%;
			left: 50%;
			width: 20px;
			height: 20px;
			margin: -10px 0 0 -10px;
			border: 2px solid rgba(255, 255, 255, 0.3);
			border-top: 2px solid white;
			border-radius: 50%;
			animation: spin 1s linear infinite;
		}

		@keyframes spin {
			0% { transform: rotate(0deg); }
			100% { transform: rotate(360deg); }
		}

		/* رسائل الخطأ المخصصة */
		.error-message {
			position: absolute;
			top: 100%;
			right: 0;
			left: 0;
			background: #ff4757;
			color: white;
			padding: 8px 12px;
			border-radius: 8px;
			font-size: 12px;
			margin-top: 4px;
			opacity: 0;
			transform: translateY(-10px);
			transition: all 0.3s ease;
			z-index: 100;
		}

		.error-message.show {
			opacity: 1;
			transform: translateY(0);
		}

		/* تحسين التسميات */
		.form-label {
			background: linear-gradient(135deg, var(--surface), rgba(255, 255, 255, 0.9));
			border-radius: 8px;
			padding: 4px 12px;
			box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
		}

		/* تأثير الموجة */
		.ripple {
			position: absolute;
			border-radius: 50%;
			background: rgba(255, 255, 255, 0.6);
			transform: scale(0);
			animation: ripple-animation 0.6s linear;
			pointer-events: none;
		}

		@keyframes ripple-animation {
			to {
				transform: scale(4);
				opacity: 0;
			}
		}

		/* Header Styles - مطابق لـ index.php */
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
		
		.header-container {
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 15px 30px;
			max-width: 1400px;
			margin: 0 auto;
			width: 100%;
			/* تأثيرات إضافية للتصميم المقصوص */
			position: relative;
		}
		
		/* تأثير الظل للهيدر المقصوص */
		.site-header::after {
			content: \'\';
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
		
		.logo-wrap {
			display: flex;
			align-items: center;
			gap: 12px;
		}
		
		.brand-name {
			font-size: 1.8rem;
			font-weight: 800;
			color: #6C63FF;
			text-decoration: none;
		}
		
		.header-cta {
			display: flex;
			align-items: center;
			gap: 15px;
		}
		
		.header-btn {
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
		
		.header-btn::before {
			content: \'\';
			position: absolute;
			top: 0;
			left: -100%;
			width: 100%;
			height: 100%;
			background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
			transition: left 0.6s ease;
		}
		
		.header-btn:hover::before {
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
			background: linear-gradient(135deg, #5A52E5, #E6C200);
			transform: translateY(-3px) scale(1.05);
			box-shadow: 0 10px 30px rgba(108, 99, 255, 0.4);
		}
		
		/* تأثيرات إضافية للأزرار */
		.header-btn:active {
			transform: translateY(-1px) scale(1.02);
			transition: all 0.1s ease;
		}
		
		.header-btn svg {
			transition: transform 0.3s ease;
		}
		
		.header-btn:hover svg {
			transform: scale(1.1);
		}
		
		.header-btn-outline:hover svg {
			transform: translateX(-2px) scale(1.1);
		}
		
		.header-btn-primary:hover svg {
			transform: translateX(2px) scale(1.1);
		}

		/* Responsive Design للهيدر - محسن */
		@media (max-width: 1024px) {
			.header-container {
				padding: 15px 25px;
			}
			
			.brand-name {
				font-size: 1.6rem;
			}
			
			.header-btn {
				padding: 11px 20px;
				font-size: 0.9rem;
				min-width: 130px;
			}
		}

		@media (max-width: 768px) {
			.header-container {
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
			
			.logo-wrap {
				flex: 1;
				min-width: 120px;
			}
			
			.brand-name {
				font-size: 1.4rem;
			}
			
			.header-cta {
				gap: 8px;
				flex-wrap: wrap;
			}
			
			.header-btn {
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
			.header-container {
				padding: 10px 15px;
				flex-direction: column;
				gap: 12px;
				align-items: center;
			}
			
			.logo-wrap {
				order: 1;
			}
			
			.header-cta {
				order: 2;
				justify-content: center;
				width: 100%;
			}
			
			.brand-name {
				font-size: 1.3rem;
			}
			
			.header-btn {
				padding: 10px 20px;
				font-size: 0.85rem;
				min-width: 120px;
				flex: 1;
				max-width: 140px;
			}
		}
		
		@media (max-width: 480px) {
			.header-container {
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
			
			.header-cta {
				flex-direction: row;
				gap: 8px;
				flex-wrap: wrap;
			}
			
			.header-btn {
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
			.header-container {
				padding: 6px 10px;
				gap: 8px;
			}
			
			.header-cta {
				gap: 6px;
			}
			
			.header-btn {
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

		<!-- خلفية متحركة -->
	<div class="animated-background">
		<div class="floating-shapes">
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
			<div class="shape"></div>
		</div>
	</div>

	<!-- الحاوي الرئيسي -->
	<div class="container">
		<div class="register-card">
			<div class="progress-bar"></div>
			
			<!-- رأس البطاقة -->
			<div class="card-header">
				<div class="logo">
					<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M12 2L13.09 8.26L20 9L13.09 9.74L12 16L10.91 9.74L4 9L10.91 8.26L12 2Z" fill="currentColor"/>
						<circle cx="12" cy="12" r="2" fill="currentColor"/>
						<path d="M8 12h8M12 8v8" stroke="currentColor" stroke-width="1" fill="none"/>
					</svg>
				</div>
				<h1 class="card-title">إنشاء حساب جديد</h1>
				<p class="card-subtitle">انضم إلى منصة الرياضيات وابدأ رحلة التعلم والإبداع</p>
			</div>

			<!-- رسائل الخطأ -->
			<?php if (!empty($errors)): ?>
				<div class="alert alert-error">
					<strong>يرجى تصحيح الأخطاء التالية:</strong>
					<ul style="margin-top: 10px; padding-right: 20px;">
						<?php foreach ($errors as $error): ?>
							<li><?php echo htmlspecialchars($error); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<!-- نموذج التسجيل -->
			<form method="post" action="process_register.php" id="registerForm">
				<!-- المعلومات الشخصية -->
				<div class="form-group">
					<div class="input-wrapper">
						<input type="text" id="name" name="name" class="form-input" placeholder=" " 
							   value="<?php echo htmlspecialchars($saved_data['name'] ?? ''); ?>" required>
						<label for="name" class="form-label">
							<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="currentColor"/>
							</svg>
							الاسم الكامل
						</label>
					</div>
				</div>

				<div class="form-row">
					<div class="form-group">
						<div class="input-wrapper">
							<input type="text" id="national_id" name="national_id" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['national_id'] ?? ''); ?>">
							<label for="national_id" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M14,2H6A2,2 0 0,0 4,4V20A2,2 0 0,0 6,22H18A2,2 0 0,0 20,20V8L14,2M18,20H6V4H13V9H18V20Z" fill="currentColor"/>
								</svg>
								الرقم القومي (اختياري)
							</label>
						</div>
					</div>

					<div class="form-group">
						<div class="input-wrapper">
							<input type="tel" id="phone" name="phone" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['phone'] ?? ''); ?>" required>
							<label for="phone" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M6.62 10.79C8.06 13.62 10.38 15.94 13.21 17.38L15.41 15.18C15.69 14.9 16.08 14.82 16.43 14.93C17.55 15.3 18.75 15.5 20 15.5C20.55 15.5 21 15.95 21 16.5V20C21 20.55 20.55 21 20 21C10.61 21 3 13.39 3 4C3 3.45 3.45 3 4 3H7.5C8.05 3 8.5 3.45 8.5 4C8.5 5.25 8.7 6.45 9.07 7.57C9.18 7.92 9.1 8.31 8.82 8.59L6.62 10.79Z" fill="currentColor"/>
								</svg>
								رقم الهاتف
							</label>
						</div>
					</div>
				</div>

				<div class="form-row">
					<div class="form-group">
						<div class="input-wrapper">
							<input type="tel" id="guardian_phone" name="guardian_phone" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['guardian_phone'] ?? ''); ?>" required>
							<label for="guardian_phone" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 9V7L15 1H5C3.89 1 3 1.89 3 3V21C3 22.11 3.89 23 5 23H19C20.11 23 21 22.11 21 21V9M19 9H14V4H19V9Z" fill="currentColor"/>
								</svg>
								رقم ولي الأمر
							</label>
						</div>
					</div>

					<div class="form-group">
						<div class="input-wrapper">
							<input type="email" id="email" name="email" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['email'] ?? ''); ?>" required>
							<label for="email" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M20 4H4C2.9 4 2.01 4.9 2.01 6L2 18C2 19.1 2.9 20 4 20H20C21.1 20 22 19.1 22 18V6C22 4.9 21.1 4 20 4ZM20 8L12 13L4 8V6L12 11L20 6V8Z" fill="currentColor"/>
								</svg>
								البريد الإلكتروني
							</label>
						</div>
					</div>
				</div>

				<!-- المعلومات التعليمية -->
				<div class="form-row">
					<div class="form-group">
						<div class="input-wrapper">
							<input type="text" id="school" name="school" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['school'] ?? ''); ?>" required>
							<label for="school" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M5,13.18V17.18L12,21L19,17.18V13.18L12,17L5,13.18M12,3L1,9L12,15L21,10.09V17H23V9L12,3Z" fill="currentColor"/>
								</svg>
								اسم المدرسة
							</label>
						</div>
					</div>

					<div class="form-group">
						<div class="input-wrapper">
							<select id="grade" name="grade" class="form-input" required>
								<option value="">اختر المستوى الدراسي</option>
								<option value="الصف الثاني الثانوي" <?php echo (isset($saved_data['grade']) && $saved_data['grade'] == 'الصف الثاني الثانوي') ? 'selected' : ''; ?>>الصف الثاني الثانوي</option>
								<option value="الصف الثالث الثانوي" <?php echo (isset($saved_data['grade']) && $saved_data['grade'] == 'الصف الثالث الثانوي') ? 'selected' : ''; ?>>الصف الثالث الثانوي</option>
							</select>
							<label for="grade" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M12,3L1,9L12,15L21,10.09V17H23V9L12,3M5,13.18V17.18L12,21L19,17.18V13.18L12,17L5,13.18Z" fill="currentColor"/>
								</svg>
								المستوى الدراسي
							</label>
						</div>
					</div>
				</div>

				<div class="form-row">
					<div class="form-group">
						<div class="input-wrapper">
							<input type="text" id="governorate" name="governorate" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['governorate'] ?? ''); ?>" required>
							<label for="governorate" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M12,11.5A2.5,2.5 0 0,1 9.5,9A2.5,2.5 0 0,1 12,6.5A2.5,2.5 0 0,1 14.5,9A2.5,2.5 0 0,1 12,11.5M12,2A7,7 0 0,0 5,9C5,14.25 12,22 12,22S19,14.25 19,9A7,7 0 0,0 12,2Z" fill="currentColor"/>
								</svg>
								المحافظة/المدينة
							</label>
						</div>
					</div>

					<div class="form-group">
						<div class="input-wrapper">
							<input type="text" id="center" name="center" class="form-input" placeholder=" " 
								   value="<?php echo htmlspecialchars($saved_data['center'] ?? ''); ?>" required>
							<label for="center" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M12,4A8,8 0 0,1 20,12A8,8 0 0,1 12,20A8,8 0 0,1 4,12A8,8 0 0,1 12,4M12,6A6,6 0 0,0 6,12A6,6 0 0,0 12,18A6,6 0 0,0 18,12A6,6 0 0,0 12,6M12,8A4,4 0 0,1 16,12A4,4 0 0,1 12,16A4,4 0 0,1 8,12A4,4 0 0,1 12,8Z" fill="currentColor"/>
								</svg>
								المنطقة/الحي
							</label>
						</div>
					</div>
				</div>

				<!-- كلمات المرور -->
				<div class="form-row">
					<div class="form-group">
						<div class="input-wrapper">
							<input type="password" id="password" name="password" class="form-input" placeholder=" " required>
							<label for="password" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M18 8H17V6C17 3.24 14.76 1 12 1S7 3.24 7 6V8H6C4.9 8 4 8.9 4 10V20C4 21.1 4.9 22 6 22H18C19.1 22 20 21.1 20 20V10C20 8.9 19.1 8 18 8ZM12 17C10.9 17 10 16.1 10 15S10.9 13 12 13S14 13.9 14 15S13.1 17 12 17ZM15.1 8H8.9V6C8.9 4.29 10.29 2.9 12 2.9S15.1 4.29 15.1 6V8Z" fill="currentColor"/>
								</svg>
								كلمة المرور
							</label>
						</div>
					</div>

					<div class="form-group">
						<div class="input-wrapper">
							<input type="password" id="password_confirm" name="password_confirm" class="form-input" placeholder=" " required>
							<label for="password_confirm" class="form-label">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M18 8H17V6C17 3.24 14.76 1 12 1S7 3.24 7 6V8H6C4.9 8 4 8.9 4 10V20C4 21.1 4.9 22 6 22H18C19.1 22 20 21.1 20 20V10C20 8.9 19.1 8 18 8ZM12 17C10.9 17 10 16.1 10 15S10.9 13 12 13S14 13.9 14 15S13.1 17 12 17ZM15.1 8H8.9V6C8.9 4.29 10.29 2.9 12 2.9S15.1 4.29 15.1 6V8Z" fill="currentColor"/>
								</svg>
								تأكيد كلمة المرور
							</label>
						</div>
					</div>
				</div>

				<button type="submit" class="register-btn">
					إنشاء الحساب
				</button>
			</form>

			<div class="login-link">
				<p>لديك حساب بالفعل؟ <a href="login.php">سجل الدخول</a></p>
			</div>
		</div>
	</div>

	<script>
		// Header scroll effect - مطابق لـ index.php
		window.addEventListener('scroll', function() {
			const header = document.querySelector('.site-header');
			if (window.scrollY > 50) {
				header.classList.add('scrolled');
			} else {
				header.classList.remove('scrolled');
			}
		});

		// إضافة تأثيرات JavaScript إضافية
		document.addEventListener('DOMContentLoaded', function() {
			// تأثير الكتابة في الحقول
			const inputs = document.querySelectorAll('.form-input');
			inputs.forEach(input => {
				input.addEventListener('focus', function() {
					this.parentElement.style.transform = 'scale(1.03)';
					this.parentElement.style.zIndex = '10';
				});
				
				input.addEventListener('blur', function() {
					this.parentElement.style.transform = 'scale(1)';
					this.parentElement.style.zIndex = '1';
				});

				// تأثير الكتابة
				input.addEventListener('input', function() {
					if (this.value.length > 0) {
						this.style.borderColor = 'var(--primary)';
					} else {
						this.style.borderColor = '#E9ECEF';
					}
				});
			});

			// تأثير النقر على الزر
			const registerBtn = document.querySelector('.register-btn');
			registerBtn.addEventListener('click', function(e) {
				// إضافة تأثير الموجة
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

			// التحقق من صحة البيانات
			const form = document.getElementById('registerForm');
			const nameInput = document.getElementById('name');
			const nationalIdInput = document.getElementById('national_id');
			const phoneInput = document.getElementById('phone');
			const guardianPhoneInput = document.getElementById('guardian_phone');
			const emailInput = document.getElementById('email');
			const schoolInput = document.getElementById('school');
			const gradeInput = document.getElementById('grade');
			const governorateInput = document.getElementById('governorate');
			const centerInput = document.getElementById('center');
			const passwordInput = document.getElementById('password');
			const passwordConfirmInput = document.getElementById('password_confirm');

			// التحقق من الاسم
			nameInput.addEventListener('blur', function() {
				const name = this.value.trim();
				if (name && name.length < 2) {
					showError(this, 'الاسم يجب أن يكون على الأقل حرفين');
				} else {
					hideError(this);
				}
			});

			// التحقق من الرقم القومي
			nationalIdInput.addEventListener('blur', function() {
				const nationalId = this.value.trim();
				if (nationalId && nationalId.length !== 14) {
					showError(this, 'الرقم القومي يجب أن يكون 14 رقم');
				} else {
					hideError(this);
				}
			});

			// التحقق من رقم الهاتف
			phoneInput.addEventListener('blur', function() {
				const phone = this.value.trim();
				const phoneRegex = /^01[0-9]{9}$/;
				if (phone && !phoneRegex.test(phone)) {
					showError(this, 'رقم الهاتف غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم');
				} else {
					hideError(this);
				}
			});

			// التحقق من رقم ولي الأمر
			guardianPhoneInput.addEventListener('blur', function() {
				const phone = this.value.trim();
				const phoneRegex = /^01[0-9]{9}$/;
				if (phone && !phoneRegex.test(phone)) {
					showError(this, 'رقم ولي الأمر غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم');
				} else {
					hideError(this);
				}
			});

			// التحقق من البريد الإلكتروني
			emailInput.addEventListener('blur', function() {
				const email = this.value.trim();
				const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
				if (email && !emailRegex.test(email)) {
					showError(this, 'البريد الإلكتروني غير صحيح');
				} else {
					hideError(this);
				}
			});

			// التحقق من كلمة المرور
			passwordInput.addEventListener('blur', function() {
				const password = this.value;
				if (password && password.length < 6) {
					showError(this, 'كلمة المرور يجب أن تكون 6 أحرف على الأقل');
				} else {
					hideError(this);
				}
			});

			// التحقق من اسم المدرسة
			schoolInput.addEventListener('blur', function() {
				const school = this.value.trim();
				if (school && school.length < 2) {
					showError(this, 'اسم المدرسة يجب أن يكون على الأقل حرفين');
				} else {
					hideError(this);
				}
			});

			// التحقق من المحافظة
			governorateInput.addEventListener('blur', function() {
				const governorate = this.value.trim();
				if (governorate && governorate.length < 2) {
					showError(this, 'اسم المحافظة يجب أن يكون على الأقل حرفين');
				} else {
					hideError(this);
				}
			});

			// التحقق من المنطقة
			centerInput.addEventListener('blur', function() {
				const center = this.value.trim();
				if (center && center.length < 2) {
					showError(this, 'اسم المنطقة يجب أن يكون على الأقل حرفين');
				} else {
					hideError(this);
				}
			});

			// التحقق من تأكيد كلمة المرور
			passwordConfirmInput.addEventListener('blur', function() {
				const password = passwordInput.value;
				const confirmPassword = this.value;
				if (confirmPassword && password !== confirmPassword) {
					showError(this, 'كلمة المرور وتأكيدها غير متطابقتين');
				} else {
					hideError(this);
				}
			});

			// إرسال النموذج مع التحقق
			form.addEventListener('submit', function(e) {
				const name = nameInput.value.trim();
				const nationalId = nationalIdInput.value.trim();
				const phone = phoneInput.value.trim();
				const guardianPhone = guardianPhoneInput.value.trim();
				const email = emailInput.value.trim();
				const school = schoolInput.value.trim();
				const grade = gradeInput.value;
				const governorate = governorateInput.value.trim();
				const center = centerInput.value.trim();
				const password = passwordInput.value;
				const confirmPassword = passwordConfirmInput.value;
				let isValid = true;

				// إخفاء جميع رسائل الخطأ
				hideAllErrors();

				// التحقق من الاسم
				if (!name) {
					showError(nameInput, 'الاسم مطلوب');
					isValid = false;
				} else if (name.length < 2) {
					showError(nameInput, 'الاسم يجب أن يكون على الأقل حرفين');
					isValid = false;
				}

				// التحقق من الرقم القومي (اختياري)
				if (nationalId && nationalId.length !== 14) {
					showError(nationalIdInput, 'الرقم القومي يجب أن يكون 14 رقم');
					isValid = false;
				}

				// التحقق من رقم الهاتف
				if (!phone) {
					showError(phoneInput, 'رقم الهاتف مطلوب');
					isValid = false;
				} else if (!/^01[0-9]{9}$/.test(phone)) {
					showError(phoneInput, 'رقم الهاتف غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم');
					isValid = false;
				}

				// التحقق من رقم ولي الأمر
				if (!guardianPhone) {
					showError(guardianPhoneInput, 'رقم ولي الأمر مطلوب');
					isValid = false;
				} else if (!/^01[0-9]{9}$/.test(guardianPhone)) {
					showError(guardianPhoneInput, 'رقم ولي الأمر غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم');
					isValid = false;
				}

				// التحقق من البريد الإلكتروني
				if (!email) {
					showError(emailInput, 'البريد الإلكتروني مطلوب');
					isValid = false;
				} else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
					showError(emailInput, 'البريد الإلكتروني غير صحيح');
					isValid = false;
				}

				// التحقق من اسم المدرسة
				if (!school) {
					showError(schoolInput, 'اسم المدرسة مطلوب');
					isValid = false;
				} else if (school.length < 2) {
					showError(schoolInput, 'اسم المدرسة يجب أن يكون على الأقل حرفين');
					isValid = false;
				}

				// التحقق من المستوى الدراسي
				if (!grade) {
					showError(gradeInput, 'المستوى الدراسي مطلوب');
					isValid = false;
				}

				// التحقق من المحافظة
				if (!governorate) {
					showError(governorateInput, 'المحافظة/المدينة مطلوبة');
					isValid = false;
				} else if (governorate.length < 2) {
					showError(governorateInput, 'اسم المحافظة يجب أن يكون على الأقل حرفين');
					isValid = false;
				}

				// التحقق من المنطقة
				if (!center) {
					showError(centerInput, 'المنطقة/الحي مطلوب');
					isValid = false;
				} else if (center.length < 2) {
					showError(centerInput, 'اسم المنطقة يجب أن يكون على الأقل حرفين');
					isValid = false;
				}

				// التحقق من كلمة المرور
				if (!password) {
					showError(passwordInput, 'كلمة المرور مطلوبة');
					isValid = false;
				} else if (password.length < 6) {
					showError(passwordInput, 'كلمة المرور يجب أن تكون 6 أحرف على الأقل');
					isValid = false;
				}

				// التحقق من تأكيد كلمة المرور
				if (!confirmPassword) {
					showError(passwordConfirmInput, 'تأكيد كلمة المرور مطلوب');
					isValid = false;
				} else if (password !== confirmPassword) {
					showError(passwordConfirmInput, 'كلمة المرور وتأكيدها غير متطابقتين');
					isValid = false;
				}

				if (!isValid) {
					e.preventDefault();
					return;
				}

				// إضافة حالة التحميل
				registerBtn.classList.add('loading');
				registerBtn.textContent = 'جاري إنشاء الحساب...';
			});

			// دوال مساعدة
			function showError(input, message) {
				hideError(input);
				const errorDiv = document.createElement('div');
				errorDiv.className = 'error-message';
				errorDiv.textContent = message;
				input.parentElement.appendChild(errorDiv);
				setTimeout(() => errorDiv.classList.add('show'), 10);
			}

			function hideError(input) {
				const errorDiv = input.parentElement.querySelector('.error-message');
				if (errorDiv) {
					errorDiv.classList.remove('show');
					setTimeout(() => errorDiv.remove(), 300);
				}
			}

			function hideAllErrors() {
				const errorMessages = document.querySelectorAll('.error-message');
				errorMessages.forEach(error => {
					error.classList.remove('show');
					setTimeout(() => error.remove(), 300);
				});
			}

			// Enhanced Button Hover Effects - مطابق لـ index.php
			document.querySelectorAll('.header-btn').forEach(btn => {
				btn.addEventListener('mouseenter', function() {
					this.style.transform = 'translateY(-3px) scale(1.05)';
				});
				
				btn.addEventListener('mouseleave', function() {
					this.style.transform = 'translateY(0) scale(1)';
				});
			});

			// Add ripple effect to header buttons - مطابق لـ index.php
			document.querySelectorAll('.header-btn').forEach(btn => {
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

		// Add ripple effect CSS - مطابق لـ index.php
		const rippleStyle = document.createElement('style');
		rippleStyle.textContent = `
			.header-btn {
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

	
	<!-- WhatsApp Floating Button -->
	<a href="http://wa.me/201116096305" class="whatsapp-float" title="واتساب">
		<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
			<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.488"/>
		</svg>
	</a>
	
	<style>
		/* Modern WhatsApp Floating Button */
		.whatsapp-float {
			position: fixed;
			bottom: 20px;
			left: 20px;
			width: 60px;
			height: 60px;
			background: linear-gradient(135deg, #25d366, #128c7e);
			border-radius: 16px;
			display: flex;
			align-items: center;
			justify-content: center;
			color: #fff;
			text-decoration: none;
			box-shadow: 
				0 8px 25px rgba(37, 211, 102, 0.3),
				0 4px 12px rgba(0, 0, 0, 0.2);
			transition: all 0.3s ease;
			z-index: 1000;
			animation: modernWhatsappPulse 3s ease-in-out infinite;
			backdrop-filter: blur(10px);
			border: 1px solid rgba(255, 255, 255, 0.1);
		}

		.whatsapp-float:hover {
			transform: translateY(-5px) scale(1.05);
			box-shadow: 
				0 12px 30px rgba(37, 211, 102, 0.4),
				0 6px 15px rgba(0, 0, 0, 0.3);
			color: #fff;
			border-color: rgba(255, 255, 255, 0.2);
		}

		@keyframes modernWhatsappPulse {
			0%, 100% {
				box-shadow: 
					0 8px 25px rgba(37, 211, 102, 0.3),
					0 4px 12px rgba(0, 0, 0, 0.2);
			}
			50% {
				box-shadow: 
					0 8px 25px rgba(37, 211, 102, 0.4),
					0 4px 12px rgba(0, 0, 0, 0.2),
					0 0 25px rgba(37, 211, 102, 0.2);
			}
		}
		
		@media (max-width: 768px) {
			.whatsapp-float {
				width: 50px;
				height: 50px;
				bottom: 15px;
				left: 15px;
				border-radius: 12px;
			}
			
			.whatsapp-float svg {
				width: 20px;
				height: 20px;
			}
		}
	</style>
	
	<script>
		// Header scroll effect - مطابق لـ index.php
		window.addEventListener("scroll", function() {
			const header = document.querySelector(".site-header");
			if (window.scrollY > 50) {
				header.classList.add("scrolled");
			} else {
				header.classList.remove("scrolled");
			}
		});

		// إضافة تأثيرات JavaScript إضافية
		document.addEventListener("DOMContentLoaded", function() {
			// تأثير الكتابة في الحقول
			const inputs = document.querySelectorAll(".form-input");
			inputs.forEach(input => {
				input.addEventListener("focus", function() {
					this.parentElement.style.transform = "scale(1.03)";
					this.parentElement.style.zIndex = "10";
				});
				
				input.addEventListener("blur", function() {
					this.parentElement.style.transform = "scale(1)";
					this.parentElement.style.zIndex = "1";
				});

				// تأثير الكتابة
				input.addEventListener("input", function() {
					if (this.value.length > 0) {
						this.style.borderColor = "var(--primary)";
					} else {
						this.style.borderColor = "#E9ECEF";
					}
				});
			});

			// تأثير النقر على الزر
			const registerBtn = document.querySelector(".register-btn");
			registerBtn.addEventListener("click", function(e) {
				// إضافة تأثير الموجة
				const ripple = document.createElement("span");
				const rect = this.getBoundingClientRect();
				const size = Math.max(rect.width, rect.height);
				const x = e.clientX - rect.left - size / 2;
				const y = e.clientY - rect.top - size / 2;
				
				ripple.style.width = ripple.style.height = size + "px";
				ripple.style.left = x + "px";
				ripple.style.top = y + "px";
				ripple.classList.add("ripple");
				
				this.appendChild(ripple);
				
				setTimeout(() => {
					ripple.remove();
				}, 600);
			});

			// التحقق من صحة البيانات
			const form = document.getElementById("registerForm");
			const nameInput = document.getElementById("name");
			const nationalIdInput = document.getElementById("national_id");
			const phoneInput = document.getElementById("phone");
			const guardianPhoneInput = document.getElementById("guardian_phone");
			const emailInput = document.getElementById("email");
			const schoolInput = document.getElementById("school");
			const gradeInput = document.getElementById("grade");
			const governorateInput = document.getElementById("governorate");
			const centerInput = document.getElementById("center");
			const passwordInput = document.getElementById("password");
			const passwordConfirmInput = document.getElementById("password_confirm");

			// التحقق من الاسم
			nameInput.addEventListener("blur", function() {
				const name = this.value.trim();
				if (name && name.length < 2) {
					showError(this, "الاسم يجب أن يكون على الأقل حرفين");
				} else {
					hideError(this);
				}
			});

			// التحقق من الرقم القومي
			nationalIdInput.addEventListener("blur", function() {
				const nationalId = this.value.trim();
				if (nationalId && nationalId.length !== 14) {
					showError(this, "الرقم القومي يجب أن يكون 14 رقم");
				} else {
					hideError(this);
				}
			});

			// التحقق من رقم الهاتف
			phoneInput.addEventListener("blur", function() {
				const phone = this.value.trim();
				const phoneRegex = /^01[0-9]{9}$/;
				if (phone && !phoneRegex.test(phone)) {
					showError(this, "رقم الهاتف غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم");
				} else {
					hideError(this);
				}
			});

			// التحقق من رقم ولي الأمر
			guardianPhoneInput.addEventListener("blur", function() {
				const phone = this.value.trim();
				const phoneRegex = /^01[0-9]{9}$/;
				if (phone && !phoneRegex.test(phone)) {
					showError(this, "رقم ولي الأمر غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم");
				} else {
					hideError(this);
				}
			});

			// التحقق من البريد الإلكتروني
			emailInput.addEventListener("blur", function() {
				const email = this.value.trim();
				const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
				if (email && !emailRegex.test(email)) {
					showError(this, "البريد الإلكتروني غير صحيح");
				} else {
					hideError(this);
				}
			});

			// التحقق من كلمة المرور
			passwordInput.addEventListener("blur", function() {
				const password = this.value;
				if (password && password.length < 6) {
					showError(this, "كلمة المرور يجب أن تكون 6 أحرف على الأقل");
				} else {
					hideError(this);
				}
			});

			// التحقق من اسم المدرسة
			schoolInput.addEventListener("blur", function() {
				const school = this.value.trim();
				if (school && school.length < 2) {
					showError(this, "اسم المدرسة يجب أن يكون على الأقل حرفين");
				} else {
					hideError(this);
				}
			});

			// التحقق من المحافظة
			governorateInput.addEventListener("blur", function() {
				const governorate = this.value.trim();
				if (governorate && governorate.length < 2) {
					showError(this, "اسم المحافظة يجب أن يكون على الأقل حرفين");
				} else {
					hideError(this);
				}
			});

			// التحقق من المنطقة
			centerInput.addEventListener("blur", function() {
				const center = this.value.trim();
				if (center && center.length < 2) {
					showError(this, "اسم المنطقة يجب أن يكون على الأقل حرفين");
				} else {
					hideError(this);
				}
			});

			// التحقق من تأكيد كلمة المرور
			passwordConfirmInput.addEventListener("blur", function() {
				const password = passwordInput.value;
				const confirmPassword = this.value;
				if (confirmPassword && password !== confirmPassword) {
					showError(this, "كلمة المرور وتأكيدها غير متطابقتين");
				} else {
					hideError(this);
				}
			});

			// إرسال النموذج مع التحقق
			form.addEventListener("submit", function(e) {
				const name = nameInput.value.trim();
				const nationalId = nationalIdInput.value.trim();
				const phone = phoneInput.value.trim();
				const guardianPhone = guardianPhoneInput.value.trim();
				const email = emailInput.value.trim();
				const school = schoolInput.value.trim();
				const grade = gradeInput.value;
				const governorate = governorateInput.value.trim();
				const center = centerInput.value.trim();
				const password = passwordInput.value;
				const confirmPassword = passwordConfirmInput.value;
				let isValid = true;

				// إخفاء جميع رسائل الخطأ
				hideAllErrors();

				// التحقق من الاسم
				if (!name) {
					showError(nameInput, "الاسم مطلوب");
					isValid = false;
				} else if (name.length < 2) {
					showError(nameInput, "الاسم يجب أن يكون على الأقل حرفين");
					isValid = false;
				}

				// التحقق من الرقم القومي (اختياري)
				if (nationalId && nationalId.length !== 14) {
					showError(nationalIdInput, "الرقم القومي يجب أن يكون 14 رقم");
					isValid = false;
				}

				// التحقق من رقم الهاتف
				if (!phone) {
					showError(phoneInput, "رقم الهاتف مطلوب");
					isValid = false;
				} else if (!/^01[0-9]{9}$/.test(phone)) {
					showError(phoneInput, "رقم الهاتف غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم");
					isValid = false;
				}

				// التحقق من رقم ولي الأمر
				if (!guardianPhone) {
					showError(guardianPhoneInput, "رقم ولي الأمر مطلوب");
					isValid = false;
				} else if (!/^01[0-9]{9}$/.test(guardianPhone)) {
					showError(guardianPhoneInput, "رقم ولي الأمر غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم");
					isValid = false;
				}

				// التحقق من البريد الإلكتروني
				if (!email) {
					showError(emailInput, "البريد الإلكتروني مطلوب");
					isValid = false;
				} else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
					showError(emailInput, "البريد الإلكتروني غير صحيح");
					isValid = false;
				}

				// التحقق من اسم المدرسة
				if (!school) {
					showError(schoolInput, "اسم المدرسة مطلوب");
					isValid = false;
				} else if (school.length < 2) {
					showError(schoolInput, "اسم المدرسة يجب أن يكون على الأقل حرفين");
					isValid = false;
				}

				// التحقق من المستوى الدراسي
				if (!grade) {
					showError(gradeInput, "المستوى الدراسي مطلوب");
					isValid = false;
				}

				// التحقق من المحافظة
				if (!governorate) {
					showError(governorateInput, "المحافظة/المدينة مطلوبة");
					isValid = false;
				} else if (governorate.length < 2) {
					showError(governorateInput, "اسم المحافظة يجب أن يكون على الأقل حرفين");
					isValid = false;
				}

				// التحقق من المنطقة
				if (!center) {
					showError(centerInput, "المنطقة/الحي مطلوب");
					isValid = false;
				} else if (center.length < 2) {
					showError(centerInput, "اسم المنطقة يجب أن يكون على الأقل حرفين");
					isValid = false;
				}

				// التحقق من كلمة المرور
				if (!password) {
					showError(passwordInput, "كلمة المرور مطلوبة");
					isValid = false;
				} else if (password.length < 6) {
					showError(passwordInput, "كلمة المرور يجب أن تكون 6 أحرف على الأقل");
					isValid = false;
				}

				// التحقق من تأكيد كلمة المرور
				if (!confirmPassword) {
					showError(passwordConfirmInput, "تأكيد كلمة المرور مطلوب");
					isValid = false;
				} else if (password !== confirmPassword) {
					showError(passwordConfirmInput, "كلمة المرور وتأكيدها غير متطابقتين");
					isValid = false;
				}

				if (!isValid) {
					e.preventDefault();
					return;
				}

				// إضافة حالة التحميل
				registerBtn.classList.add("loading");
				registerBtn.textContent = "جاري إنشاء الحساب...";
			});

			// دوال مساعدة
			function showError(input, message) {
				hideError(input);
				const errorDiv = document.createElement("div");
				errorDiv.className = "error-message";
				errorDiv.textContent = message;
				input.parentElement.appendChild(errorDiv);
				setTimeout(() => errorDiv.classList.add("show"), 10);
			}

			function hideError(input) {
				const errorDiv = input.parentElement.querySelector(".error-message");
				if (errorDiv) {
					errorDiv.classList.remove("show");
					setTimeout(() => errorDiv.remove(), 300);
				}
			}

			function hideAllErrors() {
				const errorMessages = document.querySelectorAll(".error-message");
				errorMessages.forEach(error => {
					error.classList.remove("show");
					setTimeout(() => error.remove(), 300);
				});
			}

			// Enhanced Button Hover Effects - مطابق لـ index.php
			document.querySelectorAll(".header-btn").forEach(btn => {
				btn.addEventListener("mouseenter", function() {
					this.style.transform = "translateY(-3px) scale(1.05)";
				});
				
				btn.addEventListener("mouseleave", function() {
					this.style.transform = "translateY(0) scale(1)";
				});
			});

			// Add ripple effect to header buttons - مطابق لـ index.php
			document.querySelectorAll(".header-btn").forEach(btn => {
				btn.addEventListener("click", function(e) {
					const ripple = document.createElement("span");
					const rect = this.getBoundingClientRect();
					const size = Math.max(rect.width, rect.height);
					const x = e.clientX - rect.left - size / 2;
					const y = e.clientY - rect.top - size / 2;
					
					ripple.style.width = ripple.style.height = size + "px";
					ripple.style.left = x + "px";
					ripple.style.top = y + "px";
					ripple.classList.add("ripple");
					
					this.appendChild(ripple);
					
					setTimeout(() => {
						ripple.remove();
					}, 600);
				});
			});
		});

		// Add ripple effect CSS - مطابق لـ index.php
		const rippleStyle = document.createElement("style");
		rippleStyle.textContent = `
			.header-btn {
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

</body>
</html>
<?php
// التقاط المحتوى وإرساله للهيدر الموحد
$pageContent = ob_get_clean();

// تضمين الهيدر الموحد
include "includes/header.php";
?>
