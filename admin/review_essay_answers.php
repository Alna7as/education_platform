<?php
/**
 * ==================================================
 * صفحة مراجعة الإجابات المقالية - للمدرسين
 * Essay Answers Review Page - For Teachers
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// إنشاء اتصال قاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// التحقق من صلاحيات المدرس/الإدارة
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// التحقق من الصلاحيات بناءً على قاعدة البيانات
$currentUser = getCurrentUser($conn);
if (!$currentUser || $currentUser['role'] !== 'admin') {
    // إضافة معلومات للـ debugging
    error_log("Access denied to review_essay_answers.php - User ID: " . ($_SESSION['user_id'] ?? 'not set') . 
              ", User role from DB: " . ($currentUser['role'] ?? 'not found') . 
              ", Session role: " . ($_SESSION['role'] ?? 'not set') . 
              ", Session user_role: " . ($_SESSION['user_role'] ?? 'not set'));
    
    // إعادة التوجيه حسب دور المستخدم
    if (($currentUser['role'] ?? '') === 'student') {
        header('Location: ../dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

// معالجة تقييم الإجابة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_answer'])) {
    $answerId = intval($_POST['answer_id'] ?? 0);
    $pointsEarned = floatval($_POST['points_earned'] ?? 0);
    $isCorrect = intval($_POST['is_correct'] ?? 0);
    
    if ($answerId > 0) {
        $updateStmt = $conn->prepare("UPDATE student_quiz_answers SET is_correct = ?, points_earned = ? WHERE id = ?");
        $updateStmt->execute([$isCorrect, $pointsEarned, $answerId]);
        
        // إعادة حساب درجة المحاولة
        $getAttemptStmt = $conn->prepare("SELECT attempt_id FROM student_quiz_answers WHERE id = ?");
        $getAttemptStmt->execute([$answerId]);
        $attemptData = $getAttemptStmt->fetch();
        
        if ($attemptData) {
            $recalcStmt = $conn->prepare("
                UPDATE quiz_attempts qa
                SET qa.score = (
                    SELECT ROUND((SUM(sqa.points_earned) / (SELECT SUM(points) FROM quiz_questions WHERE quiz_id = qa.quiz_id)) * 100, 2)
                    FROM student_quiz_answers sqa
                    WHERE sqa.attempt_id = qa.id
                ),
                qa.correct_answers = (
                    SELECT COUNT(*) FROM student_quiz_answers WHERE attempt_id = qa.id AND is_correct = 1
                )
                WHERE qa.id = ?
            ");
            $recalcStmt->execute([$attemptData['attempt_id']]);
        }
        
        $successMessage = "تم تقييم الإجابة بنجاح";
    }
}

// جلب الإجابات المقالية التي تحتاج مراجعة
$quizFilter = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
$statusFilter = $_GET['status'] ?? 'pending';
$searchName = trim($_GET['student'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = intval($_GET['per_page'] ?? 10);
if (!in_array($perPage, [10, 50, 100], true)) { $perPage = 10; }
$offset = ($page - 1) * $perPage;

$where = " WHERE qq.type = 'essay'";
if ($statusFilter === 'pending') {
    $where .= " AND sqa.is_correct IS NULL";
} elseif ($statusFilter === 'graded') {
    $where .= " AND sqa.is_correct IS NOT NULL";
}
if ($quizFilter > 0) {
    $where .= " AND sqa.quiz_id = " . $quizFilter;
}
if ($searchName !== '') {
    // استخدام LIKE مع معامل مُجهّز
    $where .= " AND u.name LIKE :student_name";
}

// استعلام العدد الكلي
$countSql = "SELECT COUNT(*) AS total
    FROM student_quiz_answers sqa
    JOIN quiz_questions qq ON sqa.question_id = qq.id
    JOIN users u ON sqa.student_id = u.id
    JOIN quizzes q ON sqa.quiz_id = q.id
    JOIN quiz_attempts qa ON sqa.attempt_id = qa.id" . $where;
$countStmt = $conn->prepare($countSql);
if ($searchName !== '') {
    $countStmt->bindValue(':student_name', "%" . $searchName . "%");
}
$countStmt->execute();
$totalRows = (int)($countStmt->fetch()['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

// استعلام البيانات مع ترتيب وترقيم
$sql = "
    SELECT 
        sqa.id,
        sqa.answer_text,
        sqa.file_path,
        sqa.is_correct,
        sqa.points_earned,
        sqa.created_at,
        COALESCE(qq.question_text, qq.question) AS question_text,
        qq.points AS max_points,
        u.name AS student_name,
        q.title AS quiz_title,
        q.id AS quiz_id,
        qa.id AS attempt_id
    FROM student_quiz_answers sqa
    JOIN quiz_questions qq ON sqa.question_id = qq.id
    JOIN users u ON sqa.student_id = u.id
    JOIN quizzes q ON sqa.quiz_id = q.id
    JOIN quiz_attempts qa ON sqa.attempt_id = qa.id
" . $where . " ORDER BY sqa.created_at DESC LIMIT :limit OFFSET :offset";

$answersStmt = $conn->prepare($sql);
if ($searchName !== '') {
    $answersStmt->bindValue(':student_name', "%" . $searchName . "%");
}
$answersStmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$answersStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$answersStmt->execute();
$answers = $answersStmt->fetchAll();
// حساب نطاق العرض الحالي
$currentCount = count($answers);
$rangeStart = $totalRows > 0 ? ($offset + 1) : 0;
$rangeEnd = $totalRows > 0 ? min($offset + $currentCount, $totalRows) : 0;

// جلب قائمة الامتحانات للفلترة
$quizzesStmt = $conn->prepare("SELECT id, title FROM quizzes ORDER BY created_at DESC");
$quizzesStmt->execute();
$quizzes = $quizzesStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مراجعة الإجابات المقالية</title>
    <link rel="stylesheet" href="../theme.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            min-height: 100vh;
            direction: rtl;
            position: relative;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }
        
        .admin-main {
            flex: 1;
            padding: 2rem;
            margin-right: 280px;
            margin-top: 90px;
            background: transparent;
            position: relative;
            z-index: 1;
        }
        
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(0, 102, 102, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            transform: translate(50%, -50%);
        }
        
        .page-header h1 {
            color: #2d3748;
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            position: relative;
            z-index: 1;
        }
        
        .page-header h1 i {
            background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2rem;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .page-header p {
            color: #718096;
            font-size: 1.1rem;
            font-weight: 500;
            position: relative;
            z-index: 1;
        }
        
        .filter-bar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }
        
        .filter-bar:hover {
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }
        
        .filter-form {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-label {
            font-weight: 700;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
        }
        
        .filter-select {
            padding: 0.875rem 1.25rem;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            font-size: 1rem;
            font-family: 'Cairo', sans-serif;
            background: white;
            color: #2d3748;
            transition: all 0.3s ease;
            min-width: 200px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            cursor: pointer;
        }
        
        .filter-select:hover {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        
        .filter-count {
            margin-right: auto;
            color: #718096;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .answer-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(25px);
            border-radius: 24px;
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.12);
            border: 2px solid rgba(255, 255, 255, 0.4);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .answer-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
        }
        
        .answer-card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.18);
            border-color: rgba(102, 126, 234, 0.3);
        }
        
        .answer-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f7fafc;
        }
        
        .student-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .student-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 800;
            font-size: 1.3rem;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            border: 3px solid rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
        }
        
        .answer-card:hover .student-avatar {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.5);
        }
        
        .student-details h3 {
            color: #2d3748;
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .student-details p {
            color: #718096;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .question-text {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-right: 4px solid #667eea;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 12px;
            font-size: 1.1rem;
            line-height: 1.8;
            color: #2d3748;
        }
        
        .question-text strong {
            color: #006666;
            font-weight: 700;
        }
        
        .points-badge {
            background: #006666;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        .answer-image-container {
            margin: 1.5rem 0;
        }
        
        .answer-image-label {
            color: #2d3748;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1rem;
        }
        
        .answer-image-label i {
            color: #006666;
            font-size: 1.1rem;
        }
        
        .answer-image {
            max-width: 100%;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border: 3px solid #fff;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .answer-image:hover {
            transform: scale(1.02);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.2);
        }
        
        .no-image-warning {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #f59e0b;
            border-radius: 12px;
            padding: 1.5rem;
            color: #92400e;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            font-size: 1rem;
        }
        
        .grading-form {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 16px;
            padding: 2rem;
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 2rem;
            align-items: center;
            border: 2px solid #e2e8f0;
        }
        
        .grade-label {
            font-weight: 700;
            color: #2d3748;
            font-size: 1.1rem;
        }
        
        .grade-input {
            width: 120px;
            padding: 0.75rem 1rem;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            text-align: center;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
        }
        
        .grade-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .grade-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .btn-correct, .btn-incorrect {
            border: none;
            padding: 1rem 2rem;
            border-radius: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 700;
            font-size: 1.05rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: 'Cairo', sans-serif;
            position: relative;
            overflow: hidden;
        }
        
        .btn-correct::before, .btn-incorrect::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-correct:hover::before, .btn-incorrect:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-correct {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.35);
        }
        
        .btn-correct:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 12px 35px rgba(16, 185, 129, 0.45);
        }
        
        .btn-correct:active {
            transform: translateY(-1px) scale(1.02);
        }
        
        .btn-incorrect {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #fff;
            box-shadow: 0 8px 25px rgba(239, 68, 68, 0.35);
        }
        
        .btn-incorrect:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 12px 35px rgba(239, 68, 68, 0.45);
        }
        
        .btn-incorrect:active {
            transform: translateY(-1px) scale(1.02);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
        }
        
        .status-correct {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
        }
        
        .status-incorrect {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
        }
        
        .empty-state {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 4rem 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .empty-state i {
            font-size: 5rem;
            color: #cbd5e1;
            margin-bottom: 2rem;
        }
        
        .empty-state h3 {
            color: #2d3748;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .empty-state p {
            color: #718096;
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        .alert {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            padding: 1.75rem 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 700;
            font-size: 1.1rem;
            border: 2px solid #10b981;
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.25);
            animation: slideInDown 0.5s ease;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert i {
            font-size: 1.5rem;
            animation: bounce 1s infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .admin-main {
                margin-right: 0;
                padding: 1.5rem;
                margin-top: 90px;
            }
        }
        
        @media (max-width: 768px) {
            .admin-main {
                padding: 1rem;
                margin-top: 70px;
            }
            
            .page-header {
                padding: 1.75rem;
                border-radius: 20px;
            }
            
            .page-header h1 {
                font-size: 1.6rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }
            
            .page-header h1 i {
                font-size: 1.5rem;
            }
            
            .page-header p {
                font-size: 1rem;
            }
            
            .filter-bar {
                padding: 1.5rem;
            }
            
            .filter-form {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
            }
            
            .filter-label {
                font-size: 0.95rem;
            }
            
            .filter-select {
                min-width: auto;
                width: 100%;
            }
            
            .filter-count {
                margin-right: 0;
                text-align: center;
                padding-top: 1rem;
                border-top: 1px solid #e2e8f0;
            }
            
            .answer-card {
                padding: 1.75rem;
                border-radius: 20px;
                margin-bottom: 1.75rem;
            }
            
            .answer-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
                padding-bottom: 1rem;
            }
            
            .student-avatar {
                width: 48px;
                height: 48px;
                font-size: 1.15rem;
            }
            
            .grading-form {
                grid-template-columns: 1fr;
                gap: 1.25rem;
                padding: 1.5rem;
            }
            
            .grade-buttons {
                justify-content: stretch;
                flex-direction: column;
            }
            
            .btn-correct, .btn-incorrect {
                justify-content: center;
                width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .admin-main {
                padding: 0.75rem;
            }
            
            .page-header {
                padding: 1.5rem;
                border-radius: 16px;
            }
            
            .page-header h1 {
                font-size: 1.4rem;
            }
            
            .filter-bar {
                padding: 1.25rem;
            }
            
            .answer-card {
                padding: 1.5rem;
            }
            
            .question-text {
                font-size: 1rem;
                padding: 1.25rem;
            }
            
            .grade-input {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'admin-header.php'; ?>
    
    <div class="admin-container">
        <?php include 'admin-sidebar.php'; ?>
        
        <main class="admin-main">
            <div class="page-header">
                <h1><i class="fas fa-file-alt"></i> مراجعة الإجابات المقالية</h1>
                <p>قم بتقييم ومراجعة إجابات الطلاب على الأسئلة المقالية</p>
            </div>
            
            <?php if (isset($successMessage)): ?>
                <div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:1rem;border-radius:8px;margin-bottom:1rem;">
                    <i class="fas fa-check-circle"></i> <?php echo $successMessage; ?>
                </div>
            <?php endif; ?>
            
            <!-- شريط الفلترة -->
            <div class="filter-bar">
                <form method="GET" class="filter-form">
                    <label class="filter-label">
                        <i class="fas fa-filter"></i> فلترة:
                    </label>
                    
                    <select name="quiz_id" class="filter-select" onchange="this.form.submit()">
                        <option value="0">جميع الامتحانات</option>
                        <?php foreach ($quizzes as $quiz): ?>
                            <option value="<?php echo $quiz['id']; ?>" <?php echo $quizFilter == $quiz['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($quiz['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>تحتاج مراجعة</option>
                        <option value="graded" <?php echo $statusFilter === 'graded' ? 'selected' : ''; ?>>تم التقييم</option>
                        <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>الكل</option>
                    </select>

                    <select name="per_page" class="filter-select" onchange="this.form.submit()" title="عدد النتائج في الصفحة">
                        <?php foreach ([10,50,100] as $opt): ?>
                            <option value="<?php echo $opt; ?>" <?php echo $perPage === $opt ? 'selected' : ''; ?>><?php echo $opt; ?> لكل صفحة</option>
                        <?php endforeach; ?>
                    </select>

                    <input type="text" name="student" value="<?php echo htmlspecialchars($searchName); ?>" class="filter-select" placeholder="اسم الطالب" style="min-width:240px;" />
                    <button type="submit" class="filter-select" style="cursor:pointer;">بحث</button>

                    <div class="filter-count">
                        <i class="fas fa-list"></i>
                        عرض: <?php echo $rangeStart; ?> - <?php echo $rangeEnd; ?> من <?php echo $totalRows; ?> إجابة
                    </div>
                </form>
            </div>
            
            <!-- الإجابات -->
            <?php if (count($answers) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>لا توجد إجابات للمراجعة</h3>
                    <p>جميع الإجابات المقالية تم تقييمها أو لا توجد إجابات متاحة</p>
                </div>
            <?php else: ?>
                <?php foreach ($answers as $answer): ?>
                    <div class="answer-card">
                        <div class="answer-header">
                            <div class="student-info">
                                <div class="student-avatar">
                                    <?php echo mb_substr($answer['student_name'], 0, 1); ?>
                                </div>
                                <div class="student-details">
                                    <h3><?php echo htmlspecialchars($answer['student_name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h3>
                                    <p>
                                        <?php echo htmlspecialchars($answer['quiz_title'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> • 
                                        <?php echo date('Y-m-d H:i', strtotime($answer['created_at'])); ?>
                                    </p>
                                    <p style="color:#4a5568; font-size:0.95rem; margin-top:0.25rem;">
                                        <strong style="color:#006666;">السؤال:</strong>
                                        <?php 
                                            $q = (string)($answer['question_text'] ?? '');
                                            $q = strip_tags($q);
                                            $snippet = mb_substr($q, 0, 120);
                                            if (mb_strlen($q) > 120) { $snippet .= '...'; }
                                            echo htmlspecialchars($snippet, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                                        ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div>
                                <?php if ($answer['is_correct'] === null): ?>
                                    <span class="status-badge status-pending">
                                        <i class="fas fa-clock"></i> تحتاج مراجعة
                                    </span>
                                <?php elseif ($answer['is_correct'] == 1): ?>
                                    <span class="status-badge status-correct">
                                        <i class="fas fa-check"></i> صحيحة (<?php echo $answer['points_earned']; ?>/<?php echo $answer['max_points']; ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-incorrect">
                                        <i class="fas fa-times"></i> خاطئة (<?php echo $answer['points_earned']; ?>/<?php echo $answer['max_points']; ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="question-text">
                            <strong>السؤال:</strong> <?php echo nl2br(htmlspecialchars($answer['question_text'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')); ?>
                            <span class="points-badge">
                                (<?php echo $answer['max_points']; ?> نقطة)
                            </span>
                        </div>
                        
                        <?php if (!empty($answer['file_path'])): ?>
                            <div class="answer-image-container">
                                <div class="answer-image-label">
                                    <i class="fas fa-camera"></i>
                                    صورة الإجابة:
                                </div>
                                <div>
                                    <a href="../<?php echo htmlspecialchars($answer['file_path'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" target="_blank">
                                        <img src="../<?php echo htmlspecialchars($answer['file_path'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" 
                                             alt="إجابة الطالب" 
                                             class="answer-image"
                                             style="max-height:500px;">
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="no-image-warning">
                                <i class="fas fa-exclamation-triangle"></i> لم يرفع الطالب صورة الإجابة بعد
                            </div>
                        <?php endif; ?>
                        
                        <!-- نموذج التقييم -->
                        <form method="POST" class="grading-form">
                            <input type="hidden" name="answer_id" value="<?php echo $answer['id']; ?>">
                            
                            <label class="grade-label">الدرجة:</label>
                            
                            <input type="number" 
                                   name="points_earned" 
                                   class="grade-input" 
                                   min="0" 
                                   max="<?php echo $answer['max_points']; ?>" 
                                   step="0.5"
                                   value="<?php echo $answer['points_earned'] ?? 0; ?>"
                                   required>
                            
                            <div class="grade-buttons">
                                <button type="submit" name="grade_answer" value="1" class="btn-correct" onclick="this.form.is_correct.value=1">
                                    <i class="fas fa-check"></i> صحيحة
                                </button>
                                <button type="submit" name="grade_answer" value="1" class="btn-incorrect" onclick="this.form.is_correct.value=0">
                                    <i class="fas fa-times"></i> خاطئة
                                </button>
                                <input type="hidden" name="is_correct" value="1">
                            </div>
                        </form>

                        <?php if ($answer['is_correct'] !== null && !empty($answer['file_path'])): ?>
                            <div class="details-wrapper" style="margin-top: 0.75rem;">
                                <button class="btn-details" data-image="../<?php echo htmlspecialchars($answer['file_path'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                                    <i class="fas fa-eye"></i> تفاصيل
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if ($totalPages > 1): ?>
                    <div class="pagination" style="display:flex; gap:8px; align-items:center; justify-content:center; margin: 16px 0;">
                        <?php 
                            $baseParams = $_GET; 
                            unset($baseParams['page']);
                            $baseQuery = http_build_query($baseParams);
                        ?>
                        <a class="page-link" href="?<?php echo $baseQuery . ($baseQuery ? '&' : '') . 'page=1'; ?>" style="padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px; text-decoration:none; color:#2d3748;">الأولى</a>
                        <?php $prev = max(1, $page - 1); ?>
                        <a class="page-link" href="?<?php echo $baseQuery . ($baseQuery ? '&' : '') . 'page='.$prev; ?>" style="padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px; text-decoration:none; color:#2d3748;">السابق</a>
                        <span style="padding:8px 12px;">صفحة <?php echo $page; ?> من <?php echo $totalPages; ?></span>
                        <?php $next = min($totalPages, $page + 1); ?>
                        <a class="page-link" href="?<?php echo $baseQuery . ($baseQuery ? '&' : '') . 'page='.$next; ?>" style="padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px; text-decoration:none; color:#2d3748;">التالي</a>
                        <a class="page-link" href="?<?php echo $baseQuery . ($baseQuery ? '&' : '') . 'page='.$totalPages; ?>" style="padding:8px 12px; border:1px solid #e2e8f0; border-radius:8px; text-decoration:none; color:#2d3748;">الأخيرة</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

    <!-- Modal -->
    <div class="image-modal" id="imageModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:9999; align-items:center; justify-content:center; padding:16px;">
        <div class="image-modal-content" style="position:relative; max-width:95vw; max-height:90vh;">
            <button id="imageModalClose" aria-label="Close" style="position:absolute; top:-10px; <?php echo 'left'; ?>:-10px; background:#fff; border:none; border-radius:50%; width:36px; height:36px; box-shadow:0 4px 16px rgba(0,0,0,0.2); cursor:pointer;">
                <i class="fas fa-times"></i>
            </button>
            <img id="imageModalImg" src="" alt="صورة الإجابة" style="max-width:95vw; max-height:90vh; border-radius:8px; box-shadow:0 20px 60px rgba(0,0,0,0.35);">
        </div>
    </div>

    <script>
    (function(){
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('imageModalImg');
        const closeBtn = document.getElementById('imageModalClose');
        if (!modal || !modalImg || !closeBtn) return;
        function openModal(src){
            modalImg.src = src;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        function closeModal(){
            modal.style.display = 'none';
            modalImg.src = '';
            document.body.style.overflow = '';
        }
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.btn-details');
            if (btn && btn.dataset.image) {
                e.preventDefault();
                openModal(btn.dataset.image);
            }
        });
        closeBtn.addEventListener('click', function(e){ e.preventDefault(); closeModal(); });
        modal.addEventListener('click', function(e){ if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
    })();
    </script>
</body>
</html>

