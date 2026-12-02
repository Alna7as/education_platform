<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
requireAdmin();

$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

// Restrictive sanitizer for video embed HTML
function sanitizeEmbed($html) {
    $allowedTags = '<iframe><video><source><div>';
    $clean = strip_tags($html, $allowedTags);
    // Remove inline event handlers and javascript: URLs
    $clean = preg_replace('/\son\\w+=\"[^\"]*\"/i', '', $clean);
    $clean = preg_replace("/\son\\w+='[^']*'/i", '', $clean);
    $clean = preg_replace('/javascript:/i', '', $clean);
    return $clean;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_lesson']) || isset($_POST['edit_lesson'])) {
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $orderNumber = (int)$_POST['order_number'];
        $duration = (int)$_POST['duration'];
        $courseId = (int)$_POST['course_id'];
        $videoSource = $_POST['video_source'] ?? 'upload';
        $videoUrl = trim($_POST['video_url'] ?? '');
        $videoEmbed = trim($_POST['video_embed'] ?? '');
        
        // Validate required fields
        if (empty($title) || empty($courseId)) {
            $error = "جميع الحقول مطلوبة";
        } else {
            // Handle video source (upload, URL, or HTML embed)
            $videoPath = null;
            if ($videoSource === 'url' && $videoUrl !== '') {
                if (!filter_var($videoUrl, FILTER_VALIDATE_URL)) {
                    $error = "رابط الفيديو غير صالح";
                } else {
                    $videoPath = $videoUrl; // نخزّن الرابط مباشرة
                }
            } elseif ($videoSource === 'embed' && $videoEmbed !== '') {
                // Validate and sanitize HTML embed code
                if (strpos($videoEmbed, '<iframe') === false && strpos($videoEmbed, '<video') === false) {
                    $error = "كود التضمين يجب أن يحتوي على iframe أو video";
                } else {
                    $sanitized = sanitizeEmbed($videoEmbed);
                    if (trim($sanitized) === '') {
                        $error = "كود التضمين غير صالح بعد التحقق";
                    } else {
                        $videoPath = $sanitized; // نخزّن كود التضمين بعد التنقية
                    }
                }
            } else {
                if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
                    $videoPath = uploadFile($_FILES['video'], '../uploads/videos', ['mp4', 'avi', 'mov', 'mkv']);
                    if (!$videoPath) {
                        $error = "فشل في رفع الفيديو";
                    }
                }
            }
            
            // Handle PDF upload
            $pdfPath = null;
            if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
                $pdfPath = uploadFile($_FILES['pdf'], '../uploads/pdfs', ['pdf']);
                if (!$pdfPath) {
                    $error = "فشل في رفع الملف PDF";
                }
            }
            
            if (!isset($error)) {
                if (isset($_POST['add_lesson'])) {
                    // Add new lesson
                    executeQuery("
                        INSERT INTO lessons (course_id, title, description, order_number, duration, video_path, pdf_path)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ", [$courseId, $title, $description, $orderNumber, $duration, $videoPath, $pdfPath]);
                    
                    // Update course lessons count
                    executeQuery("
                        UPDATE courses 
                        SET lessons_count = (SELECT COUNT(*) FROM lessons WHERE course_id = ? AND is_active = 1)
                        WHERE id = ?
                    ", [$courseId, $courseId]);
                    
                    $success = "تم إضافة الدرس بنجاح";
                } else {
                    // Edit existing lesson
                    $lessonId = (int)$_POST['lesson_id'];
                    $updateFields = "title = ?, description = ?, order_number = ?, duration = ?";
                    $params = [$title, $description, $orderNumber, $duration];
                    
                    if ($videoPath) {
                        $updateFields .= ", video_path = ?";
                        $params[] = $videoPath;
                    }
                    if ($pdfPath) {
                        $updateFields .= ", pdf_path = ?";
                        $params[] = $pdfPath;
                    }
                    
                    $params[] = $lessonId;
                    executeQuery("UPDATE lessons SET {$updateFields} WHERE id = ?", $params);
                    
                    $success = "تم تحديث الدرس بنجاح";
                }
            }
        }
    } elseif (isset($_POST['delete_lesson'])) {
        $lessonId = (int)$_POST['lesson_id'];
        $courseId = (int)$_POST['course_id'];
        
        executeQuery("UPDATE lessons SET is_active = 0 WHERE id = ?", [$lessonId]);
        
        // Update course lessons count
        executeQuery("
            UPDATE courses 
            SET lessons_count = (SELECT COUNT(*) FROM lessons WHERE course_id = ? AND is_active = 1)
            WHERE id = ?
        ", [$courseId, $courseId]);
        
        $success = "تم حذف الدرس بنجاح";
    }
}

