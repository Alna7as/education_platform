<?php
/**
 * معالج التسجيل في الكورس
 * Course Enrollment Handler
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

// الحصول على البيانات
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['course_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'معرف الكورس مطلوب']);
    exit();
}

$courseId = intval($input['course_id']);

if ($courseId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'معرف الكورس غير صحيح']);
    exit();
}

// الاتصال بقاعدة البيانات
try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('فشل في الاتصال بقاعدة البيانات');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'خطأ في الاتصال بقاعدة البيانات: ' . $e->getMessage()
    ]);
    exit();
}

try {
    // التحقق من وجود الكورس
    $courseSql = "SELECT * FROM courses WHERE id = :course_id AND is_active = 1";
    $courseStmt = $conn->prepare($courseSql);
    $courseStmt->bindParam(':course_id', $courseId);
    $courseStmt->execute();
    $course = $courseStmt->fetch();
    
    if (!$course) {
        throw new Exception('الكورس غير موجود أو غير متاح');
    }
    
    // التحقق من عدم التسجيل مسبقاً
    $enrollCheckSql = "SELECT id FROM enrollments WHERE user_id = :user_id AND course_id = :course_id";
    $enrollCheckStmt = $conn->prepare($enrollCheckSql);
    $enrollCheckStmt->bindParam(':user_id', $_SESSION['user_id']);
    $enrollCheckStmt->bindParam(':course_id', $courseId);
    $enrollCheckStmt->execute();
    
    if ($enrollCheckStmt->fetch()) {
        throw new Exception('أنت مسجل بالفعل في هذا الكورس');
    }
    
    // بدء المعاملة
    $conn->beginTransaction();
    
    // تسجيل المستخدم في الكورس
    $enrollSql = "INSERT INTO enrollments (user_id, course_id, enrolled_at, progress_percentage) 
                  VALUES (:user_id, :course_id, NOW(), 0)";
    $enrollStmt = $conn->prepare($enrollSql);
    $enrollStmt->bindParam(':user_id', $_SESSION['user_id']);
    $enrollStmt->bindParam(':course_id', $courseId);
    
    if (!$enrollStmt->execute()) {
        throw new Exception('فشل في التسجيل');
    }
    
    // إضافة نقاط للمستخدم
    $pointsSql = "UPDATE users SET points = points + 10 WHERE id = :user_id";
    $pointsStmt = $conn->prepare($pointsSql);
    $pointsStmt->bindParam(':user_id', $_SESSION['user_id']);
    $pointsStmt->execute();
    
    // إضافة إشعار للمستخدم
    $notificationSql = "INSERT INTO notifications (user_id, title, message, created_at) 
                        VALUES (:user_id, 'تم التسجيل بنجاح', :message, NOW())";
    $notificationStmt = $conn->prepare($notificationSql);
    $message = "تم تسجيلك بنجاح في كورس: " . $course['title'];
    $notificationStmt->bindParam(':user_id', $_SESSION['user_id']);
    $notificationStmt->bindParam(':message', $message);
    $notificationStmt->execute();
    
    // تأكيد المعاملة
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'تم التسجيل في الكورس بنجاح!',
        'course_title' => $course['title']
    ]);
    
} catch (Exception $e) {
    // إلغاء المعاملة في حالة الخطأ
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    // تسجيل الخطأ
    error_log("خطأ في التسجيل في الكورس: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} catch (PDOException $e) {
    // إلغاء المعاملة في حالة الخطأ
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    // تسجيل الخطأ
    error_log("خطأ PDO في التسجيل في الكورس: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()
    ]);
}
?>
