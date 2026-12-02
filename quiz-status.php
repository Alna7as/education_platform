<?php
require_once 'config/config.php';
require_once 'includes/functions.php';

requireStudent();

$database = new Database();
$conn = $database->getConnection();

// جلب جميع محاولات الاختبارات للطالب الحالي
$stmt = $conn->prepare("SELECT qa.*, q.title AS quiz_title, q.course_id, c.title AS course_title
                        FROM quiz_attempts qa
                        JOIN quizzes q ON q.id = qa.quiz_id
                        JOIN courses c ON c.id = q.course_id
                        WHERE qa.user_id = ?
                        ORDER BY qa.completed_at DESC, qa.started_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$attempts = $stmt->fetchAll();

// دالة لحساب عدد الأسئلة المقالية غير المصححة لمحاولة معينة
function getPendingEssayCount(PDO $conn, int $attemptId): int {
    try {
        $s = $conn->prepare("SELECT COUNT(*) AS cnt
                             FROM student_quiz_answers sqa
                             JOIN quiz_questions qq ON qq.id = sqa.question_id
                             WHERE sqa.attempt_id = ? AND COALESCE(qq.type, qq.question_type) = 'essay' AND sqa.is_correct IS NULL");
        $s->execute([$attemptId]);
        return intval($s->fetch()['cnt'] ?? 0);
    } catch (Exception $e) {
        return 0;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حالة امتحاناتي</title>
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            --header-bg: rgba(255, 255, 255, 0.95);
            --border-color: rgba(0, 0, 0, 0.1);
            --surface: #f6f7f9;
            --gradient-primary: linear-gradient(135deg, #6C63FF, #8B5CF6);
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --card-bg: rgba(255, 255, 255, 0.9);
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --danger-color: #ef4444;
        }
        
        .container { 
            max-width: 1200px; 
            margin: 2rem auto; 
            padding: 0 1rem; 
        }
        
        .page-title { 
            font-size: 2.5rem; 
            font-weight: 900; 
            color: #fff; 
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .subtitle { 
            color: rgba(255,255,255,0.9); 
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }
        
        .cards { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); 
            gap: 1.5rem; 
        }
        
        .card { 
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px; 
            padding: 1.5rem; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            display: flex; 
            flex-direction: column; 
            gap: 1rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
        }
        
        .badge { 
            display: inline-flex; 
            align-items: center; 
            gap: 0.5rem; 
            font-size: 0.85rem; 
            padding: 0.4rem 0.8rem; 
            border-radius: 50px;
            font-weight: 600;
        }
        
        .badge.review { 
            background: linear-gradient(135deg, #ff9a56, #ff6b6b);
            color: #fff;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }
        
        .badge.done { 
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            color: #fff;
            box-shadow: 0 4px 15px rgba(68, 160, 141, 0.3);
        }
        
        .score { 
            font-size: 2.2rem; 
            font-weight: 900; 
            background: linear-gradient(135deg, #6C63FF, #8B5CF6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .kv { 
            color: #6b7280; 
            font-size: 0.95rem;
            line-height: 1.4;
        }
        
        .row { 
            display: flex; 
            align-items: center; 
            justify-content: space-between; 
            gap: 1rem; 
        }
        
        .muted { 
            color: #6b7280; 
            font-size: 0.9rem;
        }
        
        .actions { 
            display: flex; 
            gap: 0.75rem; 
            margin-top: auto;
        }
        
        .btn { 
            text-decoration: none; 
            padding: 0.75rem 1.2rem; 
            border-radius: 12px; 
            font-weight: 600; 
            font-size: 0.9rem; 
            display: inline-flex; 
            align-items: center; 
            gap: 0.5rem;
            transition: all 0.3s ease;
            flex: 1;
            justify-content: center;
        }
        
        .btn-primary { 
            background: linear-gradient(135deg, #6C63FF, #8B5CF6);
            color: #fff;
            box-shadow: 0 4px 15px rgba(108, 99, 255, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 99, 255, 0.4);
        }
        
        .btn-outline { 
            background: rgba(255,255,255,0.8);
            color: #374151; 
            border: 2px solid #e5e7eb;
        }
        
        .btn-outline:hover {
            background: rgba(255,255,255,1);
            transform: translateY(-2px);
        }
        
        .quiz-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.3rem;
        }
        
        .course-name {
            color: #6b7280;
            font-size: 0.95rem;
            background: rgba(108, 99, 255, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            display: inline-block;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1rem 0;
        }
        
        .stat-item {
            background: rgba(108, 99, 255, 0.05);
            padding: 1rem;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: #6C63FF;
            margin-bottom: 0.2rem;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        .time-info {
            background: rgba(255,255,255,0.5);
            padding: 0.8rem;
            border-radius: 10px;
            border-right: 4px solid #6C63FF;
        }
        
        /* Sidebar Integration */
        .with-sidebar {
            transition: margin-right 0.3s ease;
        }
        
        @media (min-width: 769px) {
            .with-sidebar { 
                margin-right: 340px; 
            }
            
            /* Ensure sidebar is always visible on desktop */
            .student-sidebar {
                transform: translateX(0) !important;
            }
            
            .sidebar-overlay {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .with-sidebar { 
                margin-right: 0; 
            }
            
            .cards {
                grid-template-columns: 1fr;
            }
            .page-title {
                font-size: 2rem;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            /* Hide sidebar by default on mobile */
            .student-sidebar {
                transform: translateX(100%);
            }
            
            .student-sidebar.open {
                transform: translateX(0);
            }
        }
        
        /* Ensure sidebar styles are properly applied */
        .student-sidebar {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            width: 320px !important;
            height: 100vh !important;
            z-index: 999 !important;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            background: rgba(255,255,255,0.9);
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }
        
        .empty-icon {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
    </style>
    </head>
<body>
    <?php include 'includes/student-header.php'; ?>
    <?php include 'includes/student-sidebar.php'; ?>
    <br><br><br>
    <main class="container with-sidebar">
        <div class="page-title">حالة امتحاناتي</div>
        <div class="subtitle">يمكنك متابعة حالة كل امتحان ومعرفة درجتك الحالية وهل توجد أسئلة قيد المراجعة.</div>

        <div class="cards">
            <?php if (!$attempts): ?>
                <div class="empty-state">
                    <div class="empty-icon">📝</div>
                    <h3 style="color: #374151; margin-bottom: 0.5rem;">لا توجد امتحانات بعد</h3>
                    <p style="color: #6b7280; margin-bottom: 1.5rem;">ابدأ بحل الامتحانات لترى النتائج هنا</p>
                    <a href="courses.php" class="btn btn-primary">
                        <i class="fas fa-graduation-cap"></i> تصفح الدورات
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($attempts as $attempt): ?>
                    <?php $pending = getPendingEssayCount($conn, intval($attempt['id'])); ?>
                    <div class="card">
                        <!-- Header -->
                        <div class="row">
                            <div>
                                <div class="quiz-title"><?php echo htmlspecialchars($attempt['quiz_title']); ?></div>
                                <div class="course-name"><?php echo htmlspecialchars($attempt['course_title']); ?></div>
                            </div>
                            <?php if ($pending > 0): ?>
                                <span class="badge review"><i class="fas fa-hourglass-half"></i> قيد المراجعة</span>
                            <?php else: ?>
                                <span class="badge done"><i class="fas fa-check-circle"></i> مكتمل</span>
                            <?php endif; ?>
                        </div>

                        <!-- Score Section -->
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo number_format((float)$attempt['score'], 1); ?>%</div>
                                <div class="stat-label">
                                    <?php if ($pending > 0): ?>
                                        درجة مؤقتة
                                    <?php else: ?>
                                        الدرجة النهائية
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo intval($attempt['correct_answers']); ?>/<?php echo intval($attempt['total_questions']); ?></div>
                                <div class="stat-label">إجابات صحيحة</div>
                            </div>
                        </div>

                        <!-- Additional Info -->
                        <?php if ($pending > 0): ?>
                            <div style="background: rgba(255, 193, 7, 0.1); padding: 0.8rem; border-radius: 10px; border-right: 4px solid #ffc107;">
                                <div style="color: #856404; font-size: 0.9rem; font-weight: 600;">
                                    <i class="fas fa-clock" style="margin-left: 0.5rem;"></i>
                                    بانتظار تصحيح <?php echo $pending; ?> سؤال مقالي
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Time Info -->
                        <div class="time-info">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <i class="fas fa-stopwatch" style="color: #6C63FF; margin-left: 0.5rem;"></i>
                                    <strong>الزمن المستغرق:</strong>
                                </div>
                                <div style="font-weight: 700; color: #6C63FF;">
                                    <?php echo floor(intval($attempt['time_taken'])/60); ?>:<?php echo str_pad(intval($attempt['time_taken'])%60, 2, '0', STR_PAD_LEFT); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Date Info -->
                        <div class="muted" style="font-size: 0.85rem;">
                            <i class="fas fa-calendar-alt" style="margin-left: 0.5rem;"></i>
                            بدأ: <?php echo htmlspecialchars($attempt['started_at'] ?? '-'); ?>
                            <?php if (!empty($attempt['completed_at'])): ?>
                                • اكتمل: <?php echo htmlspecialchars($attempt['completed_at']); ?>
                            <?php endif; ?>
                        </div>

                        <!-- Actions -->
                        <div class="actions">
                            <a class="btn btn-primary" href="take_quiz.php?quiz_id=<?php echo intval($attempt['quiz_id']); ?>">
                                <i class="fas fa-eye"></i> عرض الامتحان
                            </a>
                            <a class="btn btn-outline" href="dashboard.php">
                                <i class="fas fa-home"></i> لوحة التحكم
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    <script>
    (function(){
        // تفعيل الرابط النشط في الـ sidebar
        var link = document.querySelector('.nav-link[data-section="quiz-status"]');
        if (link) { 
            link.classList.add('active'); 
        }
        
        // التأكد من أن الـ sidebar يعمل بشكل صحيح
        document.addEventListener('DOMContentLoaded', function() {
            // إضافة class للـ sidebar لضمان ظهوره
            var sidebar = document.getElementById('appSidebar');
            if (sidebar) {
                sidebar.classList.add('open');
                
                // على الشاشات الكبيرة، تأكد من أن الـ sidebar مرئي
                if (window.innerWidth > 768) {
                    sidebar.style.transform = 'translateX(0)';
                }
            }
            
            // معالجة إغلاق/فتح الـ sidebar على الهواتف
            var sidebarToggle = document.getElementById('sidebarToggle');
            var sidebarOverlay = document.getElementById('sidebarOverlay');
            var sidebarClose = document.getElementById('sidebarClose');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('open');
                    sidebarOverlay.classList.toggle('active');
                    document.body.classList.toggle('sidebar-open');
                });
            }
            
            if (sidebarClose) {
                sidebarClose.addEventListener('click', function() {
                    sidebar.classList.remove('open');
                    sidebarOverlay.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                });
            }
            
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    sidebar.classList.remove('open');
                    sidebarOverlay.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                });
            }
            
            // معالجة تغيير حجم الشاشة
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.add('open');
                    sidebarOverlay.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                }
            });
        });
    })();
    </script>
</body>
</html>


