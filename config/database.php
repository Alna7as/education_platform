<?php
/**
 * ملف الاتصال بقاعدة البيانات - معمل الكيمياء
 * Database Connection File - Chemistry Lab
 */

// منع التحميل المتكرر للملف
if (defined('DATABASE_LOADED')) {
    return;
}
define('DATABASE_LOADED', true);

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', '2v');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    public $conn;

    /**
     * الحصول على اتصال قاعدة البيانات
     * Get database connection
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . $this->charset
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $exception) {
            error_log("خطأ في الاتصال بقاعدة البيانات: " . $exception->getMessage());
            throw new Exception("خطأ في الاتصال بقاعدة البيانات: " . $exception->getMessage());
        }

        return $this->conn;
    }

    /**
     * إغلاق الاتصال
     * Close connection
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * اختبار الاتصال
     * Test connection
     */
    public function testConnection() {
        try {
            $this->getConnection();
            return true;
        } catch(Exception $e) {
            return false;
        }
    }
}

// إنشاء جدول الطلاب إذا لم يكن موجوداً
function createStudentsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        national_id VARCHAR(20) UNIQUE NOT NULL,
        guardian_phone VARCHAR(20) NOT NULL,
        student_phone VARCHAR(20) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        school VARCHAR(255) NOT NULL,
        grade ENUM('الأول الثانوي', 'الثاني الثانوي', 'الثالث الثانوي', 'الجامعة') NOT NULL,
        governorate VARCHAR(100) NOT NULL,
        center VARCHAR(100) NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $conn->exec($sql);
        return true;
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول الطلاب: " . $e->getMessage());
        return false;
    }
}

// إنشاء جدول الجلسات
function createSessionsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_token VARCHAR(255) UNIQUE NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES students(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $conn->exec($sql);
        return true;
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول الجلسات: " . $e->getMessage());
        return false;
    }
}

// إنشاء جدول التجارب الكيميائية
function createExperimentsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS experiments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        materials TEXT,
        procedure TEXT,
        safety_notes TEXT,
        grade_level ENUM('الأول الثانوي', 'الثاني الثانوي', 'الثالث الثانوي', 'الجامعة') NOT NULL,
        difficulty_level ENUM('مبتدئ', 'متوسط', 'متقدم') DEFAULT 'مبتدئ',
        duration_minutes INT DEFAULT 30,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        status ENUM('active', 'inactive') DEFAULT 'active'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $conn->exec($sql);
        return true;
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول التجارب: " . $e->getMessage());
        return false;
    }
}

// إنشاء جدول سجلات التجارب
function createExperimentLogsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS experiment_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        experiment_id INT NOT NULL,
        started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
        notes TEXT,
        score INT NULL,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (experiment_id) REFERENCES experiments(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $conn->exec($sql);
        return true;
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول سجلات التجارب: " . $e->getMessage());
        return false;
    }
}

// تهيئة قاعدة البيانات
function initializeDatabase() {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        // إنشاء الجداول
        createStudentsTable($conn);
        createSessionsTable($conn);
        createExperimentsTable($conn);
        createExperimentLogsTable($conn);
        
        // إدراج تجارب كيميائية أساسية
        insertDefaultExperiments($conn);
        
        return true;
    }
    
    return false;
}

