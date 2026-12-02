<?php
/**
 * معالج تسجيل المستخدمين الجدد - منصة الخبير التعليمية
 * User Registration Handler - Chemistry Platform
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';
require_once 'config/database.php';

// التحقق من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit();
}

// تهيئة متغيرات الخطأ
$errors = [];
$success = false;

// معالجة البيانات المرسلة
if (isset($_POST['name'], $_POST['phone'], $_POST['guardian_phone'], $_POST['email'], $_POST['school'], $_POST['grade'], $_POST['governorate'], $_POST['center'], $_POST['password'], $_POST['password_confirm'])) {
    
    // تنظيف البيانات
    $name = sanitizeInput($_POST['name']);
    $national_id = sanitizeInput($_POST['national_id'] ?? '');
    $phone = sanitizeInput($_POST['phone']);
    $guardian_phone = sanitizeInput($_POST['guardian_phone']);
    $email = sanitizeInput($_POST['email']);
    $school = sanitizeInput($_POST['school']);
    $grade = sanitizeInput($_POST['grade']);
    $governorate = sanitizeInput($_POST['governorate']);
    $center = sanitizeInput($_POST['center']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    
    // التحقق من صحة البيانات
    if (empty($name)) {
        $errors[] = 'الاسم مطلوب';
    } elseif (strlen($name) < 2) {
        $errors[] = 'الاسم يجب أن يكون على الأقل حرفين';
    }
    
    // التحقق من الرقم القومي (اختياري)
    if (!empty($national_id) && strlen($national_id) !== 14) {
        $errors[] = 'الرقم القومي يجب أن يكون 14 رقم';
    }
    
    if (empty($phone)) {
        $errors[] = 'رقم الهاتف مطلوب';
    } elseif (!validateEgyptianPhone($phone)) {
        $errors[] = 'رقم الهاتف غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم';
    }
    
    if (empty($guardian_phone)) {
        $errors[] = 'رقم ولي الأمر مطلوب';
    } elseif (!validateEgyptianPhone($guardian_phone)) {
        $errors[] = 'رقم ولي الأمر غير صحيح. يجب أن يبدأ بـ 01 ويحتوي على 11 رقم';
    }
    
    if (empty($email)) {
        $errors[] = 'البريد الإلكتروني مطلوب';
    } elseif (!validateEmail($email)) {
        $errors[] = 'البريد الإلكتروني غير صحيح';
    }
    
    if (empty($school)) {
        $errors[] = 'اسم المدرسة مطلوب';
    }
    
    if (empty($grade)) {
        $errors[] = 'المستوى الدراسي مطلوب';
    } elseif (!in_array($grade, ['الصف الثاني الثانوي', 'الصف الثالث الثانوي'])) {
        $errors[] = 'يجب اختيار الصف الثاني أو الثالث الثانوي فقط';
    }
    
    if (empty($governorate)) {
        $errors[] = 'المحافظة/المدينة مطلوبة';
    }
    
    if (empty($center)) {
        $errors[] = 'المنطقة/الحي مطلوب';
    }
    
    if (empty($password)) {
        $errors[] = 'كلمة المرور مطلوبة';
    } elseif (strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    }
    
    if ($password !== $password_confirm) {
        $errors[] = 'كلمة المرور وتأكيدها غير متطابقتين';
    }
    
    // إذا لم تكن هناك أخطاء، قم بتسجيل المستخدم
    if (empty($errors)) {
        try {
            // الاتصال بقاعدة البيانات
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                // التحقق من وجود المستخدم
                $checkSql = "SELECT id FROM users WHERE email = :email OR phone = :phone";
                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bindParam(':email', $email);
                $checkStmt->bindParam(':phone', $phone);
                $checkStmt->execute();
                
                if ($checkStmt->fetch()) {
                    $errors[] = 'البريد الإلكتروني أو رقم الهاتف مسجل بالفعل';
                } else {
                    // تشفير كلمة المرور
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // تسجيل المستخدم
                    $insertSql = "INSERT INTO users (name, phone, email, password, role, points, level, grade, school, governorate, center, guardian_phone, national_id, created_at) 
                                  VALUES (:name, :phone, :email, :password, 'student', 0, 1, :grade, :school, :governorate, :center, :guardian_phone, :national_id, NOW())";
                    $insertStmt = $conn->prepare($insertSql);
                    $insertStmt->bindParam(':name', $name);
                    $insertStmt->bindParam(':phone', $phone);
                    $insertStmt->bindParam(':email', $email);
                    $insertStmt->bindParam(':password', $hashed_password);
                    $insertStmt->bindParam(':grade', $grade);
                    $insertStmt->bindParam(':school', $school);
                    $insertStmt->bindParam(':governorate', $governorate);
                    $insertStmt->bindParam(':center', $center);
                    $insertStmt->bindParam(':guardian_phone', $guardian_phone);
                    $insertStmt->bindParam(':national_id', $national_id);
                    
                    if ($insertStmt->execute()) {
                        $success = true;
                        $userId = $conn->lastInsertId();
                        
                        // إرسال إشعار ترحيبي
                        $welcomeMessage = "مرحباً بك في منصة الخبير التعليمية! نتمنى لك رحلة تعليمية ممتعة ومفيدة.";
                        
                        $notificationSql = "INSERT INTO notifications (user_id, title, message, icon, is_read, created_at) 
                                          VALUES (:user_id, 'مرحباً بك!', :message, '🎉', 0, NOW())";
                        $notificationStmt = $conn->prepare($notificationSql);
                        $notificationStmt->bindParam(':user_id', $userId);
                        $notificationStmt->bindParam(':message', $welcomeMessage);
                        $notificationStmt->execute();
                        
                        // تسجيل الحدث في سجل الأمان
                        $securityLogSql = "INSERT INTO security_logs (event_type, user_id, ip_address, event_data, created_at) 
                                         VALUES ('registration_success', :user_id, :ip_address, :event_data, NOW())";
                        $securityStmt = $conn->prepare($securityLogSql);
                        $securityStmt->bindParam(':user_id', $userId);
                        $securityStmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                        $eventData = json_encode([
                            'email' => $email, 
                            'phone' => $phone,
                            'guardian_phone' => $guardian_phone,
                            'school' => $school,
                            'grade' => $grade,
                            'governorate' => $governorate,
                            'center' => $center
                        ]);
                        $securityStmt->bindParam(':event_data', $eventData);
                        $securityStmt->execute();
                        
                    } else {
                        $errors[] = 'حدث خطأ أثناء التسجيل. يرجى المحاولة مرة أخرى';
                    }
                }
            } else {
                $errors[] = 'خطأ في الاتصال بقاعدة البيانات';
            }
            
        } catch (Exception $e) {
            logError("خطأ في تسجيل المستخدم: " . $e->getMessage());
            $errors[] = 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى';
        }
    }
} else {
    $errors[] = 'جميع الحقول مطلوبة';
    // إضافة تفاصيل أكثر عن الحقول المفقودة
    $missing_fields = [];
    if (!isset($_POST['name'])) $missing_fields[] = 'الاسم';
    if (!isset($_POST['phone'])) $missing_fields[] = 'رقم الهاتف';
    if (!isset($_POST['guardian_phone'])) $missing_fields[] = 'رقم ولي الأمر';
    if (!isset($_POST['email'])) $missing_fields[] = 'البريد الإلكتروني';
    if (!isset($_POST['school'])) $missing_fields[] = 'اسم المدرسة';
    if (!isset($_POST['grade'])) $missing_fields[] = 'المستوى الدراسي';
    if (!isset($_POST['governorate'])) $missing_fields[] = 'المحافظة';
    if (!isset($_POST['center'])) $missing_fields[] = 'المنطقة';
    if (!isset($_POST['password'])) $missing_fields[] = 'كلمة المرور';
    if (!isset($_POST['password_confirm'])) $missing_fields[] = 'تأكيد كلمة المرور';
    
    if (!empty($missing_fields)) {
        $errors[] = 'الحقول التالية مطلوبة: ' . implode(', ', $missing_fields);
    }
}

// إرجاع النتيجة
if ($success) {
    // إعادة توجيه لصفحة النجاح أو تسجيل الدخول
    header('Location: login.php?registered=1');
    exit();
} else {
    // إعادة توجيه لصفحة التسجيل مع الأخطاء
    $_SESSION['registration_errors'] = $errors;
    $_SESSION['registration_data'] = $_POST; // لحفظ البيانات المدخلة
    header('Location: register.php');
    exit();
}
?>