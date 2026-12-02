<?php
/**
 * Admin Courses Management - Chemistry Teacher Educational Platform
 */

require_once '../config/config.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

// تعريف الثوابت المطلوبة
if (!defined('UPLOAD_MAX_SIZE')) {
    define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 MB
}

$message = '';
$error = '';
$success = '';

// إنشاء جدول الدورات إذا لم يكن موجوداً
try {
    $conn = $GLOBALS['conn'];
    $conn->exec("CREATE TABLE IF NOT EXISTS courses (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        price DECIMAL(10,2) DEFAULT 0.00,
        duration INT DEFAULT 0,
        lessons_count INT DEFAULT 0,
        image VARCHAR(255) NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_active (is_active),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {
    error_log('Courses table creation error: ' . $e->getMessage());
}

// التحقق من CSRF Token
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'رمز الحماية غير صحيح. يرجى المحاولة مرة أخرى.';
    } else {
    if (isset($_POST['add_course'])) {
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $duration = (int)($_POST['duration'] ?? 0);
        $lessons_count = (int)($_POST['lessons_count'] ?? 0);
        
        if (empty($title) || empty($description)) {
            $error = "يرجى ملء جميع الحقول المطلوبة";
        } else {
            try {
                // Handle image upload
                $imagePath = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    // التحقق من حجم الملف
                    if ($_FILES['image']['size'] > UPLOAD_MAX_SIZE) {
                        throw new Exception('حجم الملف كبير جداً. الحد الأقصى 5 ميجابايت');
                    }
                    
                    // التحقق من نوع الملف
                    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
                    $fileExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    if (!in_array($fileExtension, $allowedTypes)) {
                        throw new Exception('نوع الملف غير مدعوم. الأنواع المدعومة: JPG, PNG, GIF');
                    }
                    
                    $imagePath = uploadFile($_FILES['image'], '../uploads/courses', $allowedTypes);
                    if (!$imagePath) {
                        throw new Exception('فشل في رفع الصورة');
                    }
                }
                
                executeQuery("
                    INSERT INTO courses (title, description, price, duration, lessons_count, image)
                    VALUES (?, ?, ?, ?, ?, ?)
                ", [$title, $description, $price, $duration, $lessons_count, $imagePath]);
                
                $success = "تم إضافة الدورة بنجاح";
                error_log("Course added successfully: {$title} by user ID: " . $_SESSION['user_id']);
            } catch (Exception $e) {
                $error = $e->getMessage() ?: "حدث خطأ أثناء إضافة الدورة";
                error_log("Course add error: " . $e->getMessage());
            }
        }
    } elseif (isset($_POST['edit_course'])) {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $duration = (int)($_POST['duration'] ?? 0);
        $lessons_count = (int)($_POST['lessons_count'] ?? 0);
        
        if (empty($title) || empty($description)) {
            $error = "يرجى ملء جميع الحقول المطلوبة";
        } else {
            try {
                // التحقق من وجود الدورة
                $existingCourse = fetchOne("SELECT * FROM courses WHERE id = ?", [$courseId]);
                if (!$existingCourse) {
                    throw new Exception('الدورة غير موجودة');
                }
                
                // Handle image upload
                $imagePath = $_POST['current_image'] ?? null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    // التحقق من حجم الملف
                    if ($_FILES['image']['size'] > UPLOAD_MAX_SIZE) {
                        throw new Exception('حجم الملف كبير جداً. الحد الأقصى 5 ميجابايت');
                    }
                    
                    // التحقق من نوع الملف
                    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
                    $fileExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    if (!in_array($fileExtension, $allowedTypes)) {
                        throw new Exception('نوع الملف غير مدعوم. الأنواع المدعومة: JPG, PNG, GIF');
                    }
                    
                    $newImagePath = uploadFile($_FILES['image'], '../uploads/courses', $allowedTypes);
                    if (!$newImagePath) {
                        throw new Exception('فشل في رفع الصورة');
                    }
                    
                    // حذف الصورة القديمة إذا كانت موجودة
                    if ($imagePath && file_exists("../uploads/courses/{$imagePath}")) {
                        unlink("../uploads/courses/{$imagePath}");
                    }
                    
                    $imagePath = $newImagePath;
                }
                
                executeQuery("
                    UPDATE courses 
                    SET title = ?, description = ?, price = ?, duration = ?, lessons_count = ?, image = ?
                    WHERE id = ?
                ", [$title, $description, $price, $duration, $lessons_count, $imagePath, $courseId]);
                
                $success = "تم تحديث الدورة بنجاح";
                error_log("Course updated successfully: ID {$courseId} by user ID: " . $_SESSION['user_id']);
            } catch (Exception $e) {
                $error = $e->getMessage() ?: "حدث خطأ أثناء تحديث الدورة";
                error_log("Course update error: " . $e->getMessage());
            }
        }
    } elseif (isset($_POST['delete_course'])) {
        $courseId = (int)($_POST['course_id'] ?? 0);
        
        try {
            // التحقق من وجود الدورة
            $existingCourse = fetchOne("SELECT * FROM courses WHERE id = ?", [$courseId]);
            if (!$existingCourse) {
                throw new Exception('الدورة غير موجودة');
            }
            
            // حذف الصورة المرتبطة بالدورة
            if ($existingCourse['image'] && file_exists("../uploads/courses/{$existingCourse['image']}")) {
                unlink("../uploads/courses/{$existingCourse['image']}");
            }
            
            executeQuery("DELETE FROM courses WHERE id = ?", [$courseId]);
            $success = "تم حذف الدورة بنجاح";
            error_log("Course deleted successfully: ID {$courseId} by user ID: " . $_SESSION['user_id']);
        } catch (Exception $e) {
            $error = $e->getMessage() ?: "حدث خطأ أثناء حذف الدورة";
            error_log("Course delete error: " . $e->getMessage());
        }
    }
}
}

