<?php
/**
 * منطق صفحة الدرس
 * Lesson Page Logic
 */

/**
 * التحقق من صحة معرف الدرس
 */
function validateLessonId($lessonId) {
    return isset($lessonId) && !empty($lessonId) && is_numeric($lessonId);
}

/**
 * الحصول على معلومات الدرس مع التحقق من الصحة
 */
function getLessonData($lessonId) {
    if (!validateLessonId($lessonId)) {
        return null;
    }
    
    $lesson = getLessonById(intval($lessonId));
    return $lesson ?: null;
}

/**
 * التحقق من تسجيل المستخدم في الكورس
 */
function validateUserEnrollment($conn, $userId, $courseId) {
    return isUserEnrolled($conn, $userId, $courseId);
}

/**
 * الحصول على معلومات الكورس مع التحقق من الصحة
 */
function getCourseData($conn, $courseId) {
    if (!$courseId) {
        return null;
    }
    
    $course = getCourseById($conn, $courseId);
    return $course ?: null;
}

/**
 * العثور على موضع الدرس الحالي في قائمة الدروس
 */
function findCurrentLessonIndex($allLessons, $lessonId) {
    foreach ($allLessons as $index => $lesson) {
        if ($lesson['id'] == $lessonId) {
            return $index;
        }
    }
    return -1;
}

/**
 * تحديد الدروس السابقة والتالية
 */
function getNavigationLessons($allLessons, $currentIndex) {
    $prevLesson = ($currentIndex > 0) ? $allLessons[$currentIndex - 1] : null;
    $nextLesson = ($currentIndex < count($allLessons) - 1) ? $allLessons[$currentIndex + 1] : null;
    
    return [
        'prev' => $prevLesson,
        'next' => $nextLesson
    ];
}

/**
 * التحقق من حالة إكمال الدرس
 */
function checkLessonCompletion($userId, $lessonId) {
    return isLessonCompleted($userId, $lessonId);
}

/**
 * الحصول على تقدم المستخدم في الكورس
 */
function getUserCourseProgress($userId, $courseId) {
    return getCourseProgress($userId, $courseId);
}

/**
 * تحديد نوع الفيديو
 */
function getVideoType($videoPath) {
    if (!$videoPath) {
        return 'none';
    }
    
    if (strpos($videoPath, '<iframe') !== false || strpos($videoPath, '<video') !== false) {
        return 'html_embed';
    }
    
    if (preg_match('~^https?://~', $videoPath)) {
        if (preg_match('/iframe\.mediadelivery\.net\/play\/(\d+)\/([a-f0-9-]+)/', $videoPath)) {
            return 'bunny_cdn';
        }
        
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $videoPath)) {
            return 'youtube';
        }
        
        if (preg_match('/vimeo\.com\/(\d+)/', $videoPath)) {
            return 'vimeo';
        }
        
        return 'direct_url';
    }
    
    return 'local_file';
}

/**
 * إنشاء URL آمن للفيديو
 */
function createSecureVideoUrl($videoPath, $videoType) {
    switch ($videoType) {
        case 'local_file':
            return 'uploads/videos/' . htmlspecialchars($videoPath);
        case 'direct_url':
            return htmlspecialchars($videoPath);
        case 'youtube':
            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $videoPath, $matches);
            return 'https://www.youtube.com/embed/' . $matches[1] . '?autoplay=0&rel=0&modestbranding=1';
        case 'vimeo':
            preg_match('/vimeo\.com\/(\d+)/', $videoPath, $matches);
            return 'https://player.vimeo.com/video/' . $matches[1] . '?autoplay=0';
        case 'bunny_cdn':
            return htmlspecialchars($videoPath);
        default:
            return $videoPath;
    }
}

/**
 * التحقق من وجود ملف PDF
 */
function hasPDFFile($pdfPath) {
    return !empty($pdfPath) && file_exists('uploads/pdfs/' . $pdfPath);
}

/**
 * إنشاء بيانات المستخدم للعلامة المائية
 */
function getWatermarkData($currentUser) {
    return [
        'username' => htmlspecialchars($currentUser['name'] ?? ''),
        'user_id' => $currentUser['id'],
        'ip_address' => $_SERVER['REMOTE_ADDR'],
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

/**
 * حساب تقدم الكورس
 */
function calculateCourseProgressPercentage($userId, $courseId) {
    return calculateCourseProgress($userId, $courseId);
}

/**
 * تنسيق مدة الدرس
 */
function formatLessonDuration($duration) {
    return formatDuration($duration);
}

/**
 * إنشاء بيانات التنقل
 */
function createNavigationData($allLessons, $currentIndex) {
    $navigation = getNavigationLessons($allLessons, $currentIndex);
    
    return [
        'current_index' => $currentIndex,
        'total_lessons' => count($allLessons),
        'prev_lesson' => $navigation['prev'],
        'next_lesson' => $navigation['next'],
        'has_prev' => $navigation['prev'] !== null,
        'has_next' => $navigation['next'] !== null
    ];
}
?>
