<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

// أدمن فقط
requireAdmin();

$database = new Database();
$conn = $database->getConnection();

$cacheDir = __DIR__ . '/../../config/cache';
$maxAgeSeconds = isset($_GET['max_age']) ? intval($_GET['max_age']) : 180; // آخر 3 دقائق افتراضياً
$now = time();
$rooms = [];

if (is_dir($cacheDir)) {
    foreach (glob($cacheDir . '/webrtc_*.json') as $file) {
        $raw = @file_get_contents($file);
        if (!$raw) continue;
        $state = json_decode($raw, true);
        if (!is_array($state)) continue;
        if (empty($state['publisher']['offer'])) continue; // لا يوجد ناشر نشط
        $updatedAt = intval($state['updated_at'] ?? 0);
        if ($updatedAt > 0 && ($now - $updatedAt) > $maxAgeSeconds) continue; // قديم
        // استخراج attempt id من اسم الملف
        if (preg_match('/webrtc_(\d+)\.json$/', $file, $m)) {
            $attemptId = intval($m[1]);
        } else { continue; }

        // جلب بيانات المستخدم/الاختبار
        $row = $conn->prepare("SELECT qa.id as attempt_id, qa.quiz_id, qa.user_id,
                                u.name as user_name, u.phone as user_phone, u.email as user_email, u.grade as user_grade, u.school as user_school,
                                q.title as quiz_title
                                FROM quiz_attempts qa
                                JOIN users u ON u.id = qa.user_id
                                LEFT JOIN quizzes q ON q.id = qa.quiz_id
                                WHERE qa.id = ?");
        $row->execute([$attemptId]);
        $info = $row->fetch();
        if (!$info) continue;

        $rooms[] = [
            'attempt_id' => intval($info['attempt_id']),
            'user_id' => intval($info['user_id']),
            'user_name' => $info['user_name'],
            'user_phone' => $info['user_phone'],
            'user_email' => $info['user_email'],
            'user_grade' => $info['user_grade'],
            'user_school' => $info['user_school'],
            'quiz_id' => intval($info['quiz_id']),
            'quiz_title' => $info['quiz_title'],
            'updated_at' => $updatedAt
        ];
    }
}

// ترتيب الأحدث أولاً
usort($rooms, function($a,$b){ return ($b['updated_at'] <=> $a['updated_at']); });

echo json_encode($rooms, JSON_UNESCAPED_UNICODE);
?>


