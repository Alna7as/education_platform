<?php
/**
 * قسم الفيديو في صفحة الدرس - مبسط
 * Simplified Video Section for Lesson Page
 */
?>
<div class="video-section">
    <div class="video-container">
        <?php if ($lesson['video_path']): ?>
            <?php if (strpos($lesson['video_path'], '<iframe') !== false || strpos($lesson['video_path'], '<video') !== false): ?>
                <!-- HTML Embed Code -->
                <div class="video-embed-container">
                    <?php echo $lesson['video_path']; ?>
                    <!-- علامة مائية بسيطة -->
                    <div class="simple-watermark">
                        <?php echo htmlspecialchars($currentUser['name'] ?? ''); ?> - <?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>
                    </div>
                </div>
            <?php elseif (preg_match('~^https?://~', $lesson['video_path'])): ?>
                <!-- Bunny CDN Video -->
                <?php if (preg_match('/iframe\.mediadelivery\.net\/play\/(\d+)\/([a-f0-9-]+)/', $lesson['video_path'], $matches)): ?>
                    <iframe class="video-player" 
                            src="<?php echo htmlspecialchars($lesson['video_path']); ?>" 
                            frameborder="0" 
                            allowfullscreen
                            allow="autoplay; fullscreen">
                    </iframe>
                    <!-- علامة مائية بسيطة -->
                    <div class="simple-watermark">
                        <?php echo htmlspecialchars($currentUser['name'] ?? ''); ?> - <?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>
                    </div>
                <!-- YouTube Video -->
                <?php elseif (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $lesson['video_path'], $matches)): ?>
                    <?php 
                        $ytId = $matches[1];
                        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                        $origin = $scheme . '://' . $host;
                        $ytSrc = 'https://www.youtube.com/embed/' . $ytId
                            . '?autoplay=0&rel=0&modestbranding=1&playsinline=1&enablejsapi=1&disablekb=1&fs=1&controls=0&origin='
                            . urlencode($origin);
                    ?>
                    <div class="player" data-type="youtube">
                        <div class="player__media">
                            <iframe id="youtube-player"
                                    class="video-player" 
                                    src="<?php echo $ytSrc; ?>" 
                                    frameborder="0" 
                                    allow="autoplay; fullscreen; picture-in-picture"
                                    referrerpolicy="origin-when-cross-origin"
                                    allowfullscreen>
                            </iframe>
                            <div class="player__mask" aria-hidden="true"></div>
                        </div>
                        <div class="player__controls" data-for="iframe">
                            <button class="ctrl ctrl-play" aria-label="تشغيل/إيقاف"><i class="fas fa-play"></i></button>
                            <input type="range" class="ctrl ctrl-seek" min="0" max="100" value="0" step="1"/>
                            <span class="ctrl ctrl-time">00:00 / 00:00</span>
                            <button class="ctrl ctrl-mute" aria-label="كتم"><i class="fas fa-volume-up"></i></button>
                            <input type="range" class="ctrl ctrl-volume" min="0" max="1" step="0.01" value="1"/>
                            <button class="ctrl ctrl-fullscreen" aria-label="ملء الشاشة"><i class="fas fa-expand"></i></button>
                        </div>
                        <!-- علامة مائية بسيطة -->
                        <div class="simple-watermark">
                            <?php echo htmlspecialchars($currentUser['name'] ?? ''); ?> - <?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>
                        </div>
                    </div>
                <!-- Vimeo Video -->
                <?php elseif (preg_match('/vimeo\.com\/(\d+)/', $lesson['video_path'], $matches)): ?>
                    <iframe class="video-player" 
                            src="https://player.vimeo.com/video/<?php echo $matches[1]; ?>?autoplay=0" 
                            frameborder="0" 
                            allowfullscreen>
                    </iframe>
                    <!-- علامة مائية بسيطة -->
                    <div class="simple-watermark">
                        <?php echo htmlspecialchars($currentUser['name'] ?? ''); ?> - <?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>
                    </div>
                <!-- Direct MP4 or other video -->
                <?php else: ?>
                    <video class="video-player" controls>
                        <source src="<?php echo htmlspecialchars($lesson['video_path']); ?>" type="video/mp4">
                        متصفحك لا يدعم تشغيل الفيديو.
                    </video>
                    <!-- علامة مائية بسيطة -->
                    <div class="simple-watermark">
                        <?php echo htmlspecialchars($currentUser['name'] ?? ''); ?> - <?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Local Video File -->
                <video class="video-player" controls>
                    <source src="uploads/videos/<?php echo htmlspecialchars($lesson['video_path']); ?>" type="video/mp4">
                    متصفحك لا يدعم تشغيل الفيديو.
                </video>
                <!-- علامة مائية بسيطة -->
                <div class="simple-watermark">
                    <?php echo htmlspecialchars($currentUser['name'] ?? ''); ?> - <?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- No Video Available -->
            <div class="video-placeholder">
                <div class="play-button">
                    <i class="fas fa-video-slash"></i>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="lesson-info">
        <h1 class="lesson-title"><?php echo htmlspecialchars($lesson['title']); ?></h1>
        
        <div class="lesson-meta">
            <div class="meta-item">
                <i class="fas fa-clock"></i>
                <span><?php echo formatDuration($lesson['duration']); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-list-ol"></i>
                <span>الدرس <?php echo $currentIndex + 1; ?> من <?php echo count($allLessons); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-book"></i>
                <span><?php echo htmlspecialchars($course['title']); ?></span>
            </div>
        </div>

        <?php if ($lesson['description']): ?>
            <div class="lesson-description">
                <?php echo nl2br(htmlspecialchars($lesson['description'])); ?>
            </div>
        <?php endif; ?>

        <!-- Navigation Buttons -->
        <div class="lesson-navigation">
            <?php if ($prevLesson): ?>
                <a href="lesson.php?id=<?php echo $prevLesson['id']; ?>" class="nav-lesson-btn">
                    <i class="fas fa-chevron-right"></i>
                    <span>الدرس السابق</span>
                </a>
            <?php else: ?>
                <span class="nav-lesson-btn" disabled>
                    <i class="fas fa-chevron-right"></i>
                    <span>الدرس السابق</span>
                </span>
            <?php endif; ?>

            <?php if ($nextLesson): ?>
                <a href="lesson.php?id=<?php echo $nextLesson['id']; ?>" class="nav-lesson-btn">
                    <span>الدرس التالي</span>
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php else: ?>
                <span class="nav-lesson-btn" disabled>
                    <span>الدرس التالي</span>
                    <i class="fas fa-chevron-left"></i>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>
