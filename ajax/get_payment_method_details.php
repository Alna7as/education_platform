<?php
/**
 * الحصول على تفاصيل طريقة الدفع
 * Get Payment Method Details
 */

// تضمين ملفات الإعدادات
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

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

if (!isset($input['method_code']) || empty($input['method_code'])) {
    echo json_encode(['success' => false, 'error' => 'كود طريقة الدفع مطلوب']);
    exit();
}

$methodCode = sanitize($input['method_code']);

try {
    // الاتصال بقاعدة البيانات
    $database = new Database();
    $conn = $database->getConnection();
    
    // البحث عن طريقة الدفع
    $sql = "SELECT * FROM payment_methods WHERE code = :code AND is_active = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':code', $methodCode);
    $stmt->execute();
    $method = $stmt->fetch();
    
    if (!$method) {
        echo json_encode(['success' => false, 'error' => 'طريقة الدفع غير موجودة']);
        exit();
    }
    
    // إضافة الحقول الجديدة من جدول payment_methods
    if (!empty($method['account_number'])) {
        $method['wallet_number'] = $method['account_number'];
    }
    
    // التأكد من وجود wallet_number
    if (empty($method['wallet_number']) && !empty($method['account_number'])) {
        $method['wallet_number'] = $method['account_number'];
    }
    
    if (!empty($method['important_instructions'])) {
        // تنظيف التعليمات من HTML tags وتحويلها إلى نص عادي
        $cleanInstructions = strip_tags($method['important_instructions']);
        $cleanInstructions = html_entity_decode($cleanInstructions, ENT_QUOTES, 'UTF-8');
        $cleanInstructions = trim($cleanInstructions);
        $method['instructions'] = $cleanInstructions;
    }
    
    // الحصول على إعدادات طريقة الدفع من جدول الإعدادات (للطرق القديمة)
    if ($methodCode === 'vodafone_cash' && empty($method['wallet_number'])) {
        // إعدادات فودافون كاش من جدول الإعدادات
        $walletSql = "SELECT setting_value FROM settings WHERE setting_key = 'vodafone_wallet'";
        $walletStmt = $conn->prepare($walletSql);
        $walletStmt->execute();
        $walletResult = $walletStmt->fetch();
        $method['wallet_number'] = $walletResult ? $walletResult['setting_value'] : '01000000000';
        
        $instructionsSql = "SELECT setting_value FROM settings WHERE setting_key = 'vodafone_instructions'";
        $instructionsStmt = $conn->prepare($instructionsSql);
        $instructionsStmt->execute();
        $instructionsResult = $instructionsStmt->fetch();
        $method['instructions'] = $instructionsResult ? $instructionsResult['setting_value'] : 'بعد إتمام الدفع، سيتم مراجعة الطلب من قبل الإدارة خلال 24 ساعة.';
    } else if (empty($method['wallet_number']) && empty($method['instructions'])) {
        // طرق دفع أخرى - البحث عن إعدادات مخصصة من جدول الإعدادات
        $settingsSql = "SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE :pattern";
        $settingsStmt = $conn->prepare($settingsSql);
        $pattern = $methodCode . '_%';
        $settingsStmt->bindParam(':pattern', $pattern);
        $settingsStmt->execute();
        $settings = $settingsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // إضافة الإعدادات إلى بيانات طريقة الدفع
        foreach ($settings as $key => $value) {
            $settingName = str_replace($methodCode . '_', '', $key);
            $method[$settingName] = $value;
        }
    }
    
    // إرجاع النتيجة
    echo json_encode([
        'success' => true,
        'method' => $method
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_payment_method_details.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'حدث خطأ في الخادم']);
}
?>
