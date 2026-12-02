<div class="fade-in">
    <div class="card-header">
        <div class="header-actions">
            <h3>
                <i class="fas fa-list"></i>
                <?php
                switch ($action) {
                    case 'unused':
                        echo 'الأكواد غير المستخدمة';
                        break;
                    case 'used':
                        echo 'الأكواد المستخدمة';
                        break;
                    case 'expired':
                        echo 'الأكواد منتهية الصلاحية';
                        break;
                    default:
                        echo 'جميع الأكواد';
                }
                ?>
                (<?php echo $totalCodesCount; ?>)
            </h3>
            <div class="action-buttons">
                <?php if (count($codes) > 0): ?>
                    <button type="button" class="btn btn-sm btn-primary" onclick="selectAllCodes()">
                        <i class="fas fa-check-square"></i>
                        تحديد الكل
                    </button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="deselectAllCodes()">
                        <i class="fas fa-square"></i>
                        إلغاء التحديد
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" onclick="bulkActions()">
                        <i class="fas fa-tasks"></i>
                        إجراءات جماعية
                    </button>
                    <button type="button" class="btn btn-sm btn-info" onclick="printCodes()">
                        <i class="fas fa-print"></i>
                        طباعة الصفحة الحالية
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="printAllPages()">
                        <i class="fas fa-print"></i>
                        طباعة جميع الصفحات
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($codes)): ?>
            <div class="empty-state">
                <i class="fas fa-key"></i>
                <?php if ($totalCodesCount > 0): ?>
                    <p>لا توجد أكواد في هذه الصفحة.</p>
                    <p class="text-muted">إجمالي الأكواد: <?php echo $totalCodesCount; ?></p>
                <?php else: ?>
                    <p>لا توجد أكواد.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="codes-grid">
                <?php foreach ($codes as $code): ?>
                    <div class="code-card">
                        <div class="code-header">
                            <div class="code-status <?php 
                                if ($code['is_used']) {
                                    echo 'used';
                                } elseif (isset($code['expiry_date']) && $code['expiry_date'] && strtotime($code['expiry_date']) < time()) {
                                    echo 'expired';
                                } else {
                                    echo 'unused';
                                }
                            ?>">
                                <?php if ($code['is_used']): ?>
                                    <i class="fas fa-lock"></i>
                                    <span>مستخدم</span>
                                <?php elseif (isset($code['expiry_date']) && $code['expiry_date'] && strtotime($code['expiry_date']) < time()): ?>
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <span>منتهي الصلاحية</span>
                                <?php else: ?>
                                    <i class="fas fa-unlock"></i>
                                    <span>غير مستخدم</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!$code['is_used'] && (!isset($code['expiry_date']) || !$code['expiry_date'] || strtotime($code['expiry_date']) >= time())): ?>
                                <div class="code-checkbox">
                                    <input type="checkbox" name="selected_codes[]" value="<?php echo $code['id']; ?>" class="code-checkbox-input">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="code-content">
                            <div class="code-main">
                                <div class="code-text">
                                    <code><?php echo htmlspecialchars($code['code']); ?></code>
                                </div>
                                <button class="btn btn-sm btn-outline copy-btn" onclick="copyToClipboard('<?php echo $code['code']; ?>', this)">
                                    <i class="fas fa-copy"></i>
                                    نسخ
                                </button>
                            </div>
                            
                            <div class="code-info">
                                <div class="info-item">
                                    <i class="fas fa-book"></i>
                                    <span><?php echo htmlspecialchars($code['course_title']); ?></span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-calendar"></i>
                                    <?php 
                                    $createdAtRaw = isset($code['created_at']) ? $code['created_at'] : null;
                                    $createdAtText = ($createdAtRaw) ? date('Y-m-d H:i', strtotime($createdAtRaw)) : '—';
                                    ?>
                                    <span>تاريخ الإنشاء: <?php echo $createdAtText; ?></span>
                                </div>
                                <?php if (isset($code['expiry_date']) && $code['expiry_date']): ?>
                                    <div class="info-item">
                                        <i class="fas fa-clock"></i>
                                        <span class="<?php echo strtotime($code['expiry_date']) < time() ? 'text-danger' : 'text-success'; ?>">
                                            تاريخ الصلاحية: <?php echo date('Y-m-d', strtotime($code['expiry_date'])); ?>
                                            <?php if (strtotime($code['expiry_date']) < time()): ?>
                                                <i class="fas fa-exclamation-triangle" title="منتهي الصلاحية"></i>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($code['discount_type'])): ?>
                                    <div class="info-item">
                                        <span class="discount-badge">
                                            <i class="fas <?php echo ($code['discount_type'] === 'percent') ? 'fa-percentage' : 'fa-tag'; ?>"></i>
                                            <?php 
                                            if ($code['discount_type'] === 'percent') {
                                                echo ($code['discount_value'] ?? 0) . '%';
                                            } elseif ($code['discount_type'] === 'amount') {
                                                echo ($code['discount_value'] ?? 0) . ' ج.م';
                                            }
                                            ?>
                                        </span>
                                        <span class="text-success">خصم متاح</span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (isset($code['usage_limit']) && $code['usage_limit'] > 1): ?>
                                    <div class="info-item">
                                        <i class="fas fa-repeat" style="color: #17a2b8;"></i>
                                        <span class="text-info">عدد مرات الاستخدام: <?php echo $code['usage_limit']; ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($code['is_used']): ?>
                                    <div class="info-item">
                                        <i class="fas fa-user"></i>
                                        <span>المستخدم: <?php echo $code['used_by_name'] ? htmlspecialchars($code['used_by_name']) : '-'; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-clock"></i>
                                        <span>تاريخ الاستخدام: <?php echo $code['used_at'] ? date('Y-m-d H:i', strtotime($code['used_at'])) : '-'; ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="info-item">
                                        <i class="fas fa-hourglass-half"></i>
                                        <span>في انتظار الاستخدام</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="code-actions-mini">
                                    <button class="btn btn-xs btn-outline" onclick="copyToClipboard('<?php echo $code['code']; ?>', this)" title="نسخ الكود">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="code-actions">
                            <?php if (!$code['is_used'] && (!isset($code['expiry_date']) || !$code['expiry_date'] || strtotime($code['expiry_date']) >= time())): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا الكود؟')">
                                    <input type="hidden" name="code_id" value="<?php echo $code['id']; ?>">
                                    <button type="submit" name="delete_code" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                        حذف
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-section">
                    <div class="pagination-info">
                        <span>عرض <?php echo ($offset + 1); ?> إلى <?php echo min($offset + $itemsPerPage, $totalCodesCount); ?> من <?php echo $totalCodesCount; ?> كود</span>
                        <span class="page-numbers">الصفحة <?php echo $currentPage; ?> من <?php echo $totalPages; ?></span>
                    </div>
                    <div class="pagination">
                        <?php
                        // Build query string for pagination links
                        $queryParams = $_GET;
                        unset($queryParams['page']); // Remove existing page parameter
                        $queryString = http_build_query($queryParams);
                        $baseUrl = $_SERVER['PHP_SELF'] . ($queryString ? '?' . $queryString . '&' : '?');
                        ?>
                        
                        <!-- Previous Page -->
                        <?php if ($currentPage > 1): ?>
                            <a href="<?php echo $baseUrl; ?>page=<?php echo $currentPage - 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-right"></i>
                                السابق
                            </a>
                        <?php endif; ?>
                        
                        <!-- Page Numbers -->
                        <?php
                        $startPage = max(1, $currentPage - 2);
                        $endPage = min($totalPages, $currentPage + 2);
                        
                        // Show first page if not in range
                        if ($startPage > 1): ?>
                            <a href="<?php echo $baseUrl; ?>page=1" class="pagination-btn">1</a>
                            <?php if ($startPage > 2): ?>
                                <span class="pagination-ellipsis">...</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <a href="<?php echo $baseUrl; ?>page=<?php echo $i; ?>" 
                               class="pagination-btn <?php echo $i === $currentPage ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <!-- Show last page if not in range -->
                        <?php if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?>
                                <span class="pagination-ellipsis">...</span>
                            <?php endif; ?>
                            <a href="<?php echo $baseUrl; ?>page=<?php echo $totalPages; ?>" class="pagination-btn">
                                <?php echo $totalPages; ?>
                            </a>
                        <?php endif; ?>
                        
                        <!-- Next Page -->
                        <?php if ($currentPage < $totalPages): ?>
                            <a href="<?php echo $baseUrl; ?>page=<?php echo $currentPage + 1; ?>" class="pagination-btn">
                                التالي
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <!-- Quick Jump -->
                        <?php if ($totalPages > 5): ?>
                            <div class="pagination-jump">
                                <span>انتقال إلى:</span>
                                <input type="number" id="jumpPage" min="1" max="<?php echo $totalPages; ?>" 
                                       placeholder="<?php echo $currentPage; ?>" class="jump-input">
                                <button type="button" onclick="jumpToPage()" class="jump-btn">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
