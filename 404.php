<?php
/**
 * Custom 404 Error Page
 * SEO-optimized 404 page for better user experience
 */

// Set HTTP status code
http_response_code(404);

// Get base URL
$baseUrl = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الصفحة غير موجودة - منصة الخبير للرياضيات | مستر حسين سعد</title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="الصفحة المطلوبة غير موجودة - منصة الخبير للرياضيات مع مستر حسين سعد">
    <meta name="robots" content="noindex, follow">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .error-container {
            text-align: center;
            max-width: 600px;
            padding: 2rem;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }
        
        .error-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .error-message {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            line-height: 1.6;
        }
        
        .error-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .btn-primary:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        .suggestions {
            margin-top: 3rem;
            text-align: right;
        }
        
        .suggestions h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .suggestions ul {
            list-style: none;
            padding: 0;
        }
        
        .suggestions li {
            margin-bottom: 0.5rem;
        }
        
        .suggestions a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }
        
        .suggestions a:hover {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .error-code {
                font-size: 6rem;
            }
            
            .error-title {
                font-size: 1.5rem;
            }
            
            .error-message {
                font-size: 1rem;
            }
            
            .error-actions {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">404</div>
        <h1 class="error-title">الصفحة غير موجودة</h1>
        <p class="error-message">
            عذراً، الصفحة التي تبحث عنها غير موجودة أو تم نقلها.<br>
            يرجى التحقق من الرابط أو العودة إلى الصفحة الرئيسية.
        </p>
        
        <div class="error-actions">
            <a href="/" class="btn btn-primary">
                <i class="fas fa-home"></i>
                الصفحة الرئيسية
            </a>
            <a href="/courses.php" class="btn btn-primary">
                <i class="fas fa-book"></i>
                دورات الرياضيات
            </a>
            <a href="javascript:history.back()" class="btn btn-primary">
                <i class="fas fa-arrow-right"></i>
                العودة للخلف
            </a>
        </div>
        
        <div class="suggestions">
            <h3>صفحات مقترحة:</h3>
            <ul>
                <li><a href="/">منصة الخبير للرياضيات - الصفحة الرئيسية</a></li>
                <li><a href="/courses.php">دورات الرياضيات مع مستر حسين سعد</a></li>
                <li><a href="/login.php">تسجيل الدخول</a></li>
                <li><a href="/register.php">إنشاء حساب جديد</a></li>
            </ul>
        </div>
    </div>
</body>
</html>
