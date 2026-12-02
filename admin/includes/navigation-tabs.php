<div class="tabs-section">
    <div class="tabs">
        <a href="subscription-codes.php" class="tab <?php echo !$action ? 'active' : ''; ?>">
            <i class="fas fa-list"></i>
            جميع الأكواد
        </a>
        <a href="subscription-codes.php?action=unused" class="tab <?php echo $action === 'unused' ? 'active' : ''; ?>">
            <i class="fas fa-unlock"></i>
            غير مستخدمة
        </a>
        <a href="subscription-codes.php?action=used" class="tab <?php echo $action === 'used' ? 'active' : ''; ?>">
            <i class="fas fa-lock"></i>
            مستخدمة
        </a>
        <a href="subscription-codes.php?action=expired" class="tab <?php echo $action === 'expired' ? 'active' : ''; ?>">
            <i class="fas fa-exclamation-triangle"></i>
            منتهية الصلاحية
        </a>
        <a href="subscription-codes.php?action=discount" class="tab <?php echo $action === 'discount' ? 'active' : ''; ?>">
            <i class="fas fa-percentage"></i>
            أكواد الخصم
        </a>
    </div>
</div>
