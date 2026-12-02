<?php
/**
 * معالج إكمال عملية الشراء
 * Checkout Handler
 */

// تضمين ملفات الإعدادات
require_once '../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// دالة للحصول على اسم طريقة الدفع
function getPaymentMethodName($method) {
    $methods = [
        'cash' => 'الدفع نقداً',
        'vodafone_cash' => 'فودافون كاش',
        'bank_transfer' => 'تحويل بنكي'
    ];
    
    return $methods[$method] ?? $method;
}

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
$paymentMethod = $_POST['payment_method'] ?? 'cash';
$senderName = sanitize($_POST['sender_name'] ?? '');
$senderPhone = sanitize($_POST['sender_phone'] ?? '');
$receiverPhone = sanitize($_POST['receiver_phone'] ?? '');
$paymentProof = $_FILES['payment_proof'] ?? null;

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

try {
    // بدء المعاملة
    $conn->beginTransaction();
    
    // الحصول على الكورسات في السلة
    $cartSql = "SELECT c.*, cart.id as cart_id 
               FROM cart 
               JOIN courses c ON cart.course_id = c.id 
               WHERE cart.user_id = :user_id AND c.is_active = 1";
    $cartStmt = $conn->prepare($cartSql);
    $cartStmt->bindParam(':user_id', $_SESSION['user_id']);
    $cartStmt->execute();
    $cartItems = $cartStmt->fetchAll();
    
    if (empty($cartItems)) {
        throw new Exception('السلة فارغة');
    }
    
$enrolledCount = 0;
$totalAmount = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
    
    foreach ($cartItems as $item) {
        // التحقق من عدم التسجيل مسبقاً
        $enrollCheckSql = "SELECT id FROM enrollments WHERE user_id = :user_id AND course_id = :course_id";
        $enrollCheckStmt = $conn->prepare($enrollCheckSql);
        $enrollCheckStmt->bindParam(':user_id', $_SESSION['user_id']);
        $enrollCheckStmt->bindParam(':course_id', $item['id']);
        $enrollCheckStmt->execute();
        
        if ($enrollCheckStmt->fetch()) {
            // المستخدم مسجل بالفعل، تخطي هذا الكورس
            continue;
        }
        
        // تطبيق خصم الكوبون إن كان ينطبق على هذا الكورس
        $courseAmount = $item['price'];
        $usedCouponHere = false;
        if (!empty($appliedCoupon) && (int)$appliedCoupon['course_id'] === (int)$item['id']) {
            $courseAmount = isset($appliedCoupon['final_course_price']) ? floatval($appliedCoupon['final_course_price']) : floatval($courseAmount);
            $usedCouponHere = true;
        }
        
        // إضافة التسجيل (فوري للدفع النقدي أو عندما يكون المبلغ صفر)
        if ($paymentMethod === 'cash' || $item['price'] == 0 || $courseAmount == 0) {
            $enrollSql = "INSERT INTO enrollments (user_id, course_id, enrolled_at, progress_percentage) 
                         VALUES (:user_id, :course_id, NOW(), 0.00)";
            $enrollStmt = $conn->prepare($enrollSql);
            $enrollStmt->bindParam(':user_id', $_SESSION['user_id']);
            $enrollStmt->bindParam(':course_id', $item['id']);
            
            if ($enrollStmt->execute()) {
                $enrolledCount++;
            }
        }

        $totalAmount += $courseAmount;
        
        // إضافة نقاط للمستخدم (إذا كان الكورس مدفوع وتم التسجيل)
        if ($item['price'] > 0 && ($paymentMethod === 'cash' || $item['price'] == 0)) {
            $points = intval($item['price'] * 0.1); // 10% من السعر كنقاط
            if ($points > 0) {
                $pointsSql = "UPDATE users SET points = points + :points WHERE id = :user_id";
                $pointsStmt = $conn->prepare($pointsSql);
                $pointsStmt->bindParam(':points', $points);
                $pointsStmt->bindParam(':user_id', $_SESSION['user_id']);
                $pointsStmt->execute();
            }
        }
    }
    
    if ($enrolledCount == 0 && $paymentMethod === 'cash') {
        throw new Exception('أنت مسجل بالفعل في جميع الكورسات المضافة');
    }
    
    // بعد حساب المبلغ الإجمالي، تحقق من بيانات الدفع للطرق غير النقدية فقط إذا كان هناك مبلغ واجب السداد
    if ($paymentMethod !== 'cash' && $totalAmount > 0) {
        if (empty($senderName)) {
            throw new Exception('الاسم الكامل مطلوب');
        }
        if (empty($senderPhone)) {
            throw new Exception('رقم التليفون المحول منه مطلوب');
        }
        if (empty($receiverPhone)) {
            throw new Exception('رقم التليفون المحول إليه مطلوب');
        }
        if (!$paymentProof || $paymentProof['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('إثبات الدفع مطلوب');
        }
    }

    // رفع ملف إثبات الدفع فقط إذا كان مطلوباً أو متاحاً
    $proofPath = null;
    if ($paymentMethod !== 'cash' && $totalAmount > 0 && $paymentProof && $paymentProof['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/payments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = pathinfo($paymentProof['name'], PATHINFO_EXTENSION);
        $fileName = 'payment_' . $_SESSION['user_id'] . '_' . time() . '.' . $fileExtension;
        $proofPath = $uploadDir . $fileName;
        
        if (!move_uploaded_file($paymentProof['tmp_name'], $proofPath)) {
            throw new Exception('فشل في رفع ملف إثبات الدفع');
        }
        
        // إزالة المسار الكامل من اسم الملف
        $proofPath = 'uploads/payments/' . $fileName;
    }
    
    // إضافة سجل الدفع (إذا كان هناك مبلغ مدفوع)
    if ($totalAmount > 0) {
        // تحديد حالة الدفع حسب الطريقة
        $paymentStatus = 'completed';
        if ($paymentMethod !== 'cash') {
            $paymentStatus = 'pending';
        }
        
        // إضافة سجل دفع لكل كورس مدفوع
        foreach ($cartItems as $item) {
            if ($item['price'] > 0) {
                // حساب المبلغ لهذا الكورس مع مراعاة الكوبون إن وُجد
                $amountForItem = $item['price'];
                $usedCouponApplied = false;
                if (!empty($appliedCoupon) && (int)$appliedCoupon['course_id'] === (int)$item['id']) {
                    $amountForItem = isset($appliedCoupon['final_course_price']) ? floatval($appliedCoupon['final_course_price']) : floatval($amountForItem);
                    $usedCouponApplied = true;
                }
                $paymentSql = "INSERT INTO payments (user_id, course_id, amount, payment_method, payment_proof, wallet_number, sender_number, status, created_at) 
                              VALUES (:user_id, :course_id, :amount, :payment_method, :payment_proof, :wallet_number, :sender_number, :status, NOW())";
                $paymentStmt = $conn->prepare($paymentSql);
                $paymentStmt->bindParam(':user_id', $_SESSION['user_id']);
                $paymentStmt->bindParam(':course_id', $item['id']);
                $paymentStmt->bindParam(':amount', $amountForItem);
                $paymentStmt->bindParam(':payment_method', $paymentMethod);
                $paymentStmt->bindParam(':payment_proof', $proofPath);
                $paymentStmt->bindParam(':wallet_number', $receiverPhone);
                $paymentStmt->bindParam(':sender_number', $senderPhone);
                $paymentStmt->bindParam(':status', $paymentStatus);
                $paymentStmt->execute();

                // إذا استُخدم الكوبون على هذا الكورس، حدّث جدول الأكواد
                if ($usedCouponApplied && !empty($appliedCoupon['code'])) {
                    $upd = $conn->prepare("UPDATE subscription_codes SET usage_count = usage_count + 1, used_by = :uid, used_at = NOW() WHERE code = :code");
                    $upd->bindParam(':uid', $_SESSION['user_id']);
                    $upd->bindParam(':code', $appliedCoupon['code']);
                    $upd->execute();
                }
            }
        }
    }
    
    // إفراغ السلة
    $clearCartSql = "DELETE FROM cart WHERE user_id = :user_id";
    $clearCartStmt = $conn->prepare($clearCartSql);
    $clearCartStmt->bindParam(':user_id', $_SESSION['user_id']);
    $clearCartStmt->execute();
    
    // تفريغ الكوبون من الجلسة بعد نجاح العملية
    if (!headers_sent()) {
        unset($_SESSION['applied_coupon']);
    }

    // تأكيد المعاملة
    $conn->commit();
    
    if ($paymentMethod === 'cash' || $totalAmount == 0) {
        $message = "تم التسجيل بنجاح في {$enrolledCount} كورس";
        if ($totalAmount > 0) {
            $message .= " بمبلغ " . number_format($totalAmount) . " جنيه - تم الدفع نقداً والتسجيل فوري";
        }
    } else {
        $message = "تم إرسال طلب الدفع بنجاح";
        if ($totalAmount > 0) {
            $message .= " بمبلغ " . number_format($totalAmount) . " جنيه";
        }
        $message .= " - طريقة الدفع: " . getPaymentMethodName($paymentMethod);
        $message .= " - سيتم مراجعة طلبك خلال 24 ساعة";
    }
    
    // إضافة معلومات الكورسات المسجلة للانتقال المباشر
    $enrolledCourses = [];
    if ($enrolledCount > 0) {
        foreach ($cartItems as $item) {
            $courseAmount = $item['price'];
            if (!empty($appliedCoupon) && (int)$appliedCoupon['course_id'] === (int)$item['id']) {
                $courseAmount = isset($appliedCoupon['final_course_price']) ? floatval($appliedCoupon['final_course_price']) : floatval($courseAmount);
            }
            
            if ($paymentMethod === 'cash' || $item['price'] == 0 || $courseAmount == 0) {
                $enrolledCourses[] = [
                    'id' => $item['id'],
                    'title' => $item['title']
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'enrolled_count' => $enrolledCount,
        'total_amount' => $totalAmount,
        'enrolled_courses' => $enrolledCourses,
        'auto_redirect' => ($totalAmount == 0 && $enrolledCount > 0)
    ]);
    
} catch (Exception $e) {
    // إلغاء المعاملة في حالة الخطأ إذا كانت هناك معاملة نشطة
    if ($conn && method_exists($conn, 'inTransaction') && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
