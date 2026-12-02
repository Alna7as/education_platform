<?php
/**
 * محتوى قسم الدورات
 * Courses Section Content
 */

// الحصول على كورسات المستخدم
$userCourses = getUserCourses($conn, $_SESSION['user_id']);
?>

<div class="courses-content">
    <div class="content-header">
        <h1>📚 حصصي</h1>
        <p>إدارة وتتبع تقدمك في الدورات المسجلة</p>
    </div>
    
    <div class="courses-section">
        <?php if (!empty($userCourses)): ?>
            <div class="courses-grid">
                <?php foreach ($userCourses as $course): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                            <span class="course-status status-<?php echo $course['status'] ?? 'active'; ?>">
                                <?php 
                                switch($course['status'] ?? 'active') {
                                    case 'active': echo 'نشط'; break;
                                    case 'completed': echo 'مكتمل'; break;
                                    case 'paused': echo 'متوقف'; break;
                                    default: echo 'نشط';
                                }
                                ?>
                            </span>
                        </div>
                        
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                        
                        <div class="course-progress">
                            <div class="progress-info">
                                <span>التقدم</span>
                                <span><?php echo number_format($course['progress_percentage'], 1); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $course['progress_percentage']; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="course-stats">
                            <div class="stat">
                                <span class="stat-number"><?php echo $course['lessons_completed'] ?? 0; ?></span>
                                <span class="stat-label">دروس مكتملة</span>
                            </div>
                            <div class="stat">
                                <span class="stat-number"><?php echo $course['total_lessons'] ?? 0; ?></span>
                                <span class="stat-label">إجمالي الدروس</span>
                            </div>
                        </div>
                        
                        <div class="course-actions">
                            <a href="course.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">
                                <?php echo ($course['status'] ?? 'active') == 'completed' ? 'مراجعة' : 'متابعة التعلم'; ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                </svg>
                <h3>لم تسجل في أي كورس بعد</h3>
                <p>ابدأ رحلة التعلم معنا من خلال التسجيل في أحد الكورسات المتاحة</p>
                <a href="courses.php" class="btn btn-primary">تصفح الكورسات</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.courses-content {
    padding: 20px;
}

.content-header {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
    background: linear-gradient(135deg, #00A8A8 0%, #00E5E5 50%, #00FFFF 100%);
    color: white;
    border-radius: 15px;
}

.content-header h1 {
    margin: 0 0 10px 0;
    font-size: 2rem;
}

.content-header p {
    margin: 0;
    font-size: 1.1rem;
    opacity: 0.9;
}

.courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 25px;
}

.course-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 8px 25px rgba(0, 168, 168, 0.1);
    border: 1px solid rgba(0, 168, 168, 0.1);
    transition: all 0.3s ease;
}

.course-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0, 168, 168, 0.15);
}

.course-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 15px;
}

.course-header h3 {
    margin: 0;
    color: #333;
    font-size: 1.3rem;
    flex: 1;
}

.course-status {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-active {
    background: #e8f5e8;
    color: #2e7d32;
}

.status-completed {
    background: #e3f2fd;
    color: #1976d2;
}

.status-paused {
    background: #fff3e0;
    color: #f57c00;
}

.course-description {
    color: #666;
    margin-bottom: 20px;
    line-height: 1.6;
}

.course-progress {
    margin-bottom: 20px;
}

.progress-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 0.9rem;
    color: #666;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: rgba(0, 168, 168, 0.1);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(135deg, #00A8A8, #00E5E5);
    transition: width 0.3s ease;
}

.course-stats {
    display: flex;
    justify-content: space-around;
    margin-bottom: 20px;
    padding: 15px;
    background: rgba(0, 168, 168, 0.05);
    border-radius: 10px;
}

.stat {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #00A8A8;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.8rem;
    color: #666;
}

.course-actions {
    display: flex;
    gap: 10px;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    flex: 1;
    text-align: center;
}

.btn-primary {
    background: linear-gradient(135deg, #00A8A8 0%, #00E5E5 50%, #00FFFF 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 168, 168, 0.3);
}

.btn-secondary {
    background: transparent;
    color: #00A8A8;
    border: 2px solid #00A8A8;
}

.btn-secondary:hover {
    background: #00A8A8;
    color: white;
    transform: translateY(-2px);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.empty-state svg {
    width: 80px;
    height: 80px;
    margin-bottom: 20px;
    opacity: 0.5;
    color: #00A8A8;
}

.empty-state h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.5rem;
}

.empty-state p {
    margin: 0 0 20px 0;
    font-size: 1.1rem;
}
</style>
