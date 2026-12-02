<?php
/**
 * صفحة جميع الحصص - منصة الخبير التعليمية
 * All Lessons Page - Math Expert Platform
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

// الحصول على جميع الكورسات المتاحة
$coursesSql = "SELECT c.*, 
                      COALESCE(u.name, 'مستر حسين سعد') as instructor_name, 
                      COALESCE(u.role, 'مدرس رياضيات') as instructor_role, 
                      NULL as instructor_image,
                      'عام' as category,
                      COALESCE(c.education_level, 'الثانوية') as education_level,
                      (SELECT COUNT(l.id) 
                       FROM lessons l 
                       WHERE l.course_id = c.id AND l.is_active = 1) AS lessons_count,
                      (SELECT l.id 
                       FROM lessons l 
                       WHERE l.course_id = c.id AND l.is_active = 1 
                       ORDER BY l.order_number ASC, l.id ASC 
                       LIMIT 1) AS first_lesson_id
               FROM courses c 
               LEFT JOIN users u ON c.instructor_id = u.id 
               WHERE c.is_active = 1 
               ORDER BY c.created_at DESC";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->execute();
$allCourses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);

// التحقق من وجود أخطاء في الاستعلام
if ($coursesStmt->errorCode() !== '00000') {
    error_log("خطأ في استعلام الكورسات: " . implode(', ', $coursesStmt->errorInfo()));
    $allCourses = [];
}

// الحصول على الكورسات المسجلة للمستخدم
$enrolledCourses = [];
if (isset($_SESSION['user_id'])) {
    try {
        $enrolledSql = "SELECT course_id FROM enrollments WHERE user_id = :user_id";
        $enrolledStmt = $conn->prepare($enrolledSql);
        $enrolledStmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $enrolledStmt->execute();
        $enrolledCourses = $enrolledStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // التحقق من وجود أخطاء
        if ($enrolledStmt->errorCode() !== '00000') {
            error_log("خطأ في استعلام التسجيلات: " . implode(', ', $enrolledStmt->errorInfo()));
            $enrolledCourses = [];
        }
    } catch (Exception $e) {
        error_log("خطأ في جلب الكورسات المسجلة: " . $e->getMessage());
        $enrolledCourses = [];
    }
}

// تصنيفات ثابتة (لعدم وجود حقل category في جدول الكورسات)
$availableCategories = [
    ['name' => 'عام', 'education_level' => 'الثانوية'],
    ['name' => 'الجبر', 'education_level' => 'الثانوية'],
    ['name' => 'الهندسة', 'education_level' => 'الثانوية'],
    ['name' => 'التفاضل والتكامل', 'education_level' => 'الجامعية'],
    ['name' => 'الإحصاء والاحتمالات', 'education_level' => 'الجامعية']
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دورات الرياضيات - مستر حسين سعد | منصة الخبير للرياضيات</title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="دورات الرياضيات للثانوية العامة مع مستر حسين سعد - منصة الخبير للرياضيات. تعلم الجبر والهندسة والتفاضل والتكامل مع أفضل المدرسين">
    <meta name="keywords" content="دورات رياضيات, مستر حسين سعد, رياضيات للثانوية العامة, منصة الخبير للرياضيات, الجبر, الهندسة, التفاضل والتكامل, مدرس رياضيات">
    <meta name="author" content="مستر حسين سعد">
    <meta name="robots" content="index, follow">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="دورات الرياضيات - مستر حسين سعد | منصة الخبير للرياضيات">
    <meta property="og:description" content="دورات الرياضيات للثانوية العامة مع مستر حسين سعد - منصة الخبير للرياضيات. تعلم الجبر والهندسة والتفاضل والتكامل مع أفضل المدرسين">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    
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
    <meta name="theme-color" content="#8B5CF6">
    
    <!-- Styles -->
    <link rel="stylesheet" href="auth.css">
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="student-dashboard.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Schema.org Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "CollectionPage",
        "name": "دورات الرياضيات - مستر حسين سعد",
        "description": "مجموعة شاملة من دورات الرياضيات للثانوية العامة مع مستر حسين سعد",
        "url": "<?php echo "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>",
        "mainEntity": {
            "@type": "ItemList",
            "name": "دورات الرياضيات",
            "description": "دورات تعليمية في الرياضيات للثانوية العامة",
            "numberOfItems": "<?php echo count($allCourses); ?>",
            "itemListElement": [
                <?php foreach ($allCourses as $index => $course): ?>
                {
                    "@type": "Course",
                    "position": <?php echo $index + 1; ?>,
                    "name": "<?php echo htmlspecialchars($course['title']); ?>",
                    "description": "<?php echo htmlspecialchars(substr($course['description'], 0, 150)); ?>",
                    "provider": {
                        "@type": "Person",
                        "name": "مستر حسين سعد",
                        "jobTitle": "مدرس رياضيات"
                    },
                    "courseMode": "online",
                    "educationalLevel": "الثانوية العامة",
                    "inLanguage": "ar",
                    "offers": {
                        "@type": "Offer",
                        "price": "<?php echo $course['price']; ?>",
                        "priceCurrency": "EGP"
                    }
                }<?php echo $index < count($allCourses) - 1 ? ',' : ''; ?>
                <?php endforeach; ?>
            ]
        }
    }
    </script>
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
                    <span class="greeting">📚 جميع الحصص</span>
                    <span class="user-name">مرحباً <?php echo htmlspecialchars($currentUser['name']); ?>!</span>
                </h1>
                <p class="welcome-subtitle">اكتشف مجموعة متنوعة من الحصص التعليمية في الرياضيات</p>
                <div class="welcome-actions">
                    <button class="btn btn-primary" onclick="filterCourses('all')">
                        <i class="fas fa-list"></i>
                        جميع الحصص
                    </button>
                    <button class="btn btn-outline" onclick="filterCourses('enrolled')">
                        <i class="fas fa-bookmark"></i>
                        حصصي المسجلة
                    </button>
                </div>
            </div>
            <div class="welcome-illustration">
                <div class="illustration-circle">
                    <i class="fas fa-graduation-cap"></i>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section" data-aos="fade-up" data-aos-delay="100">
            <div class="filter-container">
                <div class="filter-group">
                    <label for="categoryFilter">التصنيف:</label>
                    <select id="categoryFilter" onchange="filterByCategory()">
                        <option value="all">جميع التصنيفات</option>
                        <?php foreach ($availableCategories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category['name']); ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="levelFilter">المستوى:</label>
                    <select id="levelFilter" onchange="filterByLevel()">
                        <option value="all">جميع المستويات</option>
                        <option value="الثانوية">الثانوية</option>
                        <option value="الجامعية">الجامعية</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="searchInput">البحث:</label>
                    <input type="text" id="searchInput" placeholder="ابحث عن حصة..." onkeyup="searchCourses()">
                </div>
            </div>
        </div>

        <!-- Courses Grid -->
        <div class="content-grid">
            <div class="content-section courses-section" data-aos="fade-up" data-aos-delay="200">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-graduation-cap"></i>
                        الحصص المتاحة
                    </h2>
                    <div class="courses-count">
                        <span id="coursesCount"><?php echo count($allCourses); ?></span> حصة
                    </div>
                </div>
                
                <?php if (!empty($allCourses)): ?>
                    <div class="courses-grid" id="coursesGrid">
                        <?php foreach ($allCourses as $course): ?>
                            <?php 
                            $isEnrolled = in_array($course['id'], $enrolledCourses);
                            $courseImage = $course['image'] ?? null;
                            $imagePath = 'uploads/courses/' . $courseImage;
                            ?>
                            <div class="course-card" data-category="<?php echo htmlspecialchars($course['category']); ?>" 
                                 data-level="<?php echo htmlspecialchars($course['education_level']); ?>"
                                 data-title="<?php echo htmlspecialchars(strtolower($course['title'])); ?>"
                                 data-description="<?php echo htmlspecialchars(strtolower($course['description'] ?? '')); ?>"
                                 data-instructor="<?php echo htmlspecialchars(strtolower($course['instructor_name'])); ?>"
                                 data-aos="zoom-in" data-aos-delay="<?php echo rand(100, 500); ?>">
                                
                                <div class="course-image">
                                    <?php if (!empty($courseImage) && file_exists($imagePath)): ?>
                                        <img src="<?php echo htmlspecialchars($imagePath); ?>" 
                                             alt="<?php echo htmlspecialchars($course['title']); ?>" 
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="default-course-image">
                                            <i class="fas fa-book"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="course-overlay">
                                        <?php if ($isEnrolled): ?>
                                            <a href="<?php echo !empty($course['first_lesson_id']) ? 'lesson.php?id=' . intval($course['first_lesson_id']) : 'course.php?id=' . intval($course['id']); ?>" class="continue-btn">
                                                <i class="fas fa-play"></i>
                                                متابعة
                                            </a>
                                        <?php else: ?>
                                            <button class="enroll-btn" onclick="enrollCourse(<?php echo htmlspecialchars($course['id']); ?>)">
                                                <i class="fas fa-plus"></i>
                                                تسجيل
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="course-badge">
                                        <?php if ($isEnrolled): ?>
                                            <span class="badge enrolled">مسجل</span>
                                        <?php else: ?>
                                            <span class="badge available">متاح</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="course-content">
                                    <div class="course-header">
                                        <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                        <div class="course-price">
                                            <?php if ($course['price'] > 0): ?>
                                                <span class="price"><?php echo number_format($course['price']); ?> ج.م</span>
                                            <?php else: ?>
                                                <span class="price free">مجاني</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <p class="course-description">
                                        <?php 
                                        $description = $course['description'] ?? '';
                                        if (strlen($description) > 100) {
                                            echo htmlspecialchars(substr($description, 0, 100)) . '...';
                                        } else {
                                            echo htmlspecialchars($description);
                                        }
                                        ?>
                                    </p>
                                    
                                    <div class="course-meta">
                                        <div class="meta-item">
                                            <i class="fas fa-user"></i>
                                            <span><?php echo htmlspecialchars($course['instructor_name']); ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?php echo !empty($course['duration']) ? htmlspecialchars($course['duration']) : 'غير محدد'; ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-book"></i>
                                            <span><?php echo intval($course['lessons_count']); ?> درس</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-calendar"></i>
                                            <span><?php echo date('Y-m-d', strtotime($course['created_at'])); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="course-footer">
                                        <div class="course-category">
                                            <span class="category-tag"><?php echo htmlspecialchars($course['category']); ?></span>
                                            <span class="level-tag"><?php echo htmlspecialchars($course['education_level']); ?></span>
                                        </div>
                                        
                                        <div class="course-actions">
                                            <a href="course-details.php?id=<?php echo htmlspecialchars($course['id']); ?>" class="btn btn-outline btn-sm" onclick="event.preventDefault(); window.location.href='course-details.php?id=<?php echo intval($course['id']); ?>';">
                                                <i class="fas fa-eye"></i>
                                                عرض التفاصيل
                                            </a>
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
                        <h3>لا توجد حصص متاحة حالياً</h3>
                        <p>سيتم إضافة حصص جديدة قريباً. تأكد من تسجيل الدخول بشكل صحيح.</p>
                        <div class="empty-actions">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-home"></i>
                                العودة للرئيسية
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="student-dashboard.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

        // Filter functions
        function filterCourses(type) {
            const cards = document.querySelectorAll('.course-card');
            const countElement = document.getElementById('coursesCount');
            let visibleCount = 0;

            cards.forEach(card => {
                const isEnrolled = card.querySelector('.badge.enrolled');
                
                if (type === 'all') {
                    card.style.display = 'block';
                    visibleCount++;
                } else if (type === 'enrolled' && isEnrolled) {
                    card.style.display = 'block';
                    visibleCount++;
                } else if (type === 'enrolled' && !isEnrolled) {
                    card.style.display = 'none';
                }
            });

            countElement.textContent = visibleCount;
        }

        function filterByCategory() {
            const category = document.getElementById('categoryFilter').value;
            const cards = document.querySelectorAll('.course-card');
            const countElement = document.getElementById('coursesCount');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardCategory = card.getAttribute('data-category');
                
                if (category === 'all' || cardCategory === category || cardCategory === 'عام') {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            countElement.textContent = visibleCount;
        }

        function filterByLevel() {
            const level = document.getElementById('levelFilter').value;
            const cards = document.querySelectorAll('.course-card');
            const countElement = document.getElementById('coursesCount');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardLevel = card.getAttribute('data-level');
                
                if (level === 'all' || cardLevel === level) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            countElement.textContent = visibleCount;
        }

        function searchCourses() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.course-card');
            const countElement = document.getElementById('coursesCount');
            let visibleCount = 0;

            cards.forEach(card => {
                const title = card.getAttribute('data-title');
                const description = card.getAttribute('data-description');
                const instructor = card.getAttribute('data-instructor');
                
                if (title.includes(searchTerm) || 
                    description.includes(searchTerm) || 
                    instructor.includes(searchTerm)) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            countElement.textContent = visibleCount;
        }

        function enrollCourse(courseId) {
            // التحقق من صحة معرف الكورس
            if (!courseId || isNaN(courseId)) {
                showNotification('معرف الكورس غير صحيح', 'error');
                return;
            }

            // إضافة إلى سلة التسوق
            fetch('ajax/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    course_id: parseInt(courseId)
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('خطأ في الاستجابة');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showNotification('تم إضافة الحصة إلى سلة التسوق', 'success');
                    // تحديث حالة الزر
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification(data.error || 'حدث خطأ أثناء الإضافة', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('حدث خطأ في الاتصال', 'error');
            });
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => notification.classList.add('show'), 100);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Ensure details link navigates without being blocked by card click handlers
        document.addEventListener('DOMContentLoaded', function() {
            const detailLinks = document.querySelectorAll('.course-actions a');
            detailLinks.forEach(function(link) {
                link.addEventListener('click', function(e) {
                    // Prevent parent .course-card click handlers from interfering
                    e.stopPropagation();
                    // Force navigation to details page even if other handlers call preventDefault
                    e.preventDefault();
                    window.location.assign(this.href);
                });
            });
        });
    </script>

    <!-- Additional Styles -->
    <style>
        /* Filter Section */
        .filter-section {
            margin-bottom: 2rem;
        }

        .filter-container {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(139, 92, 246, 0.1);
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.1);
            display: flex;
            gap: 2rem;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            min-width: 200px;
        }

        .filter-group label {
            color: #1F2937;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .filter-group select,
        .filter-group input {
            padding: 0.75rem 1rem;
            border: 2px solid rgba(139, 92, 246, 0.1);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #8B5CF6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
        }

        /* Course Cards */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2.5rem;
            margin-top: 2rem;
            padding: 1rem 0;
        }

        .course-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(248, 250, 252, 0.9));
            backdrop-filter: blur(15px);
            border-radius: 24px;
            overflow: hidden;
            border: 2px solid rgba(139, 92, 246, 0.08);
            box-shadow: 
                0 8px 32px rgba(139, 92, 246, 0.08),
                0 2px 8px rgba(0, 0, 0, 0.04),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            transform: translateY(0);
        }

        .course-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #8B5CF6, #F59E0B, #8B5CF6);
            background-size: 200% 100%;
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { background-position: 200% 0; }
            50% { background-position: -200% 0; }
        }

        .course-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.15),
                0 8px 16px rgba(0, 0, 0, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.9);
            border-color: rgba(139, 92, 246, 0.2);
        }

        .course-image {
            position: relative;
            height: 220px;
            overflow: hidden;
            border-radius: 20px 20px 0 0;
        }

        .course-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            filter: brightness(0.95) saturate(1.1);
        }

        .course-card:hover .course-image img {
            transform: scale(1.08);
            filter: brightness(1) saturate(1.2);
        }

        .default-course-image {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #8B5CF6 0%, #F59E0B 50%, #8B5CF6 100%);
            background-size: 200% 200%;
            animation: gradientShift 4s ease infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3.5rem;
            position: relative;
        }

        .default-course-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at center, rgba(255,255,255,0.1) 0%, transparent 70%);
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .course-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .course-card:hover .course-overlay {
            opacity: 1;
        }

        .continue-btn,
        .enroll-btn {
            background: linear-gradient(135deg, #8B5CF6 0%, #F59E0B 100%);
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
        }

        .continue-btn::before,
        .enroll-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .continue-btn:hover::before,
        .enroll-btn:hover::before {
            left: 100%;
        }

        .continue-btn:hover,
        .enroll-btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4);
            background: linear-gradient(135deg, #7C3AED 0%, #D97706 100%);
        }

        .continue-btn:active,
        .enroll-btn:active {
            transform: translateY(0) scale(1.02);
        }

        .course-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
        }

        .badge {
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .badge.enrolled {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            animation: pulse 2s infinite;
        }

        .badge.available {
            background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%);
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .course-content {
            padding: 1.5rem;
        }

        .course-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .course-header h3 {
            color: #1F2937;
            font-size: 1.3rem;
            font-weight: 800;
            margin: 0;
            flex: 1;
            line-height: 1.3;
            background: linear-gradient(135deg, #1F2937 0%, #374151 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .course-price {
            margin-left: 1rem;
        }

        .price {
            background: linear-gradient(135deg, #8B5CF6 0%, #F59E0B 100%);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 3px 12px rgba(139, 92, 246, 0.3);
            position: relative;
            overflow: hidden;
        }

        .price::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .price:hover::before {
            left: 100%;
        }

        .price.free {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            box-shadow: 0 3px 12px rgba(16, 185, 129, 0.3);
        }

        .course-description {
            color: #6B7280;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .course-meta {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6B7280;
            font-size: 0.85rem;
        }

        .meta-item i {
            color: #8B5CF6;
            width: 16px;
        }

        .course-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(139, 92, 246, 0.1);
        }

        .course-category {
            display: flex;
            gap: 0.5rem;
        }

        .category-tag,
        .level-tag {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.1) 0%, rgba(245, 158, 11, 0.1) 100%);
            color: #8B5CF6;
            padding: 0.4rem 1rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid rgba(139, 92, 246, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .category-tag::before,
        .level-tag::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(139, 92, 246, 0.1), transparent);
            transition: left 0.5s;
        }

        .category-tag:hover::before,
        .level-tag:hover::before {
            left: 100%;
        }

        .category-tag:hover,
        .level-tag:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.2);
        }

        .courses-count {
            background: linear-gradient(135deg, #8B5CF6 0%, #F59E0B 100%);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
            position: relative;
            overflow: hidden;
        }

        .courses-count::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .courses-count:hover::before {
            left: 100%;
        }

        /* Notification Styles */
        .notification {
            position: fixed;
            top: 100px;
            right: 2rem;
            background: white;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            box-shadow: 0 10px 30px rgba(139, 92, 246, 0.2);
            border: 1px solid rgba(139, 92, 246, 0.1);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 10000;
            transform: translateX(400px);
            opacity: 0;
            transition: all 0.3s ease;
        }

        .notification.show {
            transform: translateX(0);
            opacity: 1;
        }

        .notification-success {
            border-left: 4px solid #10B981;
        }

        .notification-success i {
            color: #10B981;
        }

        .notification-error {
            border-left: 4px solid #EF4444;
        }

        .notification-error i {
            color: #EF4444;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.9), rgba(248, 250, 252, 0.8));
            backdrop-filter: blur(15px);
            border-radius: 24px;
            border: 2px solid rgba(139, 92, 246, 0.1);
            box-shadow: 0 8px 32px rgba(139, 92, 246, 0.08);
        }

        .empty-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, #8B5CF6 0%, #F59E0B 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.3);
            animation: pulse 2s infinite;
        }

        .empty-state h3 {
            color: #1F2937;
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #1F2937 0%, #374151 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .empty-state p {
            color: #6B7280;
            font-size: 1.1rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .empty-actions {
            margin-top: 2rem;
        }

        .empty-actions .btn {
            padding: 0.875rem 2rem;
            border-radius: 30px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .filter-container {
                flex-direction: column;
                gap: 1.5rem;
                padding: 1.2rem;
            }

            .filter-group {
                min-width: 100%;
            }

            .courses-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
                padding: 0.5rem;
            }

            .course-card {
                border-radius: 20px;
                margin: 0 0.5rem;
            }

            .course-image {
                height: 200px;
                border-radius: 18px 18px 0 0;
            }

            .course-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .course-header h3 {
                font-size: 1.2rem;
                line-height: 1.4;
            }

            .course-price {
                margin-left: 0;
                align-self: flex-start;
            }

            .course-content {
                padding: 1.2rem;
            }

            .course-footer {
                flex-direction: column;
                gap: 1.2rem;
                align-items: stretch;
            }

            .course-actions .btn {
                width: 100%;
                justify-content: center;
                padding: 0.75rem 1.5rem;
            }

            .continue-btn,
            .enroll-btn {
                padding: 0.75rem 1.5rem;
                font-size: 0.9rem;
            }

            .badge {
                padding: 0.5rem 1rem;
                font-size: 0.8rem;
            }

            .notification {
                right: 1rem;
                left: 1rem;
                transform: translateY(-100px);
                padding: 1rem;
            }

            .notification.show {
                transform: translateY(0);
            }

            .courses-count {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 480px) {
            .courses-grid {
                gap: 1.5rem;
                padding: 0;
            }

            .course-card {
                margin: 0;
                border-radius: 16px;
            }

            .course-image {
                height: 180px;
                border-radius: 14px 14px 0 0;
            }

            .course-content {
                padding: 1rem;
            }

            .course-header h3 {
                font-size: 1.1rem;
            }

            .course-meta {
                gap: 0.4rem;
            }

            .meta-item {
                font-size: 0.8rem;
            }

            .category-tag,
            .level-tag {
                padding: 0.3rem 0.8rem;
                font-size: 0.8rem;
            }
        }
    </style>
</body>
</html>

