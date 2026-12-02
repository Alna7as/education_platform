<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'method_not_allowed']); exit; }

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$room = preg_replace('/[^0-9a-zA-Z_-]/','', (string)($input['room'] ?? ''));
$role = $input['role'] ?? '';
$action = $input['action'] ?? '';
$payload = $input['payload'] ?? null;

if ($room === '' || !in_array($role, ['publisher','viewer'], true)) { http_response_code(400); echo json_encode(['error'=>'bad_request']); exit; }

// صلاحيات خفيفة: الناشر يجب أن يكون الطالب مالك المحاولة، المشاهد يجب أن يكون أدمن
$database = new Database();
$conn = $database->getConnection();

$attemptId = intval($room);
$ownStmt = $conn->prepare('SELECT user_id FROM quiz_attempts WHERE id = ?');
$ownStmt->execute([$attemptId]);
$own = $ownStmt->fetch();
if (!$own) { http_response_code(404); echo json_encode(['error'=>'room_not_found']); exit; }

$me = getCurrentUser($conn);
if (!$me) { http_response_code(401); echo json_encode(['error'=>'unauthorized']); exit; }

if ($role === 'publisher' && intval($own['user_id']) !== intval($_SESSION['user_id']) && $me['role'] !== 'admin') {
    http_response_code(403); echo json_encode(['error'=>'forbidden']); exit;
}
if ($role === 'viewer' && $me['role'] !== 'admin') {
    http_response_code(403); echo json_encode(['error'=>'forbidden']); exit;
}

$cacheDir = __DIR__ . '/../config/cache';
if (!is_dir($cacheDir)) { @mkdir($cacheDir, 0755, true); }
$file = $cacheDir . '/webrtc_' . $room . '.json';

// تحميل الحالة الحالية
$state = [
    'publisher' => ['offer'=>null,'answer'=>null,'candidates'=>[]],
    'viewer'    => ['offer'=>null,'answer'=>null,'candidates'=>[]],
    'updated_at'=> time()
];
if (is_file($file)) {
    $raw = file_get_contents($file);
    if ($raw) { $j = json_decode($raw, true); if (is_array($j)) { $state = array_merge($state, $j); } }
}

// تنفيذ الإجراء
switch ($action) {
    case 'offer':
        $state[$role]['offer'] = $payload;
        $state[$role]['candidates'] = [];
        $state['updated_at'] = time();
        break;
    case 'answer':
        $state[$role]['answer'] = $payload;
        $state['updated_at'] = time();
        break;
    case 'candidate':
        if (!isset($state[$role]['candidates']) || !is_array($state[$role]['candidates'])) { $state[$role]['candidates'] = []; }
        $state[$role]['candidates'][] = $payload;
        $state['updated_at'] = time();
        break;
    case 'fetch':
        // لا تغيير
        break;
    case 'reset':
        // فقط الأدمن يمكنه مسح الجلسة
        if ($me['role'] === 'admin') {
            $state = [
                'publisher' => ['offer'=>null,'answer'=>null,'candidates'=>[]],
                'viewer'    => ['offer'=>null,'answer'=>null,'candidates'=>[]],
                'updated_at'=> time()
            ];
        }
        break;
    default:
        http_response_code(400); echo json_encode(['error'=>'unknown_action']); exit;
}

// حفظ
file_put_contents($file, json_encode($state, JSON_UNESCAPED_UNICODE));

echo json_encode($state, JSON_UNESCAPED_UNICODE);
?>


