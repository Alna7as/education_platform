<?php
/**
 * معالج تحديث الملف الشخصي
 * Profile Update Handler
 */

// تضمين ملفات الإعدادات
require_once '../config/config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'غير مصرح بالوصول']);
    exit();
}

// التحقق من نوع الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'طريقة الطلب غير مسموحة']);
    exit();
}

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

try {
    $formType = $_POST['form_type'] ?? '';
    $userId = $_SESSION['user_id'];
    
    switch ($formType) {
        case 'personal_info':
            $result = updatePersonalInfo($conn, $userId, $_POST);
            break;
            
        case 'password':
            $result = updatePassword($conn, $userId, $_POST);
            break;
            
        case 'notifications':
            $result = updateNotificationSettings($conn, $userId, $_POST);
            break;
            
        default:
            throw new Exception('نوع النموذج غير صحيح');
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * تحديث المعلومات الشخصية
 */
function updatePersonalInfo($conn, $userId, $data) {
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $birthDate = $data['birth_date'] ?? null;
    $bio = trim($data['bio'] ?? '');
    
    // التحقق من صحة البيانات
    if (empty($name) || empty($email)) {
        throw new Exception('الاسم والبريد الإلكتروني مطلوبان');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('البريد الإلكتروني غير صحيح');
    }
    
    // التحقق من عدم تكرار البريد الإلكتروني
    $checkEmailSql = "SELECT id FROM users WHERE email = :email AND id != :user_id";
    $checkStmt = $conn->prepare($checkEmailSql);
    $checkStmt->bindParam(':email', $email);
    $checkStmt->bindParam(':user_id', $userId);
    $checkStmt->execute();
    
    if ($checkStmt->fetch()) {
        throw new Exception('البريد الإلكتروني مستخدم بالفعل');
    }
    
    // تحديث البيانات
    $updateSql = "UPDATE users SET 
                  name = :name, 
                  email = :email, 
                  phone = :phone, 
                  birth_date = :birth_date, 
                  bio = :bio,
                  updated_at = NOW()
                  WHERE id = :user_id";
    
    $stmt = $conn->prepare($updateSql);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':birth_date', $birthDate);
    $stmt->bindParam(':bio', $bio);
    $stmt->bindParam(':user_id', $userId);
    
    if ($stmt->execute()) {
        return [
            'success' => true,
            'message' => 'تم تحديث المعلومات الشخصية بنجاح'
        ];
    } else {
        throw new Exception('حدث خطأ في تحديث البيانات');
    }
}

/**
 * تحديث كلمة المرور
 */
function updatePassword($conn, $userId, $data) {
    $currentPassword = $data['current_password'] ?? '';
    $newPassword = $data['new_password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? '';
    
    // التحقق من صحة البيانات
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        throw new Exception('جميع حقول كلمة المرور مطلوبة');
    }
    
    if ($newPassword !== $confirmPassword) {
        throw new Exception('كلمة المرور الجديدة غير متطابقة');
    }
    
    if (strlen($newPassword) < 6) {
        throw new Exception('كلمة المرور يجب أن تكون 6 أحرف على الأقل');
    }
    
    // التحقق من كلمة المرور الحالية
    $userSql = "SELECT password FROM users WHERE id = :user_id";
    $userStmt = $conn->prepare($userSql);
    $userStmt->bindParam(':user_id', $userId);
    $userStmt->execute();
    $user = $userStmt->fetch();
    
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        throw new Exception('كلمة المرور الحالية غير صحيحة');
    }
    
    // تشفير كلمة المرور الجديدة
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // تحديث كلمة المرور
    $updateSql = "UPDATE users SET 
                  password = :password, 
                  updated_at = NOW()
                  WHERE id = :user_id";
    
    $stmt = $conn->prepare($updateSql);
    $stmt->bindParam(':password', $hashedPassword);
    $stmt->bindParam(':user_id', $userId);
    
    if ($stmt->execute()) {
        return [
            'success' => true,
            'message' => 'تم تغيير كلمة المرور بنجاح'
        ];
    } else {
        throw new Exception('حدث خطأ في تغيير كلمة المرور');
    }
}

/**
 * تحديث إعدادات الإشعارات
 */
function updateNotificationSettings($conn, $userId, $data) {
    $emailNotifications = isset($data['email_notifications']) ? 1 : 0;
    $courseUpdates = isset($data['course_updates']) ? 1 : 0;
    $achievementNotifications = isset($data['achievement_notifications']) ? 1 : 0;
    
    // تحديث الإعدادات
    $updateSql = "UPDATE users SET 
                  email_notifications = :email_notifications, 
                  course_updates = :course_updates, 
                  achievement_notifications = :achievement_notifications,
                  updated_at = NOW()
                  WHERE id = :user_id";
    
    $stmt = $conn->prepare($updateSql);
    $stmt->bindParam(':email_notifications', $emailNotifications);
    $stmt->bindParam(':course_updates', $courseUpdates);
    $stmt->bindParam(':achievement_notifications', $achievementNotifications);
    $stmt->bindParam(':user_id', $userId);
    
    if ($stmt->execute()) {
        return [
            'success' => true,
            'message' => 'تم تحديث إعدادات الإشعارات بنجاح'
        ];
    } else {
        throw new Exception('حدث خطأ في تحديث الإعدادات');
    }
}
?>
