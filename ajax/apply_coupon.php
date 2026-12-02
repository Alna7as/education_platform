<?php
/**
 * تطبيق كوبون خصم على السلة
 */

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'غير مصرح بالوصول']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'طريقة الطلب غير مسموحة']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$code = isset($input['code']) ? trim($input['code']) : '';
if ($code === '') {
    echo json_encode(['success' => false, 'error' => 'من فضلك أدخل كود الكوبون']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    // احصل على عناصر السلة للمستخدم
    $cartSql = "SELECT c.id, c.title, c.price FROM cart ca JOIN courses c ON ca.course_id = c.id WHERE ca.user_id = :uid AND c.is_active = 1";
    $cartStmt = $conn->prepare($cartSql);
    $cartStmt->bindParam(':uid', $_SESSION['user_id']);
    $cartStmt->execute();
    $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cartItems)) {
        echo json_encode(['success' => false, 'error' => 'السلة فارغة']);
        exit();
    }

    // إجمالي السلة قبل الخصم
    $totalBefore = 0.0;
    foreach ($cartItems as $ci) { $totalBefore += floatval($ci['price']); }

    // ابحث عن الكوبون في جدول subscription_codes
    $couponSql = "SELECT * FROM subscription_codes WHERE code = :code LIMIT 1";
    $couponStmt = $conn->prepare($couponSql);
    $couponStmt->bindParam(':code', $code);
    $couponStmt->execute();
    $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);

    if (!$coupon) {
        echo json_encode(['success' => false, 'error' => 'الكوبون غير صحيح']);
        exit();
    }

    // تحقق الشروط: تاريخ الانتهاء، حد الاستخدام، حالة الاستخدام
    $today = new DateTime('today');
    if (!empty($coupon['expiry_date'])) {
        $expiry = new DateTime($coupon['expiry_date']);
        if ($expiry < $today) {
            echo json_encode(['success' => false, 'error' => 'الكوبون منتهي الصلاحية']);
            exit();
        }
    }

    if (!empty($coupon['usage_limit']) && intval($coupon['usage_limit']) > 0 && intval($coupon['usage_count']) >= intval($coupon['usage_limit'])) {
        echo json_encode(['success' => false, 'error' => 'تم الوصول للحد الأقصى لاستخدام الكوبون']);
        exit();
    }

    // لابد أن يكون الكورس المرتبط بالكوبون داخل السلة
    $couponCourseId = intval($coupon['course_id']);
    $matchedItem = null;
    foreach ($cartItems as $ci) {
        if (intval($ci['id']) === $couponCourseId) { $matchedItem = $ci; break; }
    }

    if (!$matchedItem) {
        echo json_encode(['success' => false, 'error' => 'الكوبون لا ينطبق على عناصر السلة الحالية']);
        exit();
    }

    // حساب الخصم على هذا الكورس
    $originalPrice = floatval($matchedItem['price']);
    $discountType = $coupon['discount_type'] ?? null;
    $discountValue = floatval($coupon['discount_value'] ?? 0);
    $finalCoursePrice = $originalPrice;

    // إضافة تسجيل للتشخيص
    error_log("Coupon Debug - Code: {$code}, Course ID: {$couponCourseId}, Original Price: {$originalPrice}, Discount Type: {$discountType}, Discount Value: {$discountValue}");

    // التحقق من صحة البيانات
    if (empty($discountType) || $discountValue <= 0) {
        echo json_encode(['success' => false, 'error' => 'بيانات الكوبون غير صحيحة - النوع: ' . $discountType . ', القيمة: ' . $discountValue]);
        exit();
    }

    if ($discountType === 'percent') {
        $finalCoursePrice = max(0, $originalPrice * (1 - ($discountValue / 100)));
    } elseif ($discountType === 'amount') {
        $finalCoursePrice = max(0, $originalPrice - $discountValue);
    } else {
        echo json_encode(['success' => false, 'error' => 'نوع الخصم غير مدعوم: ' . $discountType]);
        exit();
    }

    $discountAmount = max(0, $originalPrice - $finalCoursePrice);
    
    // إضافة تسجيل للنتيجة
    error_log("Coupon Debug - Final Price: {$finalCoursePrice}, Discount Amount: {$discountAmount}");

    if ($discountAmount <= 0) {
        echo json_encode(['success' => false, 'error' => 'لا يوجد خصم قابل للتطبيق لهذا الكوبون - النوع: ' . $discountType . ', القيمة: ' . $discountValue . ', السعر الأصلي: ' . $originalPrice]);
        exit();
    }

    // خزّن الكوبون في الجلسة ليتم تطبيقه عند الإتمام
    $_SESSION['applied_coupon'] = [
        'code' => $coupon['code'],
        'course_id' => $couponCourseId,
        'discount_type' => $discountType,
        'discount_value' => $discountValue,
        'discount_amount' => $discountAmount,
        'final_course_price' => $finalCoursePrice
    ];

    $totalAfter = max(0, $totalBefore - $discountAmount);

    echo json_encode([
        'success' => true,
        'message' => 'تم تطبيق الكوبون بنجاح',
        'code' => $coupon['code'],
        'course_id' => $couponCourseId,
        'course_title' => $matchedItem['title'],
        'original_course_price' => $originalPrice,
        'final_course_price' => $finalCoursePrice,
        'discount_amount' => $discountAmount,
        'total_before' => $totalBefore,
        'total_after' => $totalAfter
    ]);
} catch (Exception $e) {
    error_log('apply_coupon error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'حدث خطأ في الخادم']);
}
?>


