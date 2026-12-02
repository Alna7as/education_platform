<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

// السماح فقط للأدمن
requireAdmin();

$database = new Database();
$conn = $database->getConnection();

$studentId = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
$attemptId = isset($_GET['attempt_id']) ? intval($_GET['attempt_id']) : 0;
$limit = isset($_GET['limit']) ? max(1, min(200, intval($_GET['limit']))) : 50;

$params = [];
$where = [];
if ($studentId > 0) { $where[] = 'qa.user_id = :sid'; $params[':sid'] = $studentId; }
if ($attemptId > 0) { $where[] = 'pl.quiz_attempt_id = :aid'; $params[':aid'] = $attemptId; }

$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT pl.id,
               pl.quiz_attempt_id AS attempt_id,
               pl.snapshot_time AS timestamp,
               pl.snapshot_url,
               pl.flags,
               qa.quiz_id,
               u.id AS user_id,
               u.name AS user_name,
               q.title AS quiz_title
        FROM quiz_proctoring_logs pl
        JOIN quiz_attempts qa ON qa.id = pl.quiz_attempt_id
        JOIN users u ON u.id = qa.user_id
        LEFT JOIN quizzes q ON q.id = qa.quiz_id
        $whereSql
        ORDER BY pl.snapshot_time DESC
        LIMIT $limit";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

echo json_encode($rows, JSON_UNESCAPED_UNICODE);
?>


