<?php
/**
 * Admin Quizzes Management - Chemistry Teacher Educational Platform
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();
// تأكد من توافق مخطط جدول أسئلة الاختبارات قبل أي عمليات إدراج/تعديل
if (function_exists('ensureQuizSchema')) {
    ensureQuizSchema();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$action = $_GET['action'] ?? 'list';
$quizId = $_GET['id'] ?? ($_POST['quiz_id'] ?? null);
$courseId = $_GET['course_id'] ?? null;

// Validate CSRF token for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "خطأ في التحقق من الأمان. يرجى المحاولة مرة أخرى.";
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_quiz'])) {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $courseId = (int)$_POST['course_id'];
        $timeLimit = (int)$_POST['time_limit'];
        $passingScore = (int)$_POST['passing_score'];
        
        if (empty($title) || empty($courseId)) {
            $error = "يرجى ملء جميع الحقول المطلوبة";
        } else {
            $quizId = insertQuery("
                INSERT INTO quizzes (title, description, course_id, time_limit, passing_score)
                VALUES (?, ?, ?, ?, ?)
            ", [$title, $description, $courseId, $timeLimit, $passingScore]);
            
            if ($quizId) {
                header("Location: quizzes.php?action=edit&id=$quizId&success=1");
                exit();
            } else {
                $error = "حدث خطأ أثناء إضافة الاختبار";
            }
        }
    } elseif (isset($_POST['update_quiz']) && $quizId) {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $timeLimit = (int)$_POST['time_limit'];
        $passingScore = (int)$_POST['passing_score'];
        
        if (empty($title)) {
            $error = "يرجى إدخال عنوان الاختبار";
        } else {
            executeQuery("
                UPDATE quizzes 
                SET title = ?, description = ?, time_limit = ?, passing_score = ?
                WHERE id = ?
            ", [$title, $description, $timeLimit, $passingScore, $quizId]);
            
            header("Location: quizzes.php?action=edit&id=$quizId&success=1");
            exit();
        }
    } elseif (isset($_POST['add_question']) && $quizId) {
        $question = sanitizeInput($_POST['question']);
        $questionType = $_POST['question_type'];
        $points = (float)$_POST['points'];
        $orderNumber = (int)$_POST['order_number'];
        
        // Ensure valid order number; fallback to next available order if invalid
        if ($orderNumber <= 0) {
            $nextOrder = fetchOne("SELECT COALESCE(MAX(order_number), 0) + 1 AS next_order FROM quiz_questions WHERE quiz_id = ?", [$quizId]);
            $orderNumber = (int)($nextOrder['next_order'] ?? 1);
        }

        if (empty($question) || $points <= 0) {
            $error = "يرجى ملء جميع الحقول المطلوبة";
        } else {
            $options = null;
            $correctAnswer = null;
            
            // معالجة الخيارات حسب نوع السؤال
            if ($questionType === 'multiple_choice') {
                $answers = $_POST['answers'] ?? [];
                $correctIndex = isset($_POST['correct_answer']) ? (int)$_POST['correct_answer'] : -1;
                
                $validAnswers = array_filter($answers, function($answer) {
                    return !empty(trim($answer));
                });
                
                if (count($validAnswers) < 2) {
                    $error = "يجب إدخال إجابتين على الأقل";
                } elseif ($correctIndex < 0 || !isset($answers[$correctIndex]) || empty(trim($answers[$correctIndex]))) {
                    $error = "يجب اختيار الإجابة الصحيحة";
                } else {
                    $cleanAnswers = array_values(array_filter($answers, function($a) { return !empty(trim($a)); }));
                    $options = json_encode($cleanAnswers, JSON_UNESCAPED_UNICODE);
                    
                    // تحديد الإجابة الصحيحة بالنص
                    $correctAnswerText = trim($answers[$correctIndex]);
                    $correctAnswer = json_encode([$correctAnswerText], JSON_UNESCAPED_UNICODE);
                }
            } elseif ($questionType === 'checkbox') {
                $answers = $_POST['answers'] ?? [];
                $correctIndexes = $_POST['correct_answers'] ?? [];
                
                $validAnswers = array_filter($answers, function($answer) {
                    return !empty(trim($answer));
                });
                
                if (count($validAnswers) < 2) {
                    $error = "يجب إدخال إجابتين على الأقل";
                } elseif (empty($correctIndexes)) {
                    $error = "يجب اختيار إجابة صحيحة واحدة على الأقل";
                } else {
                    $cleanAnswers = array_values(array_filter($answers, function($a) { return !empty(trim($a)); }));
                    $options = json_encode($cleanAnswers, JSON_UNESCAPED_UNICODE);
                    
                    $correctAnswersArray = [];
                    foreach ($correctIndexes as $idx) {
                        if (isset($answers[$idx]) && !empty(trim($answers[$idx]))) {
                            $correctAnswersArray[] = trim($answers[$idx]);
                        }
                    }
                    $correctAnswer = json_encode($correctAnswersArray, JSON_UNESCAPED_UNICODE);
                }
            } elseif ($questionType === 'true_false') {
                if (!isset($_POST['correct_tf'])) {
                    $error = "يجب اختيار الإجابة الصحيحة";
                } else {
                    $options = json_encode(['صح', 'خطأ'], JSON_UNESCAPED_UNICODE);
                    $correctAnswer = json_encode([$_POST['correct_tf'] === 'true' ? 'صح' : 'خطأ'], JSON_UNESCAPED_UNICODE);
                }
            } elseif ($questionType === 'short_answer') {
                $correctAnswerText = sanitizeInput($_POST['correct_answer_text'] ?? '');
                if (empty($correctAnswerText)) {
                    $error = "يجب إدخال الإجابة الصحيحة";
                } else {
                    $correctAnswer = $correctAnswerText;
                }
            } elseif ($questionType === 'essay') {
                // الأسئلة المقالية لا تحتاج إجابة صحيحة
                $correctAnswer = null;
            }
            
            if (!isset($error)) {
                $questionId = insertQuery("
                    INSERT INTO quiz_questions (quiz_id, question_text, type, options, correct_answer, points, order_number)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ", [$quizId, $question, $questionType, $options, $correctAnswer, $points, $orderNumber]);
                
                if ($questionId) {
                    header("Location: quizzes.php?action=edit&id=$quizId&success=1");
                    exit();
                } else {
                    $error = "حدث خطأ أثناء إضافة السؤال";
                }
            }
        }
    } elseif (isset($_POST['delete_quiz'])) {
        $deleteQuizId = (int)($_POST['quiz_id'] ?? $quizId ?? 0);
        if ($deleteQuizId > 0) {
            // Cascade delete related data to avoid orphans
            // 1) Delete student answers tied to this quiz's questions
            executeQuery(
                "DELETE FROM student_quiz_answers WHERE question_id IN (SELECT id FROM quiz_questions WHERE quiz_id = ?)",
                [$deleteQuizId]
            );
            // 2) Delete quiz questions
            executeQuery("DELETE FROM quiz_questions WHERE quiz_id = ?", [$deleteQuizId]);
            // 3) Delete quiz attempts
            executeQuery("DELETE FROM quiz_attempts WHERE quiz_id = ?", [$deleteQuizId]);
            // 4) Finally delete the quiz itself
            executeQuery("DELETE FROM quizzes WHERE id = ?", [$deleteQuizId]);
            header("Location: quizzes.php?success=1");
            exit();
        } else {
            $error = "تعذر تحديد الاختبار المطلوب حذفه.";
        }
    } elseif (isset($_POST['delete_question']) && isset($_POST['question_id'])) {
        $questionId = (int)$_POST['question_id'];
        
        // حذف إجابات الطلاب المرتبطة بالسؤال
        executeQuery("DELETE FROM student_quiz_answers WHERE question_id = ?", [$questionId]);
        
        // حذف السؤال
        executeQuery("DELETE FROM quiz_questions WHERE id = ? AND quiz_id = ?", [$questionId, $quizId]);
        
        header("Location: quizzes.php?action=edit&id=$quizId&success=1");
        exit();
    }
}

// Get all courses for dropdown
$courses = getAllCourses();

// Get quizzes list
$quizzes = [];
if ($action === 'list') {
    $quizzes = fetchAll("
        SELECT q.*, c.title as course_title, 
               (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as questions_count,
               (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id) as attempts_count
        FROM quizzes q
        JOIN courses c ON q.course_id = c.id
        ORDER BY q.created_at DESC
    ");
}

// Get specific quiz for editing
$quiz = null;
$questions = [];
if ($quizId) {
    $quiz = fetchOne("
        SELECT q.*, c.title as course_title
        FROM quizzes q
        JOIN courses c ON q.course_id = c.id
        WHERE q.id = ?
    ", [$quizId]);
    
    if ($quiz) {
        $questions = fetchAll("
            SELECT qq.id, qq.quiz_id, qq.question_text AS question_text, qq.type AS type, qq.options, qq.correct_answer, qq.points, qq.order_number
            FROM quiz_questions qq
            WHERE qq.quiz_id = ?
            ORDER BY qq.order_number, qq.id
        ", [$quizId]);
    }
}

// Get quiz statistics
$quizStats = [];
if ($quizId && $quiz) {
    $quizStats = fetchOne("
        SELECT 
            COUNT(*) as total_attempts,
            AVG(score) as average_score,
            MAX(score) as best_score,
            MIN(score) as worst_score,
            COUNT(CASE WHEN score >= ? THEN 1 END) as passed_count
        FROM quiz_attempts qa
        WHERE qa.quiz_id = ?
    ", [$quiz['passing_score'], $quizId]);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الاختبارات - لوحة الإدارة</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <?php include 'admin-header.php'; ?>
    <?php include 'admin-sidebar.php'; ?>

    <div class="admin-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-text">
                    <h1 class="page-title">
                        <i class="fas fa-clipboard-check"></i>
                        إدارة الاختبارات
                    </h1>
                    <p class="page-subtitle">إنشاء وإدارة اختبارات الدورات التعليمية</p>
                </div>
                <div class="header-actions">
                    <a href="quizzes.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        إضافة اختبار جديد
                    </a>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success fade-in">
                <i class="fas fa-check-circle"></i>
                تم حفظ البيانات بنجاح!
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger fade-in">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <!-- Quizzes List -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-list"></i>
                        قائمة الاختبارات
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($quizzes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard-check"></i>
                            <p>لا توجد اختبارات بعد</p>
                        </div>
                    <?php else: ?>
                        <div class="quizzes-grid">
                            <?php foreach ($quizzes as $quiz): ?>
                                <div class="quiz-card">
                                    <div class="quiz-header">
                                        <div class="quiz-title">
                                            <h4><?php echo htmlspecialchars($quiz['title']); ?></h4>
                                            <p><?php echo htmlspecialchars($quiz['description']); ?></p>
                                        </div>
                                        <div class="quiz-actions">
                                            <a href="quizzes.php?action=edit&id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="quizzes.php?action=view&id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا الاختبار؟')">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="delete_quiz" value="1">
                                                <input type="hidden" name="quiz_id" value="<?php echo (int)$quiz['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    
                                    <div class="quiz-content">
                                        <div class="quiz-info">
                                            <div class="info-item">
                                                <i class="fas fa-book"></i>
                                                <span><?php echo htmlspecialchars($quiz['course_title']); ?></span>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-question-circle"></i>
                                                <span><?php echo $quiz['questions_count']; ?> سؤال</span>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-users"></i>
                                                <span><?php echo $quiz['attempts_count']; ?> محاولة</span>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo $quiz['time_limit'] > 0 ? $quiz['time_limit'] . ' دقيقة' : 'بدون حد'; ?></span>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-percentage"></i>
                                                <span><?php echo $quiz['passing_score']; ?>% درجة النجاح</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($action === 'add'): ?>
            <!-- Add Quiz Form -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-plus"></i>
                        إضافة اختبار جديد
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="quiz-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="form-group">
                            <label>عنوان الاختبار *</label>
                            <input type="text" name="title" class="form-control" required value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>وصف الاختبار</label>
                            <textarea name="description" class="form-control" rows="3"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>الكورس *</label>
                            <select name="course_id" class="form-control" required>
                                <option value="">اختر الكورس</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>الحد الزمني (دقائق)</label>
                                <input type="number" name="time_limit" class="form-control" value="<?php echo isset($_POST['time_limit']) ? $_POST['time_limit'] : '0'; ?>" min="0">
                                <small>0 = بدون حد زمني</small>
                            </div>
                            <div class="form-group">
                                <label>درجة النجاح (%)</label>
                                <input type="number" name="passing_score" class="form-control" value="<?php echo isset($_POST['passing_score']) ? $_POST['passing_score'] : '70'; ?>" min="0" max="100">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add_quiz" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ الاختبار
                            </button>
                            <a href="quizzes.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif ($action === 'edit' && $quiz): ?>
            <!-- Edit Quiz -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-edit"></i>
                        تعديل الاختبار: <?php echo htmlspecialchars($quiz['title']); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Quiz Statistics -->
                    <div class="stats-section">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-users" style="color: #667eea;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['total_attempts'] ?? 0; ?></div>
                                <div class="stat-label">إجمالي المحاولات</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-chart-line" style="color: #56ab2f;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['average_score'] ?? 0; ?>%</div>
                                <div class="stat-label">متوسط الدرجات</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-trophy" style="color: #f093fb;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['best_score'] ?? 0; ?>%</div>
                                <div class="stat-label">أفضل درجة</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-graduation-cap" style="color: #00f2fe;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['passed_count'] ?? 0; ?></div>
                                <div class="stat-label">الطلاب الناجحون</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quiz Details Form -->
                    <form method="POST" class="quiz-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="form-group">
                            <label>عنوان الاختبار *</label>
                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($quiz['title']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>وصف الاختبار</label>
                            <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($quiz['description']); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>الحد الزمني (دقائق)</label>
                                <input type="number" name="time_limit" class="form-control" value="<?php echo $quiz['time_limit']; ?>" min="0">
                            </div>
                            <div class="form-group">
                                <label>درجة النجاح (%)</label>
                                <input type="number" name="passing_score" class="form-control" value="<?php echo $quiz['passing_score']; ?>" min="0" max="100">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update_quiz" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ التغييرات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Add Question Form -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-plus"></i>
                        إضافة سؤال جديد
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" id="question-form" class="question-form" action="quizzes.php?action=edit&id=<?php echo (int)$quizId; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="quiz_id" value="<?php echo $quizId; ?>">
                        <div class="form-group">
                            <label>السؤال *</label>
                            <textarea name="question" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>نوع السؤال *</label>
                                <select name="question_type" class="form-control" id="question-type" required>
                                    <option value="multiple_choice">اختيار من متعدد (راديو)</option>
                                    <option value="checkbox">اختيار متعدد (Checkbox)</option>
                                    <option value="true_false">صح / خطأ</option>
                                    <option value="short_answer">إجابة قصيرة</option>
                                    <option value="essay">سؤال مقالي</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>النقاط *</label>
                                <input type="number" name="points" class="form-control" value="1" min="0.5" step="0.5" required>
                            </div>
                            <div class="form-group">
                                <label>ترتيب السؤال</label>
                                <input type="number" name="order_number" class="form-control" value="<?php echo count($questions) + 1; ?>" min="1" required>
                            </div>
                        </div>
                        
                        <!-- Multiple Choice Answers -->
                        <div id="multiple-choice-answers">
                            <h4>الإجابات</h4>
                            
                            <div class="answers-grid">
                                <div class="form-group">
                                    <label>الإجابة الأولى *</label>
                                    <input type="text" name="answers[0]" class="form-control mc-answer" required>
                                </div>
                                <div class="form-group">
                                    <label>الإجابة الثانية *</label>
                                    <input type="text" name="answers[1]" class="form-control mc-answer" required>
                                </div>
                                <div class="form-group">
                                    <label>الإجابة الثالثة</label>
                                    <input type="text" name="answers[2]" class="form-control mc-answer">
                                </div>
                                <div class="form-group">
                                    <label>الإجابة الرابعة</label>
                                    <input type="text" name="answers[3]" class="form-control mc-answer">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>الإجابة الصحيحة *</label>
                                <select name="correct_answer" class="form-control" required>
                                    <option value="">اختر الإجابة الصحيحة</option>
                                    <option value="0">الإجابة الأولى</option>
                                    <option value="1">الإجابة الثانية</option>
                                    <option value="2">الإجابة الثالثة</option>
                                    <option value="3">الإجابة الرابعة</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Checkbox Answers -->
                        <div id="checkbox-answers" style="display: none;">
                            <h4>الإجابات</h4>
                            <p style="color:#666;font-size:0.9rem;margin-bottom:1rem;">✓ ضع علامة على جميع الإجابات الصحيحة</p>
                            <div class="answers-grid">
                                <div class="form-group">
                                    <input type="checkbox" name="correct_answers[]" value="0" id="cb_correct_0">
                                    <label for="cb_correct_0" style="display:inline;margin-right:0.5rem;">صحيحة؟</label>
                                    <input type="text" name="answers[0]" class="form-control" placeholder="الإجابة الأولى *">
                                </div>
                                <div class="form-group">
                                    <input type="checkbox" name="correct_answers[]" value="1" id="cb_correct_1">
                                    <label for="cb_correct_1" style="display:inline;margin-right:0.5rem;">صحيحة؟</label>
                                    <input type="text" name="answers[1]" class="form-control" placeholder="الإجابة الثانية *">
                                </div>
                                <div class="form-group">
                                    <input type="checkbox" name="correct_answers[]" value="2" id="cb_correct_2">
                                    <label for="cb_correct_2" style="display:inline;margin-right:0.5rem;">صحيحة؟</label>
                                    <input type="text" name="answers[2]" class="form-control" placeholder="الإجابة الثالثة">
                                </div>
                                <div class="form-group">
                                    <input type="checkbox" name="correct_answers[]" value="3" id="cb_correct_3">
                                    <label for="cb_correct_3" style="display:inline;margin-right:0.5rem;">صحيحة؟</label>
                                    <input type="text" name="answers[3]" class="form-control" placeholder="الإجابة الرابعة">
                                </div>
                            </div>
                        </div>
                        
                        <!-- True/False Answer -->
                        <div id="true-false-answer" style="display: none;">
                            <h4>الإجابة الصحيحة *</h4>
                            <div class="form-group">
                                <label>
                                    <input type="radio" name="correct_tf" value="true" required> صح
                                </label>
                                <br>
                                <label>
                                    <input type="radio" name="correct_tf" value="false" required> خطأ
                                </label>
                            </div>
                        </div>
                        
                        <!-- Short Answer -->
                        <div id="short-answer-field" style="display: none;">
                            <h4>الإجابة الصحيحة *</h4>
                            <div class="form-group">
                                <input type="text" name="correct_answer_text" class="form-control" placeholder="اكتب الإجابة الصحيحة هنا">
                                <small style="color:#666;">سيتم مقارنة إجابة الطالب مع هذا النص تلقائيًا</small>
                            </div>
                        </div>
                        
                        <!-- Essay Note -->
                        <div id="essay-note" style="display: none;">
                            <div class="form-group" style="background:#f0f9ff;border:1px solid #3b82f6;border-radius:8px;padding:1rem;">
                                <h4 style="color:#1e40af;margin-top:0;">📝 سؤال مقالي</h4>
                                <p style="color:#1e40af;margin:0;"><i class="fas fa-camera"></i> <strong>الطالب سيرفع صورة الإجابة فقط</strong> (بدون كتابة نص)</p>
                                <p style="color:#64748b;margin:0.5rem 0 0 0;font-size:0.9rem;">• يتطلب مراجعة يدوية من المدرس</p>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add_question" class="btn btn-success">
                                <i class="fas fa-plus"></i>
                                إضافة السؤال
                            </button>
                            <button type="button" id="reset-form" class="btn btn-outline">
                                <i class="fas fa-redo"></i>
                                إعادة تعيين
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Questions List -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-list"></i>
                        أسئلة الاختبار (<?php echo count($questions); ?> سؤال)
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($questions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-question-circle"></i>
                            <p>لا توجد أسئلة في هذا الاختبار بعد.</p>
                        </div>
                    <?php else: ?>
                        <div class="questions-list">
                            <?php foreach ($questions as $index => $question): ?>
                                <div class="question-item">
                                    <div class="question-header">
                                        <div class="question-number"><?php echo $index + 1; ?></div>
                                        <div class="question-actions">
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا السؤال؟')">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="delete_question" value="1">
                                                <input type="hidden" name="question_id" value="<?php echo $question['id'] ?? 0; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="question-content">
                                        <h4><?php echo htmlspecialchars($question['question_text'] ?? ''); ?></h4>
                                        <div class="question-meta">
                                            <span class="meta-item">
                                                <i class="fas fa-tag"></i>
                                                <?php 
                                                $typeLabels = [
                                                    'multiple_choice' => 'اختيار من متعدد',
                                                    'checkbox' => 'اختيار متعدد',
                                                    'true_false' => 'صح / خطأ',
                                                    'short_answer' => 'إجابة قصيرة',
                                                    'essay' => 'سؤال مقالي'
                                                ];
                                                $questionType = $question['type'] ?? '';
                                                echo $typeLabels[$questionType] ?? $questionType;
                                                ?>
                                            </span>
                                            <span class="meta-item">
                                                <i class="fas fa-star"></i>
                                                <?php echo $question['points'] ?? 0; ?> نقطة
                                            </span>
                                        </div>
                                        
                                        <?php if (!empty($question['options'])): ?>
                                            <div class="answers-list">
                                                <h5>الخيارات:</h5>
                                                <?php 
                                                $options = json_decode($question['options'] ?? '[]', true);
                                                $correctAnswer = json_decode($question['correct_answer'] ?? '[]', true);
                                                if (!is_array($correctAnswer)) $correctAnswer = [$question['correct_answer'] ?? ''];
                                                
                                                if (is_array($options)):
                                                    foreach ($options as $option): 
                                                        $isCorrect = in_array($option, $correctAnswer);
                                                ?>
                                                    <div class="answer-item <?php echo $isCorrect ? 'correct' : ''; ?>">
                                                        <i class="fas <?php echo $isCorrect ? 'fa-check-circle' : 'fa-circle'; ?>"></i>
                                                        <span><?php echo htmlspecialchars($option); ?></span>
                                                        <?php if ($isCorrect): ?>
                                                            <span class="correct-badge">✓ صحيحة</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php 
                                                    endforeach;
                                                endif;
                                                ?>
                                            </div>
                                        <?php elseif (($question['type'] ?? '') === 'short_answer'): ?>
                                            <div class="answers-list">
                                                <h5>الإجابة الصحيحة:</h5>
                                                <div class="answer-item correct">
                                                    <i class="fas fa-check-circle"></i>
                                                    <span><?php echo htmlspecialchars($question['correct_answer'] ?? ''); ?></span>
                                                </div>
                                            </div>
                                        <?php elseif (($question['type'] ?? '') === 'essay'): ?>
                                            <div class="answers-list" style="background:#f0f9ff;border:1px solid #3b82f6;">
                                                <p style="color:#1e40af;margin:0;"><i class="fas fa-info-circle"></i> يتطلب مراجعة يدوية من المدرس</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($action === 'view' && $quiz): ?>
            <!-- View Quiz -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-eye"></i>
                        <?php echo htmlspecialchars($quiz['title']); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <p><?php echo htmlspecialchars($quiz['description']); ?></p>
                    
                    <div class="stats-section">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-users" style="color: #667eea;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['total_attempts'] ?? 0; ?></div>
                                <div class="stat-label">إجمالي المحاولات</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-chart-line" style="color: #56ab2f;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['average_score'] ?? 0; ?>%</div>
                                <div class="stat-label">متوسط الدرجات</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-trophy" style="color: #f093fb;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['best_score'] ?? 0; ?>%</div>
                                <div class="stat-label">أفضل درجة</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-graduation-cap" style="color: #00f2fe;"></i>
                                </div>
                                <div class="stat-number"><?php echo $quizStats['passed_count'] ?? 0; ?></div>
                                <div class="stat-label">الطلاب الناجحون</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <a href="quizzes.php?action=edit&id=<?php echo $quiz['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                            تعديل الاختبار
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <style>
    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        color: white;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .page-title {
        font-size: 2rem;
        font-weight: 700;
        margin: 0 0 0.5rem 0;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .page-subtitle {
        margin: 0;
        opacity: 0.9;
        font-size: 1.1rem;
    }

    /* Statistics */
    .stats-section {
        margin-bottom: 2rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
    }

    .stat-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
    }

    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 16px 48px rgba(102, 126, 234, 0.25);
        border-color: rgba(102, 126, 234, 0.3);
    }

    .stat-icon {
        font-size: 2rem;
        margin-bottom: 1rem;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .stat-label {
        color: var(--text-secondary);
        font-size: 0.9rem;
        font-weight: 600;
    }

    /* Quizzes Grid */
    .quizzes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 2rem;
        padding: 1rem 0;
    }

    .quiz-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .quiz-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
    }

    .quiz-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 16px 48px rgba(102, 126, 234, 0.25);
        border-color: rgba(102, 126, 234, 0.3);
    }

    .quiz-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(102, 126, 234, 0.1);
    }

    .quiz-title h4 {
        margin: 0 0 0.5rem 0;
        font-size: 1.3rem;
        color: #2d3748;
        font-weight: 700;
        line-height: 1.4;
    }

    .quiz-title p {
        margin: 0;
        color: #4a5568;
        font-size: 0.95rem;
        font-weight: 500;
        line-height: 1.5;
    }

    .quiz-actions {
        display: flex;
        gap: 0.5rem;
    }

    .quiz-actions .btn {
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .quiz-actions .btn-primary {
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border: none;
        color: white;
    }

    .quiz-actions .btn-primary:hover {
        background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .quiz-actions .btn-info {
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
        border: none;
        color: white;
    }

    .quiz-actions .btn-info:hover {
        background: linear-gradient(135deg, #00d4ff 0%, #3b82f6 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 242, 254, 0.3);
    }

    .quiz-actions .btn-danger {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        border: none;
        color: white;
    }

    .quiz-actions .btn-danger:hover {
        background: linear-gradient(135deg, #c53030 0%, #9c2626 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3);
    }

    .quiz-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 0.8rem;
        margin-top: 1.5rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(102, 126, 234, 0.1);
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #4a5568;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        background: rgba(102, 126, 234, 0.08);
        border-radius: 20px;
        border: 1px solid rgba(102, 126, 234, 0.15);
    }

    .info-item i {
        color: #667eea;
        width: 16px;
        font-size: 1rem;
    }

    /* Forms */
    .quiz-form, .question-form {
        max-width: 800px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }

    .answers-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    /* Questions List */
    .questions-list {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .question-item {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .question-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
    }

    .question-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 48px rgba(102, 126, 234, 0.25);
        border-color: rgba(102, 126, 234, 0.3);
    }

    .question-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .question-number {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 1.2rem;
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.4);
        border: 3px solid rgba(255, 255, 255, 0.2);
    }

    .question-content h4 {
        margin: 0 0 1rem 0;
        font-size: 1.2rem;
        color: #2d3748;
        font-weight: 700;
        line-height: 1.4;
    }

    .question-meta {
        display: flex;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #4a5568;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        background: rgba(102, 126, 234, 0.08);
        border-radius: 20px;
        border: 1px solid rgba(102, 126, 234, 0.15);
    }

    .meta-item i {
        color: #667eea;
        font-size: 1rem;
    }

    .answers-list {
        background: rgba(102, 126, 234, 0.05);
        padding: 1rem;
        border-radius: 8px;
    }

    .answers-list h5 {
        margin: 0 0 1rem 0;
        font-size: 1rem;
        color: var(--text-primary);
    }

    .answer-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.5rem;
        margin-bottom: 0.5rem;
        border-radius: 6px;
        background: white;
    }

    .answer-item.correct {
        background: rgba(40, 167, 69, 0.1);
        border-left: 3px solid #28a745;
    }

    .answer-item i {
        color: var(--primary-color);
    }

    .answer-item.correct i {
        color: #28a745;
    }

    .correct-badge {
        background: #28a745;
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 12px;
        font-size: 0.75rem;
        margin-right: auto;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #4a5568;
        background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
        border-radius: 16px;
        border: 2px dashed rgba(102, 126, 234, 0.2);
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1.5rem;
        color: #667eea;
        opacity: 0.7;
    }

    .empty-state p {
        font-size: 1.2rem;
        margin: 0;
        font-weight: 600;
        color: #2d3748;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .header-content {
            flex-direction: column;
            text-align: center;
            gap: 1rem;
        }

        .form-row, .answers-grid {
            grid-template-columns: 1fr;
        }

        .quizzes-grid {
            grid-template-columns: 1fr;
        }

        .quiz-header {
            flex-direction: column;
            gap: 1rem;
        }

        .quiz-info {
            grid-template-columns: 1fr;
        }

        .question-meta {
            flex-direction: column;
            gap: 0.5rem;
        }
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.5s ease';
            observer.observe(el);
        });

        // Toggle question type forms
        const questionType = document.getElementById('question-type');
        if (questionType) {
            function toggleQuestionType() {
                const multipleChoice = document.getElementById('multiple-choice-answers');
                const checkboxAnswers = document.getElementById('checkbox-answers');
                const trueFalse = document.getElementById('true-false-answer');
                const shortAnswer = document.getElementById('short-answer-field');
                const essayNote = document.getElementById('essay-note');
                
                // إخفاء الكل أولاً وإزالة required فقط (بدون disabled)
                [multipleChoice, checkboxAnswers, trueFalse, shortAnswer, essayNote].forEach(el => {
                    if (el) el.style.display = 'none';
                });
                
                // إزالة required من جميع الحقول (بدون تعطيلها)
                document.querySelectorAll('.mc-answer').forEach(input => {
                    input.required = false;
                });
                const mcCorrectSelect = document.querySelector('select[name="correct_answer"]');
                if (mcCorrectSelect) {
                    mcCorrectSelect.required = false;
                }
                document.querySelectorAll('input[name="correct_tf"]').forEach(input => {
                    input.required = false;
                    input.checked = false;
                });
                const shortAnswerField = document.querySelector('input[name="correct_answer_text"]');
                if (shortAnswerField) {
                    shortAnswerField.required = false;
                }
                
                // إظهار النموذج المناسب وتفعيل required
                if (questionType.value === 'multiple_choice') {
                    multipleChoice.style.display = 'block';
                    document.querySelectorAll('.mc-answer').forEach((input, index) => {
                        input.required = index < 2;
                    });
                    if (mcCorrectSelect) {
                        mcCorrectSelect.required = true;
                    }
                } else if (questionType.value === 'checkbox') {
                    checkboxAnswers.style.display = 'block';
                } else if (questionType.value === 'true_false') {
                    trueFalse.style.display = 'block';
                    document.querySelectorAll('input[name="correct_tf"]').forEach(input => {
                        input.required = true;
                    });
                } else if (questionType.value === 'short_answer') {
                    shortAnswer.style.display = 'block';
                    if (shortAnswerField) {
                        shortAnswerField.required = true;
                    }
                } else if (questionType.value === 'essay') {
                    essayNote.style.display = 'block';
                }
            }
            
            questionType.addEventListener('change', toggleQuestionType);
            toggleQuestionType();
        }

        // Form validation for question form
        const questionForm = document.getElementById('question-form');
        if (questionForm) {
            questionForm.addEventListener('submit', function(e) {
                const questionType = document.getElementById('question-type').value;
                
                if (questionType === 'multiple_choice') {
                    const answers = document.querySelectorAll('.mc-answer');
                    const correctAnswer = document.querySelector('select[name="correct_answer"]').value;
                    
                    let validAnswers = 0;
                    answers.forEach(answer => {
                        if (answer.value.trim() !== '') {
                            validAnswers++;
                        }
                    });
                    
                    if (validAnswers < 2) {
                        alert('يجب إدخال إجابتين على الأقل');
                        e.preventDefault();
                        return false;
                    }
                    
                    if (correctAnswer === '' || !answers[correctAnswer].value.trim()) {
                        alert('يجب اختيار الإجابة الصحيحة من الإجابات المدخلة');
                        e.preventDefault();
                        return false;
                    }
                } else if (questionType === 'checkbox') {
                    const checkboxInputs = document.querySelectorAll('#checkbox-answers input[type="text"]');
                    const checkedBoxes = document.querySelectorAll('input[name="correct_answers[]"]:checked');
                    
                    let validAnswers = 0;
                    checkboxInputs.forEach(input => {
                        if (input.value.trim() !== '') validAnswers++;
                    });
                    
                    if (validAnswers < 2) {
                        alert('يجب إدخال إجابتين على الأقل');
                        e.preventDefault();
                        return false;
                    }
                    
                    if (checkedBoxes.length === 0) {
                        alert('يجب تحديد إجابة صحيحة واحدة على الأقل');
                        e.preventDefault();
                        return false;
                    }
                } else if (questionType === 'true_false') {
                    const tfRadios = document.querySelectorAll('input[name="correct_tf"]');
                    let checked = false;
                    tfRadios.forEach(radio => {
                        if (radio.checked) checked = true;
                    });

                    if (!checked) {
                        alert('يجب اختيار الإجابة الصحيحة');
                        e.preventDefault();
                        return false;
                    }
                } else if (questionType === 'short_answer') {
                    const correctAnswerText = document.querySelector('input[name="correct_answer_text"]');
                    if (!correctAnswerText || correctAnswerText.value.trim() === '') {
                        alert('يجب إدخال الإجابة الصحيحة');
                        e.preventDefault();
                        return false;
                    }
                }
                // essay لا يحتاج validation
            });
        }

        // Reset form functionality
        const resetButton = document.getElementById('reset-form');
        if (resetButton) {
            resetButton.addEventListener('click', function() {
                if (confirm('هل أنت متأكد من إعادة تعيين النموذج؟')) {
                    const form = document.getElementById('question-form');
                    form.reset();
                    // Reset question type to multiple choice and update display
                    document.getElementById('question-type').value = 'multiple_choice';
                    toggleQuestionType();
                }
            });
        }

        // Auto-increment order number
        const orderInput = document.querySelector('input[name="order_number"]');
        if (orderInput && !orderInput.value) {
            orderInput.value = <?php echo count($questions) + 1; ?>;
        }
    });
    </script>
</body>
</html>
