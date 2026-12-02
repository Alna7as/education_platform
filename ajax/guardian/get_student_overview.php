<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'unauthorized']); exit; }
$guardian = getCurrentUser();
if (!$guardian || $guardian['role'] !== 'guardian') { http_response_code(403); echo json_encode(['error'=>'forbidden']); exit; }

$studentId = intval($_GET['student_id'] ?? 0);
if ($studentId <= 0 || !isGuardianOfStudent($_SESSION['user_id'], $studentId)) { http_response_code(400); echo json_encode(['error'=>'invalid']); exit; }

echo json_encode(getStudentOverviewForGuardian($studentId));


