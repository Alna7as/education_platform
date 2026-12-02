<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) { http_response_code(401); echo json_encode([]); exit; }
$guardian = getCurrentUser();
if (!$guardian || $guardian['role'] !== 'guardian') { http_response_code(403); echo json_encode([]); exit; }

$studentId = intval($_GET['student_id'] ?? 0);
if ($studentId <= 0 || !isGuardianOfStudent($_SESSION['user_id'], $studentId)) { http_response_code(400); echo json_encode([]); exit; }

$database = new Database();
$conn = $database->getConnection();

$sql = "SELECT c.id as course_id, c.title as course_title,
               e.progress_percentage as progress,
               (SELECT AVG(e2.progress_percentage) FROM enrollments e2 WHERE e2.course_id = c.id) as class_avg
        FROM enrollments e
        JOIN courses c ON c.id = e.course_id
        WHERE e.user_id = :uid";

$stmt = $conn->prepare($sql);
$stmt->execute([':uid'=>$studentId]);
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['progress'] = round((float)($r['progress'] ?? 0), 2);
    $r['class_avg'] = round((float)($r['class_avg'] ?? 0), 2);
}

echo json_encode($rows);