// إنشاء CSRF Token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get statistics with error handling
try {
    $totalCourses = fetchOne("SELECT COUNT(*) as count FROM courses WHERE is_active = 1")['count'] ?? 0;
    $totalLessons = fetchOne("SELECT SUM(lessons_count) as total FROM courses WHERE is_active = 1")['total'] ?? 0;
    $totalRevenue = fetchOne("SELECT SUM(price) as total FROM courses WHERE is_active = 1")['total'] ?? 0;
} catch (Exception $e) {
    error_log('Statistics error: ' . $e->getMessage());
    $totalCourses = $totalLessons = $totalRevenue = 0;
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 12; // عدد الدورات في كل صفحة
$offset = ($page - 1) * $limit;

try {
    // Get total count for pagination
    $totalCount = fetchOne("SELECT COUNT(*) as count FROM courses WHERE is_active = 1")['count'] ?? 0;
    $totalPages = ceil($totalCount / $limit);
    
    // Get courses with pagination
    $courses = fetchAll("SELECT * FROM courses WHERE is_active = 1 ORDER BY created_at DESC LIMIT ? OFFSET ?", [$limit, $offset]);
} catch (Exception $e) {
    error_log('Courses fetch error: ' . $e->getMessage());
    $courses = [];
    $totalPages = 1;
}

// Get course for editing
$editCourse = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editCourse = fetchOne("SELECT * FROM courses WHERE id = ?", [$_GET['edit']]);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة دورات الرياضيات - مستر حسين سعد | لوحة تحكم المدير</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <?php include 'admin-header.php'; ?>
    <?php include 'admin-sidebar.php'; ?>

    <div class="admin-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-text">
                    <h1 class="page-title">
                        <i class="fas fa-book"></i>
                        إدارة الدورات
                    </h1>
                    <p class="page-subtitle">إدارة الدورات التعليمية والمحتوى</p>
                </div>
                <div class="header-actions">
                    <a href="courses.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        إضافة دورة جديدة
                    </a>
                </div>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger fade-in">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success fade-in">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-book" style="color: #667eea;"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalCourses; ?></div>
                    <div class="stat-label">إجمالي الدورات</div>
                </div>

                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-play-circle" style="color: #f093fb;"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalLessons; ?></div>
                    <div class="stat-label">إجمالي الدروس</div>
                </div>
                
                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave" style="color: #56ab2f;"></i>
                    </div>
                    <div class="stat-number"><?php echo formatPrice($totalRevenue); ?></div>
                    <div class="stat-label">إجمالي قيمة الدورات</div>
                </div>
            </div>
        </div>


        <?php if (isset($_GET['action']) && $_GET['action'] === 'add' || $editCourse): ?>
            <!-- Add/Edit Course Form -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-<?php echo $editCourse ? 'edit' : 'plus'; ?>"></i>
                        <?php echo $editCourse ? 'تعديل الدورة' : 'إضافة دورة جديدة'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" class="course-form">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <?php if ($editCourse): ?>
                            <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($editCourse['id']); ?>">
                            <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($editCourse['image']); ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="title" class="form-label">عنوان الدورة *</label>
                                <input type="text" id="title" name="title" class="form-control" 
                                       value="<?php echo htmlspecialchars($editCourse['title'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="price" class="form-label">السعر (ج.م)</label>
                                <input type="number" id="price" name="price" class="form-control" step="0.01" 
                                       value="<?php echo $editCourse['price'] ?? 0; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="form-label">وصف الدورة *</label>
                            <textarea id="description" name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($editCourse['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="duration" class="form-label">المدة (دقائق)</label>
                                <input type="number" id="duration" name="duration" class="form-control" 
                                       value="<?php echo $editCourse['duration'] ?? 0; ?>">
                            </div>
                            <div class="form-group">
                                <label for="lessons_count" class="form-label">عدد الدروس</label>
                                <input type="number" id="lessons_count" name="lessons_count" class="form-control" 
                                       value="<?php echo $editCourse['lessons_count'] ?? 0; ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="image" class="form-label">صورة الدورة</label>
                            <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif">
                            <small class="text-muted">صيغ مدعومة: JPG, PNG, GIF (الحد الأقصى 5 ميجابايت)</small>
                            <div class="error-message" id="image-error"></div>
                            
                            <?php if ($editCourse && $editCourse['image']): ?>
                                <div class="current-image">
                                    <img src="../uploads/courses/<?php echo htmlspecialchars($editCourse['image']); ?>" 
                                         alt="صورة الدورة الحالية">
                                    <small>الصورة الحالية</small>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="<?php echo $editCourse ? 'edit_course' : 'add_course'; ?>" 
                                    class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                <?php echo $editCourse ? 'تحديث الدورة' : 'إضافة الدورة'; ?>
                            </button>
                            <a href="courses.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Courses List -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-list"></i>
                        قائمة الدورات (<?php echo count($courses); ?>)
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($courses)): ?>
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <p>لا توجد دورات متاحة.</p>
                            <a href="courses.php?action=add" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                إضافة أول دورة
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="courses-grid">
                            <?php foreach ($courses as $course): ?>
                                <div class="course-card">
                                    <div class="course-image">
                                        <?php if ($course['image']): ?>
                                            <img src="../uploads/courses/<?php echo htmlspecialchars($course['image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($course['title']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fas fa-book"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="course-content">
                                        <div class="course-header">
                                            <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                                            <div class="course-price">
                                                <?php echo formatPrice($course['price']); ?>
                                            </div>
                                        </div>
                                        
                                        <p class="course-description">
                                            <?php echo htmlspecialchars(substr($course['description'], 0, 120)); ?>
                                            <?php if (strlen($course['description']) > 120): ?>...<?php endif; ?>
                                        </p>
                                        
                                        <div class="course-meta">
                                            <div class="meta-item">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo formatDuration($course['duration']); ?></span>
                                            </div>
                                            <div class="meta-item">
                                                <i class="fas fa-play-circle"></i>
                                                <span><?php echo $course['lessons_count']; ?> درس</span>
                                            </div>
                                            <div class="meta-item">
                                                <i class="fas fa-calendar"></i>
                                                <span><?php echo date('Y-m-d', strtotime($course['created_at'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="course-actions">
                                        <a href="courses.php?edit=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                            تعديل
                                        </a>
                                        <a href="lessons.php?course_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-secondary">
                                            <i class="fas fa-play-circle"></i>
                                            الدروس
                                        </a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذه الدورة؟\n\nتحذير: سيتم حذف جميع البيانات المرتبطة بالدورة نهائياً!')">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="course_id" value="<?php echo htmlspecialchars($course['id']); ?>">
                                            <button type="submit" name="delete_course" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                                حذف
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if ($totalPages > 1): ?>
                            <!-- Pagination -->
                            <div class="pagination-container">
                                <nav class="pagination">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?php echo $page - 1; ?>" class="page-btn">
                                            <i class="fas fa-chevron-right"></i>
                                            السابق
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                        <a href="?page=<?php echo $i; ?>" class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <a href="?page=<?php echo $page + 1; ?>" class="page-btn">
                                            التالي
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    <?php endif; ?>
                                </nav>
                                
                                <div class="pagination-info">
                                    صفحة <?php echo $page; ?> من <?php echo $totalPages; ?>
                                    (<?php echo $totalCount; ?> دورة إجمالي)
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <style>
    /* CSS Variables for consistent theming */
    :root {
        --primary-gradient: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        --secondary-gradient: linear-gradient(135deg, #20B2AA 0%, #4A2C17 100%);
        --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        --card-shadow-hover: 0 20px 40px rgba(0, 0, 0, 0.15);
        --border-radius: 20px;
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Page Header - Enhanced */
    .page-header {
        background: var(--primary-gradient);
        border-radius: var(--border-radius);
        padding: 3rem 2rem;
        margin-bottom: 2rem;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: var(--card-shadow);
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(45deg, rgba(255,255,255,0.1) 25%, transparent 25%), linear-gradient(-45deg, rgba(255,255,255,0.1) 25%, transparent 25%), linear-gradient(45deg, transparent 75%, rgba(255,255,255,0.1) 75%), linear-gradient(-45deg, transparent 75%, rgba(255,255,255,0.1) 75%);
        background-size: 20px 20px;
        background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
        opacity: 0.3;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        z-index: 1;
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 800;
        margin: 0 0 0.5rem 0;
        display: flex;
        align-items: center;
        gap: 1rem;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .page-title i {
        background: rgba(255, 255, 255, 0.2);
        padding: 1rem;
        border-radius: 50%;
        backdrop-filter: blur(10px);
    }

    .page-subtitle {
        margin: 0;
        opacity: 0.9;
        font-size: 1.2rem;
        font-weight: 300;
    }

    /* Statistics - Enhanced */
    .stats-section {
        margin-bottom: 3rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 2.5rem 2rem;
        text-align: center;
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
    }

    .stat-card:hover {
        transform: translateY(-8px) scale(1.02);
        box-shadow: var(--card-shadow-hover);
    }

    .stat-card:nth-child(1)::before { background: var(--primary-gradient); }
    .stat-card:nth-child(2)::before { background: var(--secondary-gradient); }
    .stat-card:nth-child(3)::before { background: var(--success-gradient); }

    .stat-icon {
        font-size: 3rem;
        margin-bottom: 1.5rem;
        display: inline-block;
        padding: 1rem;
        border-radius: 50%;
        background: rgba(102, 126, 234, 0.1);
        transition: var(--transition);
    }

    .stat-card:nth-child(1) .stat-icon { background: rgba(102, 126, 234, 0.1); }
    .stat-card:nth-child(2) .stat-icon { background: rgba(240, 147, 251, 0.1); }
    .stat-card:nth-child(3) .stat-icon { background: rgba(79, 172, 254, 0.1); }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
    }

    .stat-number {
        font-size: 3rem;
        font-weight: 900;
        margin-bottom: 0.5rem;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        line-height: 1;
    }

    .stat-label {
        color: #64748b;
        font-size: 1.1rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Course Form - Enhanced */
    .course-form {
        max-width: 900px;
        margin: 0 auto;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .form-group {
        position: relative;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #374151;
        font-size: 0.95rem;
    }

    .form-control {
        width: 100%;
        padding: 1rem 1.25rem;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        font-size: 1rem;
        transition: var(--transition);
        background: #fafafa;
    }

    .form-control:focus {
        outline: none;
        border-color: #667eea;
        background: white;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .form-control:hover {
        border-color: #d1d5db;
        background: white;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2.5rem;
        justify-content: flex-end;
    }

    .btn {
        padding: 1rem 2rem;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }

    .btn-primary {
        background: var(--primary-gradient);
        color: white;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    }

    .btn-outline {
        background: transparent;
        color: #6b7280;
        border: 2px solid #e5e7eb;
    }

    .btn-outline:hover {
        background: #f9fafb;
        border-color: #d1d5db;
        transform: translateY(-1px);
    }

    .current-image {
        margin-top: 1.5rem;
        text-align: center;
        padding: 1.5rem;
        background: #f8fafc;
        border-radius: 12px;
        border: 2px dashed #e2e8f0;
    }

    .current-image img {
        width: 250px;
        height: 180px;
        object-fit: cover;
        border-radius: 12px;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
    }

    .current-image img:hover {
        transform: scale(1.05);
    }

    .current-image small {
        display: block;
        margin-top: 1rem;
        color: #64748b;
        font-weight: 500;
        font-size: 0.9rem;
    }

    /* Courses Grid - Enhanced */
    .courses-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
        gap: 2rem;
        margin-top: 1rem;
    }

    .course-card {
        background: white;
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: var(--transition);
        position: relative;
    }

    .course-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
        opacity: 0;
        transition: var(--transition);
    }

    .course-card:hover {
        transform: translateY(-8px) scale(1.02);
        box-shadow: var(--card-shadow-hover);
    }

    .course-card:hover::before {
        opacity: 1;
    }

    .course-image {
        height: 220px;
        overflow: hidden;
        position: relative;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    }

    .course-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }

    .course-card:hover .course-image img {
        transform: scale(1.1);
    }

    .no-image {
        width: 100%;
        height: 100%;
        background: var(--primary-gradient);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 3.5rem;
        position: relative;
    }

    .no-image::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at 25% 25%, rgba(255,255,255,0.1) 1px, transparent 1px), radial-gradient(circle at 75% 75%, rgba(255,255,255,0.1) 1px, transparent 1px);
        background-size: 20px 20px;
    }

    .course-content {
        padding: 2rem;
    }

    .course-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1.5rem;
    }

    .course-header h4 {
        margin: 0;
        font-size: 1.4rem;
        color: #1f2937;
        font-weight: 800;
        flex: 1;
        line-height: 1.3;
    }

    .course-price {
        background: var(--primary-gradient);
        color: white;
        padding: 0.75rem 1.25rem;
        border-radius: 25px;
        font-weight: 800;
        font-size: 1.1rem;
        margin-right: 1rem;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        white-space: nowrap;
    }

    .course-description {
        margin: 0 0 1.5rem 0;
        color: #6b7280;
        font-size: 1rem;
        font-weight: 500;
        line-height: 1.6;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .course-meta {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.95rem;
        color: #64748b;
        font-weight: 600;
        background: #f8fafc;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
    }

    .meta-item i {
        color: #667eea;
        font-size: 1.1rem;
    }

    .course-actions {
        display: flex;
        gap: 0.75rem;
        justify-content: flex-end;
        flex-wrap: wrap;
    }

    .btn-sm {
        padding: 0.75rem 1.25rem;
        font-size: 0.9rem;
        border-radius: 10px;
    }

    .btn-secondary {
        background: var(--secondary-gradient);
        color: white;
        box-shadow: 0 4px 15px rgba(240, 147, 251, 0.3);
    }

    .btn-secondary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(240, 147, 251, 0.4);
    }

    .btn-danger {
        background: var(--danger-gradient);
        color: white;
        box-shadow: 0 4px 15px rgba(250, 112, 154, 0.3);
    }

    .btn-danger:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(250, 112, 154, 0.4);
    }

    /* Empty State - Enhanced */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        border-radius: var(--border-radius);
        border: 2px dashed #cbd5e1;
        margin: 2rem 0;
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1.5rem;
        opacity: 0.6;
        color: #94a3b8;
    }

    .empty-state p {
        font-size: 1.2rem;
        margin: 0;
        font-weight: 600;
        color: #64748b;
    }

    /* Alert Messages - Enhanced */
    .alert {
        padding: 1.25rem 1.5rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        font-weight: 600;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .alert-success {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border: 1px solid #6ee7b7;
    }

    .alert-danger {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #991b1b;
        border: 1px solid #f87171;
    }

    .alert i {
        font-size: 1.5rem;
    }

    /* Card Styles */
    .card {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(0, 0, 0, 0.05);
        overflow: hidden;
        margin-bottom: 2rem;
    }

    .card-header {
        padding: 2rem 2rem 1rem 2rem;
        border-bottom: 1px solid #f1f5f9;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    }

    .card-header h3 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 800;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .card-header h3 i {
        color: #667eea;
        background: rgba(102, 126, 234, 0.1);
        padding: 0.75rem;
        border-radius: 50%;
    }

    .card-body {
        padding: 2rem;
    }

    /* Responsive Design - Enhanced */
    @media (max-width: 1200px) {
        .courses-grid {
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .page-header {
            padding: 2rem 1.5rem;
        }

        .page-title {
            font-size: 2rem;
        }

        .header-content {
            flex-direction: column;
            text-align: center;
            gap: 1.5rem;
        }

        .stats-grid {
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        .form-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .courses-grid {
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        .course-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }

        .course-price {
            align-self: flex-start;
        }

        .course-actions {
            justify-content: center;
            flex-wrap: wrap;
        }

        .course-meta {
            gap: 1rem;
        }

        .meta-item {
            font-size: 0.9rem;
            padding: 0.4rem 0.8rem;
        }

        .btn {
            padding: 0.875rem 1.5rem;
            font-size: 0.95rem;
        }

        .btn-sm {
            padding: 0.625rem 1rem;
            font-size: 0.85rem;
        }
    }

    @media (max-width: 480px) {
        .page-header {
            padding: 1.5rem 1rem;
        }

        .page-title {
            font-size: 1.75rem;
        }

        .stat-card {
            padding: 2rem 1.5rem;
        }

        .course-content {
            padding: 1.5rem;
        }

        .card-header, .card-body {
            padding: 1.5rem;
        }

        .form-actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            justify-content: center;
        }
    }
    
    /* Pagination Styles */
    .pagination-container {
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid #e2e8f0;
        text-align: center;
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    
    .page-btn {
        padding: 0.75rem 1rem;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        color: #64748b;
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: white;
    }
    
    .page-btn:hover {
        border-color: #667eea;
        color: #667eea;
        transform: translateY(-2px);
    }
    
    .page-btn.active {
        background: var(--primary-gradient);
        border-color: #667eea;
        color: white;
    }
    
    .pagination-info {
        color: #64748b;
        font-size: 0.9rem;
        font-weight: 500;
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Enhanced animations with stagger effect
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100); // Stagger animation
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            observer.observe(el);
        });

        // Enhanced hover effects for course cards
        document.querySelectorAll('.course-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
                this.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.15)';
                
                // Add subtle glow effect
                this.style.filter = 'brightness(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.1)';
                this.style.filter = 'brightness(1)';
            });
        });

        // Enhanced stat cards animation
        document.querySelectorAll('.stat-card').forEach((card, index) => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px) scale(1.02)';
                this.querySelector('.stat-icon').style.transform = 'scale(1.1) rotate(5deg)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.querySelector('.stat-icon').style.transform = 'scale(1) rotate(0deg)';
            });
        });

        // Enhanced file upload with preview and validation
        const imageInput = document.getElementById('image');
        if (imageInput) {
            imageInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const fileSize = (file.size / 1024 / 1024).toFixed(2);
                    const maxSize = 5; // MB
                    
                    // Validate file size
                    if (fileSize > maxSize) {
                        showNotification(`حجم الملف كبير جداً (${fileSize} MB). الحد الأقصى ${maxSize} ميجابايت`, 'error');
                        this.value = '';
                        showImageError(`حجم الملف كبير جداً (${fileSize} MB). الحد الأقصى ${maxSize} ميجابايت`);
                        return;
                    }
                    
                    // Validate file type
                    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    if (!allowedTypes.includes(file.type)) {
                        showNotification('نوع الملف غير مدعوم. الأنواع المدعومة: JPG, PNG, GIF', 'error');
                        this.value = '';
                        showImageError('نوع الملف غير مدعوم. الأنواع المدعومة: JPG, PNG, GIF');
                        return;
                    }
                    
                    // Clear any previous errors
                    clearImageError();
                    
                    // Show file preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        showImagePreview(e.target.result);
                    };
                    reader.onerror = function() {
                        showNotification('خطأ في قراءة الملف', 'error');
                        imageInput.value = '';
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Auto-resize textarea with smooth animation
        const descriptionTextarea = document.getElementById('description');
        if (descriptionTextarea) {
            descriptionTextarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        }

        // Enhanced button interactions
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                // Create ripple effect
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Add loading states for forms with validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                // Validate required fields
                const requiredFields = this.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('error');
                        isValid = false;
                        showNotification('يرجى ملء جميع الحقول المطلوبة', 'error');
                    } else {
                        field.classList.remove('error');
                    }
                });
                
                // Validate price if provided
                const priceField = this.querySelector('input[name="price"]');
                if (priceField && priceField.value && (isNaN(priceField.value) || priceField.value < 0)) {
                    priceField.classList.add('error');
                    isValid = false;
                    showNotification('السعر يجب أن يكون رقماً موجباً', 'error');
                }
                
                // Validate duration and lessons count
                const durationField = this.querySelector('input[name="duration"]');
                const lessonsField = this.querySelector('input[name="lessons_count"]');
                
                if (durationField && durationField.value && (isNaN(durationField.value) || durationField.value < 0)) {
                    durationField.classList.add('error');
                    isValid = false;
                    showNotification('المدة يجب أن تكون رقماً موجباً', 'error');
                }
                
                if (lessonsField && lessonsField.value && (isNaN(lessonsField.value) || lessonsField.value < 0)) {
                    lessonsField.classList.add('error');
                    isValid = false;
                    showNotification('عدد الدروس يجب أن يكون رقماً موجباً', 'error');
                }
                
                if (!isValid) {
                    e.preventDefault();
                    return false;
                }
                
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري المعالجة...';
                    submitBtn.disabled = true;
                }
            });
        });

        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'error' ? 'exclamation-triangle' : 'check-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }

        // Image preview function
        function showImagePreview(src) {
            const preview = document.createElement('div');
            preview.className = 'image-preview';
            preview.innerHTML = `
                <div class="preview-content">
                    <img src="${src}" alt="معاينة الصورة">
                    <button type="button" class="close-preview">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            document.body.appendChild(preview);
            
            setTimeout(() => {
                preview.classList.add('show');
            }, 100);
            
            preview.querySelector('.close-preview').addEventListener('click', () => {
                preview.classList.remove('show');
                setTimeout(() => {
                    preview.remove();
                }, 300);
            });
        }

        
        // Image error handling functions
        function showImageError(message) {
            const errorDiv = document.getElementById('image-error');
            if (errorDiv) {
                errorDiv.textContent = message;
                errorDiv.style.display = 'block';
            }
            const imageInput = document.getElementById('image');
            if (imageInput) {
                imageInput.classList.add('error');
            }
        }
        
        function clearImageError() {
            const errorDiv = document.getElementById('image-error');
            if (errorDiv) {
                errorDiv.textContent = '';
                errorDiv.style.display = 'none';
            }
            const imageInput = document.getElementById('image');
            if (imageInput) {
                imageInput.classList.remove('error');
            }
        }
    });

    // Add CSS for new features
    const style = document.createElement('style');
    style.textContent = `
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 1000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .notification.show {
            transform: translateX(0);
        }
        
        .notification-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .notification-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .image-preview {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .image-preview.show {
            opacity: 1;
        }
        
        .preview-content {
            position: relative;
            max-width: 90%;
            max-height: 90%;
        }
        
        .preview-content img {
            max-width: 100%;
            max-height: 100%;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        
        .close-preview {
            position: absolute;
            top: -15px;
            right: -15px;
            background: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        
        .close-preview:hover {
            transform: scale(1.1);
            background: #f3f4f6;
        }
        
        /* Form validation styles */
        .form-control.error {
            border-color: #ef4444 !important;
            background-color: #fef2f2 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }
        
        .form-control.error:focus {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2) !important;
        }
        
        /* Enhanced form validation feedback */
        .form-group {
            position: relative;
        }
        
        .form-control.error + .error-message {
            display: block;
            color: #ef4444;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            font-weight: 500;
        }
        
        .error-message {
            display: none;
        }
        
        /* Loading overlay */
        .form-loading {
            position: relative;
            pointer-events: none;
        }
        
        .form-loading::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        
        /* Enhanced empty state */
        .empty-state .btn {
            margin-top: 1.5rem;
        }
        
        /* Success animations */
        @keyframes successPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .course-card.success {
            animation: successPulse 0.6s ease-in-out;
        }
        
        /* Responsive improvements */
        @media (max-width: 768px) {
            /* Responsive styles for mobile devices */
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>

