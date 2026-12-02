<?php
/**
 * ==================================================
 * صفحة الامتحان المتقدمة - نظام امتحانات شامل
 * Advanced Quiz Page - Complete Exam System
 * ==================================================
 * 
 * المميزات:
 * - دعم 5 أنواع من الأسئلة (اختيار متعدد، checkbox، صح/خطأ، إجابة قصيرة، مقالي)
 * - عرض 5 أسئلة لكل صفحة مع التنقل
 * - شريط تقدم ملون (أخضر/رمادي/أحمر)
 * - علامات مرجعية للأسئلة
 * - رفع صور للأسئلة المقالية
 * - حفظ تلقائي بـ AJAX
 */

require_once 'config/config.php';
require_once 'includes/functions.php';

requireStudent();

// ========== إنشاء بيانات تجريبية إذا لم تكن موجودة ==========
$database = new Database();
$conn = $database->getConnection();

try {
    // التحقق من وجود دورة تدريبية
    $courseStmt = $conn->prepare("SELECT id FROM courses LIMIT 1");
    $courseStmt->execute();
    $course = $courseStmt->fetch();
    
    if (!$course) {
        // إنشاء دورة تدريبية تجريبية
        $insertCourseStmt = $conn->prepare("INSERT INTO courses (title, description, price, instructor_id, is_active) VALUES (?, ?, ?, ?, ?)");
        $insertCourseStmt->execute([
            'دورة الكيمياء الأساسية',
            'دورة شاملة لتعلم أساسيات الكيمياء',
            100.00,
            1,
            1
        ]);
    }
    
    // التحقق من وجود اختبار
    $quizStmt = $conn->prepare("SELECT id FROM quizzes WHERE id = 1");
    $quizStmt->execute();
    $quiz = $quizStmt->fetch();
    
    if (!$quiz) {
        $courseId = $conn->query("SELECT id FROM courses LIMIT 1")->fetch()['id'];
        // إنشاء اختبار تجريبي
        $insertQuizStmt = $conn->prepare("INSERT INTO quizzes (id, course_id, title, description, time_limit, passing_score, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insertQuizStmt->execute([
            1,
            $courseId,
            'اختبار الكيمياء الأساسية',
            'اختبار شامل لمبادئ الكيمياء الأساسية',
            30,
            60,
            1
        ]);
    }
    
    // التحقق من وجود أسئلة
    $questionsStmt = $conn->prepare("SELECT COUNT(*) as count FROM quiz_questions WHERE quiz_id = 1");
    $questionsStmt->execute();
    $questionsCount = $questionsStmt->fetch()['count'];
    
    // حذف الأسئلة الموجودة مسبقاً لإنشاء سؤال واحد جديد
    $deleteStmt = $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id = 1");
    $deleteStmt->execute();
    
    // إنشاء سؤال تجريبي واحد فقط للاختبار
    $sampleQuestions = [
        [
            'question_text' => 'ما هو الرمز الكيميائي للهيدروجين؟',
            'question_type' => 'multiple_choice',
            'options' => json_encode(['H', 'He', 'Li', 'Be'], JSON_UNESCAPED_UNICODE),
            'correct_answer' => json_encode(['H'], JSON_UNESCAPED_UNICODE),
            'points' => 1.00,
            'order_number' => 1
        ]
    ];
    
    foreach ($sampleQuestions as $question) {
        $insertQuestionStmt = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, options, correct_answer, points, order_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insertQuestionStmt->execute([
            1,
            $question['question_text'],
            $question['question_type'],
            $question['options'],
            $question['correct_answer'],
            $question['points'],
            $question['order_number']
        ]);
    }
} catch (Exception $e) {
    error_log('خطأ في إنشاء البيانات التجريبية: ' . $e->getMessage());
}

