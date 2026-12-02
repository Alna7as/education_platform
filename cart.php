<?php
/**
 * صفحة السلة
 * Shopping Cart Page
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// الحصول على معلومات المستخدم الحالي
$currentUser = getCurrentUser($conn);

// الحصول على الكورسات في السلة
$cartSql = "SELECT c.*, cart.added_at as cart_added_at 
           FROM cart 
           JOIN courses c ON cart.course_id = c.id 
           WHERE cart.user_id = :user_id AND c.is_active = 1 
           ORDER BY cart.added_at DESC";
$cartStmt = $conn->prepare($cartSql);
$cartStmt->bindParam(':user_id', $_SESSION['user_id']);
$cartStmt->execute();
$cartItems = $cartStmt->fetchAll();

// حساب إجمالي السعر
$totalPrice = 0;
foreach ($cartItems as $item) {
    $totalPrice += $item['price'];
}

// جلب الكوبون المطبق من الجلسة وحساب الخصم
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
$discountAmount = 0.0;
$couponCourseId = null;
$couponCourseTitle = '';
if (!empty($appliedCoupon)) {
    $discountAmount = (float)($appliedCoupon['discount_amount'] ?? 0);
    $couponCourseId = (int)($appliedCoupon['course_id'] ?? 0);
    foreach ($cartItems as $ci) {
        if ((int)$ci['id'] === $couponCourseId) {
            $couponCourseTitle = $ci['title'];
            break;
        }
    }
}
$totalPriceAfter = max(0, $totalPrice - $discountAmount);

// الحصول على طرق الدفع المتاحة
$paymentMethodsSql = "SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY sort_order ASC, id ASC";
$paymentMethodsStmt = $conn->prepare($paymentMethodsSql);
$paymentMethodsStmt->execute();
$paymentMethods = $paymentMethodsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>السلة - منصة معلم الرياضيات</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="auth.css">
    <style>
        :root {
            --primary-dark: #1a1a2e;
            --secondary-dark: #16213e;
            --accent-dark: #0f3460;
            --text-primary: #e94560;
            --text-secondary: #f5f5f5;
            --text-muted: #a0a0a0;
            --success: #00d4aa;
            --warning: #ffa726;
            --danger: #ff5722;
            --border: #2d3748;
            --card-bg: rgba(26, 26, 46, 0.8);
            --hover-bg: rgba(15, 52, 96, 0.3);
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            --shadow-hover: 0 12px 48px rgba(0, 0, 0, 0.4);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--primary-dark);
            min-height: 100vh;
            font-family: 'Cairo', 'Tajawal', sans-serif;
            color: var(--text-secondary);
            position: relative;
            overflow-x: hidden;
        }
        
        /* Geometric Background Pattern */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(233, 69, 96, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 212, 170, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(15, 52, 96, 0.2) 0%, transparent 50%);
            z-index: -1;
        }

        /* Animated Geometric Shapes */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(45deg, transparent 25%, rgba(233, 69, 96, 0.05) 25%, rgba(233, 69, 96, 0.05) 50%, transparent 50%, transparent 75%, rgba(233, 69, 96, 0.05) 75%),
                linear-gradient(-45deg, transparent 25%, rgba(0, 212, 170, 0.05) 25%, rgba(0, 212, 170, 0.05) 50%, transparent 50%, transparent 75%, rgba(0, 212, 170, 0.05) 75%);
            background-size: 60px 60px;
            animation: geometricMove 20s linear infinite;
            z-index: -1;
        }

        @keyframes geometricMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(60px, 60px); }
        }
        
        /* Navigation Bar */
        .navbar {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }
        
        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--text-primary), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-links {
            display: flex;
            gap: 30px;
            list-style: none;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            padding: 8px 16px;
            border-radius: 8px;
        }
        
        .nav-links a:hover {
            background: var(--hover-bg);
            color: var(--text-primary);
        }
        
        .nav-links a.active {
            background: var(--accent-dark);
            color: var(--text-primary);
        }
        
        .cart-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 40px;
            background: var(--card-bg);
            backdrop-filter: blur(25px);
            border: 1px solid var(--border);
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--text-primary), var(--success), var(--warning));
            animation: gradientShift 3s ease-in-out infinite;
        }
        
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .page-header h1 {
            margin: 0 0 15px 0;
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--text-primary), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            animation: fadeInUp 1s ease;
        }
        
        .cart-counter {
            background: var(--accent-dark);
            color: var(--text-secondary);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 1rem;
            font-weight: 600;
            border: 2px solid var(--text-primary);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .page-header p {
            margin: 0;
            font-size: 1.1rem;
            color: var(--text-muted);
            animation: fadeInUp 1s ease 0.2s both;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .cart-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .cart-items {
            background: var(--card-bg);
            backdrop-filter: blur(25px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        
        .cart-items h2 {
            margin-bottom: 25px;
            color: var(--text-secondary);
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .cart-items h2::before {
            content: '🛒';
            font-size: 1.2rem;
        }
        
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .cart-table th {
            background: var(--accent-dark);
            color: var(--text-secondary);
            padding: 15px;
            text-align: right;
            font-weight: 600;
            border-bottom: 2px solid var(--border);
        }
        
        .cart-table td {
            padding: 20px 15px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        
        .cart-item {
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            background: var(--hover-bg);
        }
        
        .cart-item:last-child td {
            border-bottom: none;
        }
        
        .course-image {
            width: 80px;
            height: 60px;
            border-radius: 10px;
            overflow: hidden;
            background: var(--accent-dark);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .course-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .course-image .no-image {
            color: var(--text-muted);
            font-size: 1.5rem;
        }
        
        .course-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 5px;
        }
        
        .course-date {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .course-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--success);
        }
        
        .btn-remove {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-remove:hover {
            background: #d32f2f;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 87, 34, 0.3);
        }
        
        .cart-summary {
            background: var(--card-bg);
            backdrop-filter: blur(25px);
            border-radius: 20px;
            padding: 30px;
            height: fit-content;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            position: sticky;
            top: 100px;
        }
        
        .summary-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-secondary);
            margin-bottom: 25px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .summary-title::before {
            content: '📋';
            font-size: 1.2rem;
        }
        
        .wallet-balance {
            background: var(--accent-dark);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            text-align: center;
            border: 2px solid var(--warning);
        }
        
        .wallet-balance h3 {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .wallet-balance h3::before {
            content: '🏆';
        }
        
        .wallet-amount {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--warning);
            text-shadow: 0 0 10px rgba(255, 167, 38, 0.3);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .summary-item:last-child {
            border-bottom: none;
            font-weight: 800;
            font-size: 1.2rem;
            background: var(--accent-dark);
            margin: 0 -15px;
            padding: 20px 15px;
            border-radius: 15px;
            border: 2px solid var(--text-primary);
        }
        
        .summary-label {
            color: var(--text-muted);
            font-weight: 600;
        }
        
        .summary-value {
            color: var(--text-secondary);
            font-weight: 700;
        }
        
        .summary-total .summary-value {
            color: var(--text-primary);
            font-size: 1.3rem;
        }
        
        .payment-buttons {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-online {
            background: linear-gradient(135deg, var(--text-primary), #c2185b);
            color: white;
            border: 2px solid var(--text-primary);
            font-size: 1.1rem;
            padding: 18px 25px;
        }
        
        .btn-online:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(233, 69, 96, 0.3);
        }
        
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }
        
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }
        
        .empty-cart-icon {
            font-size: 5rem;
            margin-bottom: 30px;
            opacity: 0.7;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .empty-cart h3 {
            margin: 0 0 15px 0;
            color: var(--text-secondary);
            font-size: 2rem;
            font-weight: 800;
        }
        
        .empty-cart p {
            margin: 0 0 30px 0;
            font-size: 1.2rem;
            color: var(--text-muted);
        }
        
        .btn-continue {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, var(--text-primary), #c2185b);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 auto;
            width: fit-content;
        }
        
        .btn-continue:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(233, 69, 96, 0.3);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
        }
        
        .modal-content {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            margin: 2% auto;
            padding: 30px;
            border-radius: 20px;
            width: 95%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            text-align: center;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-hover);
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .modal h2 {
            background: linear-gradient(135deg, var(--text-primary), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px;
            font-size: 1.8rem;
            font-weight: 800;
        }
        
        .modal p {
            color: var(--text-muted);
            margin-bottom: 30px;
        }
        
        .payment-methods {
            margin: 30px 0;
        }
        
        .payment-method {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            margin-bottom: 15px;
            background: var(--accent-dark);
            border: 2px solid var(--border);
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-method:hover {
            background: var(--hover-bg);
            border-color: var(--text-primary);
            transform: translateY(-2px);
        }
        
        .payment-method.selected {
            background: var(--hover-bg);
            border-color: var(--text-primary);
        }
        
        .payment-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 12px;
            color: white;
            margin-left: 1rem;
        }
        
        .payment-icon i {
            font-size: 1.5rem;
        }
        
        .payment-info {
            flex: 1;
        }
        
        .payment-info h3 {
            margin: 0 0 5px 0;
            color: var(--text-secondary);
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .payment-info p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .payment-radio {
            position: relative;
        }
        
        .payment-radio input[type="radio"] {
            display: none;
        }
        
        .payment-radio label {
            width: 24px;
            height: 24px;
            border: 2px solid var(--text-primary);
            border-radius: 50%;
            display: block;
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .payment-radio input[type="radio"]:checked + label {
            background: var(--text-primary);
        }
        
        .payment-radio input[type="radio"]:checked + label::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
        }
        
        .modal-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .close {
            color: var(--text-muted);
            float: right;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            position: absolute;
            top: 15px;
            right: 20px;
        }
        
        .close:hover {
            color: var(--text-primary);
            transform: scale(1.1);
        }
        
        /* Payment Details Styles */
        .payment-details {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid var(--border);
        }
        
        .payment-info-card {
            background: var(--accent-dark);
            border-radius: 15px;
            padding: 25px;
            border: 2px solid var(--border);
        }
        
        .payment-info-card h3 {
            color: var(--text-secondary);
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .payment-info-card h3::before {
            content: '💳';
            font-size: 1.2rem;
        }
        
        .payment-amount {
            background: var(--primary-dark);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 2px solid var(--text-primary);
        }
        
        .amount-label {
            color: var(--text-muted);
            font-weight: 600;
        }
        
        .amount-value {
            color: var(--text-primary);
            font-size: 1.3rem;
            font-weight: 800;
        }
        
        .selected-payment-info {
            background: var(--primary-dark);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid var(--border);
        }
        
        .selected-payment-info h4 {
            color: var(--text-secondary);
            margin-bottom: 10px;
            font-size: 1.1rem;
        }
        
        .selected-payment-info p {
            color: var(--text-muted);
            margin: 8px 0;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .selected-payment-info p strong {
            color: var(--text-secondary);
            font-weight: 700;
        }
        
        .selected-payment-info .wallet-number {
            background: var(--accent-dark);
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--text-primary);
            color: var(--text-primary);
            font-weight: 700;
            font-size: 1.1rem;
            display: inline-block;
            margin: 5px 0;
        }
        
        .payment-form {
            margin-top: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: var(--text-secondary);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 1rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 10px;
            background: var(--secondary-dark);
            color: var(--text-secondary);
            font-size: 1rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--text-primary);
            background: var(--secondary-dark);
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.1);
        }
        
        .form-group input::placeholder {
            color: var(--text-muted);
        }
        
        .file-input {
            display: none;
        }
        
        .file-input-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            border: 2px dashed var(--border);
            border-radius: 10px;
            background: var(--primary-dark);
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            justify-content: center;
        }
        
        .file-input-label:hover {
            border-color: var(--text-primary);
            background: var(--secondary-dark);
            color: var(--text-secondary);
        }
        
        .file-input-label i {
            font-size: 1.2rem;
        }
        
        .payment-instructions {
            background: var(--primary-dark);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border: 1px solid var(--warning);
        }
        
        .payment-instructions h4 {
            color: var(--warning);
            font-size: 1.1rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .payment-instructions h4::before {
            content: '⚠️';
        }
        
        .payment-instructions ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .payment-instructions li {
            color: var(--text-muted);
            margin-bottom: 8px;
            padding-right: 20px;
            position: relative;
            font-size: 0.9rem;
        }
        
        .payment-instructions li::before {
            content: '✓';
            position: absolute;
            right: 0;
            color: var(--success);
            font-weight: bold;
        }
        
        /* تحسينات إضافية للنموذج */
        .payment-details {
            animation: fadeInUp 0.5s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-group input[readonly] {
            background: var(--accent-dark);
            color: var(--text-muted);
            cursor: not-allowed;
        }
        
        .modal-content h2 {
            margin-bottom: 20px;
            color: var(--text-secondary);
        }
        
        .modal-content p {
            margin-bottom: 25px;
            color: var(--text-muted);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .cart-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .cart-summary {
                position: static;
            }
            
            .cart-table {
                font-size: 0.9rem;
            }
            
            .cart-table th,
            .cart-table td {
                padding: 10px 8px;
            }
            
            .course-image {
                width: 60px;
                height: 45px;
            }
            
            .page-header {
                padding: 30px 20px;
                margin-bottom: 30px;
            }
            
            .page-header h1 {
                font-size: 2rem;
                flex-direction: column;
                gap: 10px;
            }
            
            .page-header p {
                font-size: 1rem;
            }
            
            .modal-content {
                margin: 5% auto;
                padding: 20px 15px;
                width: 98%;
                max-height: 95vh;
            }
            
            .modal-buttons {
                flex-direction: column;
                gap: 12px;
            }
            
            .payment-info-card {
                padding: 20px 15px;
            }
            
            .form-group input {
                padding: 10px 12px;
                font-size: 0.9rem;
            }
            
            .file-input-label {
                padding: 12px;
                font-size: 0.9rem;
            }
        }
        
        @media (max-width: 480px) {
            .cart-container {
                padding: 15px 10px;
            }
            
            .cart-items,
            .cart-summary {
                padding: 20px 15px;
                border-radius: 15px;
            }
            
            .page-header {
                padding: 25px 15px;
            }
            
            .page-header h1 {
                font-size: 1.6rem;
            }
            
            .cart-table {
                font-size: 0.8rem;
            }
            
            .cart-table th,
            .cart-table td {
                padding: 8px 5px;
            }
            
            .course-image {
                width: 50px;
                height: 35px;
            }
            
            .btn {
                padding: 12px 15px;
                font-size: 0.9rem;
            }
            
            .modal-content {
                margin: 2% auto;
                padding: 15px 10px;
                width: 99%;
            }
            
            .payment-info-card {
                padding: 15px 10px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .form-group label {
                font-size: 0.9rem;
            }
            
            .form-group input {
                padding: 8px 10px;
                font-size: 0.85rem;
            }
            
            .payment-instructions {
                padding: 15px;
            }
            
            .payment-instructions h4 {
                font-size: 1rem;
            }
            
            .payment-instructions li {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">∑ منصة معلم الرياضيات</div>
            <ul class="nav-links">
                <li><a href="dashboard.php">الرئيسية</a></li>
                <li><a href="courses.php">الكورسات</a></li>
                <li><a href="cart.php" class="active">السلة</a></li>
                <li><a href="profile.php">الملف الشخصي</a></li>
                <li><a href="logout.php">تسجيل الخروج</a></li>
            </ul>
        </div>
    </nav>

    <div class="cart-container">
        <!-- Header -->
        <div class="page-header">
            <h1>
                🛒 عربة المشتريات
                <span class="cart-counter"><?php echo count($cartItems); ?> عنصر</span>
            </h1>
            <p>راجع الكورسات المضافة وأكمل عملية الشراء</p>
        </div>
        
        <?php if (!empty($cartItems)): ?>
            <div class="cart-content">
                <!-- Cart Items -->
                <div class="cart-items">
                    <h2>الكورسات المضافة</h2>
                    
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>الكورس</th>
                                <th>السعر</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <tr class="cart-item" data-course-id="<?php echo $item['id']; ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <div class="course-image">
                                                <?php if (!empty($item['image'])): ?>
                                                    <img src="uploads/courses/<?php echo htmlspecialchars($item['image']); ?>" 
                                                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                                                <?php else: ?>
                                                    <div class="no-image">🧪</div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="course-name"><?php echo htmlspecialchars($item['title']); ?></div>
                                                <div class="course-date"><?php echo date('Y-m-d', strtotime($item['cart_added_at'])); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="course-price">
                                            <?php
                                                $isCouponCourse = (!empty($appliedCoupon) && (int)$appliedCoupon['course_id'] === (int)$item['id']);
                                                if ($isCouponCourse && isset($appliedCoupon['final_course_price'])) {
                                                    $finalCoursePrice = (float)$appliedCoupon['final_course_price'];
                                                } else {
                                                    $finalCoursePrice = (float)$item['price'];
                                                }
                                            ?>
                                            <?php if ($item['price'] > 0): ?>
                                                <?php if ($isCouponCourse && $finalCoursePrice < (float)$item['price']): ?>
                                                    <span style="text-decoration: line-through; color: var(--text-muted); margin-left:8px;">
                                                        <?php echo number_format($item['price']); ?> جنيه
                                                    </span>
                                                    <span style="color: var(--success); font-weight:800;">
                                                        <?php echo number_format($finalCoursePrice); ?> جنيه
                                                    </span>
                                                <?php else: ?>
                                                    <?php echo number_format($item['price']); ?> جنيه
                                                <?php endif; ?>
                                            <?php else: ?>
                                                مجاني
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="course-date"><?php echo date('Y-m-d', strtotime($item['cart_added_at'])); ?></div>
                                    </td>
                                    <td>
                                        <button class="btn-remove" onclick="removeFromCart(<?php echo $item['id']; ?>)">
                                            🗑️ حذف
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h3 class="summary-title">ملخص الطلب</h3>
                    
                    <!-- User Points (for display only) -->
                    <div class="wallet-balance">
                        <h3>🏆 نقاطك التحفيزية</h3>
                        <div class="wallet-amount"><?php echo number_format($currentUser['points'] ?? 0); ?> نقطة</div>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 5px; text-align: center;">
                            النقاط للتحفيز وليس للدفع
                        </p>
                    </div>
                    
                    <div class="summary-item">
                        <span class="summary-label">عدد الكورسات:</span>
                        <span class="summary-value"><?php echo count($cartItems); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span class="summary-label">المجموع الفرعي:</span>
                        <span class="summary-value"><?php echo number_format($totalPrice); ?> جنيه</span>
                    </div>

                    <!-- Coupon row (apply / info) -->
                    <div class="summary-item" id="couponRow">
                        <span class="summary-label">الكوبون:</span>
                        <span class="summary-value">
                            <?php if (!empty($appliedCoupon)): ?>
                                <span style="color:#00d4aa; font-weight:800;">تم التطبيق: <?php echo htmlspecialchars($appliedCoupon['code']); ?></span>
                                <button class="btn" style="width:auto; padding:8px 12px; margin-right:10px; background:#ff5722; border:2px solid #ff5722; color:#fff; border-radius:8px;" onclick="removeCoupon()">إزالة</button>
                            <?php else: ?>
                                <input type="text" id="couponCodeInputCart" placeholder="ادخل كود الكوبون" style="padding:10px 12px; border-radius:8px; border:1px solid var(--border); background:var(--secondary-dark); color:var(--text-secondary); width:180px;">
                                <button class="btn" style="width:auto; padding:8px 12px; margin-right:8px; background:linear-gradient(135deg, var(--text-primary), #c2185b); color:#fff; border:2px solid var(--text-primary); border-radius:8px;" onclick="applyCouponFromCart()">تطبيق</button>
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if (!empty($appliedCoupon) && $discountAmount > 0): ?>
                    <div class="summary-item">
                        <span class="summary-label">خصم الكوبون<?php echo $couponCourseTitle ? ' على: ' . htmlspecialchars($couponCourseTitle) : ''; ?>:</span>
                        <span class="summary-value" style="color:#00d4aa; font-weight:800;">- <?php echo number_format($discountAmount); ?> جنيه</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <span class="summary-label">الضريبة:</span>
                        <span class="summary-value">0 جنيه</span>
                    </div>
                    
                    <div class="summary-item summary-total">
                        <span class="summary-label">المجموع الكلي:</span>
                        <span class="summary-value"><?php echo number_format($totalPriceAfter); ?> جنيه</span>
                    </div>
                    
                    <!-- Payment Buttons -->
                    <div class="payment-buttons">
                        <button class="btn btn-online" onclick="showPaymentMethods()" id="checkoutButton">
                            <?php if ($totalPriceAfter == 0): ?>
                                🎓 التسجيل الآن
                            <?php else: ?>
                                💳 إكمال عملية الشراء
                            <?php endif; ?>
                        </button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h3>السلة فارغة</h3>
                <p>لم تقم بإضافة أي كورسات للسلة بعد</p>
                <a href="courses.php" class="btn-continue">
                    🛍️ مواصلة التسوق
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal لطرق الدفع -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePaymentModal()">&times;</span>
            <h2>اختر طريقة الدفع</h2>
            <p>اختر الطريقة المناسبة لك لإكمال عملية الشراء</p>
            
            <div class="payment-methods">
                <?php if (empty($paymentMethods)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-credit-card text-4xl mb-4"></i>
                        <p>لا توجد طرق دفع متاحة حالياً</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($paymentMethods as $method): ?>
                        <div class="payment-method" onclick="selectPaymentMethod('<?php echo htmlspecialchars($method['code']); ?>')">
                            <div class="payment-icon">
                                <i class="<?php echo htmlspecialchars($method['icon']); ?>"></i>
                            </div>
                            <div class="payment-info">
                                <h3><?php echo htmlspecialchars($method['name_ar']); ?></h3>
                                <p><?php echo htmlspecialchars($method['description_ar']); ?></p>
                                <?php if (!empty($method['important_instructions'])): ?>
                                    <div style="color: var(--warning); font-size: 0.85rem; margin-top: 5px; font-weight: 600;">
                                        ⚠️ <?php echo htmlspecialchars($method['important_instructions']); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($method['account_number'])): ?>
                                    <div style="color: var(--success); font-size: 0.85rem; margin-top: 5px; font-weight: 600;">
                                        💳 <?php echo htmlspecialchars($method['account_number']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="payment-radio">
                                <input type="radio" name="payment_method" value="<?php echo htmlspecialchars($method['code']); ?>" id="<?php echo htmlspecialchars($method['code']); ?>">
                                <label for="<?php echo htmlspecialchars($method['code']); ?>"></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- تفاصيل الدفع -->
            <div id="paymentDetails" class="payment-details" style="display: none;">
                <div class="payment-info-card">
                    <h3>تفاصيل الدفع</h3>
                    <div class="payment-amount">
                        <span class="amount-label">المبلغ المطلوب:</span>
                        <span class="amount-value"><?php echo number_format($totalPrice); ?> جنيه</span>
                    </div>
                    
                    <!-- تفاصيل طريقة الدفع المختارة -->
                    <div id="selectedPaymentInfo" class="selected-payment-info">
                        <!-- سيتم ملؤها بواسطة JavaScript -->
                    </div>
                    
                    <!-- نموذج إدخال البيانات -->
                    <form id="paymentForm" class="payment-form">
                        <div class="form-group">
                            <label for="senderName">الاسم الكامل *</label>
                            <input type="text" id="senderName" name="sender_name" required 
                                   placeholder="أدخل اسمك الكامل">
                        </div>
                        
                        <div class="form-group">
                            <label for="senderPhone">رقم التليفون المحول منه *</label>
                            <input type="tel" id="senderPhone" name="sender_phone" required 
                                   placeholder="أدخل رقم التليفون المحول منه">
                        </div>
                        
                        <div class="form-group">
                            <label for="receiverPhone">رقم التليفون المحول إليه *</label>
                            <input type="tel" id="receiverPhone" name="receiver_phone" required 
                                   placeholder="أدخل رقم التليفون المحول إليه" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="paymentProof">إثبات الدفع *</label>
                            <input type="file" id="paymentProof" name="payment_proof" required 
                                   accept="image/*,.pdf" class="file-input">
                            <div class="file-input-label">
                                <i class="fas fa-upload"></i>
                                <span>اضغط لرفع صورة أو ملف PDF للإثبات</span>
                            </div>
                        </div>
                        
                        <div class="payment-instructions">
                            <h4>تعليمات مهمة:</h4>
                            <ul id="dynamicInstructions">
                                <li>تأكد من صحة البيانات المدخلة</li>
                                <li>ارفع صورة واضحة لإثبات الدفع (JPG, PNG, PDF)</li>
                                <li>الحد الأقصى لحجم الملف: 5 ميجابايت</li>
                                <li>سيتم مراجعة طلبك خلال 24 ساعة</li>
                                <li>ستتلقى إشعار عند الموافقة على الدفع</li>
                                <li>احتفظ بإثبات الدفع لحين الموافقة</li>
                            </ul>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="modal-buttons">
                <button id="confirmPaymentBtn" class="btn btn-primary" onclick="proceedToCheckout()" style="display: none;">
                    💳 تأكيد الدفع
                </button>
                <button class="btn btn-secondary" onclick="closePaymentModal()">
                    إلغاء
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // إزالة من السلة
        function removeFromCart(courseId) {
            if (!confirm('هل أنت متأكد من إزالة هذا الكورس من السلة؟')) {
                return;
            }
            
            fetch('ajax/remove_from_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    course_id: courseId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message || 'تم إزالة الكورس من السلة', 'success');
                    // إزالة العنصر من الصفحة
                    const cartItem = document.querySelector(`[data-course-id="${courseId}"]`);
                    if (cartItem) {
                        cartItem.remove();
                    }
                    
                    // إعادة تحميل الصفحة إذا لم تعد هناك عناصر
                    setTimeout(() => {
                        if (document.querySelectorAll('.cart-item').length === 0) {
                            location.reload();
                        }
                    }, 1000);
                } else {
                    showMessage(data.error || 'فشل في إزالة الكورس من السلة', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('حدث خطأ في الاتصال', 'error');
            });
        }
        
        
        // إظهار طرق الدفع
        function showPaymentMethods() {
            // التحقق من المجموع الكلي
            const totalElement = document.querySelector('.summary-total .summary-value');
            if (totalElement) {
                const totalText = totalElement.textContent;
                const totalAmount = parseFloat(totalText.replace(/[^\d.]/g, ''));
                
                if (totalAmount === 0) {
                    // إذا كان المجموع صفر، قم بالتسجيل المباشر
                    processZeroAmountCheckout();
                    return;
                }
            }
            
            document.getElementById('paymentModal').style.display = 'block';
        }
        
        // معالجة التسجيل عندما يكون المجموع صفر
        function processZeroAmountCheckout() {
            const checkoutBtn = document.getElementById('checkoutButton');
            if (checkoutBtn) {
                checkoutBtn.disabled = true;
                checkoutBtn.textContent = '⏳ جاري التسجيل...';
            }
            
            // إرسال طلب التسجيل المباشر
            const submitData = new FormData();
            submitData.append('payment_method', 'cash'); // استخدام الدفع النقدي للمبلغ الصفر
            
            fetch('ajax/checkout.php', {
                method: 'POST',
                body: submitData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message || 'تم التسجيل بنجاح!', 'success');
                    
                    // إعادة توجيه تلقائي لمحتوى الكورس
                    if (data.auto_redirect && data.enrolled_courses && data.enrolled_courses.length > 0) {
                        setTimeout(() => {
                            // الانتقال إلى أول كورس مسجل
                            const firstCourse = data.enrolled_courses[0];
                            window.location.href = `course.php?id=${firstCourse.id}`;
                        }, 2000);
                    } else {
                        // الانتقال إلى لوحة التحكم
                        setTimeout(() => {
                            window.location.href = 'dashboard.php';
                        }, 3000);
                    }
                } else {
                    showMessage(data.error || 'فشل في التسجيل', 'error');
                    if (checkoutBtn) {
                        checkoutBtn.disabled = false;
                        checkoutBtn.textContent = '🎓 التسجيل الآن';
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('حدث خطأ في الاتصال', 'error');
                if (checkoutBtn) {
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = '🎓 التسجيل الآن';
                }
            });
        }
        
        // إغلاق modal طرق الدفع
        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }
        
        // اختيار طريقة الدفع
        function selectPaymentMethod(method) {
            // إزالة التحديد من جميع الطرق
            document.querySelectorAll('.payment-method').forEach(item => {
                item.classList.remove('selected');
            });
            
            // تحديد الطريقة المختارة
            event.currentTarget.classList.add('selected');
            document.getElementById(method).checked = true;
            
            // إظهار تفاصيل الدفع
            showPaymentDetails(method);
            
            // تعبئة رقم التليفون المحول إليه تلقائياً بناءً على طريقة الدفع
            fillReceiverPhone(method);
        }
        
        // تعبئة رقم التليفون المحول إليه تلقائياً
        function fillReceiverPhone(method) {
            const receiverPhoneInput = document.getElementById('receiverPhone');
            
            // قائمة بأرقام الحسابات الافتراضية لطرق الدفع المختلفة
            const defaultNumbers = {
                'vodafone_cash': '01000000000',
                'orange_money': '01000000000', 
                'etisalat_cash': '01000000000',
                'bank_transfer': '01000000000',
                'paypal': 'paypal@example.com',
                'credit_card': '01000000000'
            };
            
            // تعبئة الرقم الافتراضي فوراً
            if (defaultNumbers[method]) {
                receiverPhoneInput.value = defaultNumbers[method];
            } else {
                receiverPhoneInput.value = '01000000000';
            }
        }
        
        // تحديث التعليمات المخصصة
        function updatePaymentInstructions(method) {
            const instructionsList = document.getElementById('dynamicInstructions');
            if (!instructionsList) return;
            
            // التعليمات الأساسية
            let instructions = [
                'تأكد من صحة البيانات المدخلة',
                'ارفع صورة واضحة لإثبات الدفع (JPG, PNG, PDF)',
                'الحد الأقصى لحجم الملف: 5 ميجابايت',
                'سيتم مراجعة طلبك خلال 24 ساعة',
                'ستتلقى إشعار عند الموافقة على الدفع',
                'احتفظ بإثبات الدفع لحين الموافقة'
            ];
            
            // إضافة تعليمات مخصصة إذا كانت متوفرة
            if (method.important_instructions || method.instructions) {
                const customInstructions = method.important_instructions || method.instructions;
                instructions.unshift(`⚠️ ${customInstructions}`);
            }
            
            // إضافة تعليمات خاصة برقم الحساب
            if (method.wallet_number || method.account_number) {
                const accountNumber = method.wallet_number || method.account_number;
                instructions.unshift(`💳 تأكد من التحويل إلى الرقم: ${accountNumber}`);
            }
            
            // تحديث قائمة التعليمات
            instructionsList.innerHTML = instructions.map(instruction => `<li>${instruction}</li>`).join('');
        }
        
        // إظهار تفاصيل الدفع
        function showPaymentDetails(method) {
            const paymentDetails = document.getElementById('paymentDetails');
            const confirmBtn = document.getElementById('confirmPaymentBtn');
            const selectedPaymentInfo = document.getElementById('selectedPaymentInfo');
            
            // إظهار قسم التفاصيل
            paymentDetails.style.display = 'block';
            confirmBtn.style.display = 'block';
            
            // إضافة تأثير بصري
            paymentDetails.style.animation = 'fadeInUp 0.5s ease';
            
            // الحصول على بيانات طريقة الدفع من قاعدة البيانات
            fetch('ajax/get_payment_method_details.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    method_code: method
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // عرض تفاصيل طريقة الدفع
                    let detailsHtml = `
                        <h4>${data.method.name_ar}</h4>
                        <p><strong>طريقة الدفع:</strong> ${data.method.name_ar}</p>
                    `;
                    
                    // إضافة رقم المحفظة/الحساب إذا كان متوفراً
                    if (data.method.wallet_number || data.method.account_number) {
                        const accountNumber = data.method.wallet_number || data.method.account_number;
                        detailsHtml += `
                            <p><strong>رقم الحساب/المحفظة:</strong></p>
                            <div class="wallet-number">${accountNumber}</div>
                        `;
                        // تعبئة رقم التليفون المحول إليه تلقائياً بالرقم الفعلي من قاعدة البيانات
                        document.getElementById('receiverPhone').value = accountNumber;
                    } else {
                        // إذا لم يكن هناك رقم حساب، استخدم الرقم الافتراضي
                        document.getElementById('receiverPhone').value = '01000000000';
                    }
                    
                    // إضافة التعليمات المهمة إذا كانت متوفرة
                    if (data.method.instructions || data.method.important_instructions) {
                        const instructions = data.method.instructions || data.method.important_instructions;
                        detailsHtml += `
                            <p><strong>تعليمات مهمة:</strong></p>
                            <div style="background: var(--warning); color: var(--primary-dark); padding: 10px; border-radius: 8px; margin: 10px 0; font-weight: 600;">
                                ⚠️ ${instructions}
                            </div>
                        `;
                    }
                    
                    // إضافة الوصف إذا كان متوفراً
                    if (data.method.description_ar) {
                        detailsHtml += `<p><strong>الوصف:</strong> ${data.method.description_ar}</p>`;
                    }
                    
                    selectedPaymentInfo.innerHTML = detailsHtml;
                    
                    // تحديث التعليمات المخصصة
                    updatePaymentInstructions(data.method);
                } else {
                    // عرض تفاصيل افتراضية في حالة الخطأ
                    selectedPaymentInfo.innerHTML = `
                        <h4>طريقة الدفع المختارة</h4>
                        <p><strong>الطريقة:</strong> ${method}</p>
                        <p>يرجى ملء البيانات التالية لإكمال عملية الدفع</p>
                    `;
                    
                    // تعبئة رقم افتراضي
                    document.getElementById('receiverPhone').value = '01000000000';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // عرض تفاصيل افتراضية في حالة الخطأ
                selectedPaymentInfo.innerHTML = `
                    <h4>طريقة الدفع المختارة</h4>
                    <p><strong>الطريقة:</strong> ${method}</p>
                    <p>يرجى ملء البيانات التالية لإكمال عملية الدفع</p>
                `;
                
                // تعبئة رقم افتراضي
                document.getElementById('receiverPhone').value = '01000000000';
            });
        }
        
        // إكمال عملية الشراء
        function proceedToCheckout(paymentMethod = null) {
            let method = paymentMethod;
            
            if (!method) {
                const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
                if (!selectedMethod) {
                    showMessage('يرجى اختيار طريقة الدفع', 'error');
                    return;
                }
                method = selectedMethod.value;
            }
            
            // التحقق من صحة النموذج
            const form = document.getElementById('paymentForm');
            const formData = new FormData(form);
            
            // التحقق من البيانات المطلوبة
            const senderName = document.getElementById('senderName').value.trim();
            const senderPhone = document.getElementById('senderPhone').value.trim();
            const receiverPhone = document.getElementById('receiverPhone').value.trim();
            const paymentProof = document.getElementById('paymentProof').files[0];
            
            if (!senderName) {
                showMessage('يرجى إدخال الاسم الكامل', 'error');
                return;
            }
            
            if (!senderPhone) {
                showMessage('يرجى إدخال رقم التليفون المحول منه', 'error');
                return;
            }
            
            if (!receiverPhone) {
                showMessage('يرجى إدخال رقم التليفون المحول إليه', 'error');
                return;
            }
            
            if (!paymentProof) {
                showMessage('يرجى رفع إثبات الدفع', 'error');
                return;
            }
            
            const checkoutBtn = document.getElementById('confirmPaymentBtn');
            if (checkoutBtn) {
                checkoutBtn.disabled = true;
                checkoutBtn.textContent = '⏳ جاري المعالجة...';
            }
            
            // إعداد البيانات للإرسال
            const submitData = new FormData();
            submitData.append('payment_method', method);
            submitData.append('sender_name', senderName);
            submitData.append('sender_phone', senderPhone);
            submitData.append('receiver_phone', receiverPhone);
            submitData.append('payment_proof', paymentProof);
            
            fetch('ajax/checkout.php', {
                method: 'POST',
                body: submitData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message || 'تم إرسال طلب الدفع بنجاح! سيتم مراجعته خلال 24 ساعة.', 'success');
                    closePaymentModal();
                    
                    // إعادة توجيه تلقائي لمحتوى الكورس إذا كان المبلغ صفر
                    if (data.auto_redirect && data.enrolled_courses && data.enrolled_courses.length > 0) {
                        setTimeout(() => {
                            // الانتقال إلى أول كورس مسجل
                            const firstCourse = data.enrolled_courses[0];
                            window.location.href = `course.php?id=${firstCourse.id}`;
                        }, 2000);
                    } else {
                        // الانتقال إلى لوحة التحكم
                        setTimeout(() => {
                            window.location.href = 'dashboard.php';
                        }, 3000);
                    }
                } else {
                    showMessage(data.error || 'فشل في إرسال طلب الدفع', 'error');
                    if (checkoutBtn) {
                        checkoutBtn.disabled = false;
                        checkoutBtn.textContent = '💳 تأكيد الدفع';
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('حدث خطأ في الاتصال', 'error');
                if (checkoutBtn) {
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = '💳 تأكيد الدفع';
                }
            });
        }
        
        // إظهار الرسائل
        function showMessage(message, type) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message message-${type}`;
            messageDiv.textContent = message;
            messageDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 600;
                z-index: 10000;
                animation: slideIn 0.3s ease;
            `;
            
            if (type === 'success') {
                messageDiv.style.background = '#4CAF50';
            } else if (type === 'error') {
                messageDiv.style.background = '#f44336';
            } else if (type === 'warning') {
                messageDiv.style.background = '#ff9800';
            }
            
            document.body.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.remove();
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
        `;
        document.head.appendChild(style);
        
        // إغلاق modal عند النقر خارجه
        window.onclick = function(event) {
            const paymentModal = document.getElementById('paymentModal');
            
            if (event.target === paymentModal) {
                closePaymentModal();
            }
        }
        
        // التعامل مع رفع الملفات
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('paymentProof');
            const fileLabel = document.querySelector('.file-input-label');
            
            if (fileInput && fileLabel) {
                fileLabel.addEventListener('click', function() {
                    fileInput.click();
                });
                
                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        const file = this.files[0];
                        const fileName = file.name;
                        const fileSize = (file.size / 1024 / 1024).toFixed(2);
                        const maxSize = 5; // 5 MB
                        
                        // التحقق من حجم الملف
                        if (file.size > maxSize * 1024 * 1024) {
                            showMessage(`حجم الملف كبير جداً. الحد الأقصى ${maxSize} MB`, 'error');
                            this.value = '';
                            return;
                        }
                        
                        // التحقق من نوع الملف
                        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
                        if (!allowedTypes.includes(file.type)) {
                            showMessage('نوع الملف غير مدعوم. يرجى رفع صورة أو ملف PDF', 'error');
                            this.value = '';
                            return;
                        }
                        
                        fileLabel.innerHTML = `
                            <i class="fas fa-check-circle" style="color: var(--success);"></i>
                            <span>تم اختيار الملف: ${fileName} (${fileSize} MB)</span>
                        `;
                        fileLabel.style.borderColor = 'var(--success)';
                        fileLabel.style.background = 'rgba(0, 212, 170, 0.1)';
                    }
                });
            }
        });
        
        // إعادة تعيين النموذج عند إغلاق Modal
        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
            
            // إعادة تعيين النموذج
            const form = document.getElementById('paymentForm');
            if (form) {
                form.reset();
            }
            
            // إعادة تعيين عرض الملف
            const fileLabel = document.querySelector('.file-input-label');
            if (fileLabel) {
                fileLabel.innerHTML = `
                    <i class="fas fa-upload"></i>
                    <span>اضغط لرفع صورة أو ملف PDF للإثبات</span>
                `;
                fileLabel.style.borderColor = 'var(--border)';
                fileLabel.style.background = 'var(--primary-dark)';
            }
            
            // إخفاء تفاصيل الدفع
            const paymentDetails = document.getElementById('paymentDetails');
            const confirmBtn = document.getElementById('confirmPaymentBtn');
            if (paymentDetails) {
                paymentDetails.style.display = 'none';
            }
            if (confirmBtn) {
                confirmBtn.style.display = 'none';
            }
            
            // إزالة التحديد من طرق الدفع
            document.querySelectorAll('.payment-method').forEach(item => {
                item.classList.remove('selected');
            });
            
            document.querySelectorAll('input[name="payment_method"]').forEach(input => {
                input.checked = false;
            });
            
            // إعادة تعيين حقل رقم التليفون المحول إليه
            const receiverPhoneInput = document.getElementById('receiverPhone');
            if (receiverPhoneInput) {
                receiverPhoneInput.value = '';
            }
            
            // إعادة تعيين التعليمات إلى الافتراضية
            const instructionsList = document.getElementById('dynamicInstructions');
            if (instructionsList) {
                instructionsList.innerHTML = `
                    <li>تأكد من صحة البيانات المدخلة</li>
                    <li>ارفع صورة واضحة لإثبات الدفع (JPG, PNG, PDF)</li>
                    <li>الحد الأقصى لحجم الملف: 5 ميجابايت</li>
                    <li>سيتم مراجعة طلبك خلال 24 ساعة</li>
                    <li>ستتلقى إشعار عند الموافقة على الدفع</li>
                    <li>احتفظ بإثبات الدفع لحين الموافقة</li>
                `;
            }
        }
        // تطبيق الكوبون من صفحة السلة
        function applyCouponFromCart() {
            const input = document.getElementById('couponCodeInputCart');
            if (!input) return;
            const code = input.value.trim();
            if (!code) { showMessage('من فضلك أدخل كود الكوبون', 'error'); return; }
            showMessage('⏳ جاري تطبيق الكوبون...', 'warning');
            fetch('ajax/apply_coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showMessage('✅ تم تطبيق الكوبون بنجاح', 'success');
                    // تحديث نص الزر بناءً على المجموع النهائي
                    updateCheckoutButton(data.total_after);
                    setTimeout(() => { location.reload(); }, 800);
                } else {
                    showMessage(data.error || 'الكوبون غير صالح', 'error');
                }
            })
            .catch(() => {
                showMessage('حدث خطأ في الاتصال', 'error');
            });
        }

        // تحديث نص زر الدفع بناءً على المجموع
        function updateCheckoutButton(totalAfter) {
            const checkoutBtn = document.getElementById('checkoutButton');
            if (checkoutBtn) {
                if (totalAfter == 0) {
                    checkoutBtn.innerHTML = '🎓 التسجيل الآن';
                } else {
                    checkoutBtn.innerHTML = '💳 إكمال عملية الشراء';
                }
            }
        }

        // إزالة الكوبون من صفحة السلة
        function removeCoupon() {
            fetch('ajax/remove_coupon.php', { method: 'POST' })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showMessage('تم إزالة الكوبون', 'success');
                    // تحديث نص الزر عند إزالة الكوبون
                    if (data.total_after !== undefined) {
                        updateCheckoutButton(data.total_after);
                    }
                    setTimeout(() => { location.reload(); }, 600);
                } else {
                    showMessage('تعذر إزالة الكوبون', 'error');
                }
            })
            .catch(() => showMessage('حدث خطأ في الاتصال', 'error'));
        }
    </script>
</body>
</html>
