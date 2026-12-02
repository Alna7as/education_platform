<?php
/**
 * صفحة عرض جميع الكورسات - مع دعم جدول categories
 * Courses Page - With Categories Support
 */

// تضمين ملفات الإعدادات
require_once 'config/config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// الاتصال بقاعدة البيانات
$database = new Database();
$conn = $database->getConnection();

// الحصول على معلومات المستخدم الحالي
$currentUser = getCurrentUser($conn);

// التحقق من وجود جدول categories
$tableExists = false;
try {
    $checkTable = $conn->query("SHOW TABLES LIKE 'categories'");
    $tableExists = $checkTable->rowCount() > 0;
} catch (PDOException $e) {
    $tableExists = false;
}

if ($tableExists) {
    // الحصول على جميع الكورسات المتاحة مع معلومات المدرب والتصنيفات
    $coursesSql = "SELECT c.*, u.full_name as instructor_name, u.role as instructor_role, u.profile_image as instructor_image,
                          cat.name as category_name, cat.education_level
                   FROM courses c 
                   LEFT JOIN users u ON c.instructor_id = u.id 
                   LEFT JOIN categories cat ON c.category_id = cat.id
                   WHERE c.is_active = 1 
                   ORDER BY c.created_at DESC";
    
    // الحصول على التصنيفات المتاحة
    $categoriesSql = "SELECT DISTINCT name, education_level FROM categories WHERE is_active = 1 ORDER BY name";
    $categoriesStmt = $conn->prepare($categoriesSql);
    $categoriesStmt->execute();
    $availableCategories = $categoriesStmt->fetchAll();
} else {
    // الحصول على جميع الكورسات المتاحة مع معلومات المدرب فقط
    $coursesSql = "SELECT c.*, u.full_name as instructor_name, u.role as instructor_role, u.profile_image as instructor_image
                   FROM courses c 
                   LEFT JOIN users u ON c.instructor_id = u.id 
                   WHERE c.is_active = 1 
                   ORDER BY c.created_at DESC";
    
    // تصنيفات افتراضية
    $availableCategories = [
        ['name' => 'الكيمياء العضوية', 'education_level' => 'الثانوية'],
        ['name' => 'الكيمياء غير العضوية', 'education_level' => 'الثانوية'],
        ['name' => 'الكيمياء الفيزيائية', 'education_level' => 'الجامعية'],
        ['name' => 'الكيمياء التحليلية', 'education_level' => 'الجامعية']
    ];
}

$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->execute();
$allCourses = $coursesStmt->fetchAll();