// ========== معالجة إرسال الامتحان النهائي ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $quizId = intval($_POST['quiz_id'] ?? 0);
    $attemptId = intval($_POST['attempt_id'] ?? 0);
    $timeTaken = intval($_POST['time_taken'] ?? 0);

    if ($quizId <= 0 || $attemptId <= 0) {
        die('بيانات غير صالحة');
    }

    // التحقق من ملكية المحاولة
    $checkStmt = $conn->prepare("SELECT qa.*, q.time_limit FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id WHERE qa.id = ? AND qa.user_id = ? AND qa.quiz_id = ?");
    $checkStmt->execute([$attemptId, $_SESSION['user_id'], $quizId]);
    $attempt = $checkStmt->fetch();
    
    if (!$attempt) {
        die('محاولة غير صالحة');
    }

    // معالجة الإجابات المرسلة مع النموذج
    $submittedAnswers = [];
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'q_') === 0) {
            $questionId = str_replace('q_', '', $key);
            // إزالة الأقواس المربعة من checkbox
            $questionId = str_replace('[]', '', $questionId);
            $submittedAnswers[$questionId] = $value;
        }
    }
    
    // حفظ الإجابات المرسلة
    foreach ($submittedAnswers as $questionId => $answer) {
        // التحقق من وجود السؤال
        $questionStmt = $conn->prepare("SELECT * FROM quiz_questions WHERE id = ? AND quiz_id = ?");
        $questionStmt->execute([$questionId, $quizId]);
        $question = $questionStmt->fetch();
        
        if ($question) {
            $answerText = is_array($answer) ? implode(', ', $answer) : $answer;
            $answerOptions = is_array($answer) ? json_encode($answer, JSON_UNESCAPED_UNICODE) : null;
            
            // حفظ أو تحديث الإجابة
            $saveStmt = $conn->prepare("INSERT INTO student_quiz_answers (attempt_id, question_id, answer_text, answer_options, submitted_at) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE answer_text = VALUES(answer_text), answer_options = VALUES(answer_options), submitted_at = NOW()");
            $saveStmt->execute([$attemptId, $questionId, $answerText, $answerOptions]);
        }
    }
    
    // حساب النتيجة من الإجابات المحفوظة
    $answersStmt = $conn->prepare("SELECT SUM(points_earned) as total_earned, COUNT(*) as answered_count, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_count FROM student_quiz_answers WHERE attempt_id = ?");
    $answersStmt->execute([$attemptId]);
    $result = $answersStmt->fetch();
    
    $questionsStmt = $conn->prepare("SELECT COUNT(*) as total, SUM(points) as max_points FROM quiz_questions WHERE quiz_id = ?");
    $questionsStmt->execute([$quizId]);
    $quizStats = $questionsStmt->fetch();
    
    $totalEarned = floatval($result['total_earned'] ?? 0);
    $maxPoints = floatval($quizStats['max_points'] ?? 1);
    $scorePercent = $maxPoints > 0 ? round(($totalEarned / $maxPoints) * 100, 2) : 0;
    
    // تحديث المحاولة
    $updateStmt = $conn->prepare("UPDATE quiz_attempts SET score = ?, total_questions = ?, correct_answers = ?, time_taken = ?, completed_at = NOW() WHERE id = ?");
    $updateStmt->execute([
        $scorePercent,
        intval($quizStats['total']),
        intval($result['correct_count'] ?? 0),
        $timeTaken,
        $attemptId
    ]);

    // عرض النتيجة
    // حساب عدد الأسئلة المقالية غير المصححة لإظهار حالة قيد المراجعة
    $pendingEssayCount = 0;
    try {
        $pendingStmt = $conn->prepare("SELECT COUNT(*) AS pending_count
            FROM student_quiz_answers sqa
            JOIN quiz_questions qq ON qq.id = sqa.question_id
            WHERE sqa.attempt_id = ? AND COALESCE(qq.type, qq.question_type) = 'essay' AND sqa.is_correct IS NULL");
        $pendingStmt->execute([$attemptId]);
        $pendingEssayCount = intval(($pendingStmt->fetch()['pending_count'] ?? 0));
    } catch (Exception $e) {
        $pendingEssayCount = 0;
    }

    $quizStmt = $conn->prepare("SELECT * FROM quizzes WHERE id = ?");
    $quizStmt->execute([$quizId]);
    $quiz = $quizStmt->fetch();
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نتيجة الاختبار - <?php echo htmlspecialchars($quiz['title']); ?></title>
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/student-header.php'; ?>
    <br><br><br><br>
    <main class="main-content" style="padding:2rem;">
        <div style="max-width:800px;margin:0 auto;background:#fff;border-radius:16px;padding:2rem;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
            <div style="text-align:center;margin-bottom:2rem;">
                <i class="fas fa-check-circle" style="font-size:4rem;color:#10b981;margin-bottom:1rem;"></i>
                <h1 style="color:#111827;margin-bottom:0.5rem;">تم إرسال الاختبار بنجاح</h1>
                <p style="color:#6b7280;">اختبار: <?php echo htmlspecialchars($quiz['title']); ?></p>
            </div>
            <div style="background:#f8fafc;border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;">
                    <div style="text-align:center;">
                        <div style="font-size:2rem;font-weight:700;color:#7c3aed;"><?php echo $scorePercent; ?>%</div>
                        <div style="color:#6b7280;font-size:0.9rem;">
                            <?php if ($pendingEssayCount > 0): ?>
                                درجة مؤقتة (بانتظار مراجعة المعلم)
                            <?php else: ?>
                                الدرجة النهائية
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:2rem;font-weight:700;color:#10b981;"><?php echo intval($result['correct_count'] ?? 0); ?>/<?php echo intval($quizStats['total']); ?></div>
                        <div style="color:#6b7280;font-size:0.9rem;">الإجابات الصحيحة</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:2rem;font-weight:700;color:#3b82f6;"><?php echo floor($timeTaken / 60); ?>:<?php echo str_pad($timeTaken % 60, 2, '0', STR_PAD_LEFT); ?></div>
                        <div style="color:#6b7280;font-size:0.9rem;">الوقت المستغرق</div>
                    </div>
                </div>
            </div>
            <?php if ($pendingEssayCount > 0): ?>
                <div style="background:#fff7ed;border:1px solid #fdba74;color:#9a3412;border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.75rem;">
                    <i class="fas fa-hourglass-half" style="color:#f97316;"></i>
                    <div>
                        <div style="font-weight:700;">الاختبار قيد المراجعة</div>
                        <div style="font-size:0.95rem;opacity:0.9;">لديك <?php echo $pendingEssayCount; ?> سؤال مقالي بانتظار تصحيح المعلم. سيتم تحديث درجتك تلقائيًا بعد إتمام المراجعة.</div>
                    </div>
                </div>
            <?php endif; ?>
            <div style="text-align:center;">
                <a href="dashboard.php" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:0.5rem;padding:0.75rem 2rem;background:#7c3aed;color:#fff;border-radius:8px;text-decoration:none;">
                    <i class="fas fa-home"></i> العودة للوحة التحكم
                </a>
            </div>
        </div>
    </main>
</body>
</html>
<?php
    exit;
}

