<?php
/**
 * إدارة الأجهزة - لوحة تحكم الأدمن
 * Device Management - Admin Panel
 */

// تضمين ملفات النظام
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/device_manager.php';
require_once '../includes/functions.php';
require_once 'admin-header.php';

// التحقق من صلاحيات الأدمن
requireAdmin();

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();
$deviceManager = new DeviceManager($conn);

// معالجة الطلبات
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'deactivate_device':
                if (isset($_POST['device_id'])) {
                    $result = $deviceManager->deactivateDevice($_POST['device_id'], $_SESSION['user_id']);
                    if ($result) {
                        $message = 'تم إلغاء تفعيل الجهاز بنجاح. لن يتمكن المستخدم من استخدام هذا الجهاز حتى يتم تفعيله مجدداً.';
                    } else {
                        $message = 'فشل إلغاء تفعيل الجهاز. برجاء المحاولة لاحقاً.';
                        $messageType = 'error';
                    }
                }
                break;
            
            case 'activate_device':
                if (isset($_POST['device_id'])) {
                    $result = $deviceManager->activateDevice($_POST['device_id'], $_SESSION['user_id']);
                    if ($result) {
                        $message = 'تم تفعيل الجهاز بنجاح. أصبح الجهاز مسموحاً له بالوصول.';
                    } else {
                        $message = 'فشل تفعيل الجهاز. برجاء المحاولة لاحقاً.';
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'update_max_devices':
                if (isset($_POST['user_id'], $_POST['max_devices'])) {
                    $result = $deviceManager->updateUserMaxDevices($_POST['user_id'], $_POST['max_devices']);
                    if ($result) {
                        $message = 'تم تحديث الحد الأقصى للأجهزة لهذا المستخدم بنجاح.';
                    } else {
                        $message = 'فشل تحديث الحد الأقصى للأجهزة. برجاء المحاولة لاحقاً.';
                        $messageType = 'error';
                    }
                }
                break;

            case 'ban_user':
                if (isset($_POST['user_id'])) {
                    // حظر المستخدم: اجعل الحد الأقصى 0 وعطّل جميع أجهزته
                    $conn->beginTransaction();
                    try {
                        $banSql = "UPDATE users SET max_devices = 0 WHERE id = :user_id";
                        $banStmt = $conn->prepare($banSql);
                        $banStmt->bindParam(':user_id', $_POST['user_id']);
                        $banStmt->execute();

                        $deactivateSql = "UPDATE user_devices SET is_active = 0, updated_at = NOW() WHERE user_id = :user_id";
                        $deactStmt = $conn->prepare($deactivateSql);
                        $deactStmt->bindParam(':user_id', $_POST['user_id']);
                        $deactStmt->execute();

                        $conn->commit();
                        $message = 'تم حظر المستخدم وتعطيل جميع أجهزته. تم ضبط الحد الأقصى للأجهزة إلى 0.';
                    } catch (Exception $e) {
                        $conn->rollBack();
                        $message = 'فشل حظر المستخدم. لم يتم تطبيق أي تغييرات.';
                        $messageType = 'error';
                    }
                }
                break;

            case 'unban_user':
                if (isset($_POST['user_id'])) {
                    // فك الحظر: إعادة حد الأجهزة إلى 2 (يمكن تعديله لاحقاً)، لا نفعّل الأجهزة تلقائياً
                    try {
                        $unbanSql = "UPDATE users SET max_devices = CASE WHEN max_devices = 0 THEN 1 ELSE max_devices END WHERE id = :user_id";
                        $unbanStmt = $conn->prepare($unbanSql);
                        $unbanStmt->bindParam(':user_id', $_POST['user_id']);
                        $unbanStmt->execute();

                        $message = 'تم فك الحظر لهذا المستخدم. تم إعادة الحد الأقصى للأجهزة إلى 1 جهاز.';
                    } catch (Exception $e) {
                        $message = 'فشل فك الحظر. برجاء المحاولة لاحقاً.';
                        $messageType = 'error';
                    }
                }
                break;
        }
    }
}

// الحصول على قائمة المستخدمين مع أجهزتهم
$sql = "SELECT 
            u.id, u.name, u.email, u.role, u.max_devices,
            COUNT(ud.id) as total_devices,
            COUNT(CASE WHEN ud.is_active = 1 THEN 1 END) as active_devices,
            MAX(ud.last_activity) as last_device_activity
        FROM users u
        LEFT JOIN user_devices ud ON u.id = ud.user_id
        WHERE u.role = 'student'
        GROUP BY u.id
        ORDER BY u.name";

