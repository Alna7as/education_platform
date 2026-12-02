<?php
/**
 * شريط التنقل لصفحة الدرس
 * Lesson Navigation Bar
 */
?>
<nav class="lesson-nav">
    <div class="nav-content">
        <a href="course.php?id=<?php echo $course['id']; ?>" class="nav-logo" onclick="stopWatermarkTimer()">
            <i class="fas fa-arrow-right"></i> العودة للكورس
        </a>
        <div class="nav-actions">
            <a href="dashboard.php" class="nav-btn" onclick="stopWatermarkTimer()">
                <i class="fas fa-home"></i> الرئيسية
            </a>
            <a href="courses.php" class="nav-btn" onclick="stopWatermarkTimer()">
                <i class="fas fa-book"></i> الكورسات
            </a>
        </div>
    </div>
</nav>
