<?php
/**
 * حفظ تقدم المستخدم في الدرس
 * Save User Lesson Progress
 */

// تضمين ملفات الإعدادات
require_once '../config/config.php';
require_once '../includes/functions.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'غير مصرح بالوصول']);
    exit();
}

// التحقق من نوع الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'طريقة الطلب غير مسموحة']);
    exit();
}

// الحصول على البيانات المرسلة
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['lesson_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'بيانات غير صحيحة']);
    exit();
}

$lessonId = intval($input['lesson_id']);
$watchedDuration = intval($input['watched_duration'] ?? 0);
$isCompleted = (bool)($input['is_completed'] ?? false);

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

try {
    // التحقق من وجود الدرس
    $lesson = getLessonById($lessonId);
    if (!$lesson) {
        throw new Exception('الدرس غير موجود');
    }

    // التحقق من تسجيل المستخدم في الكورس
    $isEnrolled = isUserEnrolled($conn, $_SESSION['user_id'], $lesson['course_id']);
    if (!$isEnrolled) {
        throw new Exception('غير مسجل في هذا الكورس');
    }

    // تحديث تقدم المستخدم في الدرس
    $success = updateLessonProgress($_SESSION['user_id'], $lessonId, $watchedDuration, $isCompleted);
    
    if (!$success) {
        throw new Exception('فشل في حفظ التقدم');
    }

    // تحديث تقدم التسجيل في الكورس
    updateEnrollmentProgress($_SESSION['user_id'], $lesson['course_id']);

    // إرسال استجابة نجاح
    echo json_encode([
        'success' => true,
        'message' => $isCompleted ? 'تم إكمال الدرس بنجاح' : 'تم حفظ التقدم',
        'progress' => calculateCourseProgress($_SESSION['user_id'], $lesson['course_id'])
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
