<?php
/**
 * ملف الدوال المساعدة - معمل الكيمياء
 * Helper Functions File - Chemistry Lab
 */

// تضمين ملف قاعدة البيانات فقط إذا لم يتم تضمينه مسبقاً
if (!defined('DATABASE_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
}

// التحقق من أن الملف لم يتم تضمينه مسبقاً
if (!defined('FUNCTIONS_LOADED')) {
    define('FUNCTIONS_LOADED', true);

    /**
     * دالة تشفير كلمة المرور
     */
    if (!function_exists('hashPassword')) {
        function hashPassword($password) {
            return password_hash($password, PASSWORD_DEFAULT);
        }
    }

    /**
     * دالة التحقق من كلمة المرور
     */
    if (!function_exists('verifyPassword')) {
        function verifyPassword($password, $hash) {
            return password_verify($password, $hash);
        }
    }

    /**
     * دالة تسجيل الخروج
     */
    if (!function_exists('logout')) {
        function logout() {
            session_start();
            session_destroy();
            header('Location: login.php');
            exit();
        }
    }

    /**
     * دالة التحقق من الصلاحيات
     */
    if (!function_exists('hasPermission')) {
        function hasPermission($permission) {
            if (!isLoggedIn()) {
                return false;
            }
            
            $user = getCurrentUser();
            if (!$user) {
                return false;
            }
            
            // الأدمن لديه جميع الصلاحيات
            if ($user['role'] === 'admin') {
                return true;
            }
            
            // يمكن إضافة صلاحيات أخرى هنا
            return false;
        }
    }

    /**
     * دالة ضغط الصور
     */
    if (!function_exists('compressImage')) {
        function compressImage($source, $destination, $quality = 80) {
            $info = getimagesize($source);
            
            if ($info === false) {
                return false;
            }
            
            $image = null;
            
            switch ($info['mime']) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($source);
                    break;
                case 'image/png':
                    $image = imagecreatefrompng($source);
                    break;
                case 'image/gif':
                    $image = imagecreatefromgif($source);
                    break;
                default:
                    return false;
            }
            
            if ($image === null) {
                return false;
            }
            
            $result = imagejpeg($image, $destination, $quality);
            imagedestroy($image);
            
            return $result;
        }
    }

    /**
     * دالة التحقق من نوع الملف المسموح
     */
    if (!function_exists('isAllowedFileType')) {
        function isAllowedFileType($filename) {
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'mp4', 'avi', 'mov'];
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            return in_array($extension, $allowedTypes);
        }
    }

    /**
     * دالة إنشاء صورة مصغرة
     */
    if (!function_exists('createThumbnail')) {
        function createThumbnail($source, $destination, $width = 150, $height = 150) {
        $info = getimagesize($source);
        
        if ($info === false) {
            return false;
        }
        
        $sourceImage = null;
        
        switch ($info['mime']) {
            case 'image/jpeg':
                $sourceImage = imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $sourceImage = imagecreatefrompng($source);
                break;
            case 'image/gif':
                $sourceImage = imagecreatefromgif($source);
                break;
            default:
                return false;
        }
        
        if ($sourceImage === null) {
            return false;
        }
        
        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        
        $thumbnail = imagecreatetruecolor($width, $height);
        
        imagecopyresampled($thumbnail, $sourceImage, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);
        
        $result = imagejpeg($thumbnail, $destination, 90);
        
        imagedestroy($sourceImage);
        imagedestroy($thumbnail);
        
        return $result;
        }
    }

    /**
     * دالة إرسال البريد الإلكتروني
     */
    if (!function_exists('sendEmail')) {
        function sendEmail($to, $subject, $message, $headers = '') {
        if (empty($headers)) {
            $headers = "From: noreply@chemistry-lab.com\r\n";
            $headers .= "Reply-To: noreply@chemistry-lab.com\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        }
        
        return mail($to, $subject, $message, $headers);
        }
    }

    /**
     * دالة التحقق من وجود المستخدم
     */
    if (!function_exists('userExists')) {
        function userExists($email) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $sql = "SELECT COUNT(*) FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email]);
        
        return $stmt->fetchColumn() > 0;
        }
    }

    /**
     * دالة تسجيل مستخدم جديد
     */
    if (!function_exists('registerUser')) {
        function registerUser($name, $email, $password) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $hashedPassword = hashPassword($password);
        $sql = "INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, 'student', NOW())";
        $stmt = $conn->prepare($sql);
        
        return $stmt->execute([$name, $email, $hashedPassword]);
        }
    }

    /**
     * دالة التحقق من تسجيل الدخول
     */
    if (!function_exists('isLoggedIn')) {
        function isLoggedIn() {
        session_start();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
        }
    }

    /**
     * دالة الحصول على المستخدم الحالي
     */
    if (!function_exists('getCurrentUser')) {
        function getCurrentUser($conn = null) {
        if (!$conn) {
            global $conn;
            if (!$conn) {
                $database = new Database();
                $conn = $database->getConnection();
            }
        }
        
        if (!isLoggedIn()) {
            return null;
        }
        
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$_SESSION['user_id']]);
        
        return $stmt->fetch();
        }
    }

    /**
     * دالة التوجيه
     */
    if (!function_exists('redirect')) {
        function redirect($url) {
        header("Location: $url");
        exit();
        }
    }

    /**
     * دالة تنظيف البيانات
     */
    if (!function_exists('sanitizeInput')) {
        function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map('sanitizeInput', $data);
        }
        
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * دالة التحقق من صلاحيات الإدارة
     */
    function requireAdmin() {
        if (!isLoggedIn()) {
            // التحقق من المسار الحالي لتحديد مسار التوجيه الصحيح
            $currentPath = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($currentPath, '/admin/') !== false) {
                redirect('../login.php');
            } else {
                redirect('login.php');
            }
        }
        
        // إنشاء اتصال بقاعدة البيانات إذا لم يكن موجوداً
        if (!isset($GLOBALS['conn']) || !$GLOBALS['conn']) {
            $database = new Database();
            $GLOBALS['conn'] = $database->getConnection();
        }
        
        $user = getCurrentUser($GLOBALS['conn']);
        if (!$user || $user['role'] !== 'admin') {
            // إذا كان المستخدم مسجل دخول لكن ليس أدمن، أرسله للداشبورد
            if ($user && $user['role'] === 'student') {
                // التحقق من المسار الحالي لتحديد مسار التوجيه الصحيح
                $currentPath = $_SERVER['REQUEST_URI'] ?? '';
                if (strpos($currentPath, '/admin/') !== false) {
                    redirect('../dashboard.php');
                } else {
                    redirect('dashboard.php');
                }
            } else {
                // إذا لم يكن مسجل دخول أو كان هناك خطأ، أرسله لصفحة تسجيل الدخول
                $currentPath = $_SERVER['REQUEST_URI'] ?? '';
                if (strpos($currentPath, '/admin/') !== false) {
                    redirect('../login.php');
                } else {
                    redirect('login.php');
                }
            }
        }
    }

    /**
     * دالة التحقق من صلاحيات الطالب
     */
    function requireStudent() {
        if (!isLoggedIn()) {
            // التحقق من المسار الحالي لتحديد مسار التوجيه الصحيح
            $currentPath = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($currentPath, '/admin/') !== false) {
                redirect('../login.php');
            } else {
                redirect('login.php');
            }
        }
        
        // إنشاء اتصال بقاعدة البيانات إذا لم يكن موجوداً
        if (!isset($GLOBALS['conn']) || !$GLOBALS['conn']) {
            $database = new Database();
            $GLOBALS['conn'] = $database->getConnection();
        }
        
        $user = getCurrentUser($GLOBALS['conn']);
        if (!$user || $user['role'] !== 'student') {
            // إذا كان المستخدم مسجل دخول لكن ليس طالب، أرسله للداشبورد المناسب
            if ($user && $user['role'] === 'admin') {
                // التحقق من المسار الحالي لتحديد مسار التوجيه الصحيح
                $currentPath = $_SERVER['REQUEST_URI'] ?? '';
                if (strpos($currentPath, '/admin/') !== false) {
                    redirect('index.php');
                } else {
                    redirect('admin/index.php');
                }
            } else {
                // إذا لم يكن مسجل دخول أو كان هناك خطأ، أرسله لصفحة تسجيل الدخول
                $currentPath = $_SERVER['REQUEST_URI'] ?? '';
                if (strpos($currentPath, '/admin/') !== false) {
                    redirect('../login.php');
                } else {
                    redirect('login.php');
                }
            }
        }
    }

    /**
     * دالة تهيئة مخطط أولياء الأمور والمراقبة (إن لم يكن موجوداً)
     */
    function ensureGuardianSchema() {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }

        // إضافة دور guardian إلى ENUM إن لم يكن موجوداً
        try {
            // جلب تعريف ENUM الحالي
            $enumQuery = $conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
            $type = $enumQuery['Type'] ?? '';
            if (strpos($type, "'guardian'") === false) {
                $conn->exec("ALTER TABLE users MODIFY role ENUM('student','admin','guardian') COLLATE utf8mb4_unicode_ci DEFAULT 'student'");
            }
        } catch (Exception $e) {
            // تجاهل الخطأ إذا لا صلاحية تعديل أو تم التعديل مسبقاً
            error_log('ensureGuardianSchema enum role: ' . $e->getMessage());
        }

        // إنشاء جدول ربط أولياء الأمور بالطلاب
        try {
            $conn->exec("CREATE TABLE IF NOT EXISTS guardian_students (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                guardian_user_id INT NOT NULL,
                student_user_id INT NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_guardian_student (guardian_user_id, student_user_id),
                KEY idx_guardian (guardian_user_id),
                KEY idx_student (student_user_id),
                CONSTRAINT fk_guardian_user FOREIGN KEY (guardian_user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_student_user FOREIGN KEY (student_user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Exception $e) {
            error_log('ensureGuardianSchema table guardian_students: ' . $e->getMessage());
        }

        // إنشاء جدول سجلات المراقبة بالكميرا أثناء الاختبار
        try {
            $conn->exec("CREATE TABLE IF NOT EXISTS quiz_proctoring_logs (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                quiz_attempt_id INT NOT NULL,
                snapshot_time TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                snapshot_url VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL,
                flags JSON NULL,
                KEY idx_attempt (quiz_attempt_id),
                KEY idx_snapshot_time (snapshot_time),
                CONSTRAINT fk_proctor_attempt FOREIGN KEY (quiz_attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Exception $e) {
            error_log('ensureGuardianSchema table quiz_proctoring_logs: ' . $e->getMessage());
        }
    }

    /**
     * فرض صلاحية ولي الأمر
     */
    function requireGuardian() {
        ensureGuardianSchema();
        if (!isLoggedIn()) {
            $currentPath = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($currentPath, '/admin/') !== false) {
                redirect('../login.php');
            } else {
                redirect('login.php');
            }
        }

        if (!isset($GLOBALS['conn']) || !$GLOBALS['conn']) {
            $database = new Database();
            $GLOBALS['conn'] = $database->getConnection();
        }

        $user = getCurrentUser($GLOBALS['conn']);
        if (!$user || $user['role'] !== 'guardian') {
            // غير مصرح، أعد التوجيه حسب الحالة
            if ($user && $user['role'] === 'admin') {
                redirect('admin/index.php');
            } elseif ($user && $user['role'] === 'student') {
                redirect('dashboard.php');
            } else {
                $currentPath = $_SERVER['REQUEST_URI'] ?? '';
                if (strpos($currentPath, '/admin/') !== false) {
                    redirect('../login.php');
                } else {
                    redirect('login.php');
                }
            }
        }
        return $user;
    }

    /**
     * تهيئة/ترقية مخطط جدول أسئلة الامتحان للتوافق مع النظام الحالي
     * - يضمن وجود العمود question_text (ويقوم بإعادة تسمية question إن وُجد)
     */
    function ensureQuizSchema() {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }

        try {
            // افحص وجود الجدول أولاً
            $tableRow = $conn->query("SHOW TABLES LIKE 'quiz_questions'")->fetch();
            if (!$tableRow) {
                return; // لا يوجد جدول، لا نقوم بأي شيء هنا
            }

            $colQuestionText = $conn->query("SHOW COLUMNS FROM quiz_questions LIKE 'question_text'")->fetch();
            if (!$colQuestionText) {
                // تحقق إن كان هناك عمود قديم باسم question
                $colQuestion = $conn->query("SHOW COLUMNS FROM quiz_questions LIKE 'question'")->fetch();
                if ($colQuestion) {
                    // أعد تسمية العمود القديم إلى الاسم الجديد المتوافق
                    $conn->exec("ALTER TABLE quiz_questions CHANGE `question` `question_text` TEXT NOT NULL");
                } else {
                    // أضف العمود إن لم يوجد أي منهما
                    $conn->exec("ALTER TABLE quiz_questions ADD `question_text` TEXT NOT NULL AFTER `quiz_id`");
                }
            }
        } catch (Exception $e) {
            // لا تعطل التنفيذ إذا لم تتوفر صلاحيات ALTER، فقط سجّل الخطأ
            error_log('ensureQuizSchema: ' . $e->getMessage());
        }
    }

    /**
     * هل ولي الأمر مرتبط بهذا الطالب؟
     */
    function isGuardianOfStudent($guardianUserId, $studentUserId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        ensureGuardianSchema();
        $sql = "SELECT 1 FROM guardian_students WHERE guardian_user_id = ? AND student_user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$guardianUserId, $studentUserId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * الحصول على طلاب ولي الأمر
     */
    function getGuardianStudents($guardianUserId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        ensureGuardianSchema();
        $sql = "SELECT u.id, u.name, u.email, u.phone, u.grade, u.school
                FROM guardian_students gs
                JOIN users u ON gs.student_user_id = u.id
                WHERE gs.guardian_user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$guardianUserId]);
        return $stmt->fetchAll();
    }

    /**
     * ربط ولي الأمر بطالب
     */
    function linkGuardianStudent($guardianUserId, $studentUserId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        ensureGuardianSchema();
        $sql = "INSERT IGNORE INTO guardian_students (guardian_user_id, student_user_id, created_at) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        return $stmt->execute([$guardianUserId, $studentUserId]);
    }

    /**
     * نظرة عامة لطالب واحد لولي الأمر
     */
    function getStudentOverviewForGuardian($studentUserId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        // إحصائيات عامة
        $overview = [
            'enrollments' => 0,
            'completed_courses' => 0,
            'avg_progress' => 0,
            'last_login' => null
        ];

        $row = fetchOne("SELECT 
                (SELECT COUNT(*) FROM enrollments WHERE user_id = ?) as enrollments,
                (SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND progress_percentage = 100) as completed_courses,
                (SELECT AVG(progress_percentage) FROM enrollments WHERE user_id = ?) as avg_progress", [$studentUserId, $studentUserId, $studentUserId]);
        if ($row) {
            $overview['enrollments'] = (int)($row['enrollments'] ?? 0);
            $overview['completed_courses'] = (int)($row['completed_courses'] ?? 0);
            $overview['avg_progress'] = round((float)($row['avg_progress'] ?? 0), 2);
        }

        $lastLogin = fetchOne("SELECT created_at FROM security_logs WHERE user_id = ? AND event_type = 'login_success' ORDER BY created_at DESC LIMIT 1", [$studentUserId]);
        $overview['last_login'] = $lastLogin['created_at'] ?? null;

        return $overview;
    }

    /**
     * دالة التحقق من تسجيل الدخول مع إعادة التوجيه التلقائي للداشبورد المناسب
     */
    function requireLogin() {
        if (!isLoggedIn()) {
            // التحقق من المسار الحالي لتحديد مسار التوجيه الصحيح
            $currentPath = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($currentPath, '/admin/') !== false) {
                redirect('../login.php');
            } else {
                redirect('login.php');
            }
        }
        
        // إنشاء اتصال بقاعدة البيانات إذا لم يكن موجوداً
        if (!isset($GLOBALS['conn']) || !$GLOBALS['conn']) {
            $database = new Database();
            $GLOBALS['conn'] = $database->getConnection();
        }
        
        $user = getCurrentUser($GLOBALS['conn']);
        if (!$user) {
            // إذا لم يكن المستخدم موجود، أرسله لصفحة تسجيل الدخول
            $currentPath = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($currentPath, '/admin/') !== false) {
                redirect('../login.php');
            } else {
                redirect('login.php');
            }
        }
        
        return $user;
    }

    /**
     * دالة جلب سجل واحد من قاعدة البيانات
     */
    function fetchOne($sql, $params = []) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * دالة جلب عدة سجلات من قاعدة البيانات
     */
    function fetchAll($sql, $params = []) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * دالة تنفيذ استعلام
     */
    function execute($sql, $params = []) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $stmt = $conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * دالة تنظيف البيانات
     */
    function sanitize($data) {
        return sanitizeInput($data);
    }

    /**
     * دالة تنفيذ استعلام مع إرجاع النتيجة
     */
    function executeQuery($sql, $params = []) {
        return execute($sql, $params);
    }

	/**
	 * دالة تنفيذ INSERT وإرجاع المعرّف المُضاف
	 */
	function insertQuery($sql, $params = []) {
		global $conn;
		if (!$conn) {
			$database = new Database();
			$conn = $database->getConnection();
		}

		$stmt = $conn->prepare($sql);
		$ok = $stmt->execute($params);
		if (!$ok) {
			return false;
		}
		return (int)$conn->lastInsertId();
	}

    /**
     * دالة رفع الملفات
     */
    function uploadFile($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        // التحقق من حجم الملف
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            return false;
        }

        // التحقق من نوع الملف
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $allowedTypes)) {
            return false;
        }

        // إنشاء اسم فريد للملف
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . '/' . $fileName;

        // إنشاء المجلد إذا لم يكن موجوداً
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // نقل الملف
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return $fileName;
        }

        return false;
    }

    /**
     * دالة تنسيق السعر
     */
    function formatPrice($price) {
        return number_format($price, 2) . ' ج.م';
    }

    /**
     * دالة تنسيق المدة
     */
    function formatDuration($minutes) {
        if ($minutes < 60) {
            return $minutes . ' دقيقة';
        } else {
            $hours = floor($minutes / 60);
            $remainingMinutes = $minutes % 60;
            if ($remainingMinutes > 0) {
                return $hours . ' ساعة و ' . $remainingMinutes . ' دقيقة';
            } else {
                return $hours . ' ساعة';
            }
        }
    }

    /**
     * دالة جلب جميع الدورات (wrapper للدالة الموجودة في database.php)
     */
    function getAllCourses() {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        return getCourses($conn);
    }

    /**
     * دالة جلب دورة واحدة بالمعرف (wrapper للدالة الموجودة في database.php)
     */
    function getCourseByIdWrapper($courseId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        return getCourseById($conn, $courseId);
    }

    /**
     * دالة جلب دروس دورة معينة (wrapper للدالة الموجودة في database.php)
     */
    function getLessonsByCourseId($courseId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        return getCourseLessons($conn, $courseId);
    }

    /**
     * دالة جلب درس واحد بالمعرف
     */
    function getLessonById($lessonId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $sql = "SELECT * FROM lessons WHERE id = ? AND is_active = 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$lessonId]);
        
        return $stmt->fetch();
    }

    /**
     * دالة التحقق من إكمال المستخدم للدرس
     */
    function isLessonCompleted($userId, $lessonId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $sql = "SELECT is_completed FROM lesson_progress WHERE user_id = ? AND lesson_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId, $lessonId]);
        $result = $stmt->fetch();
        
        return $result ? (bool)$result['is_completed'] : false;
    }

    /**
     * دالة تحديث تقدم المستخدم في الدرس
     */
    function updateLessonProgress($userId, $lessonId, $watchedDuration = 0, $isCompleted = false) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $completedAt = $isCompleted ? date('Y-m-d H:i:s') : null;
        
        $sql = "INSERT INTO lesson_progress (user_id, lesson_id, watched_duration, is_completed, completed_at) 
                VALUES (?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE 
                watched_duration = GREATEST(watched_duration, ?), 
                is_completed = ?, 
                completed_at = ?";
        
        $stmt = $conn->prepare($sql);
        return $stmt->execute([
            $userId, $lessonId, $watchedDuration, $isCompleted, $completedAt,
            $watchedDuration, $isCompleted, $completedAt
        ]);
    }

    /**
     * دالة جلب تقدم المستخدم في جميع دروس الكورس
     */
    function getCourseProgress($userId, $courseId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $sql = "SELECT 
                    l.id,
                    l.title,
                    l.duration,
                    l.order_number,
                    COALESCE(lp.is_completed, 0) as is_completed,
                    COALESCE(lp.watched_duration, 0) as watched_duration,
                    lp.completed_at
                FROM lessons l
                LEFT JOIN lesson_progress lp ON l.id = lp.lesson_id AND lp.user_id = ?
                WHERE l.course_id = ? AND l.is_active = 1
                ORDER BY l.order_number";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId, $courseId]);
        
        return $stmt->fetchAll();
    }

    /**
     * دالة حساب نسبة التقدم في الكورس
     */
    function calculateCourseProgress($userId, $courseId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $sql = "SELECT 
                    COUNT(*) as total_lessons,
                    SUM(CASE WHEN lp.is_completed = 1 THEN 1 ELSE 0 END) as completed_lessons
                FROM lessons l
                LEFT JOIN lesson_progress lp ON l.id = lp.lesson_id AND lp.user_id = ?
                WHERE l.course_id = ? AND l.is_active = 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId, $courseId]);
        $result = $stmt->fetch();
        
        if ($result['total_lessons'] > 0) {
            return round(($result['completed_lessons'] / $result['total_lessons']) * 100, 2);
        }
        
        return 0;
    }

    /**
     * دالة تحديث تقدم التسجيل في الكورس
     */
    function updateEnrollmentProgress($userId, $courseId) {
        global $conn;
        if (!$conn) {
            $database = new Database();
            $conn = $database->getConnection();
        }
        
        $progressPercentage = calculateCourseProgress($userId, $courseId);
        
        $sql = "UPDATE enrollments 
                SET progress_percentage = ? 
                WHERE user_id = ? AND course_id = ?";
        
        $stmt = $conn->prepare($sql);
        return $stmt->execute([$progressPercentage, $userId, $courseId]);
    }

}
?>