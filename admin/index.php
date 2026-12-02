<?php
/**
 * Admin Dashboard - Chemistry Teacher Educational Platform
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();
$GLOBALS['conn'] = $conn;

// Require admin access
requireAdmin();

// Lightweight file cache for dashboard (reduces DB hits on frequent loads)
// Cache directory already exists under ../config/cache/
$__ADMIN_CACHE_FILE = __DIR__ . '/../config/cache/admin_dashboard.json';
$__ADMIN_CACHE_TTL  = 60; // seconds

function adminCacheGet(string $key) {
    global $__ADMIN_CACHE_FILE, $__ADMIN_CACHE_TTL;
    if (!is_readable($__ADMIN_CACHE_FILE)) {
        return null;
    }
    $raw = @file_get_contents($__ADMIN_CACHE_FILE);
    if ($raw === false) {
        return null;
    }
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data[$key])) {
        return null;
    }
    $entry = $data[$key];
    if (!isset($entry['expires']) || time() >= (int)$entry['expires']) {
        return null;
    }
    return $entry['value'] ?? null;
}

function adminCacheSet(string $key, $value, int $ttl = null): void {
    global $__ADMIN_CACHE_FILE, $__ADMIN_CACHE_TTL;
    $ttl = $ttl ?? $__ADMIN_CACHE_TTL;
    $data = [];
    if (is_readable($__ADMIN_CACHE_FILE)) {
        $raw = @file_get_contents($__ADMIN_CACHE_FILE);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
    }
    $data[$key] = [
        'expires' => time() + max(1, $ttl),
        'value' => $value,
    ];
    @file_put_contents($__ADMIN_CACHE_FILE, json_encode($data, JSON_UNESCAPED_UNICODE));
}

// Get statistics
$totals = adminCacheGet('totals');
if ($totals === null) {
    $totals = fetchOne("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE role = 'student') AS totalStudents,
            (SELECT COUNT(*) FROM courses WHERE is_active = 1) AS totalCourses,
            (SELECT COUNT(*) FROM lessons WHERE is_active = 1) AS totalLessons,
            (SELECT COUNT(*) FROM enrollments) AS totalEnrollments,
            (SELECT COUNT(*) FROM payments WHERE status = 'approved') AS totalPayments,
            (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'approved') AS totalRevenue
    ");
    adminCacheSet('totals', $totals, 60);
}
$totalStudents   = $totals['totalStudents']   ?? 0;
$totalCourses    = $totals['totalCourses']    ?? 0;
$totalLessons    = $totals['totalLessons']    ?? 0;
$totalEnrollments= $totals['totalEnrollments']?? 0;
$totalPayments   = $totals['totalPayments']   ?? 0;
$totalRevenue    = $totals['totalRevenue']    ?? 0;

// Get recent enrollments (brief cache to reduce hot reloads)
$recentEnrollments = adminCacheGet('recentEnrollments');
if ($recentEnrollments === null) {
    $recentEnrollments = fetchAll("
        SELECT e.*, u.name as student_name, c.title as course_title, u.email
        FROM enrollments e
        JOIN users u ON e.user_id = u.id
        JOIN courses c ON e.course_id = c.id
        ORDER BY e.enrolled_at DESC
        LIMIT 5
    ") ?? [];
    adminCacheSet('recentEnrollments', $recentEnrollments, 45);
}

// Get pending payments (short cache to lighten load)
$pendingPayments = adminCacheGet('pendingPayments');
if ($pendingPayments === null) {
    $pendingPayments = fetchAll("
        SELECT p.*, u.name as student_name, c.title as course_title, u.phone
        FROM payments p
        JOIN users u ON p.user_id = u.id
        JOIN courses c ON p.course_id = c.id
        WHERE p.status = 'pending'
        ORDER BY p.created_at DESC
        LIMIT 5
    ") ?? [];
    adminCacheSet('pendingPayments', $pendingPayments, 30);
}

// Get course statistics (cached)
$courseStats = adminCacheGet('courseStats');
if ($courseStats === null) {
    $courseStats = fetchAll("
        SELECT c.title, COUNT(e.id) as enrollments, AVG(e.progress_percentage) as avg_progress
        FROM courses c
        LEFT JOIN enrollments e ON c.id = e.course_id
        WHERE c.is_active = 1
        GROUP BY c.id
        ORDER BY enrollments DESC
        LIMIT 5
    ") ?? [];
    adminCacheSet('courseStats', $courseStats, 60);
}

// Get recent activities (cached briefly)
$recentActivities = adminCacheGet('recentActivities');
if ($recentActivities === null) {
    $recentActivities = fetchAll("
        SELECT 'enrollment' as type, e.enrolled_at as date, u.name as user_name, c.title as course_title
        FROM enrollments e
        JOIN users u ON e.user_id = u.id
        JOIN courses c ON e.course_id = c.id
        UNION ALL
        SELECT 'payment' as type, p.created_at as date, u.name as user_name, c.title as course_title
        FROM payments p
        JOIN users u ON p.user_id = u.id
        JOIN courses c ON p.course_id = c.id
        WHERE p.status = 'approved'
        ORDER BY date DESC
        LIMIT 10
    ") ?? [];
    adminCacheSet('recentActivities', $recentActivities, 45);
}

// Get real-time statistics for charts (cached)
$weeklyRevenue = adminCacheGet('weeklyRevenue');
if ($weeklyRevenue === null) {
    $weeklyRevenue = fetchAll("
        SELECT DATE(created_at) as date, SUM(amount) as daily_revenue
        FROM payments 
        WHERE status = 'approved' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ") ?? [];
    adminCacheSet('weeklyRevenue', $weeklyRevenue, 60);
}

// If no data, return empty array
if (empty($weeklyRevenue)) {
    $weeklyRevenue = [];
}

// Get course popularity data (cached)
$coursePopularity = adminCacheGet('coursePopularity');
if ($coursePopularity === null) {
    $coursePopularity = fetchAll("
        SELECT c.title, COUNT(e.id) as enrollments
        FROM courses c
        LEFT JOIN enrollments e ON c.id = e.course_id
        WHERE c.is_active = 1
        GROUP BY c.id, c.title
        ORDER BY enrollments DESC
        LIMIT 4
    ") ?? [];
    adminCacheSet('coursePopularity', $coursePopularity, 60);
}

// If no data, return empty array
if (empty($coursePopularity)) {
    $coursePopularity = [];
}

// Get today's statistics
$todayStats = fetchOne("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()) as new_users_today,
        (SELECT COUNT(*) FROM enrollments WHERE DATE(enrolled_at) = CURDATE()) as enrollments_today,
        (SELECT COUNT(*) FROM payments WHERE DATE(created_at) = CURDATE() AND status = 'approved') as payments_today
") ?? [];


// Get system alerts from database
$systemAlerts = [];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير - منصة معلم الكيمياء</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
    <!-- Chart.js for interactive charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
</head>
<body>
    <?php include 'admin-header.php'; ?>
    <?php include 'admin-sidebar.php'; ?>

    <div class="admin-content">
        <!-- Welcome Section -->
        <div class="card fade-in">
            <div class="card-header">
                <h3><i class="fas fa-tachometer-alt"></i> لوحة التحكم</h3>
            </div>
            <div class="card-body">
                <div class="d-flex justify-between align-center">
                    <div>
                        <h2 style="color: #006666; margin-bottom: 0.5rem;">
                            مرحباً، <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'المدير'); ?>! 👨‍🏫
                        </h2>
                        <p style="color: #7f8c8d; margin: 0;">
                            لوحة تحكم منصة معلم الرياضيات التعليمية - إدارة شاملة للنظام
                        </p>
                    </div>
                    <div class="text-center">
                        <div style="font-size: 3rem; color: #006666;">⚗️</div>
                        <small style="color: #7f8c8d;">مدير النظام</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card fade-in">
                <div class="stat-icon">
                    <i class="fas fa-users" style="color: #006666;"></i>
                </div>
                <div class="stat-number"><?php echo number_format($totalStudents); ?></div>
                <div class="stat-label">إجمالي الطلاب</div>
                <div class="stat-trend">
                  
                </div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-icon">
                    <i class="fas fa-book" style="color: #20B2AA;"></i>
                </div>
                <div class="stat-number"><?php echo number_format($totalCourses); ?></div>
                <div class="stat-label">الدورات المتاحة</div>
                <div class="stat-trend">
                </div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-icon">
                    <i class="fas fa-play-circle" style="color: #f093fb;"></i>
                </div>
                <div class="stat-number"><?php echo number_format($totalLessons); ?></div>
                <div class="stat-label">الدروس المتاحة</div>
                <div class="stat-trend">
                </div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-icon">
                    <i class="fas fa-graduation-cap" style="color: #f5576c;"></i>
                </div>
                <div class="stat-number"><?php echo number_format($totalEnrollments); ?></div>
                <div class="stat-label">الاشتراكات</div>
                <div class="stat-trend">
                </div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-icon">
                    <i class="fas fa-credit-card" style="color: #4facfe;"></i>
                </div>
                <div class="stat-number"><?php echo number_format($totalPayments); ?></div>
                <div class="stat-label">المدفوعات المنجزة</div>
                <div class="stat-trend">
                </div>
            </div>

            <div class="stat-card fade-in">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave" style="color: #00f2fe;"></i>
                </div>
                <div class="stat-number"><?php echo number_format($totalRevenue, 2); ?> ج.م</div>
                <div class="stat-label">إجمالي الإيرادات</div>
                <div class="stat-trend">
                </div>
            </div>
        </div>

        <!-- Interactive Charts Section -->
        <div class="charts-section" data-aos="fade-up" data-aos-delay="200">
            <div class="row" style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                <!-- Revenue Chart -->
                <div class="card fade-in" loading="lazy">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> إيرادات الشهر الحالي</h3>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-period="week">أسبوع</button>
                            <button class="chart-btn" data-period="month">شهر</button>
                            <button class="chart-btn" data-period="year">سنة</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <canvas id="revenueChart" width="400" height="200" data-lazy-chart="revenue"></canvas>
                    </div>
                </div>

                <!-- Course Popularity Chart -->
                <div class="card fade-in" loading="lazy">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie"></i> شعبية الدورات</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="courseChart" width="300" height="200" data-lazy-chart="course"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="metrics-section" data-aos="fade-up" data-aos-delay="300">
            <div class="row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">

            </div>
        </div>

        <!-- Recent Activities and Quick Actions -->
        <div class="row" style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            <!-- Recent Activities -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3><i class="fas fa-clock"></i> النشاطات الأخيرة</h3>
                </div>
                <div class="card-body">
                    <div class="activity-list">
                        <?php if (empty($recentActivities)): ?>
                            <div class="text-center" style="color: #7f8c8d; padding: 2rem;">
                                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                <p>لا توجد نشاطات حديثة</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentActivities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <?php if ($activity['type'] === 'enrollment'): ?>
                                            <i class="fas fa-user-plus" style="color: #56ab2f;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-credit-card" style="color: #667eea;"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">
                                            <?php echo htmlspecialchars($activity['user_name']); ?>
                                            <?php if ($activity['type'] === 'enrollment'): ?>
                                                انضم إلى
                                            <?php else: ?>
                                                دفع ثمن
                                            <?php endif; ?>
                                            <strong><?php echo htmlspecialchars($activity['course_title']); ?></strong>
                                        </div>
                                        <div class="activity-time">
                                            <?php echo date('Y/m/d H:i', strtotime($activity['date'] ?? 'now')); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> إجراءات سريعة</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="courses.php?action=add" class="quick-action-btn">
                            <i class="fas fa-plus"></i>
                            <span>إضافة دورة جديدة</span>
                        </a>
                        <a href="lessons.php?action=add" class="quick-action-btn">
                            <i class="fas fa-video"></i>
                            <span>إضافة درس جديد</span>
                        </a>
                        <a href="quizzes.php?action=add" class="quick-action-btn">
                            <i class="fas fa-clipboard-check"></i>
                            <span>إنشاء اختبار</span>
                        </a>
                        <a href="users.php" class="quick-action-btn">
                            <i class="fas fa-users"></i>
                            <span>إدارة الطلاب</span>
                        </a>
                        <a href="payments.php" class="quick-action-btn">
                            <i class="fas fa-credit-card"></i>
                            <span>مراجعة المدفوعات</span>
                        </a>
                        <a href="subscription-codes.php" class="quick-action-btn">
                            <i class="fas fa-key"></i>
                            <span>إنشاء أكواد اشتراك</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Enrollments and Pending Payments -->
        <div class="row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <!-- Recent Enrollments -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3><i class="fas fa-user-graduate"></i> آخر الاشتراكات</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($recentEnrollments)): ?>
                        <div class="text-center" style="color: #7f8c8d; padding: 2rem;">
                            <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <p>لا توجد اشتراكات حديثة</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>الطالب</th>
                                        <th>الدورة</th>
                                        <th>التاريخ</th>
                                        <th>التقدم</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentEnrollments as $enrollment): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar">
                                                        <i class="fas fa-user-circle"></i>
                                                    </div>
                                                    <div>
                                                        <div class="user-name"><?php echo htmlspecialchars($enrollment['student_name']); ?></div>
                                                        <div class="user-email"><?php echo htmlspecialchars($enrollment['email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($enrollment['course_title'] ?? 'غير محدد'); ?></td>
                                            <td><?php echo date('Y/m/d', strtotime($enrollment['enrolled_at'] ?? 'now')); ?></td>
                                            <td>
                                                <div class="progress-bar">
                                                    <div class="progress-fill" style="width: <?php echo $enrollment['progress_percentage'] ?? 0; ?>%"></div>
                                                </div>
                                                <span class="progress-text"><?php echo round($enrollment['progress_percentage'] ?? 0); ?>%</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pending Payments -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3><i class="fas fa-clock"></i> المدفوعات المعلقة</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($pendingPayments)): ?>
                        <div class="text-center" style="color: #7f8c8d; padding: 2rem;">
                            <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem; color: #56ab2f;"></i>
                            <p>لا توجد مدفوعات معلقة</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>الطالب</th>
                                        <th>الدورة</th>
                                        <th>المبلغ</th>
                                        <th>الإجراء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingPayments as $payment): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar">
                                                        <i class="fas fa-user-circle"></i>
                                                    </div>
                                                    <div>
                                                        <div class="user-name"><?php echo htmlspecialchars($payment['student_name']); ?></div>
                                                        <div class="user-phone"><?php echo htmlspecialchars($payment['phone']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($payment['course_title'] ?? 'غير محدد'); ?></td>
                                            <td>
                                                <span class="amount"><?php echo number_format($payment['amount'] ?? 0, 2); ?> ج.م</span>
                                            </td>
                                            <td>
                                                <a href="payments.php?action=view&id=<?php echo $payment['id'] ?? 0; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i>
                                                    مراجعة
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Smart Notifications & Alerts -->
        <div class="notifications-section" data-aos="fade-up" data-aos-delay="400">
            <div class="row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- System Alerts -->
                <div class="card fade-in">
                    <div class="card-header">
                        <h3><i class="fas fa-bell"></i> تنبيهات النظام</h3>
                        <span class="alert-count"><?php echo count($systemAlerts); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="alert-list">
                            <?php if (empty($systemAlerts)): ?>
                                <div class="text-center" style="color: #7f8c8d; padding: 2rem;">
                                    <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem; color: #56ab2f;"></i>
                                    <p>لا توجد تنبيهات حالياً</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($systemAlerts as $alert): ?>
                                    <div class="alert-item <?php echo $alert['type']; ?>">
                                        <div class="alert-icon">
                                            <?php if ($alert['type'] === 'warning'): ?>
                                                <i class="fas fa-exclamation-triangle"></i>
                                            <?php elseif ($alert['type'] === 'info'): ?>
                                                <i class="fas fa-info-circle"></i>
                                            <?php else: ?>
                                                <i class="fas fa-check-circle"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="alert-content">
                                            <div class="alert-title"><?php echo htmlspecialchars($alert['title']); ?></div>
                                            <div class="alert-message"><?php echo htmlspecialchars($alert['message']); ?></div>
                                            <div class="alert-time"><?php echo date('Y/m/d H:i', strtotime($alert['created_at'])); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="card fade-in">
                    <div class="card-header">
                        <h3><i class="fas fa-tachometer-alt"></i> إحصائيات سريعة</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-stats">
                            <div class="quick-stat">
                                <div class="stat-icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format($todayStats['new_users_today'] ?? 0); ?></div>
                                    <div class="stat-label">مستخدمين جدد اليوم</div>
                                </div>
                            </div>
                            <div class="quick-stat">
                                <div class="stat-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format($todayStats['enrollments_today'] ?? 0); ?></div>
                                    <div class="stat-label">اشتراكات اليوم</div>
                                </div>
                            </div>
                            <div class="quick-stat">
                                <div class="stat-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <div class="stat-info">
                                    <div class="stat-number"><?php echo number_format($todayStats['payments_today'] ?? 0); ?></div>
                                    <div class="stat-label">مدفوعات اليوم</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <style>
    /* Enhanced Dashboard Styles */
    .stat-icon {
        font-size: 2rem;
        margin-bottom: 1rem;
    }

    /* Chart Controls */
    .chart-controls {
        display: flex;
        gap: 0.5rem;
    }

    .chart-btn {
        padding: 0.5rem 1rem;
        border: 1px solid #e2e8f0;
        background: transparent;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 0.8rem;
        color: #64748b;
    }

    .chart-btn.active,
    .chart-btn:hover {
        background: #006666;
        color: white;
        border-color: #006666;
    }

    /* Metrics Cards */
    .metric-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 1.5rem;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: all 0.3s ease;
    }

    .metric-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
    }

    .metric-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .metric-header h4 {
        color: #2c3e50;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .metric-trend {
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.25rem 0.5rem;
        border-radius: 6px;
    }

    .metric-trend.positive {
        background: rgba(16, 185, 129, 0.1);
        color: #10b981;
    }

    .metric-trend.negative {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
    }

    .metric-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 1rem;
    }

    .metric-bar {
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 4px;
        overflow: hidden;
    }

    .metric-fill {
        height: 100%;
        background: linear-gradient(45deg, #006666, #20B2AA);
        border-radius: 4px;
        transition: width 1s ease;
    }

    /* Alert Styles */
    .alert-count {
        background: #ef4444;
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 50%;
        font-size: 0.8rem;
        font-weight: 600;
        min-width: 20px;
        text-align: center;
    }

    .alert-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .alert-item {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        padding: 1rem;
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .alert-item:hover {
        transform: translateX(-5px);
    }

    .alert-item.warning {
        background: rgba(245, 158, 11, 0.1);
        border-left: 4px solid #f59e0b;
    }

    .alert-item.info {
        background: rgba(59, 130, 246, 0.1);
        border-left: 4px solid #3b82f6;
    }

    .alert-item.success {
        background: rgba(16, 185, 129, 0.1);
        border-left: 4px solid #10b981;
    }

    .alert-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .alert-item.warning .alert-icon {
        background: rgba(245, 158, 11, 0.2);
        color: #f59e0b;
    }

    .alert-item.info .alert-icon {
        background: rgba(59, 130, 246, 0.2);
        color: #3b82f6;
    }

    .alert-item.success .alert-icon {
        background: rgba(16, 185, 129, 0.2);
        color: #10b981;
    }

    .alert-content {
        flex: 1;
    }

    .alert-title {
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 0.25rem;
    }

    .alert-message {
        color: #64748b;
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }

    .alert-time {
        font-size: 0.8rem;
        color: #94a3b8;
    }

    /* Quick Stats */
    .quick-stats {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .quick-stat {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: rgba(0, 102, 102, 0.05);
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .quick-stat:hover {
        background: rgba(0, 102, 102, 0.1);
        transform: translateX(-5px);
    }

    .quick-stat .stat-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(45deg, #006666, #20B2AA);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
        margin-bottom: 0;
    }

    .stat-info {
        flex: 1;
    }

    .stat-info .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 0.25rem;
    }

    .stat-info .stat-label {
        font-size: 0.9rem;
        color: #64748b;
    }

    /* تحسين أنماط بطاقات الإحصائيات الرئيسية */
    .stat-label {
        font-size: 1.1rem;
        color: #2c3e50;
        font-weight: 700;
        margin-top: 0.5rem;
        text-align: center;
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        color: #006666;
        margin-bottom: 0.5rem;
        text-align: center;
    }


    /* Responsive Design */
    @media (max-width: 768px) {
        .row {
            grid-template-columns: 1fr !important;
        }
        
        .chart-controls {
            flex-wrap: wrap;
        }
        
        .metric-value {
            font-size: 2rem;
        }
        
        .dark-mode-toggle {
            width: 50px;
            height: 50px;
            bottom: 20px;
            right: 20px;
        }
    }
    
    .stat-trend {
        margin-top: 0.5rem;
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .activity-list {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .activity-item {
        display: flex;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid #e1e8ed;
    }
    
    .activity-item:last-child {
        border-bottom: none;
    }
    
    .activity-icon {
        width: 40px;
        height: 40px;
        background: rgba(0, 102, 102, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 1rem;
    }
    
    .activity-content {
        flex: 1;
    }
    
    .activity-title {
        font-weight: 500;
        color: #2c3e50;
        margin-bottom: 0.25rem;
    }
    
    .activity-time {
        font-size: 0.8rem;
        color: #7f8c8d;
    }
    
    .quick-actions {
        display: grid;
        gap: 1rem;
    }
    
    .quick-action-btn {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: rgba(0, 102, 102, 0.05);
        border-radius: 12px;
        text-decoration: none;
        color: #2c3e50;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }
    
    .quick-action-btn:hover {
        background: rgba(0, 102, 102, 0.1);
        border-color: #006666;
        transform: translateX(-5px);
        color: #006666;
    }
    
    .quick-action-btn i {
        font-size: 1.2rem;
        color: #006666;
    }
    
    .user-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        background: linear-gradient(45deg, #006666, #20B2AA);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
    }
    
    .user-name {
        font-weight: 600;
        color: #2c3e50;
    }
    
    .user-email, .user-phone {
        font-size: 0.8rem;
        color: #7f8c8d;
    }
    
    .progress-bar {
        width: 100%;
        height: 8px;
        background: #e1e8ed;
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 0.25rem;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(45deg, #56ab2f, #a8e6cf);
        border-radius: 4px;
        transition: width 0.3s ease;
    }
    
    .progress-text {
        font-size: 0.8rem;
        color: #7f8c8d;
    }
    
    .amount {
        font-weight: 600;
        color: #56ab2f;
    }
    
    @media (max-width: 768px) {
        .row {
            grid-template-columns: 1fr !important;
        }
    }
    </style>

    <script>
    // Enhanced Dashboard JavaScript
    document.addEventListener('DOMContentLoaded', function() {
        var isMobile = window.matchMedia('(max-width: 768px)').matches;
        // Initialize AOS animations (lighter on mobile / reduced motion)
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: isMobile ? 400 : 800,
                easing: 'ease-in-out',
                once: true,
                disable: function() { return isMobile && window.matchMedia('(prefers-reduced-motion: reduce)').matches; }
            });
        }

        // Lazy initialize charts (improves mobile first paint)
        lazyInitializeCharts();

        // Animate metric bars
        animateMetricBars();

        // Add enhanced hover effects
        addEnhancedInteractions();

        // Real-time updates simulation
        simulateRealTimeUpdates();
    });

    // Chart Initialization
    function initializeCharts() {
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueData = <?php echo json_encode($weeklyRevenue); ?>;
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueData.length > 0 ? revenueData.map(item => new Date(item.date).toLocaleDateString('ar-SA')) : ['لا توجد بيانات'],
                datasets: [{
                    label: 'الإيرادات (ج.م)',
                    data: revenueData.length > 0 ? revenueData.map(item => item.daily_revenue) : [0],
                    borderColor: '#006666',
                    backgroundColor: 'rgba(0, 102, 102, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#006666',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Course Popularity Chart
        const courseCtx = document.getElementById('courseChart').getContext('2d');
        const courseData = <?php echo json_encode($coursePopularity); ?>;
        const courseChart = new Chart(courseCtx, {
            type: 'doughnut',
            data: {
                labels: courseData.length > 0 ? courseData.map(item => item.title) : ['لا توجد بيانات'],
                datasets: [{
                    data: courseData.length > 0 ? courseData.map(item => item.enrollments) : [0],
                    backgroundColor: [
                        '#006666',
                        '#20B2AA',
                        '#4A2C17',
                        '#f093fb'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });

        // Chart period controls
        document.querySelectorAll('.chart-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Update chart data based on period
                const period = this.dataset.period;
                updateChartData(revenueChart, period);
            });
        });
    }

    // Lazy chart initialization using IntersectionObserver
    function lazyInitializeCharts() {
        var chartsInitialized = false;
        var chartsSection = document.querySelector('.charts-section');
        if (!chartsSection || typeof IntersectionObserver === 'undefined') {
            initializeCharts();
            return;
        }
        var observer = new IntersectionObserver(function(entries, obs) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting && !chartsInitialized) {
                    chartsInitialized = true;
                    // Lower render cost on mobile
                    var isMobile = window.matchMedia('(max-width: 768px)').matches;
                    if (isMobile) {
                        try { Object.defineProperty(window, 'devicePixelRatio', { value: 1, configurable: true }); } catch (e) {}
                    }
                    initializeCharts();
                    obs.disconnect();
                }
            });
        }, { threshold: 0.2 });
        observer.observe(chartsSection);
    }

    // Update Chart Data
    function updateChartData(chart, period) {
        // في التطبيق الحقيقي، يجب جلب البيانات من قاعدة البيانات عبر AJAX
        // هنا سنعرض رسالة للمستخدم
        chart.data.labels = ['لا توجد بيانات متاحة'];
        chart.data.datasets[0].data = [0];
        chart.update('active');
        
        // يمكن إضافة AJAX call هنا لجلب البيانات الحقيقية
        console.log('يجب تنفيذ AJAX call لجلب البيانات للفترة:', period);
    }


    // Animate Metric Bars
    function animateMetricBars() {
        const metricBars = document.querySelectorAll('.metric-fill');
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const width = entry.target.style.width;
                    entry.target.style.width = '0%';
                    setTimeout(() => {
                        entry.target.style.width = width;
                    }, 200);
                }
            });
        }, { threshold: 0.5 });
        
        metricBars.forEach(bar => observer.observe(bar));
    }

    // Enhanced Interactions
    function addEnhancedInteractions() {
        // Enhanced stat card animations
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
                this.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.15)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.style.boxShadow = '0 8px 32px rgba(0, 0, 0, 0.1)';
            });
        });

        // Enhanced quick action buttons
        document.querySelectorAll('.quick-action-btn').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(-8px) scale(1.05)';
                this.style.boxShadow = '0 8px 25px rgba(0, 102, 102, 0.3)';
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0) scale(1)';
                this.style.boxShadow = 'none';
            });
        });

        // Alert item interactions
        document.querySelectorAll('.alert-item').forEach(alert => {
            alert.addEventListener('click', function() {
                this.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 150);
            });
        });
    }

    // Real-time Updates (Disabled - Use AJAX for real data)
    function simulateRealTimeUpdates() {
        // تم تعطيل المحاكاة - يجب استخدام AJAX لجلب البيانات الحقيقية
        console.log('تم تعطيل المحاكاة - يجب تنفيذ AJAX calls لجلب البيانات الحقيقية');
        
        // يمكن إضافة AJAX calls هنا لتحديث البيانات كل فترة
        /*
        setInterval(() => {
            // AJAX call لجلب الإحصائيات المحدثة
            fetch('ajax/get_dashboard_stats.php')
                .then(response => response.json())
                .then(data => {
                    // تحديث الإحصائيات في الصفحة
                    updateDashboardStats(data);
                });
        }, 30000); // Update every 30 seconds
        */
    }

    // Add loading animation
    window.addEventListener('load', function() {
        document.body.style.opacity = '0';
        document.body.style.transition = 'opacity 0.5s ease';
        
        setTimeout(() => {
            document.body.style.opacity = '1';
        }, 100);
    });
    </script>
    
    <!-- WhatsApp Floating Button -->
    <a href="http://wa.me/201116096305" class="whatsapp-float" title="واتساب">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.488"/>
        </svg>
    </a>
    
    <style>
        /* Modern WhatsApp Floating Button */
        .whatsapp-float {
            position: fixed;
            bottom: 20px;
            left: 20px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #25d366, #128c7e);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            text-decoration: none;
            box-shadow: 
                0 8px 25px rgba(37, 211, 102, 0.3),
                0 4px 12px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            z-index: 1000;
            animation: modernWhatsappPulse 3s ease-in-out infinite;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .whatsapp-float:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 
                0 12px 30px rgba(37, 211, 102, 0.4),
                0 6px 15px rgba(0, 0, 0, 0.3);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.2);
        }

        @keyframes modernWhatsappPulse {
            0%, 100% {
                box-shadow: 
                    0 8px 25px rgba(37, 211, 102, 0.3),
                    0 4px 12px rgba(0, 0, 0, 0.2);
            }
            50% {
                box-shadow: 
                    0 8px 25px rgba(37, 211, 102, 0.4),
                    0 4px 12px rgba(0, 0, 0, 0.2),
                    0 0 25px rgba(37, 211, 102, 0.2);
            }
        }
        
        @media (max-width: 768px) {
            .whatsapp-float {
                width: 50px;
                height: 50px;
                bottom: 15px;
                left: 15px;
                border-radius: 12px;
            }
            
            .whatsapp-float svg {
                width: 20px;
                height: 20px;
            }
        }
    </style>
</body>
</html>