$stmt = $conn->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll();

// الحصول على إحصائيات عامة
$stats = $deviceManager->getDeviceStats();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأجهزة - لوحة التحكم</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin-styles.css" rel="stylesheet">
    <style>
        :root {
            /* نظام الألوان الموحد مع باقي النظام */
            --primary-color: #006666;
            --primary-dark: #004d4d;
            --secondary-color: #20B2AA;
            --accent-color: #4A2C17;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --light-color: #f8fafc;
            --dark-color: #2c3e50;
            
            /* التدرجات المتطابقة مع النظام */
            --primary-gradient: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            --secondary-gradient: linear-gradient(135deg, #20B2AA 0%, #4A2C17 100%);
            --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
            --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --danger-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            --info-gradient: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            --brown-gradient: linear-gradient(135deg, #4A2C17 0%, #8B4513 100%);
            
            /* الظلال والألوان */
            --light-bg: #f8fafc;
            --white: #ffffff;
            --shadow-light: 0 1px 2px 0 rgba(0, 102, 102, 0.05);
            --shadow-medium: 0 4px 6px -1px rgba(0, 102, 102, 0.08);
            --shadow-heavy: 0 10px 15px -3px rgba(0, 102, 102, 0.08);
            --border-radius: 24px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --border-color: rgba(0, 102, 102, 0.1);
        }

        body {
            background: linear-gradient(135deg, 
                rgba(0, 102, 102, 0.05) 0%, 
                rgba(32, 178, 170, 0.08) 25%,
                rgba(255, 255, 255, 0.9) 50%,
                rgba(74, 44, 23, 0.03) 75%,
                rgba(0, 102, 102, 0.05) 100%
            );
            font-family: 'Cairo', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            color: var(--dark-color);
            line-height: 1.6;
        }

        .main-content {
            padding: 2rem 0;
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-heavy);
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .page-header h1 {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
            position: relative;
            z-index: 1;
        }

        .page-header p {
            color: var(--secondary-color);
            font-size: 1.1rem;
            margin: 0;
            font-weight: 500;
        }

        /* إحصائيات حديثة */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stats-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow-medium);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-heavy);
        }

        .stats-card:hover::before {
            opacity: 1;
        }

        .stats-card.primary::before { background: var(--primary-gradient); }
        .stats-card.success::before { background: var(--success-gradient); }
        .stats-card.warning::before { background: var(--warning-gradient); }
        .stats-card.danger::before { background: var(--danger-gradient); }

        .stats-card .d-flex {
            align-items: center;
        }

        .stats-card .icon-container {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 1rem;
            background: var(--primary-gradient);
            box-shadow: var(--shadow-light);
        }

        .stats-card.success .icon-container { background: var(--success-gradient); }
        .stats-card.warning .icon-container { background: var(--warning-gradient); }
        .stats-card.danger .icon-container { background: var(--danger-gradient); }

        .stats-card .icon-container i {
            font-size: 2rem;
            color: var(--white);
        }

        .stats-card h3 {
            font-size: 3rem;
            font-weight: 800;
            margin: 0;
            color: var(--dark-color);
            line-height: 1;
        }

        .stats-card p {
            color: var(--secondary-color);
            font-size: 1rem;
            margin: 0.5rem 0 0 0;
            font-weight: 500;
        }

        /* بطاقة المستخدمين */
        .users-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-heavy);
            border: 1px solid rgba(255, 255, 255, 0.3);
            overflow: hidden;
            transition: var(--transition);
            position: relative;
        }

        .users-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .users-card:hover::before {
            opacity: 1;
        }

        .card-header {
            background: var(--primary-gradient);
            color: var(--white);
            padding: 1.5rem 2rem;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(45deg, rgba(255,255,255,0.1), transparent),
                radial-gradient(circle at 30% 20%, rgba(255,255,255,0.2), transparent 50%);
            opacity: 0.6;
        }

        .card-header h5 {
            margin: 0;
            font-weight: 600;
            font-size: 1.4rem;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card-header h5 i {
            color: var(--accent-color);
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        .card-body {
            padding: 2rem;
        }

        /* شريط الأدوات */
        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-container {
            position: relative;
            flex: 1;
            max-width: 400px;
        }

        .search-container .input-group-text {
            background: var(--light-bg);
            border: 2px solid #e9ecef;
            border-left: none;
            color: #6c757d;
        }

        .search-container .form-control {
            border: 2px solid #e9ecef;
            border-right: none;
            background: var(--white);
            transition: var(--transition);
        }

        .search-container .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        /* الجدول الحديث */
        .table-container {
            background: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-light);
        }

        .table {
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table thead th {
            background: var(--dark-color);
            color: var(--white);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1.2rem 1rem;
            border: none;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table tbody tr {
            transition: var(--transition);
            border-bottom: 1px solid #f1f3f4;
        }

        .table tbody tr:hover {
            background: linear-gradient(90deg, rgba(0, 102, 102, 0.05) 0%, transparent 100%);
            transform: scale(1.01);
            box-shadow: var(--shadow-light);
        }

        .table tbody tr:last-child {
            border-bottom: none;
        }

        .table td {
            padding: 1.2rem 1rem;
            vertical-align: middle;
            border: none;
            font-size: 0.95rem;
        }

        /* خلايا خاصة */
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 250px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-light);
        }

        .user-avatar i {
            color: var(--white);
            font-size: 1.5rem;
        }

        .user-details h6 {
            margin: 0;
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }

        .user-details small {
            color: #6c757d;
            font-size: 0.85rem;
        }

        /* الحالات */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-badge.active {
            background: var(--success-gradient);
            color: var(--white);
        }

        .status-badge.banned {
            background: var(--danger-gradient);
            color: var(--white);
        }

        /* شريط التقدم */
        .progress-container {
            min-width: 120px;
        }

        .progress {
            height: 8px;
            border-radius: 10px;
            background: #e9ecef;
            overflow: hidden;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
        }

        .progress-bar {
            border-radius: 10px;
            transition: var(--transition);
            position: relative;
        }

        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.2) 25%, transparent 25%);
            background-size: 10px 10px;
            animation: progress-stripes 1s linear infinite;
        }

        @keyframes progress-stripes {
            0% { background-position: 0 0; }
            100% { background-position: 10px 0; }
        }

        /* الأزرار */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.6rem 1.2rem;
            transition: var(--transition);
            border: none;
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
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: var(--transition);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: var(--white);
            box-shadow: var(--shadow-light);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        .btn-success {
            background: var(--secondary-gradient);
            color: var(--white);
            box-shadow: var(--shadow-light);
        }

        .btn-danger {
            background: var(--danger-gradient);
            color: var(--white);
            box-shadow: var(--shadow-light);
        }

        .btn-info {
            background: var(--info-gradient);
            color: var(--white);
            box-shadow: var(--shadow-light);
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }

        /* المودال */
        .modal-content {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-heavy);
            overflow: hidden;
        }

        .modal-header {
            background: var(--primary-gradient);
            color: var(--white);
            border: none;
            padding: 1.5rem 2rem;
            position: relative;
            overflow: hidden;
        }

        .modal-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(45deg, rgba(255,255,255,0.1), transparent),
                radial-gradient(circle at 30% 20%, rgba(255,255,255,0.2), transparent 50%);
            opacity: 0.6;
        }

        .modal-title {
            position: relative;
            z-index: 1;
        }

        .modal-title {
            font-weight: 600;
            font-size: 1.3rem;
        }

        .modal-body {
            padding: 2rem;
            max-height: 70vh;
            overflow-y: auto;
        }

        /* بطاقة الجهاز */
        .device-card {
            background: var(--white);
            border: 1px solid #e9ecef;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-light);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .device-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
        }

        .device-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        .device-type-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-left: 1rem;
        }

        .device-status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .device-status.active {
            background: var(--success-gradient);
            color: var(--white);
        }

        .device-status.inactive {
            background: var(--danger-gradient);
            color: var(--white);
        }

        /* التنبيهات */
        .alert {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-light);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%);
            color: var(--success-color);
            border-right: 4px solid var(--success-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
            color: var(--danger-color);
            border-right: 4px solid var(--danger-color);
        }

        /* التجاوب */
        @media (max-width: 1200px) {
            .stats-container {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem 0;
            }

            .page-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .stats-card {
                padding: 1.5rem;
            }

            .stats-card h3 {
                font-size: 2.5rem;
            }

            .card-body {
                padding: 1.5rem;
            }

            .table-toolbar {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
            }

            .search-container {
                max-width: none;
            }

            .table-responsive {
                border-radius: var(--border-radius);
                overflow: hidden;
            }

            .table thead th,
            .table td {
                padding: 0.8rem 0.5rem;
                font-size: 0.85rem;
            }

            .user-info-cell {
                min-width: auto;
                gap: 0.5rem;
            }

            .user-avatar {
                width: 40px;
                height: 40px;
            }

            .user-avatar i {
                font-size: 1.2rem;
            }

            .modal-body {
                padding: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .page-header h1 {
                font-size: 1.8rem;
            }

            .stats-card h3 {
                font-size: 2rem;
            }

            .stats-card .icon-container {
                width: 60px;
                height: 60px;
            }

            .stats-card .icon-container i {
                font-size: 1.5rem;
            }

            .table thead th,
            .table td {
                padding: 0.6rem 0.3rem;
                font-size: 0.8rem;
            }

            .btn {
                padding: 0.5rem 1rem;
                font-size: 0.8rem;
            }

            .device-card {
                padding: 1rem;
            }
        }

        /* تحسينات إضافية */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: var(--white);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <?php include 'admin-sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="page-header">
                        <h1><i class="fas fa-mobile-alt"></i> إدارة الأجهزة</h1>
                        <p>إدارة أجهزة المستخدمين وتحديد الحد الأقصى المسموح به</p>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
                            <?= htmlspecialchars($message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- إحصائيات عامة -->
                    <div class="stats-container fade-in">
                        <div class="stats-card primary">
                            <div class="d-flex align-items-center">
                                <div class="icon-container">
                                    <i class="fas fa-mobile-alt"></i>
                                </div>
                                <div>
                                    <h3><?= $stats['total_devices'] ?? 0 ?></h3>
                                    <p>إجمالي الأجهزة</p>
                                </div>
                            </div>
                        </div>
                        <div class="stats-card success">
                            <div class="d-flex align-items-center">
                                <div class="icon-container">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div>
                                    <h3><?= $stats['active_devices'] ?? 0 ?></h3>
                                    <p>الأجهزة النشطة</p>
                                </div>
                            </div>
                        </div>
                        <div class="stats-card warning">
                            <div class="d-flex align-items-center">
                                <div class="icon-container">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <h3><?= $stats['total_users'] ?? 0 ?></h3>
                                    <p>المستخدمين</p>
                                </div>
                            </div>
                        </div>
                        <div class="stats-card danger">
                            <div class="d-flex align-items-center">
                                <div class="icon-container">
                                    <i class="fas fa-tablet-alt"></i>
                                </div>
                                <div>
                                    <h3><?= $stats['mobile_devices'] + $stats['tablet_devices'] ?? 0 ?></h3>
                                    <p>الأجهزة المحمولة</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- قائمة المستخدمين -->
                    <div class="users-card">
                        <div class="card-header">
                            <h5><i class="fas fa-users"></i> قائمة المستخدمين وأجهزتهم</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-toolbar">
                                <div class="search-container">
                                    <div class="input-group">
                                        <input type="text" id="usersSearch" class="form-control" placeholder="ابحث بالاسم أو البريد الإلكتروني..." />
                                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    </div>
                                </div>
                                <div class="text-muted small d-flex align-items-center">
                                    <i class="fas fa-info-circle me-2"></i>
                                    استخدم البحث لتصفية القائمة
                                </div>
                            </div>
                            <div class="table-container">
                                <div class="table-responsive">
                                    <table class="table align-middle" id="usersDevicesTable">
                                    <thead>
                                        <tr>
                                            <th>اسم المستخدم</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>الحالة</th>
                                            <th>الحد الأقصى</th>
                                            <th>الأجهزة النشطة</th>
                                            <th>نسبة الاستخدام</th>
                                            <th>إجمالي الأجهزة</th>
                                            <th>آخر نشاط</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td class="user-info-cell" title="<?= htmlspecialchars(($user['name'] ?? '') . ' — ' . ($user['email'] ?? '')) ?>">
                                                    <div class="user-avatar">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <div class="user-details">
                                                        <h6><?= htmlspecialchars($user['name']) ?></h6>
                                                        <small><?= htmlspecialchars($user['email']) ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="text-truncate" style="max-width: 240px;" title="<?= htmlspecialchars($user['email']) ?>">
                                                        <?= htmlspecialchars($user['email']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php $isBanned = (int)($user['max_devices'] ?? 0) === 0; ?>
                                                    <span class="status-badge <?= $isBanned ? 'banned' : 'active' ?>">
                                                        <i class="fas fa-<?= $isBanned ? 'ban' : 'check-circle' ?>"></i>
                                                        <?= $isBanned ? 'محظور' : 'نشط' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <form method="post" class="d-inline">
                                                        <input type="hidden" name="action" value="update_max_devices">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        <div class="input-group input-group-sm" style="width: 120px;">
                                                            <input type="number" name="max_devices" class="form-control" 
                                                                   value="<?= $user['max_devices'] ?>" min="1" max="10">
                                                            <button type="submit" class="btn btn-primary btn-sm">
                                                                <i class="fas fa-save"></i>
                                                            </button>
                                                        </div>
                                                    </form>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $user['active_devices'] > 0 ? 'success' : 'secondary' ?>">
                                                        <?= $user['active_devices'] ?>
                                                    </span>
                                                </td>
                                                <td class="progress-container">
                                                    <?php 
                                                        $max = max(1, (int)$user['max_devices']);
                                                        $active = (int)$user['active_devices'];
                                                        $util = (int)round(($active / $max) * 100);
                                                        $barClass = 'bg-success';
                                                        if ($util >= 90) { $barClass = 'bg-danger'; }
                                                        elseif ($util >= 60) { $barClass = 'bg-warning'; }
                                                    ?>
                                                    <div class="progress">
                                                        <div class="progress-bar <?= $barClass ?>" role="progressbar" style="width: <?= $util ?>%;" aria-valuenow="<?= $util ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <small class="text-muted mt-1 d-block"><?= $util ?>% من الحد</small>
                                                </td>
                                                <td><?= $user['total_devices'] ?></td>
                                                <td>
                                                    <?php if ($user['last_device_activity']): ?>
                                                        <small class="text-muted">
                                                            <?= date('Y-m-d H:i', strtotime($user['last_device_activity'])) ?>
                                                        </small>
                                                    <?php else: ?>
                                                        <small class="text-muted">لا يوجد</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex gap-2 justify-content-end flex-wrap">
                                                        <button type="button" class="btn btn-info btn-sm" 
                                                                onclick="showUserDevices(<?= $user['id'] ?>, '<?= htmlspecialchars($user['name']) ?>')">
                                                            <i class="fas fa-eye"></i> عرض الأجهزة
                                                        </button>
                                                        <?php if ((int)($user['max_devices'] ?? 0) === 0): ?>
                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="action" value="unban_user">
                                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                <button type="submit" class="btn btn-success btn-sm">
                                                                    <i class="fas fa-unlock"></i> فك الحظر
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <form method="post" class="d-inline" onsubmit="return confirm('سيتم حظر المستخدم وتعطيل جميع أجهزته. هل أنت متأكد؟');">
                                                                <input type="hidden" name="action" value="ban_user">
                                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm">
                                                                    <i class="fas fa-ban"></i> حظر المستخدم
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- مودال عرض أجهزة المستخدم -->
    <div class="modal fade" id="userDevicesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-mobile-alt"></i> 
                        أجهزة المستخدم: <span id="modalUserName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="userDevicesContent">
                    <div class="text-center py-4">
                        <div class="loading-spinner mx-auto mb-3"></div>
                        <p class="text-muted">جاري تحميل البيانات...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // تصفية الجدول بالبحث
        (function setupUsersSearch(){
            const input = document.getElementById('usersSearch');
            const table = document.getElementById('usersDevicesTable');
            if (!input || !table) return;
            input.addEventListener('input', function(){
                const q = this.value.trim().toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const nameCell = row.children[0]?.innerText.toLowerCase() || '';
                    const emailCell = row.children[1]?.innerText.toLowerCase() || '';
                    const match = nameCell.includes(q) || emailCell.includes(q);
                    row.style.display = match ? '' : 'none';
                });
            });
        })();

        // عرض أجهزة المستخدم
        function showUserDevices(userId, userName) {
            document.getElementById('modalUserName').textContent = userName;
            document.getElementById('userDevicesContent').innerHTML = `
                <div class="text-center py-4">
                    <div class="loading-spinner mx-auto mb-3"></div>
                    <p class="text-muted">جاري تحميل البيانات...</p>
                </div>
            `;
            
            // إظهار المودال
            const modal = new bootstrap.Modal(document.getElementById('userDevicesModal'));
            modal.show();
            
            // تحميل بيانات الأجهزة
            console.log('طلب أجهزة للمستخدم:', userId);
            
            fetch('ajax/get_user_devices.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                credentials: 'same-origin',
                body: 'user_id=' + encodeURIComponent(userId)
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text();
            })
            .then(text => {
                console.log('Raw response:', text);
                try {
                    const data = JSON.parse(text);
                    console.log('Parsed data:', data);
                    
                    if (data.success) {
                        console.log('عدد الأجهزة المُرجعة:', data.devices ? data.devices.length : 0);
                        displayUserDevices(data.devices || []);
                    } else {
                        console.error('خطأ من الخادم:', data.message);
                        document.getElementById('userDevicesContent').innerHTML = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                خطأ في تحميل البيانات: ${data.message || 'حدث خطأ غير معروف'}
                            </div>
                        `;
                    }
                } catch (parseError) {
                    console.error('خطأ في تحليل JSON:', parseError);
                    console.error('النص الأصلي:', text);
                    document.getElementById('userDevicesContent').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            خطأ في تحليل استجابة الخادم
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Network Error:', error);
                document.getElementById('userDevicesContent').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        حدث خطأ في الاتصال بالخادم
                    </div>
                `;
            });
        }
        
        // عرض أجهزة المستخدم
        function displayUserDevices(devices) {
            let html = '';
            
            if (devices.length === 0) {
                html = `
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-mobile-alt fa-4x mb-4" style="color: #e9ecef;"></i>
                        <h5 class="mb-3">لا توجد أجهزة مسجلة</h5>
                        <p>لم يسجل هذا المستخدم أي أجهزة حتى الآن</p>
                    </div>
                `;
            } else {
                devices.forEach(device => {
                    const deviceTypeIcon = getDeviceTypeIcon(device.device_type);
                    const statusClass = device.is_active == 1 ? 'active' : 'inactive';
                    const statusText = device.is_active == 1 ? 'نشط' : 'غير نشط';
                    
                    html += `
                        <div class="device-card fade-in">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center">
                                        <i class="${deviceTypeIcon} device-type-icon"></i>
                                        <div>
                                            <h6 class="mb-1 fw-bold">${device.device_name}</h6>
                                            <small class="text-muted">
                                                <i class="fas fa-globe me-1"></i>${device.browser}
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-desktop me-1"></i>${device.os}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <div class="mb-3">
                                        <span class="device-status ${statusClass}">
                                            <i class="fas fa-${device.is_active == 1 ? 'check-circle' : 'times-circle'} me-1"></i>
                                            ${statusText}
                                        </span>
                                    </div>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            آخر نشاط: ${formatDate(device.last_activity)}
                                        </small>
                                    </div>
                                    ${device.is_active == 1 ? `
                                        <button class="btn btn-danger btn-sm" 
                                                onclick="deactivateDevice(${device.id})">
                                            <i class="fas fa-ban"></i> إلغاء التفعيل
                                        </button>
                                    ` : `
                                        <button class="btn btn-success btn-sm" 
                                                onclick="activateDevice(${device.id})">
                                            <i class="fas fa-check"></i> تفعيل الجهاز
                                        </button>
                                    `}
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            document.getElementById('userDevicesContent').innerHTML = html;
        }
        
        // الحصول على أيقونة نوع الجهاز
        function getDeviceTypeIcon(deviceType) {
            const icons = {
                'mobile': 'fas fa-mobile-alt',
                'tablet': 'fas fa-tablet-alt',
                'desktop': 'fas fa-desktop',
                'unknown': 'fas fa-question-circle'
            };
            return icons[deviceType] || icons['unknown'];
        }
        
        // تنسيق التاريخ
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('ar-SA') + ' ' + date.toLocaleTimeString('ar-SA', {
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        // إلغاء تفعيل جهاز
        function deactivateDevice(deviceId) {
            if (confirm('هل أنت متأكد من إلغاء تفعيل هذا الجهاز؟')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="deactivate_device">
                    <input type="hidden" name="device_id" value="${deviceId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // تفعيل جهاز
        function activateDevice(deviceId) {
            if (confirm('هل تريد تفعيل هذا الجهاز؟')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="activate_device">
                    <input type="hidden" name="device_id" value="${deviceId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