// Get course details
$course = null;
if ($courseId) {
    $course = getCourseByIdWrapper($courseId);
}

// Get lesson to edit
$lessonToEdit = null;
if ($editId) {
    $lessonToEdit = getLessonById($editId);
    if ($lessonToEdit) {
        $courseId = $lessonToEdit['course_id'];
        $course = getCourseByIdWrapper($courseId);
    }
}

// Get all courses for dropdown
$courses = getAllCourses();

// Get lessons for current course
$lessons = [];
if ($courseId) {
    $lessons = getLessonsByCourseId($courseId);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الدروس - لوحة تحكم المدير</title>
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
                        <i class="fas fa-play-circle"></i>
                        إدارة الدروس
                    </h1>
                    <p class="page-subtitle">إدارة دروس الدورات التعليمية</p>
                </div>
                <div class="header-actions">
                    <a href="courses.php" class="btn btn-outline">
                        <i class="fas fa-arrow-right"></i>
                        العودة للدورات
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

        <!-- Course Selection -->
        <div class="card fade-in">
            <div class="card-header">
                <h3>
                    <i class="fas fa-book"></i>
                    اختيار الدورة
                </h3>
            </div>
            <div class="card-body">
                <form method="GET" class="course-selection-form">
                    <div class="form-group">
                        <label for="course_id" class="form-label">الدورة:</label>
                        <select name="course_id" id="course_id" class="form-control" onchange="this.form.submit()">
                            <option value="">اختر دورة...</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $courseId == $c['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($course): ?>
            <!-- Course Info -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-info-circle"></i>
                        معلومات الدورة
                    </h3>
                </div>
                <div class="card-body">
                    <div class="course-info">
                        <div class="course-details">
                            <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                            <p><?php echo htmlspecialchars($course['description']); ?></p>
                        </div>
                        <div class="course-stats">
                            <div class="stat-item">
                                <i class="fas fa-play-circle"></i>
                                <span><?php echo $course['lessons_count']; ?> درس</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-clock"></i>
                                <span><?php echo formatDuration($course['duration']); ?></span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-credit-card"></i>
                                <span><?php echo formatPrice($course['price']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Add/Edit Lesson Form -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-plus"></i>
                        <?php echo $lessonToEdit ? 'تعديل الدرس' : 'إضافة درس جديد'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" class="lesson-form">
                        <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                        <?php if ($lessonToEdit): ?>
                            <input type="hidden" name="lesson_id" value="<?php echo $lessonToEdit['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="title" class="form-label">عنوان الدرس *</label>
                                <input type="text" id="title" name="title" class="form-control" 
                                       value="<?php echo $lessonToEdit ? htmlspecialchars($lessonToEdit['title']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="order_number" class="form-label">ترتيب الدرس</label>
                                <input type="number" id="order_number" name="order_number" class="form-control" 
                                       value="<?php echo $lessonToEdit ? $lessonToEdit['order_number'] : (count($lessons) + 1); ?>" min="1">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="form-label">وصف الدرس</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo $lessonToEdit ? htmlspecialchars($lessonToEdit['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="duration" class="form-label">مدة الدرس (دقائق)</label>
                                <input type="number" id="duration" name="duration" class="form-control" 
                                       value="<?php echo $lessonToEdit ? $lessonToEdit['duration'] : ''; ?>" min="1">
                            </div>
                            <div class="form-group">
                                <label class="form-label">مصدر الفيديو</label>
                                <?php
                                    $initialVideoSource = 'upload';
                                    if (isset($_POST['video_source'])) {
                                        $initialVideoSource = $_POST['video_source'];
                                    } elseif ($lessonToEdit && !empty($lessonToEdit['video_path'])) {
                                        if (preg_match('~^https?://~', $lessonToEdit['video_path'])) {
                                            $initialVideoSource = 'url';
                                        } elseif (strpos($lessonToEdit['video_path'], '<iframe') !== false || strpos($lessonToEdit['video_path'], '<video') !== false) {
                                            $initialVideoSource = 'embed';
                                        } else {
                                            $initialVideoSource = 'upload';
                                        }
                                    }
                                ?>
                                <select name="video_source" id="video_source" class="form-control" onchange="toggleVideoInputs()">
                                    <option value="upload" <?php echo $initialVideoSource==='upload' ? 'selected' : ''; ?>>رفع ملف</option>
                                    <option value="url" <?php echo $initialVideoSource==='url' ? 'selected' : ''; ?>>رابط خارجي</option>
                                    <option value="embed" <?php echo $initialVideoSource==='embed' ? 'selected' : ''; ?>>كود HTML</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row" id="video_upload_row">
                            <div class="form-group">
                                <label for="video" class="form-label">ملف الفيديو</label>
                                <input type="file" id="video" name="video" class="form-control" accept="video/*">
                                <?php if ($lessonToEdit && $lessonToEdit['video_path'] && !preg_match('~^https?://~', $lessonToEdit['video_path'])): ?>
                                    <small class="text-muted">الفيديو الحالي: <?php echo $lessonToEdit['video_path']; ?></small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row" id="video_url_row" style="display:none;">
                            <div class="form-group" style="width:100%;">
                                <label for="video_url" class="form-label">رابط الفيديو (YouTube/Vimeo/MP4 مباشر)</label>
                                <input type="url" id="video_url" name="video_url" class="form-control" placeholder="https://..." value="<?php echo isset($_POST['video_url']) ? htmlspecialchars($_POST['video_url']) : ($lessonToEdit && preg_match('~^https?://~', $lessonToEdit['video_path']) ? htmlspecialchars($lessonToEdit['video_path']) : ''); ?>">
                            </div>
                        </div>

                        <div class="form-row" id="video_embed_row" style="display:none;">
                            <div class="form-group" style="width:100%;">
                                <label for="video_embed" class="form-label">كود HTML (iframe/video)</label>
                                <textarea id="video_embed" name="video_embed" class="form-control" rows="4" placeholder="<div style='position:relative;padding-top:56.25%;'><iframe src='...' style='border:0;position:absolute;top:0;height:100%;width:100%;' allowfullscreen></iframe></div>"><?php echo isset($_POST['video_embed']) ? htmlspecialchars($_POST['video_embed']) : ($lessonToEdit && (strpos($lessonToEdit['video_path'], '<iframe') !== false || strpos($lessonToEdit['video_path'], '<video') !== false) ? htmlspecialchars($lessonToEdit['video_path']) : ''); ?></textarea>
                                <small class="text-muted">يمكنك لصق كود iframe أو video كامل هنا</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="pdf" class="form-label">ملف PDF (ملاحظات)</label>
                            <input type="file" id="pdf" name="pdf" class="form-control" accept=".pdf">
                            <?php if ($lessonToEdit && $lessonToEdit['pdf_path']): ?>
                                <small class="text-muted">الملف الحالي: <?php echo $lessonToEdit['pdf_path']; ?></small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-actions">
                            <?php if ($lessonToEdit): ?>
                                <button type="submit" name="edit_lesson" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    تحديث الدرس
                                </button>
                                <a href="lessons.php?course_id=<?php echo $courseId; ?>" class="btn btn-outline">
                                    <i class="fas fa-times"></i>
                                    إلغاء
                                </a>
                            <?php else: ?>
                                <button type="submit" name="add_lesson" class="btn btn-primary">
                                    <i class="fas fa-plus"></i>
                                    إضافة الدرس
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Lessons List -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-list"></i>
                        دروس الدورة (<?php echo count($lessons); ?>)
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($lessons)): ?>
                        <div class="empty-state">
                            <i class="fas fa-play-circle"></i>
                            <p>لا توجد دروس لهذه الدورة بعد.</p>
                        </div>
                    <?php else: ?>
                        <div class="lessons-grid">
                            <?php foreach ($lessons as $lesson): ?>
                                <div class="lesson-card">
                                    <div class="lesson-header">
                                        <div class="lesson-number"><?php echo $lesson['order_number']; ?></div>
                                        <div class="lesson-actions">
                                            <a href="lessons.php?course_id=<?php echo $courseId; ?>&edit=<?php echo $lesson['id']; ?>" 
                                               class="btn btn-sm btn-outline">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا الدرس؟')">
                                                <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                                                <input type="hidden" name="lesson_id" value="<?php echo $lesson['id']; ?>">
                                                <button type="submit" name="delete_lesson" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="lesson-content">
                                        <h4><?php echo htmlspecialchars($lesson['title']); ?></h4>
                                        <?php if ($lesson['description']): ?>
                                            <p><?php echo htmlspecialchars($lesson['description']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="lesson-meta">
                                        <div class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?php echo formatDuration($lesson['duration']); ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-video"></i>
                                            <span><?php echo $lesson['video_path'] ? 'متوفر' : 'غير متوفر'; ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-file-pdf"></i>
                                            <span><?php echo $lesson['pdf_path'] ? 'متوفر' : 'غير متوفر'; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card fade-in">
                <div class="card-body">
                    <div class="empty-state">
                        <i class="fas fa-book"></i>
                        <p>يرجى اختيار دورة لإدارة دروسها.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <style>
    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        color: white;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .page-title {
        font-size: 2rem;
        font-weight: 700;
        margin: 0 0 0.5rem 0;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .page-subtitle {
        margin: 0;
        opacity: 0.9;
        font-size: 1.1rem;
    }

    /* Course Selection */
    .course-selection-form {
        display: flex;
        align-items: end;
        gap: 1rem;
    }

    /* Course Info */
    .course-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 2rem;
    }

    .course-details h4 {
        margin: 0 0 0.5rem 0;
        font-size: 1.3rem;
        color: var(--text-primary);
        font-weight: 700;
    }

    .course-details p {
        margin: 0;
        color: var(--text-secondary);
        font-weight: 500;
        font-size: 0.95rem;
    }

    .course-stats {
        display: flex;
        gap: 1.5rem;
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        background: rgba(102, 126, 234, 0.1);
        border-radius: 12px;
        color: var(--primary-color);
        font-weight: 600;
        font-size: 0.95rem;
    }

    /* Lesson Form */
    .lesson-form {
        max-width: 800px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }

    /* Lessons Grid */
    .lessons-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 2rem;
        padding: 1rem 0;
    }

    .lesson-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .lesson-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
    }

    .lesson-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 16px 48px rgba(102, 126, 234, 0.25);
        border-color: rgba(102, 126, 234, 0.3);
    }

    .lesson-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(102, 126, 234, 0.1);
    }

    .lesson-number {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 1.2rem;
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.4);
        border: 3px solid rgba(255, 255, 255, 0.2);
    }

    .lesson-actions {
        display: flex;
        gap: 0.5rem;
    }

    .lesson-actions .btn {
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .lesson-actions .btn-outline {
        border: 2px solid #667eea;
        color: #667eea;
        background: rgba(102, 126, 234, 0.05);
    }

    .lesson-actions .btn-outline:hover {
        background: #667eea;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .lesson-actions .btn-danger {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        border: none;
        color: white;
    }

    .lesson-actions .btn-danger:hover {
        background: linear-gradient(135deg, #c53030 0%, #9c2626 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3);
    }

    .lesson-content h4 {
        margin: 0 0 0.5rem 0;
        font-size: 1.2rem;
        color: #2d3748;
        font-weight: 700;
        line-height: 1.4;
    }

    .lesson-content p {
        margin: 0 0 1rem 0;
        color: #4a5568;
        font-size: 0.95rem;
        font-weight: 500;
        line-height: 1.5;
    }

    .lesson-meta {
        display: flex;
        gap: 0.8rem;
        flex-wrap: wrap;
        margin-top: 1.5rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(102, 126, 234, 0.1);
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #4a5568;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        background: rgba(102, 126, 234, 0.08);
        border-radius: 20px;
        border: 1px solid rgba(102, 126, 234, 0.15);
    }

    .meta-item i {
        color: #667eea;
        font-size: 1rem;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #4a5568;
        background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
        border-radius: 16px;
        border: 2px dashed rgba(102, 126, 234, 0.2);
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1.5rem;
        color: #667eea;
        opacity: 0.7;
    }

    .empty-state p {
        font-size: 1.2rem;
        margin: 0;
        font-weight: 600;
        color: #2d3748;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .header-content {
            flex-direction: column;
            text-align: center;
            gap: 1rem;
        }

        .course-info {
            flex-direction: column;
            text-align: center;
        }

        .course-stats {
            justify-content: center;
        }

        .form-row {
            grid-template-columns: 1fr;
        }

        .lessons-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-submit form when course is selected
        document.getElementById('course_id').addEventListener('change', function() {
            if (this.value) {
                this.form.submit();
            }
        });

        // Toggle video inputs by source
        window.toggleVideoInputs = function() {
            var sel = document.getElementById('video_source');
            var uploadRow = document.getElementById('video_upload_row');
            var urlRow = document.getElementById('video_url_row');
            var embedRow = document.getElementById('video_embed_row');
            if (!sel || !uploadRow || !urlRow || !embedRow) return;
            
            // Hide all rows first
            uploadRow.style.display = 'none';
            urlRow.style.display = 'none';
            embedRow.style.display = 'none';
            
            // Show the selected row
            if (sel.value === 'url') {
                urlRow.style.display = '';
            } else if (sel.value === 'embed') {
                embedRow.style.display = '';
            } else {
                uploadRow.style.display = '';
            }
        };
        toggleVideoInputs();

        // Add animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.5s ease';
            observer.observe(el);
        });
    });
    </script>
</body>
</html>