// ========== بدء الامتحان ==========
$quizId = intval($_GET['quiz_id'] ?? 0);
if ($quizId <= 0) {
    die('معرف الاختبار غير صالح');
}

// جلب بيانات الاختبار
$quizStmt = $conn->prepare("SELECT * FROM quizzes WHERE id = ? AND is_active = 1");
$quizStmt->execute([$quizId]);
$quiz = $quizStmt->fetch();

if (!$quiz) {
    die('الاختبار غير موجود أو غير نشط');
}

// جلب معلومات الدورة المرتبطة بالاختبار
$courseStmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$courseStmt->execute([$quiz['course_id']]);
$course = $courseStmt->fetch();

// إنشاء محاولة جديدة أو استرجاع المحاولة الحالية
$attemptId = null;
$existingAttemptStmt = $conn->prepare("SELECT id FROM quiz_attempts WHERE user_id = ? AND quiz_id = ? AND completed_at IS NULL ORDER BY started_at DESC LIMIT 1");
$existingAttemptStmt->execute([$_SESSION['user_id'], $quizId]);
$existingAttempt = $existingAttemptStmt->fetch();

if ($existingAttempt) {
    $attemptId = $existingAttempt['id'];
} else {
    $insertAttemptStmt = $conn->prepare("INSERT INTO quiz_attempts (user_id, quiz_id, score, total_questions, correct_answers, time_taken, started_at) VALUES (?, ?, 0, 0, 0, 0, NOW())");
    $insertAttemptStmt->execute([$_SESSION['user_id'], $quizId]);
    $attemptId = $conn->lastInsertId();
}

