<?php
/**
 * معالج إضافة للسلة
 * Add to Cart Handler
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
$database = new Database();
$conn = $database->getConnection();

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
    
    // التحقق من وجود الكورس في السلة
    $cartCheckSql = "SELECT id FROM cart WHERE user_id = :user_id AND course_id = :course_id";
    $cartCheckStmt = $conn->prepare($cartCheckSql);
    $cartCheckStmt->bindParam(':user_id', $_SESSION['user_id']);
    $cartCheckStmt->bindParam(':course_id', $courseId);
    $cartCheckStmt->execute();
    
    if ($cartCheckStmt->fetch()) {
        throw new Exception('الكورس موجود بالفعل في السلة');
    }
    
    // إضافة للسلة
    $cartSql = "INSERT INTO cart (user_id, course_id, added_at) VALUES (:user_id, :course_id, NOW())";
    $cartStmt = $conn->prepare($cartSql);
    $cartStmt->bindParam(':user_id', $_SESSION['user_id']);
    $cartStmt->bindParam(':course_id', $courseId);
    
    if ($cartStmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'تم إضافة الكورس للسلة بنجاح!',
            'course_title' => $course['title']
        ]);
    } else {
        throw new Exception('فشل في إضافة الكورس للسلة');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

