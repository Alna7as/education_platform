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

$sql = "SELECT qa.id as attempt_id, q.title as quiz_title, qa.score, qa.total_questions as total,
               qa.correct_answers as correct, qa.time_taken, qa.completed_at
        FROM quiz_attempts qa
        JOIN quizzes q ON q.id = qa.quiz_id
        WHERE qa.user_id = :uid
        ORDER BY qa.completed_at DESC
        LIMIT 20";
$stmt = $conn->prepare($sql);
$stmt->execute([':uid'=>$studentId]);
$rows = $stmt->fetchAll();

echo json_encode($rows);


