<?php
require_once 'config/config.php';
require_once 'config/database.php';

// تهيئة اتصال قاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// التحقق من تسجيل الدخول
$isLoggedIn = isLoggedIn();
$currentUser = null;
if ($isLoggedIn) {
    $currentUser = getCurrentUser($conn);
}

// متغيرات الصفحة
$pageTitle = 'م/ حسين سعد - منصة تعليم الرياضيات';
$pageDescription = 'م/ حسين سعد - منصة تعليم الرياضيات التفاعلية: شروحات، تمارين ومسائل بطرق ممتعة وسهلة';

// بدء الـ output buffering لالتقاط المحتوى
ob_start();
?>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container">
            <div class="hero-content">
                <ul class="math-floating" aria-hidden="true">
                    <li>∑</li>
                    <li>π</li>
                    <li>√</li>
                    <li>∞</li>
                    <li>∫</li>
                    <li>Δ</li>
                    <li>θ</li>
                </ul>
                <div class="hero-text">
                    <h1 class="hero-title"><span class="name-initial">م</span><span class="name-rest">/ حسين سعد</span></h1>
                    <div class="equation-badge" aria-hidden="true">
                        <span>a<sup>2</sup> + b<sup>2</sup> = c<sup>2</sup></span>
                        <span>lim<sub>x→0</sub> (sin x / x) = 1</span>
                        <span>Σ 1/n<sup>2</sup> = π<sup>2</sup>/6</span>
                    </div>
                    <p class="hero-subtitle">تعلم الرياضيات بطريقة تفاعلية وممتعة</p>
                    <p class="hero-description">
                        منصة تعليمية متطورة تجمع بين الشرح المبسط والتمارين التفاعلية،
                        حيث تتعلم الرياضيات خطوة بخطوة عبر مسائل وتطبيقات عملية
                    </p>
                    <div class="hero-actions">
                        <?php if (!$isLoggedIn): ?>
                            <a href="register.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-rocket"></i>
                                يلا سجل حسابك
                            </a>
                        <?php else: ?>
                            <a href="dashboard.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-tachometer-alt"></i>
                                ابدأ التعلم
                            </a>
                        <?php endif; ?>
                        <a href="courses.php" class="btn btn-outline btn-lg">
                            <i class="fas fa-play"></i>
                            تصفح الكورسات
                        </a>
                    </div>
                </div>
                <div class="hero-image">
                    <div class="master-image">
                        <img src="assets/image/final.jpg" alt="الأستاذ حسين سعد" class="master-img" loading="eager" decoding="async" fetchpriority="high">
                        <!-- <div class="master-info">
                                <h3>الأستاذ حسين سعد</h3>
                                <p>خبير الرياضيات ومؤسس المنصة</p>
                        </div> -->
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">مميزات المنصة</span>
                <h2 class="section-title">لماذا تختار منصتنا؟</h2>
                <p class="section-subtitle">نقدم لك أفضل تجربة تعليمية في مجال الرياضيات</p>
                <div class="decorative-line">
                    <div class="line-segment"></div>
                    <div class="line-center">
                        <i class="fas fa-flask"></i>
                    </div>
                    <div class="line-segment"></div>
                </div>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3 class="feature-title">وفر وقتك وذاكر</h3>
                    <p class="feature-description">خطط دراسية مركزة وفيديوهات قصيرة عشان تخلص المنهج بأقل وقت.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <h3 class="feature-title">اتفرج أي وقت</h3>
                    <p class="feature-description">شاهد الدروس بدون قيود زمنية على الموبايل أو الكمبيوتر 24/7.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <h3 class="feature-title">امتحانات و متابعة دورية</h3>
                    <p class="feature-description">اختبارات تقييمية وتقارير تقدم تلقائية عشان تتابع مستواك باستمرار.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Grades Section -->
    <section class="grades-section" id="grades">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">المراحل الدراسية</span>
                <h2 class="section-title">اختر مستواك الدراسي</h2>
                <p class="section-subtitle">محتوى رياضيات متدرج حسب المرحلة الدراسية</p>
                <div class="decorative-line">
                    <div class="line-segment"></div>
                    <div class="line-center">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="line-segment"></div>
                </div>
            </div>

            <div class="grades-grid">
                <!-- الصف الأول الثانوي -->
                <div class="grade-card">
                    <div class="grade-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3 class="grade-title">الصف الأول الثانوي</h3>
                    <p class="grade-description">
                        أساسيات الرياضيات والجبر مع الهندسة التحليلية والتفاضل البسيط
                    </p>
                    <div class="grade-topics">
                        <span class="topic-tag">الجبر الأساسي</span>
                        <span class="topic-tag">الهندسة التحليلية</span>
                        <span class="topic-tag">التفاضل البسيط</span>
                        <span class="topic-tag">الدوال الخطية</span>
                    </div>
                    <a href="courses.php?grade=first_secondary" class="btn btn-primary">
                        ابدأ التعلم
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>

                <!-- الصف الثاني الثانوي -->
                <div class="grade-card">
                    <div class="grade-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h3 class="grade-title">الصف الثاني الثانوي</h3>
                    <p class="grade-description">
                        تطوير المهارات في التفاضل والتكامل مع الهندسة الفراغية والمتجهات
                    </p>
                    <div class="grade-topics">
                        <span class="topic-tag">التفاضل المتقدم</span>
                        <span class="topic-tag">التكامل</span>
                        <span class="topic-tag">الهندسة الفراغية</span>
                        <span class="topic-tag">المتجهات</span>
                    </div>
                    <a href="courses.php?grade=second_secondary" class="btn btn-primary">
                        ابدأ التعلم
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>

                <!-- الصف الثالث الثانوي -->
                <div class="grade-card">
                    <div class="grade-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <h3 class="grade-title">الصف الثالث الثانوي</h3>
                    <p class="grade-description">
                        المرحلة النهائية مع التركيز على التحضير للجامعة وحل المسائل المعقدة
                    </p>
                    <div class="grade-topics">
                        <span class="topic-tag">التفاضل والتكامل المتقدم</span>
                        <span class="topic-tag">الاحتمالات والإحصاء</span>
                        <span class="topic-tag">الدوال المثلثية</span>
                        <span class="topic-tag">التحليل الرياضي</span>
                    </div>
                    <a href="courses.php?grade=third_secondary" class="btn btn-primary">
                        ابدأ التعلم
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

 

	<!-- Footer -->
    <?php include_once 'footer.php'; ?>

<?php
// التقاط المحتوى وإرساله للهيدر الموحد
$pageContent = ob_get_clean();

// تضمين الهيدر الموحد
include 'includes/header.php';
?>
