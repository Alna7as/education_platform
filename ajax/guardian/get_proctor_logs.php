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

$sql = "SELECT pl.id, pl.snapshot_time as timestamp, pl.snapshot_url, pl.flags
        FROM quiz_proctoring_logs pl
        JOIN quiz_attempts qa ON qa.id = pl.quiz_attempt_id
        WHERE qa.user_id = :uid
        ORDER BY pl.snapshot_time DESC
        LIMIT 100";
$stmt = $conn->prepare($sql);
$stmt->execute([':uid'=>$studentId]);
$rows = $stmt->fetchAll();

echo json_encode($rows);


