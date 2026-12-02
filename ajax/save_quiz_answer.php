<?php
/**
 * حفظ إجابة سؤال تلقائيًا (AJAX Auto-save)
 * Save Quiz Answer Automatically
 */

header('Content-Type: application/json; charset=utf-8');
require_once '../config/config.php';
require_once '../includes/functions.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // استقبال البيانات
    $attemptId = intval($_POST['attempt_id'] ?? 0);
    $questionId = intval($_POST['question_id'] ?? 0);
    $quizId = intval($_POST['quiz_id'] ?? 0);
    $answerText = trim($_POST['answer_text'] ?? '');
    $answerOptions = $_POST['answer_options'] ?? []; // للـ checkbox
    $isFlagged = intval($_POST['is_flagged'] ?? 0);
    $studentId = $_SESSION['user_id'];

    // التحقق من البيانات الأساسية
    if ($attemptId <= 0 || $questionId <= 0 || $quizId <= 0) {
        echo json_encode(['success' => false, 'message' => 'بيانات غير صالحة']);
        exit;
    }

    // التحقق من أن المحاولة تخص الطالب الحالي
    $checkStmt = $conn->prepare("SELECT id FROM quiz_attempts WHERE id = ? AND user_id = ? AND quiz_id = ?");
    $checkStmt->execute([$attemptId, $studentId, $quizId]);
    if (!$checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'محاولة غير صالحة']);
        exit;
    }

    // جلب معلومات السؤال - مع دعم الأعمدة المتعددة للتوافق
    $questionStmt = $conn->prepare("SELECT COALESCE(question_type, type) AS type, points, correct_answer FROM quiz_questions WHERE id = ? AND quiz_id = ?");
    $questionStmt->execute([$questionId, $quizId]);
    $question = $questionStmt->fetch();
    
    if (!$question) {
        echo json_encode(['success' => false, 'message' => 'سؤال غير موجود']);
        exit;
    }

    // معالجة رفع الملف (للأسئلة المقالية)
    $filePath = null;
    if (isset($_FILES['answer_file']) && $_FILES['answer_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/answers/';
        
        // إنشاء المجلد إن لم يكن موجودًا
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileExtension = strtolower(pathinfo($_FILES['answer_file']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            echo json_encode(['success' => false, 'message' => 'نوع الملف غير مدعوم']);
            exit;
        }
        
        // اسم فريد للملف
        $fileName = 'answer_' . $attemptId . '_' . $questionId . '_' . time() . '.' . $fileExtension;
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['answer_file']['tmp_name'], $targetPath)) {
            $filePath = 'uploads/answers/' . $fileName;
        }
    }

    // تحويل answer_options إلى JSON للـ checkbox
    $answerOptionsJson = null;
    if (is_array($answerOptions) && count($answerOptions) > 0) {
        $answerOptionsJson = json_encode($answerOptions, JSON_UNESCAPED_UNICODE);
    }

    // تحديد الإجابة الصحيحة والنقاط (التصحيح التلقائي)
    $isCorrect = null;
    $pointsEarned = 0.00;
    
    if ($question['type'] !== 'essay') {
        // إصلاح: التحقق من وجود correct_answer قبل الوصول إليه
        $correctAnswerJson = $question['correct_answer'] ?? null;
        $correctAnswer = null;
        if (!empty($correctAnswerJson)) {
            $decoded = json_decode($correctAnswerJson, true);
            if ($decoded !== null) {
                $correctAnswer = $decoded;
            }
        }
        
        if ($question['type'] === 'checkbox') {
            // للـ checkbox، نقارن المصفوفات
            if (is_array($correctAnswer) && is_array($answerOptions)) {
                sort($correctAnswer);
                sort($answerOptions);
                if ($correctAnswer === $answerOptions) {
                    $isCorrect = 1;
                    $pointsEarned = floatval($question['points']);
                } else {
                    $isCorrect = 0;
                }
            }
        } else {
            // للأنواع الأخرى
            if (is_array($correctAnswer) && in_array($answerText, $correctAnswer)) {
                $isCorrect = 1;
                $pointsEarned = floatval($question['points']);
            } elseif ($correctAnswer === $answerText || (is_array($correctAnswer) && count($correctAnswer) === 1 && $correctAnswer[0] === $answerText)) {
                $isCorrect = 1;
                $pointsEarned = floatval($question['points']);
            } else {
                $isCorrect = 0;
            }
        }
    }

    // حفظ أو تحديث الإجابة
    $stmt = $conn->prepare("
        INSERT INTO student_quiz_answers 
        (student_id, question_id, quiz_id, attempt_id, answer_text, answer_options, file_path, is_flagged, is_correct, points_earned)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        answer_text = VALUES(answer_text),
        answer_options = VALUES(answer_options),
        file_path = COALESCE(VALUES(file_path), file_path),
        is_flagged = VALUES(is_flagged),
        is_correct = VALUES(is_correct),
        points_earned = VALUES(points_earned),
        updated_at = CURRENT_TIMESTAMP
    ");

    $stmt->execute([
        $studentId,
        $questionId,
        $quizId,
        $attemptId,
        $answerText,
        $answerOptionsJson,
        $filePath,
        $isFlagged,
        $isCorrect,
        $pointsEarned
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'تم حفظ الإجابة بنجاح',
        'is_correct' => $isCorrect,
        'file_path' => $filePath
    ]);

} catch (Exception $e) {
    error_log('Save answer error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء حفظ الإجابة']);
}
?>