// الحصول على الكورسات المسجلة للمستخدم
$enrolledCourses = [];
if (!empty($allCourses)) {
    $enrolledSql = "SELECT course_id FROM enrollments WHERE user_id = :user_id";
    $enrolledStmt = $conn->prepare($enrolledSql);
    $enrolledStmt->bindParam(':user_id', $_SESSION['user_id']);
    $enrolledStmt->execute();
    $enrolledCourses = $enrolledStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الكورسات - معمل الكيمياء</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;800&family=Tajawal:wght@400;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* نفس CSS الموجود في courses.php */
        :root {
            --primary-color: #00A8A8;
            --primary-dark: #008080;
            --secondary-color: #00E5E5;
            --accent-color: #00FFFF;
            --bg-primary: #0a0a0a;
            --bg-secondary: #1a1a1a;
            --bg-tertiary: #2a2a2a;
            --text-primary: #ffffff;
            --text-secondary: #b0b0b0;
            --text-muted: #808080;
            --border-color: #333333;
            --success-color: #4CAF50;
            --warning-color: #ff9800;
            --error-color: #f44336;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            --shadow-hover: 0 12px 48px rgba(0, 0, 0, 0.4);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--bg-primary);
            min-height: 100vh;
            font-family: 'Cairo', 'Tajawal', sans-serif;
            color: var(--text-primary);
            position: relative;
            overflow-x: hidden;
        }

        /* باقي CSS... */
    </style>
</head>
<body>
    <!-- نفس HTML الموجود في courses.php -->
    <div class="main-container">
        <!-- Header -->
        <div class="page-header">
            <h1>استكشف الدورات التعليمية</h1>
            <p>اكتشف مجموعة واسعة من الكورسات التعليمية المتخصصة في الكيمياء</p>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <div class="search-container">
                <input type="text" class="search-input" placeholder="ابحث عن الكورسات..." id="searchInput">
                <button class="search-btn" onclick="searchCourses()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>

        <!-- Sidebar Filter -->
        <div class="sidebar">
            <div class="filter-section">
                <h3 class="filter-title">
                    <i class="fas fa-filter"></i>
                    تصفية الكورسات
                </h3>
                
                <div class="filter-group">
                    <label class="filter-label">المرحلة التعليمية</label>
                    <select class="filter-select" id="educationLevel">
                        <option value="">جميع المراحل</option>
                        <?php 
                        $educationLevels = array_unique(array_column($availableCategories, 'education_level'));
                        foreach ($educationLevels as $level): 
                            if (!empty($level)):
                        ?>
                            <option value="<?php echo htmlspecialchars($level); ?>"><?php echo htmlspecialchars($level); ?></option>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label">التصنيف</label>
                    <?php foreach ($availableCategories as $category): ?>
                        <div class="filter-checkbox">
                            <input type="checkbox" id="cat_<?php echo $category['name']; ?>" value="<?php echo htmlspecialchars($category['name']); ?>">
                            <label for="cat_<?php echo $category['name']; ?>"><?php echo htmlspecialchars($category['name']); ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="filter-group">
                    <label class="filter-label">السعر</label>
                    <select class="filter-select" id="priceRange">
                        <option value="">جميع الأسعار</option>
                        <option value="free">مجاني</option>
                        <option value="0-100">0 - 100 جنيه</option>
                        <option value="100-500">100 - 500 جنيه</option>
                        <option value="500+">أكثر من 500 جنيه</option>
                    </select>
                </div>

                <button class="clear-filters" onclick="clearFilters()">
                    <i class="fas fa-times"></i> مسح الفلاتر
                </button>
            </div>
        </div>

        <!-- Courses Content -->
        <div class="courses-content">
            <div class="courses-header">
                <div class="courses-count">
                    <span id="coursesCount"><?php echo count($allCourses); ?></span> كورس متاح
                </div>
                <select class="sort-select" id="sortSelect" onchange="sortCourses()">
                    <option value="newest">الأحدث</option>
                    <option value="oldest">الأقدم</option>
                    <option value="price-low">السعر: من الأقل للأعلى</option>
                    <option value="price-high">السعر: من الأعلى للأقل</option>
                    <option value="name">الاسم: أ-ي</option>
                </select>
            </div>
        
            <!-- Courses Grid -->
            <?php if (!empty($allCourses)): ?>
                <div class="courses-grid" id="coursesGrid">
                    <?php foreach ($allCourses as $course): ?>
                        <?php $isEnrolled = in_array($course['id'], $enrolledCourses); ?>
                        <div class="course-card <?php echo $isEnrolled ? 'enrolled' : ''; ?>" 
                             data-course-id="<?php echo $course['id']; ?>"
                             data-category="<?php echo htmlspecialchars($tableExists ? ($course['category_name'] ?? '') : ($course['category'] ?? '')); ?>"
                             data-education-level="<?php echo htmlspecialchars($tableExists ? ($course['education_level'] ?? '') : ''); ?>">
                            <div class="course-image">
                                <?php if (!empty($course['image'])): ?>
                                    <img src="uploads/courses/<?php echo htmlspecialchars($course['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($course['title']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-flask"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="course-content">
                                <?php if (!empty($tableExists ? $course['category_name'] : $course['category'])): ?>
                                    <div class="course-badge"><?php echo htmlspecialchars($tableExists ? $course['category_name'] : $course['category']); ?></div>
                                <?php endif; ?>
                                
                                <div class="course-header">
                                    <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                                </div>
                                
                                <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                                
                                <div class="course-meta">
                                    <div class="course-price">
                                        <?php if ($course['price'] > 0): ?>
                                            <i class="fas fa-coins"></i> <?php echo number_format($course['price']); ?> جنيه
                                        <?php else: ?>
                                            <i class="fas fa-gift"></i> مجاني
                                        <?php endif; ?>
                                    </div>
                                    <div class="course-duration">
                                        <i class="fas fa-clock"></i> <?php echo $course['duration'] ?? 'غير محدد'; ?> ساعة
                                    </div>
                                </div>

                                <div class="course-instructor">
                                    <div class="instructor-avatar">
                                        <?php if (!empty($course['instructor_image'])): ?>
                                            <img src="uploads/profiles/<?php echo htmlspecialchars($course['instructor_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($course['instructor_name'] ?? 'مدرب'); ?>"
                                                 style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                        <?php else: ?>
                                            <?php 
                                            $instructorName = $course['instructor_name'] ?? 'مدرب';
                                            $initials = '';
                                            if (!empty($instructorName)) {
                                                $words = explode(' ', $instructorName);
                                                foreach ($words as $word) {
                                                    if (!empty($word)) {
                                                        $initials .= mb_substr($word, 0, 1, 'UTF-8');
                                                    }
                                                }
                                            }
                                            echo $initials ?: 'م';
                                            ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="instructor-info">
                                        <h4><?php echo htmlspecialchars($course['instructor_name'] ?? 'مدرب الكورس'); ?></h4>
                                        <p><?php echo htmlspecialchars($course['instructor_role'] ?? 'أستاذ الكيمياء'); ?></p>
                                    </div>
                                </div>
                                
                                <div class="course-actions">
                                    <?php if ($isEnrolled): ?>
                                        <a href="course.php?id=<?php echo $course['id']; ?>" class="btn btn-success">
                                            <i class="fas fa-play"></i> متابعة التعلم
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-primary" onclick="addToCart(<?php echo $course['id']; ?>)">
                                            <i class="fas fa-shopping-cart"></i> أضف للسلة
                                        </button>
                                        <button class="btn btn-secondary" onclick="showCodeModal(<?php echo $course['id']; ?>)">
                                            <i class="fas fa-key"></i> أدخل الكود
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <div class="course-social">
                                    <button class="social-btn" onclick="shareOnFacebook(<?php echo $course['id']; ?>)">
                                        <i class="fab fa-facebook-f"></i>
                                    </button>
                                    <button class="social-btn" onclick="shareOnTwitter(<?php echo $course['id']; ?>)">
                                        <i class="fab fa-twitter"></i>
                                    </button>
                                    <button class="social-btn" onclick="shareOnLinkedIn(<?php echo $course['id']; ?>)">
                                        <i class="fab fa-linkedin-in"></i>
                                    </button>
                                    <button class="social-btn" onclick="shareOnWhatsApp(<?php echo $course['id']; ?>)">
                                        <i class="fab fa-whatsapp"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>لا توجد كورسات متاحة حالياً</h3>
                    <p>سيتم إضافة كورسات جديدة قريباً</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // نفس JavaScript الموجود في courses.php
        console.log('Categories table exists: <?php echo $tableExists ? "Yes" : "No"; ?>');
    </script>
</body>
</html>