// إدراج تجارب كيميائية أساسية
function insertDefaultExperiments($conn) {
    $experiments = [
        [
            'name' => 'تفاعل الحمض مع القاعدة',
            'description' => 'تجربة لدراسة تفاعل حمض الهيدروكلوريك مع هيدروكسيد الصوديوم',
            'materials' => 'حمض الهيدروكلوريك، هيدروكسيد الصوديوم، ماء مقطر، كأس زجاجي، ماصة',
            'procedure' => '1. ضع 50 مل من الماء المقطر في الكأس\n2. أضف 5 مل من حمض الهيدروكلوريك\n3. أضف هيدروكسيد الصوديوم تدريجياً\n4. راقب التغير في درجة الحرارة',
            'safety_notes' => 'ارتداء النظارات الواقية والقفازات. العمل في منطقة جيدة التهوية',
            'grade_level' => 'الأول الثانوي',
            'difficulty_level' => 'مبتدئ',
            'duration_minutes' => 45
        ],
        [
            'name' => 'استخراج الحمض النووي',
            'description' => 'تجربة لاستخراج الحمض النووي من الخلايا النباتية',
            'materials' => 'موز، ملح، صابون، كحول، ماء مقطر، كأس زجاجي، ملعقة',
            'procedure' => '1. اهرس الموز في الكأس\n2. أضف الماء والملح والصابون\n3. اخلط جيداً\n4. أضف الكحول ببطء\n5. راقب تكوين الحمض النووي',
            'safety_notes' => 'تجنب ملامسة الكحول للعينين. العمل بحذر مع المواد الكيميائية',
            'grade_level' => 'الثاني الثانوي',
            'difficulty_level' => 'متوسط',
            'duration_minutes' => 60
        ],
        [
            'name' => 'تفاعل الاحتراق',
            'description' => 'دراسة تفاعل الاحتراق للمغنيسيوم',
            'materials' => 'شريط مغنيسيوم، لهب بنزن، ملقط، نظارات واقية',
            'procedure' => '1. امسك شريط المغنيسيوم بالملقط\n2. أشعل اللهب\n3. ضع المغنيسيوم في اللهب\n4. راقب التفاعل والضوء المنبعث',
            'safety_notes' => 'ارتداء النظارات الواقية دائماً. عدم النظر مباشرة للضوء الساطع',
            'grade_level' => 'الثالث الثانوي',
            'difficulty_level' => 'متوسط',
            'duration_minutes' => 30
        ]
    ];

    foreach ($experiments as $exp) {
        $sql = "INSERT IGNORE INTO experiments (name, description, materials, procedure, safety_notes, grade_level, difficulty_level, duration_minutes) 
                VALUES (:name, :description, :materials, :procedure, :safety_notes, :grade_level, :difficulty_level, :duration_minutes)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($exp);
    }
}

// دالة مساعدة للتحقق من وجود المستخدم
function userExists($conn, $email, $phone) {
    $sql = "SELECT id FROM users WHERE email = :email OR phone = :phone";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->execute();
    
    return $stmt->rowCount() > 0;
}

// دالة مساعدة لتسجيل مستخدم جديد
function registerUser($conn, $userData) {
    $sql = "INSERT INTO users (name, national_id, guardian_phone, phone, email, school, grade, governorate, center, password, role, points, level, created_at) 
            VALUES (:name, :national_id, :guardian_phone, :phone, :email, :school, :grade, :governorate, :center, :password, 'student', 0, 1, NOW())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':name', $userData['full_name']);
    $stmt->bindParam(':national_id', $userData['national_id']);
    $stmt->bindParam(':guardian_phone', $userData['guardian_phone']);
    $stmt->bindParam(':phone', $userData['student_phone']);
    $stmt->bindParam(':email', $userData['email']);
    $stmt->bindParam(':school', $userData['school']);
    $stmt->bindParam(':grade', $userData['grade']);
    $stmt->bindParam(':governorate', $userData['governorate']);
    $stmt->bindParam(':center', $userData['center']);
    $stmt->bindParam(':password', $userData['password']);
    
    return $stmt->execute();
}

// دالة مساعدة لتسجيل الدخول
function loginUser($conn, $emailOrPhone, $password) {
    // تطبيع المُدخل للتحقق مما إذا كان بريدًا إلكترونيًا أو رقم هاتف
    $isEmail = filter_var($emailOrPhone, FILTER_VALIDATE_EMAIL) !== false;
    $normalizedPhone = preg_replace('/\D+/', '', $emailOrPhone);

    if ($isEmail) {
        $sql = "SELECT id, name, email, phone, password, role, points, level FROM users WHERE email = :identifier";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':identifier', $emailOrPhone);
    } else {
        // دعم مطابقة الهاتف سواء مخزن مع + أو بدونها عبر مقارنة الأرقام فقط
        $sql = "SELECT id, name, email, phone, password, role, points, level FROM users 
                WHERE REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', '') LIKE :phoneLike
                   OR REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', '') LIKE :altPhoneLike";
        $stmt = $conn->prepare($sql);
        // أنماط مطابقة مبسطة: مع + أو بدون + في البداية
        $phoneLike = '%' . $normalizedPhone . '%';
        $altPhoneLike = '%+' . $normalizedPhone . '%';
        $stmt->bindParam(':phoneLike', $phoneLike);
        $stmt->bindParam(':altPhoneLike', $altPhoneLike);
    }

    $stmt->execute();
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }

    return false;
}

// دالة الحصول على معلومات المستخدم
function getUserById($conn, $userId) {
    $sql = "SELECT id, name, email, phone, role, points, level, created_at FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $userId);
    $stmt->execute();
    
    return $stmt->fetch();
}