// جلب الأسئلة - مع دعم الأعمدة المتعددة للتوافق
$questionsStmt = $conn->prepare("SELECT id, 
    COALESCE(question_text, question) AS question_text, 
    COALESCE(question_type, type) AS type, 
    options, correct_answer, points, order_number 
    FROM quiz_questions WHERE quiz_id = ? ORDER BY order_number, id");
$questionsStmt->execute([$quizId]);
$allQuestions = $questionsStmt->fetchAll();

// جلب الإجابات المحفوظة مسبقًا
$savedAnswersStmt = $conn->prepare("SELECT question_id, answer_text, answer_options, file_path, is_flagged FROM student_quiz_answers WHERE attempt_id = ?");
$savedAnswersStmt->execute([$attemptId]);
$savedAnswersData = $savedAnswersStmt->fetchAll();

$savedAnswers = [];
foreach ($savedAnswersData as $ans) {
    $savedAnswers[$ans['question_id']] = $ans;
}

$totalQuestions = count($allQuestions);

// التحقق من وجود أسئلة
if ($totalQuestions === 0) {
    die('لا توجد أسئلة في هذا الاختبار. يرجى إضافة أسئلة أولاً.');
}

$questionsPerPage = 5;
$totalPages = ceil($totalQuestions / $questionsPerPage);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?> - الامتحان</title>
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========== تنسيقات صفحة الامتحان ========== */
        body {
            background: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .quiz-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        /* شريط التقدم العلوي */
        .progress-tracker {
            background: #fff;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .tracker-title {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .tracker-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(45px, 1fr));
            gap: 0.5rem;
        }
        
        .tracker-item {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent;
        }
        
        .tracker-item:hover {
            transform: scale(1.1);
        }
        
        /* الحالات اللونية */
        .tracker-item.unanswered {
            background: #e2e8f0;
            color: #64748b;
        }
        
        .tracker-item.answered {
            background: #10b981;
            color: #fff;
        }
        
        .tracker-item.flagged {
            background: #ef4444;
            color: #fff;
        }
        
        .tracker-item.current {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.2);
        }
        
        /* بطاقة السؤال */
        .question-card {
            background: #fff;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: none;
        }
        
        .question-card.active {
            display: block;
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            gap: 1rem;
        }
        
        .question-number {
            font-size: 0.85rem;
            color: #7c3aed;
            font-weight: 600;
            background: #f3e8ff;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
        }
        
        .flag-btn {
            background: transparent;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            color: #64748b;
            transition: all 0.2s;
        }
        
        .flag-btn:hover {
            border-color: #ef4444;
            color: #ef4444;
        }
        
        .flag-btn.flagged {
            background: #ef4444;
            border-color: #ef4444;
            color: #fff;
        }
        
        .question-text {
            font-size: 1.1rem;
            color: #1e293b;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }
        
        .question-type-badge {
            display: inline-block;
            background: #e0f2fe;
            color: #0369a1;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            margin-bottom: 1rem;
        }
        
        /* خيارات الإجابة */
        .answer-options {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .answer-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .answer-option:hover {
            border-color: #7c3aed;
            background: #faf5ff;
        }
        
        .answer-option input[type="radio"]:checked + .option-text,
        .answer-option input[type="checkbox"]:checked + .option-text {
            font-weight: 600;
        }
        
        .answer-option input[type="radio"],
        .answer-option input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .option-text {
            flex: 1;
            color: #334155;
        }
        
        /* حقول الإدخال */
        .text-input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        
        .text-input:focus {
            outline: none;
            border-color: #7c3aed;
        }
        
        textarea.text-input {
            min-height: 150px;
            resize: vertical;
        }
        
        /* رفع الملفات */
        .file-upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .file-upload-area:hover {
            border-color: #7c3aed;
            background: #faf5ff;
        }
        
        .file-upload-area input[type="file"] {
            display: none;
        }
        
        .file-info {
            margin-top: 0.75rem;
            color: #10b981;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        /* أزرار التنقل */
        .navigation-bar {
            background: #fff;
            border-radius: 12px;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-top: 1.5rem;
        }
        
        .nav-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        
        .nav-btn-primary {
            background: #7c3aed;
            color: #fff;
        }
        
        .nav-btn-primary:hover:not(:disabled) {
            background: #6d28d9;
        }
        
        .nav-btn-secondary {
            background: #e2e8f0;
            color: #475569;
        }
        
        .nav-btn-secondary:hover:not(:disabled) {
            background: #cbd5e1;
        }
        
        .nav-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .submit-btn {
            background: #10b981;
            color: #fff;
        }
        
        .submit-btn:hover {
            background: #059669;
        }
        
        /* مؤقت الوقت */
        .timer {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: #7c3aed;
            font-size: 1.1rem;
        }
        
        .timer.warning {
            color: #ef4444;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        /* حفظ تلقائي */
        .auto-save-indicator {
            position: fixed;
            bottom: 20px;
            left: 20px;
            background: #10b981;
            color: #fff;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            display: none;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(16,185,129,0.3);
            z-index: 1000;
        }
        
        .auto-save-indicator.show {
            display: flex;
        }
    </style>
</head>
<body>
    <?php include 'includes/student-header.php'; ?>

    <div class="quiz-container">
        <!-- شريط التقدم -->
        <div class="progress-tracker">
            <div class="tracker-title">
                <i class="fas fa-tasks"></i> تقدم الامتحان (<?php echo $totalQuestions; ?> سؤال)
            </div>
            <div class="tracker-grid" id="tracker-grid">
                <?php for ($i = 0; $i < $totalQuestions; $i++): ?>
                    <?php
                        $q = $allQuestions[$i];
                        $isAnswered = isset($savedAnswers[$q['id']]) && 
                                     (!empty($savedAnswers[$q['id']]['answer_text']) || 
                                      !empty($savedAnswers[$q['id']]['answer_options']) ||
                                      !empty($savedAnswers[$q['id']]['file_path']));
                        $isFlagged = isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']]['is_flagged'];
                        
                        $class = 'unanswered';
                        if ($isFlagged) $class = 'flagged';
                        elseif ($isAnswered) $class = 'answered';
                    ?>
                    <div class="tracker-item <?php echo $class; ?>" data-question-index="<?php echo $i; ?>" data-question-id="<?php echo $q['id']; ?>">
                        <?php echo $i + 1; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        
        <!-- نموذج الامتحان -->
        <form id="quiz-form" method="post" action="take_quiz.php">
            <input type="hidden" name="quiz_id" value="<?php echo $quizId; ?>">
            <input type="hidden" name="attempt_id" value="<?php echo $attemptId; ?>">
            <input type="hidden" name="time_taken" id="time_taken" value="0">
            <input type="hidden" name="submit_quiz" value="1">
            
            <!-- الأسئلة -->
            <?php foreach ($allQuestions as $index => $question): ?>
                <?php
                    $savedAnswer = $savedAnswers[$question['id']] ?? null;
                    // إصلاح: التحقق من وجود مفتاح options قبل الوصول إليه
                    $optionsJson = $question['options'] ?? null;
                    $options = [];
                    if (!empty($optionsJson)) {
                        $decoded = json_decode($optionsJson, true);
                        if (is_array($decoded)) {
                            $options = $decoded;
                        }
                    }
                    
                    $typeLabels = [
                        'multiple_choice' => 'اختيار من متعدد',
                        'checkbox' => 'اختيار متعدد',
                        'true_false' => 'صح / خطأ',
                        'short_answer' => 'إجابة قصيرة',
                        'essay' => 'سؤال مقالي'
                    ];
                ?>
                <div class="question-card <?php echo $index === 0 ? 'active' : ''; ?>" 
                     data-question-id="<?php echo $question['id']; ?>" 
                     data-question-index="<?php echo $index; ?>">
                    
                    <div class="question-header">
                        <div>
                            <div class="question-number">سؤال <?php echo $index + 1; ?> من <?php echo $totalQuestions; ?></div>
                            <div class="question-type-badge"><?php echo $typeLabels[$question['type']] ?? $question['type']; ?></div>
                        </div>
                        <button type="button" class="flag-btn <?php echo ($savedAnswer && $savedAnswer['is_flagged']) ? 'flagged' : ''; ?>" 
                                data-question-id="<?php echo $question['id']; ?>">
                            <i class="fas fa-flag"></i> مراجعة لاحقًا
                        </button>
                                    </div>
                    
                    <div class="question-text">
                        <?php echo nl2br(htmlspecialchars($question['question_text'] ?? '')); ?>
                        <span style="color:#7c3aed;font-weight:600;margin-right:0.5rem;">(<?php echo $question['points']; ?> نقطة)</span>
                                </div>
                    
                    <?php if ($question['type'] === 'multiple_choice' || $question['type'] === 'true_false'): ?>
                        <!-- اختيار من متعدد أو صح/خطأ -->
                        <div class="answer-options">
                            <?php foreach ($options as $optIndex => $option): ?>
                                <label class="answer-option">
                                    <input type="radio" 
                                           name="q_<?php echo $question['id']; ?>" 
                                           value="<?php echo htmlspecialchars($option); ?>"
                                           data-question-id="<?php echo $question['id']; ?>"
                                           class="answer-input"
                                           <?php echo ($savedAnswer && $savedAnswer['answer_text'] === $option) ? 'checked' : ''; ?>>
                                    <span class="option-text"><?php echo htmlspecialchars($option); ?></span>
                                </label>
                            <?php endforeach; ?>
                                </div>

                    <?php elseif ($question['type'] === 'checkbox'): ?>
                        <!-- اختيار متعدد -->
                        <div class="answer-options">
                            <?php 
                                $savedCheckboxes = $savedAnswer ? json_decode($savedAnswer['answer_options'], true) : [];
                                if (!is_array($savedCheckboxes)) $savedCheckboxes = [];
                            ?>
                            <?php foreach ($options as $optIndex => $option): ?>
                                <label class="answer-option">
                                    <input type="checkbox" 
                                           name="q_<?php echo $question['id']; ?>[]" 
                                           value="<?php echo htmlspecialchars($option); ?>"
                                           data-question-id="<?php echo $question['id']; ?>"
                                           class="answer-input checkbox-input"
                                           <?php echo in_array($option, $savedCheckboxes) ? 'checked' : ''; ?>>
                                    <span class="option-text"><?php echo htmlspecialchars($option); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                        
                    <?php elseif ($question['type'] === 'short_answer'): ?>
                        <!-- إجابة قصيرة -->
                        <input type="text" 
                               class="text-input answer-input" 
                               name="q_<?php echo $question['id']; ?>"
                               data-question-id="<?php echo $question['id']; ?>"
                               placeholder="اكتب إجابتك هنا..."
                               value="<?php echo htmlspecialchars($savedAnswer['answer_text'] ?? ''); ?>">
                        
                    <?php elseif ($question['type'] === 'essay'): ?>
                        <!-- سؤال مقالي - رفع صورة فقط -->
                        <div class="file-upload-area" onclick="document.getElementById('file_<?php echo $question['id']; ?>').click()">
                            <i class="fas fa-camera" style="font-size:3rem;color:#7c3aed;margin-bottom:1rem;"></i>
                            <div style="color:#1e293b;font-size:1.1rem;font-weight:600;margin-bottom:0.5rem;">ارفع صورة الإجابة</div>
                            <div style="color:#64748b;margin-bottom:0.5rem;">اضغط هنا لاختيار الصورة من جهازك</div>
                            <div style="font-size:0.85rem;color:#94a3b8;">JPG, PNG (حد أقصى 5 ميجابايت)</div>
                            <input type="file" 
                                   id="file_<?php echo $question['id']; ?>" 
                                   name="file_<?php echo $question['id']; ?>"
                                   data-question-id="<?php echo $question['id']; ?>"
                                   class="file-input"
                                   accept="image/jpeg,image/png,image/jpg">
                            <?php if ($savedAnswer && $savedAnswer['file_path']): ?>
                                <div class="file-info" style="margin-top:1rem;">
                                    <i class="fas fa-check-circle"></i>
                                    تم رفع: <?php echo basename($savedAnswer['file_path']); ?>
                            </div>
                                <img src="<?php echo htmlspecialchars($savedAnswer['file_path']); ?>" 
                                     alt="معاينة الإجابة" 
                                     style="max-width:300px;max-height:300px;margin-top:1rem;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            
            <!-- شريط التنقل -->
            <div class="navigation-bar">
                <button type="button" id="prev-btn" class="nav-btn nav-btn-secondary">
                    <i class="fas fa-arrow-right"></i> السابق
                </button>
                
                <div class="timer">
                    <i class="fas fa-clock"></i>
                    <span id="timer-display">00:00</span>
                </div>
                
                <button type="button" id="next-btn" class="nav-btn nav-btn-primary">
                    التالي <i class="fas fa-arrow-left"></i>
                </button>
                
                <button type="submit" id="submit-btn" class="nav-btn submit-btn" style="display:none;">
                    <i class="fas fa-paper-plane"></i> إنهاء الامتحان
                </button>
            </div>
        </form>
    </div>
    
    <!-- مؤشر الحفظ التلقائي -->
    <div class="auto-save-indicator" id="save-indicator">
        <i class="fas fa-check-circle"></i>
        <span>تم الحفظ</span>
        </div>

    <script>
        // ========== نظام الامتحان المتقدم ==========
        (function() {
            const quizId = <?php echo $quizId; ?>;
            const attemptId = <?php echo $attemptId; ?>;
            const totalQuestions = <?php echo $totalQuestions; ?>;
            const questionsPerPage = <?php echo $questionsPerPage; ?>;
            const timeLimit = <?php echo intval($quiz['time_limit'] ?? 0); ?>; // بالدقائق
            
            let currentQuestionIndex = 0;
            let elapsedSeconds = 0;
            let timerInterval = null;
            
            // العناصر
            const questionCards = document.querySelectorAll('.question-card');
            const trackerItems = document.querySelectorAll('.tracker-item');
            const prevBtn = document.getElementById('prev-btn');
            const nextBtn = document.getElementById('next-btn');
            const submitBtn = document.getElementById('submit-btn');
            const timerDisplay = document.getElementById('timer-display');
            const saveIndicator = document.getElementById('save-indicator');
            
            // تحديث عرض السؤال
            function showQuestion(index) {
                questionCards.forEach((card, i) => {
                    card.classList.toggle('active', i === index);
                });
                
                trackerItems.forEach((item, i) => {
                    item.classList.toggle('current', i === index);
                });
                
                currentQuestionIndex = index;
                
                // تحديث أزرار التنقل
                prevBtn.disabled = index === 0;
                
                // إذا كان هناك سؤال واحد فقط أو وصلنا للسؤال الأخير
                if (totalQuestions === 1 || index === totalQuestions - 1) {
                    nextBtn.style.display = 'none';
                    submitBtn.style.display = 'flex';
                } else {
                    nextBtn.style.display = 'flex';
                    submitBtn.style.display = 'none';
                }
                
                // التمرير للأعلى
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            
            // التنقل بين الأسئلة
            prevBtn.addEventListener('click', () => {
                if (currentQuestionIndex > 0) {
                    showQuestion(currentQuestionIndex - 1);
                }
            });
            
            nextBtn.addEventListener('click', () => {
                if (currentQuestionIndex < totalQuestions - 1) {
                    showQuestion(currentQuestionIndex + 1);
                }
            });
            
            // النقر على شريط التقدم
            trackerItems.forEach(item => {
                item.addEventListener('click', () => {
                    const index = parseInt(item.dataset.questionIndex);
                    showQuestion(index);
                });
            });
            
            // ========== المؤقت ==========
            function startTimer() {
                timerInterval = setInterval(() => {
                    elapsedSeconds++;
                    document.getElementById('time_taken').value = elapsedSeconds;
                    
                    const minutes = Math.floor(elapsedSeconds / 60);
                    const seconds = elapsedSeconds % 60;
                    timerDisplay.textContent = 
                        String(minutes).padStart(2, '0') + ':' + 
                        String(seconds).padStart(2, '0');
                    
                    // تحذير الوقت
                    if (timeLimit > 0) {
                        const remaining = (timeLimit * 60) - elapsedSeconds;
                        if (remaining <= 300) { // آخر 5 دقائق
                            timerDisplay.parentElement.classList.add('warning');
                        }
            if (remaining <= 0) {
                            // إنهاء تلقائي
                            alert('انتهى الوقت! سيتم إرسال الامتحان تلقائيًا.');
                            document.getElementById('quiz-form').submit();
                        }
                    }
                }, 1000);
            }
            
            startTimer();
            
            // ========== الحفظ التلقائي ==========
            let saveTimeout = null;
            
            function showSaveIndicator() {
                saveIndicator.classList.add('show');
                setTimeout(() => {
                    saveIndicator.classList.remove('show');
                }, 2000);
            }
            
            function saveAnswer(questionId, data) {
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(() => {
                    const formData = new FormData();
                    formData.append('quiz_id', quizId);
                    formData.append('attempt_id', attemptId);
                    formData.append('question_id', questionId);
                    
                    for (let key in data) {
                        if (Array.isArray(data[key])) {
                            formData.append(key, JSON.stringify(data[key]));
          } else {
                            formData.append(key, data[key]);
                        }
                    }
                    
                    fetch('ajax/save_quiz_answer.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(result => {
                        if (result.success) {
                            showSaveIndicator();
                            updateTrackerStatus(questionId);
                        }
                    })
                    .catch(err => console.error('Save error:', err));
                }, 500);
            }
            
            function updateTrackerStatus(questionId) {
                const trackerItem = document.querySelector(`.tracker-item[data-question-id="${questionId}"]`);
                if (trackerItem && !trackerItem.classList.contains('flagged')) {
                    trackerItem.classList.remove('unanswered');
                    trackerItem.classList.add('answered');
                }
            }
            
            // الاستماع للإجابات (راديو، نص)
            document.querySelectorAll('.answer-input').forEach(input => {
                input.addEventListener('change', function() {
                    const questionId = this.dataset.questionId;
                    const data = { answer_text: this.value };
                    saveAnswer(questionId, data);
                });
                
                // للنصوص (ليس textarea لأن المقالي صورة فقط)
                if (input.type === 'text') {
                    input.addEventListener('input', function() {
                        const questionId = this.dataset.questionId;
                        const data = { answer_text: this.value };
                        saveAnswer(questionId, data);
                    });
                }
            });
            
            // الاستماع للـ checkbox
            document.querySelectorAll('.checkbox-input').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const questionId = this.dataset.questionId;
                    const checkboxes = document.querySelectorAll(`input[name="q_${questionId}[]"]:checked`);
                    const values = Array.from(checkboxes).map(cb => cb.value);
                    const data = { answer_options: values };
                    saveAnswer(questionId, data);
                });
            });
            
            // رفع الملفات
            document.querySelectorAll('.file-input').forEach(fileInput => {
                fileInput.addEventListener('change', function() {
                    const questionId = this.dataset.questionId;
                    const file = this.files[0];
                    
                    if (file) {
                        // معاينة الصورة
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // البحث عن صورة معاينة موجودة أو إنشاء واحدة جديدة
                            let previewImg = document.querySelector(`#preview_${questionId}`);
                            if (!previewImg) {
                                previewImg = document.createElement('img');
                                previewImg.id = `preview_${questionId}`;
                                previewImg.style.cssText = 'max-width:300px;max-height:300px;margin-top:1rem;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);display:block;';
                                fileInput.parentElement.appendChild(previewImg);
                            }
                            previewImg.src = e.target.result;
                        };
                        reader.readAsDataURL(file);
                        
                        // رفع الملف
                        const formData = new FormData();
                        formData.append('quiz_id', quizId);
                        formData.append('attempt_id', attemptId);
                        formData.append('question_id', questionId);
                        formData.append('answer_file', file);
                        
                        fetch('ajax/save_quiz_answer.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(result => {
                            if (result.success) {
                                showSaveIndicator();
                                updateTrackerStatus(questionId);
                                
                                // إظهار اسم الملف
                                const fileInfo = this.parentElement.querySelector('.file-info');
                                if (fileInfo) {
                                    fileInfo.innerHTML = `<i class="fas fa-check-circle"></i> تم رفع: ${file.name}`;
                                    fileInfo.style.display = 'flex';
                                } else {
                                    const newInfo = document.createElement('div');
                                    newInfo.className = 'file-info';
                                    newInfo.style.cssText = 'margin-top:0.75rem;color:#10b981;font-size:0.9rem;display:flex;align-items:center;justify-content:center;gap:0.5rem;';
                                    newInfo.innerHTML = `<i class="fas fa-check-circle"></i> تم رفع: ${file.name}`;
                                    this.parentElement.appendChild(newInfo);
                                }
                            } else {
                                alert(result.message || 'حدث خطأ أثناء رفع الملف');
                            }
                        })
                        .catch(err => {
                            console.error('Upload error:', err);
                            alert('حدث خطأ أثناء رفع الملف');
                        });
                    }
                });
            });
            
            // العلامات المرجعية
            document.querySelectorAll('.flag-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const questionId = this.dataset.questionId;
                    const isFlagged = this.classList.contains('flagged');
                    
                    // تبديل الحالة
                    this.classList.toggle('flagged');
                    
                    // حفظ العلامة
                    const data = { 
                        answer_text: '',
                        is_flagged: isFlagged ? 0 : 1 
                    };
                    
                    const formData = new FormData();
                    formData.append('quiz_id', quizId);
                    formData.append('attempt_id', attemptId);
                    formData.append('question_id', questionId);
                    formData.append('is_flagged', isFlagged ? 0 : 1);
                    
                    fetch('ajax/save_quiz_answer.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(result => {
                        if (result.success) {
                            const trackerItem = document.querySelector(`.tracker-item[data-question-id="${questionId}"]`);
                            if (trackerItem) {
                                if (!isFlagged) {
                                    trackerItem.classList.add('flagged');
                                    trackerItem.classList.remove('answered', 'unanswered');
                                } else {
                                    trackerItem.classList.remove('flagged');
                                    // إعادة التحقق من الإجابة
                                    const hasAnswer = trackerItem.classList.contains('answered');
                                    if (!hasAnswer) {
                                        trackerItem.classList.add('unanswered');
                                    }
                                }
                            }
                        }
                    });
                });
            });
            
            // تأكيد قبل الإرسال
            document.getElementById('quiz-form').addEventListener('submit', function(e) {
                const unanswered = document.querySelectorAll('.tracker-item.unanswered').length;
                
                if (unanswered > 0) {
                    if (!confirm(`لديك ${unanswered} سؤال لم تجب عنه. هل تريد الإرسال؟`)) {
                        e.preventDefault();
                return false;
              }
                }
                
                return confirm('هل أنت متأكد من إنهاء الامتحان وإرسال الإجابات؟');
            });
            
            // منع إعادة التحميل بدون حفظ
            window.addEventListener('beforeunload', function(e) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            });
            
            // تهيئة الصفحة - عرض السؤال الأول
            showQuestion(0);
            
            // بدء المؤقت
            startTimer();
            
            // تصحيح: التأكد من عرض الزر الصحيح عند التحميل
            console.log('Total questions:', totalQuestions);
            console.log('Current question index:', currentQuestionIndex);
            console.log('Submit button display:', submitBtn.style.display);
            console.log('Submit button element:', submitBtn);
            
            // إضافة event listener للزر للتأكد من عمله
            submitBtn.addEventListener('click', function(e) {
                console.log('Submit button clicked!');
                // التأكد من أن النموذج سيتم إرساله
                const form = document.getElementById('quiz-form');
                console.log('Form element:', form);
                console.log('Form action:', form.action);
                
                // عرض بيانات النموذج
                const formData = new FormData(form);
                console.log('Form data:');
                for (let [key, value] of formData.entries()) {
                    console.log(key + ': ' + value);
                }
            });
            
            // إضافة event listener للنموذج نفسه
            document.getElementById('quiz-form').addEventListener('submit', function(e) {
                console.log('Form submitted!');
                console.log('Form data:', new FormData(this));
            });
      })();
    </script>
</body>
</html>
