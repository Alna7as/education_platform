<?php
/**
 * صفحة عرض الدرس للطلاب
 * Lesson Page for Students
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';
require_once 'includes/functions.php';
require_once 'includes/lesson-logic.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// التحقق من وجود معرف الدرس
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$lessonId = intval($_GET['id']);

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// الحصول على معلومات المستخدم الحالي
$currentUser = getCurrentUser($conn);

// الحصول على معلومات الدرس
$lesson = getLessonData($lessonId);

if (!$lesson) {
    header('Location: dashboard.php');
    exit();
}

// الحصول على معلومات الكورس
$course = getCourseData($conn, $lesson['course_id']);

if (!$course) {
    header('Location: dashboard.php');
    exit();
}

// التحقق من تسجيل المستخدم في الكورس
$isEnrolled = validateUserEnrollment($conn, $_SESSION['user_id'], $course['id']);

if (!$isEnrolled) {
    header('Location: course.php?id=' . $course['id']);
    exit();
}

// الحصول على جميع دروس الكورس للتنقل
$allLessons = getCourseLessons($conn, $course['id']);

// العثور على موضع الدرس الحالي
$currentIndex = findCurrentLessonIndex($allLessons, $lessonId);

// تحديد الدرس السابق والتالي
$navigationData = getNavigationLessons($allLessons, $currentIndex);
$prevLesson = $navigationData['prev'];
$nextLesson = $navigationData['next'];

// التحقق من حالة إكمال الدرس
$isCompleted = checkLessonCompletion($_SESSION['user_id'], $lessonId);

// الحصول على تقدم المستخدم في جميع دروس الكورس
$courseProgress = getUserCourseProgress($_SESSION['user_id'], $course['id']);

// تحديد نوع الفيديو
$videoType = getVideoType($lesson['video_path']);

// تم إزالة العلامات المائية حسب طلب العميل
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($lesson['title']); ?> - <?php echo htmlspecialchars($course['title']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="auth.css">
    <link rel="stylesheet" href="assets/css/lesson.css">
</head>
<body>
    <!-- تضمين شريط التنقل -->
    <?php include 'includes/lesson-navigation.php'; ?>

    <!-- الحاوية الرئيسية -->
    <div class="lesson-container">
        <!-- قسم الفيديو -->
        <?php include 'includes/lesson-video-section.php'; ?>

        <!-- الشريط الجانبي -->
        <?php include 'includes/lesson-sidebar.php'; ?>
    </div>

    <!-- تضمين JavaScript -->
    <script>
        // تمرير البيانات من PHP إلى JavaScript
        window.lessonId = <?php echo $lessonId; ?>;
        window.prevLessonId = <?php echo $prevLesson ? $prevLesson['id'] : 'null'; ?>;
        window.nextLessonId = <?php echo $nextLesson ? $nextLesson['id'] : 'null'; ?>;
    </script>
    <script src="assets/js/lesson.js"></script>
</body>
</html>
