<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn()) { http_response_code(401); exit; }
$guardian = getCurrentUser();
if (!$guardian || $guardian['role'] !== 'guardian') { http_response_code(403); exit; }

$studentId = intval($_GET['student_id'] ?? 0);
if ($studentId <= 0 || !isGuardianOfStudent($_SESSION['user_id'], $studentId)) { http_response_code(400); exit; }

$database = new Database();
$conn = $database->getConnection();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=student_report_' . $studentId . '.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['Section','Field','Value']);

// Overview
$overview = getStudentOverviewForGuardian($studentId);
foreach ($overview as $k=>$v) { fputcsv($out, ['Overview', $k, is_scalar($v)?$v:json_encode($v, JSON_UNESCAPED_UNICODE)]); }

// Courses
$sqlC = "SELECT c.title, e.progress_percentage, (SELECT AVG(e2.progress_percentage) FROM enrollments e2 WHERE e2.course_id=c.id) as class_avg
         FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=:uid";
$stC = $conn->prepare($sqlC); $stC->execute([':uid'=>$studentId]);
while ($row = $stC->fetch()) {
    fputcsv($out, ['Courses', $row['title'], round((float)$row['progress_percentage'],2) . '% vs ' . round((float)$row['class_avg'],2) . '%']);
}

// Quizzes
$sqlQ = "SELECT q.title, qa.score, qa.correct_answers, qa.total_questions, qa.time_taken, qa.completed_at
         FROM quiz_attempts qa JOIN quizzes q ON q.id=qa.quiz_id WHERE qa.user_id=:uid ORDER BY qa.completed_at DESC LIMIT 50";
$stQ = $conn->prepare($sqlQ); $stQ->execute([':uid'=>$studentId]);
while ($row = $stQ->fetch()) {
    fputcsv($out, ['Quizzes', $row['title'], $row['score'] . ' | ' . $row['correct_answers'].'/'.$row['total_questions'].' | '.$row['time_taken'].'s | '.$row['completed_at']]);
}

fclose($out);
exit;


