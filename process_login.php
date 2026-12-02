<?php
/**
 * معالج تسجيل الدخول - معمل الكيمياء
 * Login Handler - Chemistry Lab
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/device_manager.php';

// التحقق من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

// تهيئة متغيرات الخطأ
$errors = [];

// معالجة البيانات المرسلة
if (isset($_POST['email'], $_POST['password'])) {
    
    // تنظيف البيانات
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    // التحقق من صحة البيانات
    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني أو رقم الهاتف مطلوب';
    }
    
    if (empty($password)) {
        $errors[] = 'كلمة المرور مطلوبة';
    }
    
    // إذا لم تكن هناك أخطاء، قم بتسجيل الدخول
    if (empty($errors)) {
        try {
            // الاتصال بقاعدة البيانات
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                // محاولة تسجيل الدخول
                $user = loginUser($conn, $email, $password);
                
                if ($user) {
                    // إنشاء مدير الأجهزة
                    $deviceManager = new DeviceManager($conn);
                    
                    // الحصول على معلومات الجهاز
                    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
                    
                    // إنشاء بصمة الجهاز
                    $deviceFingerprint = $deviceManager->generateDeviceFingerprint($userAgent, $ipAddress);
                    
                    // التحقق من إمكانية تسجيل الدخول من هذا الجهاز
                    $deviceCheck = $deviceManager->canDeviceLogin($user['id'], $deviceFingerprint);
                    
                    if (!$deviceCheck['allowed']) {
                        // حفظ رسالة الخطأ في الجلسة وإعادة التوجيه لصفحة التحذير
                        $_SESSION['device_limit_error'] = $deviceCheck['message'] ?? 'غير مسموح بتسجيل الدخول من هذا الجهاز';
                        $_SESSION['support_contact'] = 'واتساب: 01024620906';
                        
                        $errors[] = $deviceCheck['message'] ?? 'غير مسموح بتسجيل الدخول من هذا الجهاز';
                        
                        // تسجيل محاولة تسجيل دخول مرفوضة بسبب الجهاز
                        try {
                            $securityLogSql = "INSERT INTO security_logs (event_type, user_id, ip_address, event_data) 
                                             VALUES ('device_login_blocked', :user_id, :ip_address, :event_data)";
                            $securityStmt = $conn->prepare($securityLogSql);
                            $securityStmt->bindParam(':user_id', $user['id']);
                            $securityStmt->bindParam(':ip_address', $ipAddress);
                            $eventData = json_encode([
                                'reason' => $deviceCheck['reason'],
                                'current_devices' => $deviceCheck['current_devices'] ?? 0,
                                'max_devices' => $deviceCheck['max_devices'] ?? 1,
                                'user_agent' => $userAgent
                            ]);
                            $securityStmt->bindParam(':event_data', $eventData);
                            $securityStmt->execute();
                        } catch (Exception $e) {
                            // تجاهل خطأ سجل الأمان
                        }
                    } else {
                        // تسجيل الدخول ناجح - تسجيل الجهاز
                        $deviceInfo = $deviceManager->parseUserAgent($userAgent);
                        $deviceManager->registerDevice($user['id'], $deviceFingerprint, $deviceInfo, $ipAddress, $userAgent);
                        
                        // تسجيل بيانات الجلسة
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['role'] = $user['role']; // إصلاح: استخدام 'role' بدلاً من 'user_role'
                        $_SESSION['user_role'] = $user['role']; // للتوافق مع الكود القديم
                        $_SESSION['user_points'] = $user['points'];
                        $_SESSION['user_level'] = $user['level'];
                        $_SESSION['device_fingerprint'] = $deviceFingerprint;
                    
                        // تسجيل الحدث في سجل الأمان (اختياري)
                        try {
                            $securityLogSql = "INSERT INTO security_logs (event_type, user_id, ip_address, event_data) 
                                             VALUES ('login_success', :user_id, :ip_address, :event_data)";
                            $securityStmt = $conn->prepare($securityLogSql);
                            $securityStmt->bindParam(':user_id', $user['id']);
                            $securityStmt->bindParam(':ip_address', $ipAddress);
                            $eventData = json_encode([
                                'method' => (filter_var($email, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone'), 
                                'user_agent' => $userAgent,
                                'device_type' => $deviceInfo['device_type'],
                                'device_name' => $deviceInfo['device_name']
                            ]);
                            $securityStmt->bindParam(':event_data', $eventData);
                            $securityStmt->execute();
                        } catch (Exception $e) {
                            // تجاهل خطأ سجل الأمان إذا لم يكن الجدول موجوداً
                        }
                        
                        // إعادة التوجيه حسب دور المستخدم
                        if ($user['role'] === 'admin') {
                            header('Location: admin/index.php');
                        } else {
                            header('Location: dashboard.php');
                        }
                        exit();
                    }
                    
                } else {
                    $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
                    
                    // تسجيل محاولة تسجيل دخول فاشلة (اختياري)
                    try {
                        $securityLogSql = "INSERT INTO security_logs (event_type, ip_address, event_data) 
                                         VALUES ('login_failed', :ip_address, :event_data)";
                        $securityStmt = $conn->prepare($securityLogSql);
                        $securityStmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                        $eventData = json_encode([
                            (filter_var($email, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone') => $email,
                            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
                        ]);
                        $securityStmt->bindParam(':event_data', $eventData);
                        $securityStmt->execute();
                    } catch (Exception $e) {
                        // تجاهل خطأ سجل الأمان إذا لم يكن الجدول موجوداً
                    }
                }
            } else {
                $errors[] = 'خطأ في الاتصال بقاعدة البيانات';
            }
            
        } catch (Exception $e) {
            error_log("خطأ في تسجيل الدخول: " . $e->getMessage());
            $errors[] = 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى';
        }
    }
} else {
    $errors[] = 'جميع الحقول مطلوبة';
}

// إرجاع الأخطاء
$_SESSION['login_errors'] = $errors;
$_SESSION['login_email'] = $email ?? '';

// إذا كان السبب تجاوز حد الأجهزة، إعادة التوجيه لصفحة التحذير
if (isset($_SESSION['device_limit_error'])) {
    header('Location: device-limit-exceeded.php');
} else {
    header('Location: login.php');
}
exit();
?>
