<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'unauthorized']); exit; }

// المتغيرات: attempt_id, image_base64, flags(optional)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['attempt_id'])) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'invalid']); exit; }

$attemptId = intval($input['attempt_id']);
$flags = isset($input['flags']) ? json_encode($input['flags'], JSON_UNESCAPED_UNICODE) : null;
$imageData = $input['image_base64'] ?? '';

$database = new Database();
$conn = $database->getConnection();

// تأكيد أن المحاولة تخص المستخدم الحالي أو أن المستخدم أدمن
$ownerStmt = $conn->prepare("SELECT user_id FROM quiz_attempts WHERE id = ?");
$ownerStmt->execute([$attemptId]);
$owner = $ownerStmt->fetch();
if (!$owner) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'attempt_not_found']); exit; }

$me = getCurrentUser($conn);
if (!$me) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'unauthorized']); exit; }
if ($me['role'] !== 'admin' && intval($owner['user_id']) !== intval($_SESSION['user_id'])) {
    http_response_code(403); echo json_encode(['success'=>false,'error'=>'forbidden']); exit;
}

$saveDir = __DIR__ . '/../uploads/proctoring';
if (!is_dir($saveDir)) { @mkdir($saveDir, 0755, true); }

$snapshotUrl = null;
if (!empty($imageData) && preg_match('/^data:image\/(png|jpeg);base64,/', $imageData)) {
    $ext = strpos($imageData, 'image/png') !== false ? 'png' : 'jpg';
    $imageBase64 = preg_replace('/^data:image\/(png|jpeg);base64,/', '', $imageData);
    $imageBase64 = str_replace(' ', '+', $imageBase64);
    $binary = base64_decode($imageBase64);
    if ($binary !== false) {
        // خفض الدقة/الحجم: حفظ JPEG منخفض الجودة إن أمكن
        $fileName = uniqid('snap_') . '_' . time() . '.' . $ext;
        $filePath = $saveDir . '/' . $fileName;
        file_put_contents($filePath, $binary);
        $snapshotUrl = 'uploads/proctoring/' . $fileName;
    }
}

$stmt = $conn->prepare("INSERT INTO quiz_proctoring_logs (quiz_attempt_id, snapshot_time, snapshot_url, flags) VALUES (?, NOW(), ?, ?)");
$ok = $stmt->execute([$attemptId, $snapshotUrl, $flags]);

echo json_encode(['success'=>$ok, 'snapshot_url'=>$snapshotUrl]);


