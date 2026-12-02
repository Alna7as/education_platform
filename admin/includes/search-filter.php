<div class="fade-in">
    <div class="card-header">
        <h4><i class="fas fa-search"></i> البحث والفلترة المتقدمة</h4>
    </div>
    <div class="card-body">
        <form method="GET" class="search-filter-form">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">البحث:</label>
                    <input type="text" name="search" class="form-control" placeholder="البحث في الأكواد أو الدورات" 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">الدورة:</label>
                    <select name="course_id" class="form-control">
                        <option value="">جميع الدورات</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>" <?php echo $courseFilter == $course['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">الحالة:</label>
                    <select name="status" class="form-control">
                        <option value="">جميع الحالات</option>
                        <option value="unused" <?php echo $statusFilter === 'unused' ? 'selected' : ''; ?>>غير مستخدمة</option>
                        <option value="used" <?php echo $statusFilter === 'used' ? 'selected' : ''; ?>>مستخدمة</option>
                        <option value="expired" <?php echo $statusFilter === 'expired' ? 'selected' : ''; ?>>منتهية الصلاحية</option>
                        <option value="valid" <?php echo $statusFilter === 'valid' ? 'selected' : ''; ?>>صالحة</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">تاريخ الإنشاء:</label>
                    <select name="date_filter" class="form-control">
                        <option value="">جميع التواريخ</option>
                        <option value="today" <?php echo isset($_GET['date_filter']) && $_GET['date_filter'] === 'today' ? 'selected' : ''; ?>>اليوم</option>
                        <option value="week" <?php echo isset($_GET['date_filter']) && $_GET['date_filter'] === 'week' ? 'selected' : ''; ?>>آخر أسبوع</option>
                        <option value="month" <?php echo isset($_GET['date_filter']) && $_GET['date_filter'] === 'month' ? 'selected' : ''; ?>>آخر شهر</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">ترتيب حسب:</label>
                    <select name="sort" class="form-control">
                        <option value="newest" <?php echo (!isset($_GET['sort']) || $_GET['sort'] === 'newest') ? 'selected' : ''; ?>>الأحدث</option>
                        <option value="oldest" <?php echo isset($_GET['sort']) && $_GET['sort'] === 'oldest' ? 'selected' : ''; ?>>الأقدم</option>
                        <option value="code" <?php echo isset($_GET['sort']) && $_GET['sort'] === 'code' ? 'selected' : ''; ?>>حسب الكود</option>
                        <option value="course" <?php echo isset($_GET['sort']) && $_GET['sort'] === 'course' ? 'selected' : ''; ?>>حسب الدورة</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">نوع الخصم:</label>
                    <select name="discount_filter" class="form-control">
                        <option value="">جميع الأنواع</option>
                        <option value="percentage" <?php echo isset($_GET['discount_filter']) && $_GET['discount_filter'] === 'percentage' ? 'selected' : ''; ?>>نسبة مئوية</option>
                        <option value="fixed" <?php echo isset($_GET['discount_filter']) && $_GET['discount_filter'] === 'fixed' ? 'selected' : ''; ?>>مبلغ ثابت</option>
                        <option value="none" <?php echo isset($_GET['discount_filter']) && $_GET['discount_filter'] === 'none' ? 'selected' : ''; ?>>بدون خصم</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">عدد العناصر في الصفحة:</label>
                    <select name="per_page" class="form-control">
                        <option value="10" <?php echo $itemsPerPage === 10 ? 'selected' : ''; ?>>10</option>
                        <option value="25" <?php echo $itemsPerPage === 25 ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo $itemsPerPage === 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $itemsPerPage === 100 ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    بحث
                </button>
                <?php if ($search || $courseFilter || $statusFilter || $discountFilter || isset($_GET['date_filter']) || isset($_GET['sort']) || isset($_GET['limit'])): ?>
                    <a href="subscription-codes.php" class="btn btn-outline">
                        <i class="fas fa-times"></i>
                        مسح الفلاتر
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
