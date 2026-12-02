<div class="stats-section">
    <div class="stats-grid">
        <div class="stat-card fade-in">
            <div class="stat-icon">
                <i class="fas fa-key" style="color: #667eea;"></i>
            </div>
            <div class="stat-number"><?php echo $totalCodes; ?></div>
            <div class="stat-label">إجمالي الأكواد</div>
            <div class="stat-trend">
                <i class="fas fa-chart-line"></i>
                <span>آخر 7 أيام: +<?php echo fetchOne("SELECT COUNT(*) as count FROM subscription_codes WHERE used_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")['count']; ?></span>
            </div>
        </div>

        <div class="stat-card fade-in">
            <div class="stat-icon">
                <i class="fas fa-unlock" style="color: #56ab2f;"></i>
            </div>
            <div class="stat-number"><?php echo $unusedCodes; ?></div>
            <div class="stat-label">غير مستخدمة</div>
            <div class="stat-percentage">
                <?php echo $totalCodes > 0 ? round(($unusedCodes / $totalCodes) * 100, 1) : 0; ?>%
            </div>
        </div>

        <div class="stat-card fade-in">
            <div class="stat-icon">
                <i class="fas fa-lock" style="color: #f093fb;"></i>
            </div>
            <div class="stat-number"><?php echo $usedCodes; ?></div>
            <div class="stat-label">مستخدمة</div>
            <div class="stat-percentage">
                <?php echo $totalCodes > 0 ? round(($usedCodes / $totalCodes) * 100, 1) : 0; ?>%
            </div>
        </div>

        <div class="stat-card fade-in">
            <div class="stat-icon">
                <i class="fas fa-fire" style="color: #ff6b6b;"></i>
            </div>
            <div class="stat-number"><?php echo fetchOne("SELECT COUNT(*) as count FROM subscription_codes WHERE used_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)")['count']; ?></div>
            <div class="stat-label">مستخدمة اليوم</div>
            <div class="stat-trend">
                <i class="fas fa-arrow-up"></i>
                <span>نشاط عالي</span>
            </div>
        </div>

        <div class="stat-card fade-in">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i>
            </div>
            <div class="stat-number"><?php echo $expiredCodes; ?></div>
            <div class="stat-label">منتهية الصلاحية</div>
            <div class="stat-trend">
                <i class="fas fa-clock"></i>
                <span>تحتاج مراجعة</span>
            </div>
        </div>

        <div class="stat-card fade-in">
            <div class="stat-icon">
                <i class="fas fa-percentage" style="color: #ffc107;"></i>
            </div>
            <div class="stat-number"><?php echo $discountCodes; ?></div>
            <div class="stat-label">أكواد الخصم</div>
            <div class="stat-trend">
                <i class="fas fa-tags"></i>
                <span>خصومات متاحة</span>
            </div>
        </div>
    </div>
</div>
