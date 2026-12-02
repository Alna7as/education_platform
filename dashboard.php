<?php
/**
 * لوحة التحكم - منصة الخبير التعليمية
 * Student Dashboard - Chemistry Expert Platform
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// تحديث نشاط الجهاز
require_once 'includes/device_activity_middleware.php';

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// الحصول على معلومات المستخدم الحالي
$currentUser = getCurrentUser($conn);

// الحصول على إحصائيات المستخدم
if (function_exists('getUserDashboardStats')) {
    $userStats = getUserDashboardStats($conn, $_SESSION['user_id']);
} else {
    // مسار بديل على السيرفر في حال عدم توفر الدالة
    try {
        $statsSql = "CALL GetUserDashboard(:user_id)";
        $statsStmt = $conn->prepare($statsSql);
        $statsStmt->bindParam(':user_id', $_SESSION['user_id']);
        $statsStmt->execute();
        $userStats = $statsStmt->fetch() ?: [
            'points' => 0,
            'level' => 1,
            'total_enrollments' => 0,
            'completed_courses' => 0,
            'badges_count' => 0,
        ];
        $statsStmt->closeCursor();
    } catch (Exception $e) {
        error_log('Dashboard stats fallback failed: ' . $e->getMessage());
        $userStats = [
            'points' => 0,
            'level' => 1,
            'total_enrollments' => 0,
            'completed_courses' => 0,
            'badges_count' => 0,
        ];
    }
}

// الحصول على الكورسات المتاحة
$availableCoursesSql = "SELECT id, title, description, price, image, duration, lessons_count, created_at FROM courses WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6";
$availableCoursesStmt = $conn->prepare($availableCoursesSql);
$availableCoursesStmt->execute();
$availableCourses = $availableCoursesStmt->fetchAll();

// الحصول على الكورسات المسجلة
$enrolledCoursesSql = "SELECT c.*, 
                             ec.enrolled_at, 
                             ec.progress_percentage as progress,
                             (SELECT l.id 
                              FROM lessons l 
                              WHERE l.course_id = c.id AND l.is_active = 1 
                              ORDER BY l.order_number ASC, l.id ASC 
                              LIMIT 1) AS first_lesson_id
                      FROM courses c 
                      JOIN enrollments ec ON c.id = ec.course_id 
                      WHERE ec.user_id = :user_id 
                      ORDER BY ec.enrolled_at DESC LIMIT 6";
$enrolledCoursesStmt = $conn->prepare($enrolledCoursesSql);
$enrolledCoursesStmt->bindParam(':user_id', $_SESSION['user_id']);
$enrolledCoursesStmt->execute();
$enrolledCourses = $enrolledCoursesStmt->fetchAll();

// الحصول على الإشعارات
$notifications = getUserNotifications($conn, $_SESSION['user_id'], 5);

// الحصول على الشارات
$badges = getUserBadges($conn, $_SESSION['user_id']);

// الحصول على النشاط الأخير
$recentActivitySql = "SELECT 'enrollment' as type, c.title, ec.enrolled_at as activity_date
                      FROM enrollments ec 
                      JOIN courses c ON ec.course_id = c.id 
                      WHERE ec.user_id = :user_id 
                      ORDER BY activity_date DESC LIMIT 5";
$recentActivityStmt = $conn->prepare($recentActivitySql);
$recentActivityStmt->bindParam(':user_id', $_SESSION['user_id']);
$recentActivityStmt->execute();
$recentActivity = $recentActivityStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - الخبير التعليمية</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Performance Optimization -->
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    <meta name="theme-color" content="#006666">
    
    <!-- Styles -->
    <link rel="stylesheet" href="auth.css">
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="student-dashboard.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/student-header.php'; ?>

    <!-- Sidebar -->
    <?php include 'includes/student-sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <h1 class="welcome-title">
                    <span class="greeting">مرحباً،</span>
                    <span class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?>!</span>
                </h1>
                <p class="welcome-subtitle">مرحباً بك في منصة الخبير التعليمية - ابدأ رحلة التعلم</p>
                <div class="welcome-actions">
                    <a href="courses.php" class="btn btn-primary">
                        <i class="fas fa-book"></i>
                        تصفح الكورسات
                    </a>
                    <a href="cart.php" class="btn btn-outline">
                        <i class="fas fa-shopping-cart"></i>
                        سلة التسوق
                    </a>
                </div>
            </div>
            <div class="welcome-illustration">
                <div class="illustration-circle">
                    <i class="fas fa-graduation-cap"></i>
                </div>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $userStats['points'] ?? 0; ?></h3>
                    <p>النقاط</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>+12%</span>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $userStats['level'] ?? 1; ?></h3>
                    <p>المستوى</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>+5%</span>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $userStats['total_enrollments'] ?? 0; ?></h3>
                    <p>الكورسات المسجلة</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>+8%</span>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $userStats['completed_courses'] ?? 0; ?></h3>
                    <p>الكورسات المكتملة</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>+15%</span>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- My Courses Section -->
            <div class="content-section courses-section" data-aos="fade-up" data-aos-delay="500">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-graduation-cap"></i>
                        كورساتي
                    </h2>
                    <a href="courses.php" class="view-all-btn">
                        عرض الكل
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
                
                <?php if (!empty($enrolledCourses)): ?>
                    <div class="courses-grid">
                        <?php foreach ($enrolledCourses as $course): ?>
                            <div class="course-card" data-aos="zoom-in" data-aos-delay="<?php echo rand(100, 500); ?>">
                                <div class="course-image">
                                    <?php 
                                    $courseImage = $course['image'] ?? null;
                                    $imagePath = 'uploads/courses/' . $courseImage;
                                    
                                    if (!empty($courseImage) && file_exists($imagePath)) {
                                        echo '<img src="' . htmlspecialchars($imagePath) . '" alt="' . htmlspecialchars($course['title']) . '" loading="lazy">';
                                    } else {
                                        echo '<div class="default-course-image">
                                                <i class="fas fa-book"></i>
                                              </div>';
                                    }
                                    ?>
                                    <div class="course-overlay">
                                        <a href="<?php echo !empty($course['first_lesson_id']) ? 'lesson.php?id=' . intval($course['first_lesson_id']) : 'course.php?id=' . intval($course['id']); ?>" class="continue-btn">
                                            <i class="fas fa-play"></i>
                                            متابعة
                                        </a>
                                    </div>
                                </div>
                                <div class="course-content">
                                    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                    <p><?php echo htmlspecialchars(substr($course['description'], 0, 80)) . '...'; ?></p>
                                    <div class="course-progress">
                                        <div class="progress-info">
                                            <span>التقدم: <?php echo $course['progress'] ?? 0; ?>%</span>
                                        </div>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $course['progress'] ?? 0; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h3>لم تسجل في أي كورس بعد</h3>
                        <p>ابدأ رحلة التعلم وسجل في أول كورس</p>
                        <a href="courses.php" class="btn btn-primary">
                            <i class="fas fa-book"></i>
                            تصفح الكورسات
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Available Courses Section -->
            <div class="content-section available-courses-section" data-aos="fade-up" data-aos-delay="600">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-star"></i>
                        كورسات جديدة
                    </h2>
                    <a href="courses.php" class="view-all-btn">
                        عرض الكل
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
                
                <?php if (!empty($availableCourses)): ?>
                    <div class="courses-grid">
                        <?php foreach ($availableCourses as $course): ?>
                            <div class="course-card" data-aos="zoom-in" data-aos-delay="<?php echo rand(100, 500); ?>">
                                <div class="course-image">
                                    <?php 
                                    $courseImage = $course['image'] ?? null;
                                    $imagePath = 'uploads/courses/' . $courseImage;
                                    
                                    if (!empty($courseImage) && file_exists($imagePath)) {
                                        echo '<img src="' . htmlspecialchars($imagePath) . '" alt="' . htmlspecialchars($course['title']) . '" loading="lazy">';
                                    } else {
                                        echo '<div class="default-course-image">
                                                <i class="fas fa-star"></i>
                                              </div>';
                                    }
                                    ?>
                                    <div class="course-overlay">
                                        <a href="course.php?id=<?php echo $course['id']; ?>" class="enroll-btn">
                                            <i class="fas fa-plus"></i>
                                            سجل الآن
                                        </a>
                                    </div>
                                </div>
                                <div class="course-content">
                                    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                    <p><?php echo htmlspecialchars(substr($course['description'], 0, 80)) . '...'; ?></p>
                                    <div class="course-meta">
                                        <span class="course-level">
                                            <i class="fas fa-signal"></i>
                                            مبتدئ
                                        </span>
                                        <span class="course-duration">
                                            <i class="fas fa-clock"></i>
                                            <?php echo $course['duration'] ?? 'غير محدد'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h3>لا توجد كورسات متاحة حالياً</h3>
                        <p>سيتم إضافة كورسات جديدة قريباً</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Activity Section -->
            <div class="content-section activity-section" data-aos="fade-up" data-aos-delay="700">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-history"></i>
                        النشاط الأخير
                    </h2>
                </div>
                
                <?php if (!empty($recentActivity)): ?>
                    <div class="activity-timeline">
                        <?php foreach ($recentActivity as $activity): ?>
                            <div class="activity-item" data-aos="fade-right" data-aos-delay="<?php echo rand(100, 300); ?>">
                                <div class="activity-icon">
                                    <?php if ($activity['type'] == 'enrollment'): ?>
                                        <i class="fas fa-book"></i>
                                    <?php elseif ($activity['type'] == 'quiz_completed'): ?>
                                        <i class="fas fa-check-circle"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-content">
                                    <h4>
                                        <?php if ($activity['type'] == 'enrollment'): ?>
                                            سجلت في كورس: <?php echo htmlspecialchars($activity['title']); ?>
                                        <?php elseif ($activity['type'] == 'quiz_completed'): ?>
                                            أكملت اختبار: <?php echo htmlspecialchars($activity['title']); ?>
                                        <?php endif; ?>
                                    </h4>
                                    <p><?php echo timeAgo($activity['activity_date']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <h3>لا يوجد نشاط حديث</h3>
                        <p>ابدأ التعلم لترى نشاطك هنا</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Notifications Section -->
            <div class="content-section notifications-section" data-aos="fade-up" data-aos-delay="800">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-bell"></i>
                        الإشعارات
                    </h2>
                </div>
                
                <?php if (!empty($notifications)): ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item" data-aos="fade-left" data-aos-delay="<?php echo rand(100, 300); ?>">
                                <div class="notification-icon">
                                    <i class="fas fa-<?php echo $notification['icon'] ?? 'bell'; ?>"></i>
                                </div>
                                <div class="notification-content">
                                    <h4><?php echo htmlspecialchars($notification['title']); ?></h4>
                                    <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                    <span class="notification-time"><?php echo timeAgo($notification['created_at']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h3>لا توجد إشعارات جديدة</h3>
                        <p>ستظهر هنا الإشعارات المهمة والتنبيهات</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="student-dashboard.js"></script>
    
    <script>
        // Initialize AOS (Animate On Scroll)
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });
    </script>
</body>
</html>
