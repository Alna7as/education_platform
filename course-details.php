<?php
/**
 * صفحة تفاصيل الكورس (عامة) - للعرض بدون شرط تسجيل الدخول
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// الحصول على معرف الكورس
$courseId = $_GET['id'] ?? null;
if (!$courseId || !is_numeric($courseId)) {
    header('Location: courses.php');
    exit();
}

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

try {
    // معلومات الكورس
    $course = fetchOne("SELECT * FROM courses WHERE id = ? AND is_active = 1", [$courseId]);
    if (!$course) {
        header('Location: courses.php');
        exit();
    }

    // دروس الكورس
    $lessons = fetchAll(
        "SELECT * FROM lessons WHERE course_id = ? AND is_active = 1 ORDER BY order_number ASC",
        [$courseId]
    );

    // اختبارات الكورس
    $quizzes = fetchAll(
        "SELECT id, title, time_limit FROM quizzes WHERE course_id = ? AND is_active = 1 ORDER BY id DESC",
        [$courseId]
    );

    // حالة التسجيل للمستخدم (إن وجد)
    $isEnrolled = false;
    if (isLoggedIn()) {
        $isEnrolled = isUserEnrolled($conn, $_SESSION['user_id'], $courseId);
        $currentUser = getCurrentUser($conn);
    }
} catch (Exception $e) {
    error_log("خطأ في تحميل الكورس: " . $e->getMessage());
    header('Location: courses.php');
    exit();
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title'] ?? ''); ?> - تفاصيل الكورس</title>

    <meta name="description" content="<?php echo htmlspecialchars($course['title'] ?? ''); ?> - تفاصيل الكورس">
    <meta name="author" content="مستر حسين سعد">

    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="assets/css/course-page.css">
    <link rel="stylesheet" href="student-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Page layout */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 16px 80px;
        }

        .course-hero {
            background: linear-gradient(180deg, rgba(108, 99, 255, 0.06), transparent);
            border: 1px solid rgba(108, 99, 255, 0.12);
            border-radius: 20px;
            padding: 28px;
            margin-bottom: 24px;
        }

        .course-hero-content {
            display: grid;
            grid-template-columns: 1.6fr 0.8fr;
            gap: 28px;
        }

        .course-info h1 {
            color: var(--text-primary, #111827);
            margin: 0 0 12px;
            font-weight: 800;
            letter-spacing: .2px;
        }

        .course-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 14px;
            margin: 12px 0 18px;
        }

        .course-meta .meta-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 12px;
            background: var(--bg-elevated, rgba(255,255,255,.7));
            border: 1px solid var(--border-color, rgba(108, 99, 255, 0.12));
            color: var(--text-secondary, #374151);
            backdrop-filter: blur(6px);
        }

        .course-actions {
            display: flex;
            gap: 12px;
            margin-top: 8px;
        }

        .btn-enroll {
            background: linear-gradient(135deg, #6C63FF 0%, #F59E0B 100%);
            color: #fff;
            padding: 12px 20px;
            border-radius: 14px;
            border: none;
            font-weight: 800;
            letter-spacing: .3px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 20px rgba(108, 99, 255, .25);
            cursor: pointer;
            text-decoration: none;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .btn-enroll:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(108, 99, 255, .35); }
        .btn-enroll:active { transform: translateY(0); }

        .course-sidebar {
            background: var(--bg-elevated, rgba(255,255,255,.7));
            border: 1px solid var(--border-color, rgba(108, 99, 255, 0.12));
            border-radius: 16px;
            padding: 18px;
            height: max-content;
        }

        .course-price {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-primary, #111827);
            background: linear-gradient(90deg, rgba(108, 99, 255, .08), rgba(245, 158, 11, .08));
            border: 1px solid rgba(108, 99, 255, 0.14);
            border-radius: 12px;
            padding: 10px 14px;
            text-align: center;
            margin-bottom: 14px;
        }
        .course-price.free { color: #10B981; }

        .course-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .stat-item { text-align: center; background: var(--bg-elevated, rgba(255,255,255,.6)); border: 1px solid var(--border-color, rgba(108, 99, 255, 0.1)); border-radius: 12px; padding: 12px; }
        .stat-number { font-size: 1.2rem; font-weight: 800; color: var(--text-primary, #111827); }
        .stat-label { color: var(--text-muted, #6B7280); font-weight: 600; }

        .content-section {
            background: var(--bg-elevated, rgba(255,255,255,.7));
            border: 1px solid var(--border-color, rgba(108, 99, 255, 0.12));
            border-radius: 16px;
            padding: 20px;
            margin: 16px 0;
        }

        .section-title { color: var(--text-primary, #111827); margin: 0 0 14px; font-weight: 800; letter-spacing: .2px; display: flex; align-items: center; gap: 10px; }

        .lessons-list { display: flex; flex-direction: column; gap: 10px; }
        .lesson-item { display: grid; grid-template-columns: 48px 1fr 140px; align-items: center; gap: 12px; padding: 12px; border-radius: 12px; border: 1px solid var(--border-color, rgba(108, 99, 255, 0.12)); background: var(--bg-card, rgba(255,255,255,.6)); }
        .lesson-item.clickable { cursor: pointer; }
        .lesson-item:hover { box-shadow: 0 6px 14px rgba(108,99,255,.08); transform: translateY(-1px); transition: .15s ease; }
        .lesson-number { width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center; border-radius: 12px; background: linear-gradient(135deg, rgba(108, 99, 255, .12), rgba(245, 158, 11, .12)); font-weight: 800; color: var(--text-primary, #111827); }
        .lesson-title { font-weight: 700; color: var(--text-primary, #111827); }
        .lesson-duration { color: var(--text-muted, #6B7280); font-weight: 600; }
        .lesson-status { justify-self: end; font-weight: 700; }
        .lesson-status.status-available { color: #10B981; }
        .lesson-status.status-locked { color: #EF4444; }

        /* Dark theme tweaks (in case variables are not set) */
        html[data-theme='dark'] .course-hero,
        html[data-theme='dark'] .content-section,
        html[data-theme='dark'] .course-sidebar,
        html[data-theme='dark'] .lesson-item {
            background: rgba(17, 24, 39, 0.6);
            border-color: rgba(108, 99, 255, 0.18);
        }
        html[data-theme='dark'] .course-meta .meta-item { background: rgba(31, 41, 55, 0.6); color: #e5e7eb; }
        html[data-theme='dark'] .section-title,
        html[data-theme='dark'] .course-info h1,
        html[data-theme='dark'] .lesson-title,
        html[data-theme='dark'] .stat-number { color: #F9FAFB; }
        html[data-theme='dark'] .lesson-duration,
        html[data-theme='dark'] .stat-label { color: #9CA3AF; }

        /* Responsive */
        @media (max-width: 992px) {
            .course-hero-content { grid-template-columns: 1fr; }
            .course-sidebar { order: -1; }
        }
        @media (max-width: 640px) {
            .lesson-item { grid-template-columns: 40px 1fr 110px; }
            .lesson-number { width: 40px; height: 40px; }
            .btn-enroll { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <!-- Lightweight Public Header (no login required) -->
    <header class="site-header" style="position: sticky; top: 0; z-index: 100; background: var(--bg-elevated, rgba(255,255,255,.9)); backdrop-filter: blur(8px); border-bottom: 1px solid var(--border-color, rgba(108,99,255,.12));">
        <div style="max-width:1200px;margin:0 auto;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
            <a href="index.php" style="display:inline-flex;align-items:center;gap:10px;text-decoration:none;">
                <img src="assets/image/alnahas.png" alt="الشعار" style="width:36px;height:36px;border-radius:8px;object-fit:cover;">
                <span style="font-weight:800;color:#6C63FF;letter-spacing:.2px;">منصة الخبير</span>
            </a>
            <nav style="display:flex;align-items:center;gap:10px;">
                <a href="courses.php" class="nav-link" style="text-decoration:none;padding:8px 12px;border-radius:10px;color:var(--text-secondary,#374151);background:var(--bg-card,rgba(255,255,255,.7));border:1px solid var(--border-color,rgba(108,99,255,.12));">الكورسات</a>
                <a href="cart.php" class="nav-link" style="text-decoration:none;padding:8px 12px;border-radius:10px;color:var(--text-secondary,#374151);background:var(--bg-card,rgba(255,255,255,.7));border:1px solid var(--border-color,rgba(108,99,255,.12));">السلة</a>
                <button id="themeToggle" data-theme-toggle aria-label="تبديل الوضع" style="padding:8px 12px;border-radius:10px;border:1px solid var(--border-color,rgba(108,99,255,.12));background:linear-gradient(135deg,#6C63FF,#F59E0B);color:#fff;font-weight:700;cursor:pointer;">
                    تبديل المظهر
                </button>
            </nav>
        </div>
    </header>

    <div class="main-content">
        <!-- Hero -->
        <section class="course-hero">
            <div class="course-hero-content">
                <div class="course-info">
                    <h1><?php echo htmlspecialchars($course['title'] ?? ''); ?></h1>
                    <p style="font-size: 1.2rem; margin-bottom: 1.5rem; opacity: 0.9;">
                        <?php echo htmlspecialchars($course['description'] ?? ''); ?>
                    </p>

                    <div class="course-meta">
                        <div class="meta-item">
                            <i class="fas fa-clock"></i>
                            <span><?php echo $course['duration']; ?> ساعة</span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-play-circle"></i>
                            <span><?php echo $course['lessons_count'] ?? count($lessons); ?> درس</span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-layer-group"></i>
                            <span><?php echo htmlspecialchars($course['education_level'] ?? 'غير محدد'); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-tag"></i>
                            <span><?php echo htmlspecialchars($course['category'] ?? ''); ?></span>
                        </div>
                    </div>

                    <div class="course-actions">
                        <?php if ($isEnrolled && !empty($lessons)): ?>
                            <a href="lesson.php?id=<?php echo $lessons[0]['id']; ?>" class="btn-enroll">
                                <i class="fas fa-play"></i>
                                متابعة التعلم
                            </a>
                        <?php else: ?>
                            <?php if (isLoggedIn()): ?>
                                <?php if (($course['price'] ?? 0) > 0): ?>
                                    <button type="button" onclick="addToCart(<?php echo (int)$courseId; ?>)" class="btn-enroll" id="addToCartBtn">
                                        <i class="fas fa-shopping-cart"></i>
                                        إضافة للسلة
                                    </button>
                                <?php else: ?>
                                    <form method="POST" action="course.php?id=<?php echo (int)$courseId; ?>" style="display: inline;">
                                        <button type="submit" name="enroll_now" class="btn-enroll">
                                            <i class="fas fa-user-plus"></i>
                                            تسجيل مجاني
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" class="btn-enroll">
                                    <i class="fas fa-sign-in-alt"></i>
                                    سجّل الدخول للاشتراك
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="course-sidebar">
                    <div class="course-price <?php echo ($course['price'] ?? 0) > 0 ? '' : 'free'; ?>">
                        <?php echo ($course['price'] ?? 0) > 0 ? number_format($course['price']) . ' ج.م' : 'مجاني'; ?>
                    </div>
                    <div class="course-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $course['duration']; ?></div>
                            <div class="stat-label">ساعة</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo count($lessons); ?></div>
                            <div class="stat-label">درس</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Description -->
        <div class="content-section">
            <h2 class="section-title"><i class="fas fa-info-circle"></i> وصف الكورس</h2>
            <p style="line-height: 1.8; color: var(--text-primary); font-size: 1.1rem;">
                <?php echo nl2br(htmlspecialchars($course['description'] ?? '')); ?>
            </p>
        </div>

        <!-- Lessons (مقفل لغير المشتركين) -->
        <div class="content-section">
            <h2 class="section-title"><i class="fas fa-list"></i> محتوى الكورس</h2>
            <?php if (!empty($lessons)): ?>
                <?php if (!$isEnrolled): ?>
                    <div style="background: linear-gradient(135deg, rgba(255, 193, 7, 0.1) 0%, rgba(255, 152, 0, 0.1) 100%); border: 2px solid rgba(255, 193, 7, 0.3); border-radius: 20px; padding: 2rem; margin-bottom: 2rem; text-align: center;">
                        <i class="fas fa-info-circle" style="font-size: 2rem; color: #ff9800; margin-bottom: 1rem;"></i>
                        <h3 style="color: #e65100; margin-bottom: 1rem;">اشترك في الكورس للوصول إلى جميع الدروس</h3>
                        <p style="color: #bf360c; margin: 0;">يجب عليك الاشتراك في هذا الكورس أولاً للوصول إلى محتوى الدروس</p>
                    </div>
                <?php endif; ?>
                <div class="lessons-list">
                    <?php foreach ($lessons as $index => $lesson): ?>
                        <div class="lesson-item <?php echo $isEnrolled ? 'clickable' : ''; ?>" <?php echo $isEnrolled ? 'onclick="window.location.href=\'lesson.php?id=' . $lesson['id'] . '\'"' : ''; ?>>
                            <div class="lesson-number"><?php echo $index + 1; ?></div>
                            <div class="lesson-info">
                                <div class="lesson-title"><?php echo htmlspecialchars($lesson['title']); ?></div>
                                <div class="lesson-duration"><i class="fas fa-clock"></i> <?php echo $lesson['duration'] ?? '30'; ?> دقيقة</div>
                            </div>
                            <div class="lesson-status <?php echo $isEnrolled ? 'status-available' : 'status-locked'; ?>">
                                <?php if ($isEnrolled): ?>
                                    <i class="fas fa-play"></i> متاح
                                <?php else: ?>
                                    <i class="fas fa-lock"></i> مقفل
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; color: var(--text-muted);">
                    <i class="fas fa-book" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <h3>لا توجد دروس متاحة حالياً</h3>
                    <p>سيتم إضافة الدروس قريباً</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quizzes (روابط تبدأ إذا كان مسجلاً) -->
        <div class="content-section">
            <h2 class="section-title"><i class="fas fa-clipboard-check"></i> اختبارات الكورس</h2>
            <?php if (!empty($quizzes)): ?>
                <div class="lessons-list">
                    <?php foreach ($quizzes as $index => $quiz): ?>
                        <div class="lesson-item">
                            <div class="lesson-number"><?php echo $index + 1; ?></div>
                            <div class="lesson-info">
                                <div class="lesson-title"><?php echo htmlspecialchars($quiz['title']); ?></div>
                                <div class="lesson-duration"><i class="fas fa-hourglass-half"></i> <?php echo (int)$quiz['time_limit']; ?> دقيقة</div>
                            </div>
                            <div class="lesson-status <?php echo $isEnrolled ? 'status-available' : 'status-locked'; ?>">
                                <?php if ($isEnrolled): ?>
                                    <a href="take_quiz.php?quiz_id=<?php echo (int)$quiz['id']; ?>" class="btn-enroll" style="text-decoration:none;display:inline-flex;align-items:center;gap:.5rem;">
                                        <i class="fas fa-play"></i>
                                        بدء الاختبار
                                    </a>
                                <?php else: ?>
                                    <span style="display:inline-flex;align-items:center;gap:.5rem;opacity:.8;">
                                        <i class="fas fa-lock"></i>
                                        اشترك للوصول
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    <i class="fas fa-clipboard-list" style="font-size: 2rem; margin-bottom: .5rem;"></i>
                    <div>لا توجد اختبارات متاحة حالياً</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="student-dashboard.js"></script>
    <script src="theme.js" defer></script>
    <script>
        // Add to cart function (للأعضاء المسجلين فقط)
        function addToCart(courseId) {
            const button = document.getElementById('addToCartBtn');
            if (!button) return;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإضافة...';
            button.disabled = true;
            fetch('ajax/add_to_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ course_id: courseId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    button.innerHTML = '<i class="fas fa-check"></i> في السلة';
                    button.style.background = 'var(--gradient-success)';
                } else {
                    button.innerHTML = originalText;
                    button.disabled = false;
                    alert(data.error || 'تعذر إضافة الكورس للسلة');
                }
            })
            .catch(() => {
                button.innerHTML = originalText;
                button.disabled = false;
                alert('حدث خطأ في الاتصال');
            });
        }
    </script>
</body>
</html>


