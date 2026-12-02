<?php
/**
 * الشريط الجانبي لصفحة الدرس - مبسط
 * Simplified Lesson Sidebar
 */
?>
<div class="lesson-sidebar">
    <!-- Course Info -->
    <div class="course-info-card">
        <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
        
        <div class="course-progress">
            <div class="progress-label">
                <span>التقدم في الكورس</span>
                <span><?php echo calculateCourseProgress($_SESSION['user_id'], $course['id']); ?>%</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo calculateCourseProgress($_SESSION['user_id'], $course['id']); ?>%"></div>
            </div>
        </div>
    </div>

    <!-- Lessons List -->
    <div class="lessons-list-card">
        <h3 class="lessons-list-title">دروس الكورس</h3>
        <ul class="lessons-list">
            <?php foreach ($courseProgress as $index => $l): ?>
                <?php
                $isCurrent = ($l['id'] == $lessonId);
                $isCompleted = (bool)$l['is_completed'];
                $itemClass = $isCurrent ? 'current' : ($isCompleted ? 'completed' : '');
                ?>
                <li class="lesson-item <?php echo $itemClass; ?>" onclick="window.location.href='lesson.php?id=<?php echo $l['id']; ?>'">
                    <div class="lesson-icon">
                        <i class="fas fa-play"></i>
                    </div>
                    <div class="lesson-item-info">
                        <h4 class="lesson-item-title"><?php echo htmlspecialchars($l['title']); ?></h4>
                        <span class="lesson-item-duration"><?php echo formatDuration($l['duration']); ?></span>
                    </div>
                    <div class="lesson-status">
                        <?php echo $isCompleted ? '✓' : ($isCurrent ? '▶' : '○'); ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- PDF Section -->
    <?php if ($lesson['pdf_path']): ?>
        <div class="pdf-section">
            <h3 class="pdf-title">
                <i class="fas fa-file-pdf"></i>
                ملاحظات الدرس
            </h3>
            <button class="pdf-download-btn" onclick="downloadPDF('<?php echo htmlspecialchars($lesson['pdf_path']); ?>')">
                <i class="fas fa-download"></i>
                تحميل الملف
            </button>
        </div>
    <?php endif; ?>
</div>
