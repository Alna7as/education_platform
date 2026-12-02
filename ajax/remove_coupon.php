<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'غير مصرح بالوصول']);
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

    // إجمالي السلة
    $totalPrice = 0.0;
    foreach ($cartItems as $item) {
        $totalPrice += floatval($item['price']);
    }

    unset($_SESSION['applied_coupon']);
    echo json_encode([
        'success' => true,
        'total_after' => $totalPrice
    ]);
} catch (Exception $e) {
    error_log('remove_coupon error: ' . $e->getMessage());
    unset($_SESSION['applied_coupon']);
    echo json_encode(['success' => true, 'total_after' => 0]);
}
?>


