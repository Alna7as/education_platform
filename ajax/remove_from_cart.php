<?php
/**
 * معالج إزالة من السلة
 * Remove from Cart Handler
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
    // التحقق من وجود الكورس في السلة
    $cartCheckSql = "SELECT id FROM cart WHERE user_id = :user_id AND course_id = :course_id";
    $cartCheckStmt = $conn->prepare($cartCheckSql);
    $cartCheckStmt->bindParam(':user_id', $_SESSION['user_id']);
    $cartCheckStmt->bindParam(':course_id', $courseId);
    $cartCheckStmt->execute();
    
    if (!$cartCheckStmt->fetch()) {
        throw new Exception('الكورس غير موجود في السلة');
    }
    
    // إزالة من السلة
    $removeSql = "DELETE FROM cart WHERE user_id = :user_id AND course_id = :course_id";
    $removeStmt = $conn->prepare($removeSql);
    $removeStmt->bindParam(':user_id', $_SESSION['user_id']);
    $removeStmt->bindParam(':course_id', $courseId);
    
    if ($removeStmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'تم إزالة الكورس من السلة بنجاح!'
        ]);
    } else {
        throw new Exception('فشل في إزالة الكورس من السلة');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