// دالة الحصول على الكورسات
function getCourses($conn, $limit = null) {
    $sql = "SELECT * FROM courses WHERE is_active = 1 ORDER BY created_at DESC";
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// دالة الحصول على كورس واحد
function getCourseById($conn, $courseId) {
    $sql = "SELECT * FROM courses WHERE id = :id AND is_active = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $courseId);
    $stmt->execute();
    
    return $stmt->fetch();
}

// دالة الحصول على دروس الكورس
function getCourseLessons($conn, $courseId) {
    $sql = "SELECT * FROM lessons WHERE course_id = :course_id AND is_active = 1 ORDER BY order_number ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':course_id', $courseId);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// دالة التحقق من تسجيل المستخدم في كورس
function isUserEnrolled($conn, $userId, $courseId) {
    $sql = "SELECT id FROM enrollments WHERE user_id = :user_id AND course_id = :course_id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':course_id', $courseId);
    $stmt->execute();
    
    return $stmt->rowCount() > 0;
}

// دالة تسجيل المستخدم في كورس
function enrollUserInCourse($conn, $userId, $courseId) {
    $sql = "INSERT INTO enrollments (user_id, course_id, enrolled_at, progress_percentage) 
            VALUES (:user_id, :course_id, NOW(), 0.00)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':course_id', $courseId);
    
    return $stmt->execute();
}

// دالة الحصول على كورسات المستخدم
function getUserCourses($conn, $userId) {
    // استعلام مبسط يعمل مع الجداول الموجودة فقط
    $sql = "SELECT c.*, e.enrolled_at, e.progress_percentage, e.completed_at,
                   CASE 
                       WHEN e.completed_at IS NOT NULL THEN 'completed'
                       WHEN e.progress_percentage > 0 THEN 'active'
                       ELSE 'active'
                   END as status,
                   0 as lessons_completed,
                   0 as total_lessons
            FROM courses c 
            JOIN enrollments e ON c.id = e.course_id 
            WHERE e.user_id = :user_id AND c.is_active = 1 
            ORDER BY e.enrolled_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// دالة الحصول على الإشعارات
function getUserNotifications($conn, $userId, $limit = 10) {
    $sql = "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT :limit";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// دالة تحديث حالة الإشعار كمقروء
function markNotificationAsRead($conn, $notificationId, $userId) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id', $notificationId);
    $stmt->bindParam(':user_id', $userId);
    
    return $stmt->execute();
}

// دالة الحصول على الشارات
function getUserBadges($conn, $userId) {
    $sql = "SELECT b.*, ub.earned_at 
            FROM badges b 
            JOIN user_badges ub ON b.id = ub.badge_id 
            WHERE ub.user_id = :user_id AND b.is_active = 1 
            ORDER BY ub.earned_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

// دالة تحديث نقاط المستخدم
function updateUserPoints($conn, $userId, $points) {
    $sql = "UPDATE users SET points = points + :points WHERE id = :user_id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':points', $points);
    $stmt->bindParam(':user_id', $userId);
    
    return $stmt->execute();
}

// دالة التحقق من صحة كود الاشتراك
function validateSubscriptionCode($conn, $code, $courseId) {
    $sql = "CALL ValidateSubscriptionCode(:code, :course_id)";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':code', $code);
    $stmt->bindParam(':course_id', $courseId);
    $stmt->execute();
    
    return $stmt->fetch();
}

// دالة استخدام كود الاشتراك
function useSubscriptionCode($conn, $code, $userId) {
    $sql = "UPDATE subscription_codes 
            SET is_used = 1, used_by = :user_id, used_at = NOW(), usage_count = usage_count + 1 
            WHERE code = :code";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':code', $code);
    
    return $stmt->execute();
}

// دالة الحصول على إحصائيات لوحة التحكم
function getUserDashboardStats($conn, $userId) {
    $sql = "SELECT 
                COALESCE(SUM(points), 0) as points,
                COALESCE(MAX(level), 1) as level,
                (SELECT COUNT(*) FROM enrollments WHERE user_id = :user_id1) as total_enrollments,
                (SELECT COUNT(*) FROM enrollments WHERE user_id = :user_id2 AND progress_percentage = 100) as completed_courses,
                (SELECT COUNT(*) FROM user_badges WHERE user_id = :user_id3) as badges_count
            FROM users 
            WHERE id = :user_id4";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id1', $userId);
    $stmt->bindParam(':user_id2', $userId);
    $stmt->bindParam(':user_id3', $userId);
    $stmt->bindParam(':user_id4', $userId);
    $stmt->execute();
    
    return $stmt->fetch();
}

// تهيئة قاعدة البيانات عند تحميل الملف
if (!isset($GLOBALS['db_initialized'])) {
    $GLOBALS['db_initialized'] = true;
    // يمكن تفعيل هذا السطر لإنشاء قاعدة البيانات تلقائياً
    // initializeDatabase();
}

?>
