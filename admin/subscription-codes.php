<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
requireAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$codeId = isset($_GET['code_id']) ? (int)$_GET['code_id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if this is a duplicate submission
    if (isset($_POST['form_token'])) {
        $formToken = $_POST['form_token'];
        if (isset($_SESSION['last_form_token']) && $_SESSION['last_form_token'] === $formToken) {
            // This is a duplicate submission, redirect to prevent refresh issues
            header('Location: ' . $_SERVER['PHP_SELF'] . '?success=duplicate_prevented');
            exit;
        }
        $_SESSION['last_form_token'] = $formToken;
    }
    
    if (isset($_POST['generate_codes'])) {
        $courseId = (int)$_POST['course_id'];
        $count = (int)$_POST['count'];
        $prefix = sanitize($_POST['prefix']);
        $codeLength = (int)$_POST['code_length'];
        $codeType = sanitize($_POST['code_type']);
        $customCode = sanitize($_POST['custom_code'] ?? '');
        $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
        $discountType = sanitize($_POST['discount_type']);
        $discountValue = !empty($_POST['discount_value']) ? (float)$_POST['discount_value'] : null;
        // Normalize discount type/value to DB enum ('amount','percent')
        $discountTypeDb = null;
        $discountValueDb = $discountValue;
        if ($discountType === 'percentage') {
            $discountTypeDb = 'percent';
            if ($discountValueDb !== null) { $discountValueDb = max(0, min(100, $discountValueDb)); }
        } elseif ($discountType === 'fixed') {
            $discountTypeDb = 'amount';
            if ($discountValueDb !== null) { $discountValueDb = max(0, $discountValueDb); }
        } else {
            $discountTypeDb = null;
            $discountValueDb = null;
        }
        $usageLimit = (int)$_POST['usage_limit'] ?? 1;
        
        if ($courseId && $count > 0 && $count <= 100 && $codeLength >= 4 && $codeLength <= 20) {
            $generatedCodes = [];
            $maxAttempts = 1000; // Prevent infinite loops
            
            for ($i = 0; $i < $count; $i++) {
                $attempts = 0;
                do {
                    if ($codeType === 'custom' && !empty($customCode)) {
                        // Use custom code
                        $code = $prefix . $customCode;
                    } else {
                        // Generate random code based on type
                        $randomPart = generateRandomCode($codeLength, $codeType);
                        $code = $prefix . $randomPart;
                    }
                    $attempts++;
                    
                    // Check if code already exists
                    $existingCode = fetchOne("SELECT id FROM subscription_codes WHERE code = ?", [$code]);
                    
                    if ($attempts >= $maxAttempts) {
                        $error = "فشل في إنشاء كود فريد بعد {$maxAttempts} محاولة";
                        break 2;
                    }
                } while ($existingCode);
                
                if (!isset($error)) {
                    executeQuery("
                        INSERT INTO subscription_codes (code, course_id, expiry_date, discount_type, discount_value, usage_limit)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ", [$code, $courseId, $expiryDate, $discountTypeDb, $discountValueDb, $usageLimit]);
                    
                    $generatedCodes[] = $code;
                }
            }
            
            if (!isset($error)) {
                $success = "تم إنشاء " . count($generatedCodes) . " كود بنجاح";
            }
        } else {
            $error = "يرجى التأكد من صحة البيانات";
        }
    } elseif (isset($_POST['generate_single_code'])) {
        $courseId = (int)$_POST['single_course_id'];
        $prefix = sanitize($_POST['single_prefix']);
        $codeLength = (int)$_POST['single_code_length'];
        $codeType = sanitize($_POST['single_code_type']);
        $customCode = sanitize($_POST['single_custom_code'] ?? '');
        $expiryDate = !empty($_POST['single_expiry_date']) ? $_POST['single_expiry_date'] : null;
        $discountType = sanitize($_POST['single_discount_type']);
        $discountValue = !empty($_POST['single_discount_value']) ? (float)$_POST['single_discount_value'] : null;
        // Normalize discount type/value to DB enum ('amount','percent')
        $discountTypeDb = null;
        $discountValueDb = $discountValue;
        if ($discountType === 'percentage') {
            $discountTypeDb = 'percent';
            if ($discountValueDb !== null) { $discountValueDb = max(0, min(100, $discountValueDb)); }
        } elseif ($discountType === 'fixed') {
            $discountTypeDb = 'amount';
            if ($discountValueDb !== null) { $discountValueDb = max(0, $discountValueDb); }
        } else {
            $discountTypeDb = null;
            $discountValueDb = null;
        }
        $usageLimit = (int)$_POST['single_usage_limit'] ?? 1;
        
        if ($courseId && $codeLength >= 4 && $codeLength <= 20) {
            $maxAttempts = 1000; // Prevent infinite loops
            $attempts = 0;
            
            do {
                if ($codeType === 'custom' && !empty($customCode)) {
                    // Use custom code
                    $code = $prefix . $customCode;
                } else {
                    // Generate random code based on type
                    $randomPart = generateRandomCode($codeLength, $codeType);
                    $code = $prefix . $randomPart;
                }
                $attempts++;
                
                // Check if code already exists
                $existingCode = fetchOne("SELECT id FROM subscription_codes WHERE code = ?", [$code]);
                
                if ($attempts >= $maxAttempts) {
                    $error = "فشل في إنشاء كود فريد بعد {$maxAttempts} محاولة";
                    break;
                }
            } while ($existingCode);
            
            if (!isset($error)) {
                executeQuery("
                    INSERT INTO subscription_codes (code, course_id, expiry_date, discount_type, discount_value, usage_limit)
                    VALUES (?, ?, ?, ?, ?, ?)
                ", [$code, $courseId, $expiryDate, $discountTypeDb, $discountValueDb, $usageLimit]);
                
                $success = "تم إنشاء كود واحد بنجاح: " . $code;
            }
        } else {
            $error = "يرجى التأكد من صحة البيانات";
        }
    } elseif (isset($_POST['delete_code'])) {
        $codeId = (int)$_POST['code_id'];
        
        $code = fetchOne("SELECT * FROM subscription_codes WHERE id = ?", [$codeId]);
        if ($code && !$code['is_used'] && (!isset($code['expiry_date']) || !$code['expiry_date'] || strtotime($code['expiry_date']) >= time())) {
            executeQuery("DELETE FROM subscription_codes WHERE id = ?", [$codeId]);
            $success = "تم حذف الكود بنجاح";
        } else {
            $error = "لا يمكن حذف الكود المستخدم أو منتهي الصلاحية";
        }
    } elseif (isset($_POST['bulk_delete'])) {
        $selectedCodes = $_POST['selected_codes'] ?? [];
        $deletedCount = 0;
        
        foreach ($selectedCodes as $codeId) {
            $code = fetchOne("SELECT * FROM subscription_codes WHERE id = ?", [$codeId]);
            if ($code && !$code['is_used'] && (!isset($code['expiry_date']) || !$code['expiry_date'] || strtotime($code['expiry_date']) >= time())) {
                executeQuery("DELETE FROM subscription_codes WHERE id = ?", [$codeId]);
                $deletedCount++;
            }
        }
        
        if ($deletedCount > 0) {
            $success = "تم حذف {$deletedCount} كود بنجاح";
        } else {
            $error = "لا يمكن حذف الأكواد المستخدمة أو منتهية الصلاحية";
        }
    }
}

// Get statistics
$totalCodes = fetchOne("SELECT COUNT(*) as count FROM subscription_codes")['count'];
$usedCodes = fetchOne("SELECT COUNT(*) as count FROM subscription_codes WHERE is_used = 1")['count'];
$unusedCodes = fetchOne("SELECT COUNT(*) as count FROM subscription_codes WHERE is_used = 0")['count'];
$expiredCodes = 0; // سيتم تحديثه بعد إضافة العمود
$discountCodes = 0; // سيتم تحديثه بعد إضافة العمود

// Pagination settings
$itemsPerPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
$itemsPerPage = in_array($itemsPerPage, [10, 25, 50, 100]) ? $itemsPerPage : 25; // Validate allowed values
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * $itemsPerPage;

// Get codes based on action
$codes = [];
$totalCodesCount = 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$courseFilter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$discountFilter = isset($_GET['discount_filter']) ? $_GET['discount_filter'] : '';

if ($action === 'used') {
    // Get total count for used codes
    $totalCodesCount = fetchOne("
        SELECT COUNT(*) as count
        FROM subscription_codes sc
        JOIN courses c ON sc.course_id = c.id
        LEFT JOIN users u ON sc.used_by = u.id
        WHERE sc.is_used = 1
    ")['count'];
    
    $codes = fetchAll("
        SELECT sc.*, c.title as course_title, u.name as used_by_name
        FROM subscription_codes sc
        JOIN courses c ON sc.course_id = c.id
        LEFT JOIN users u ON sc.used_by = u.id
        WHERE sc.is_used = 1
        ORDER BY sc.used_at DESC
        LIMIT ? OFFSET ?
    ", [$itemsPerPage, $offset]);
} elseif ($action === 'unused') {
    // Get total count for unused codes
    $totalCodesCount = fetchOne("
        SELECT COUNT(*) as count
        FROM subscription_codes sc
        JOIN courses c ON sc.course_id = c.id
        WHERE sc.is_used = 0
    ")['count'];
    
    $codes = fetchAll("
        SELECT sc.*, c.title as course_title
        FROM subscription_codes sc
        JOIN courses c ON sc.course_id = c.id
        WHERE sc.is_used = 0
        ORDER BY sc.id DESC
        LIMIT ? OFFSET ?
    ", [$itemsPerPage, $offset]);
} elseif ($action === 'expired') {
    // سيتم تفعيل هذا بعد تحديث قاعدة البيانات
    $codes = [];
    $totalCodesCount = 0;
} else {
    // Default: show all codes
    $sql = "
        SELECT sc.*, c.title as course_title, u.name as used_by_name
        FROM subscription_codes sc
        JOIN courses c ON sc.course_id = c.id
        LEFT JOIN users u ON sc.used_by = u.id
    ";
    $params = [];
    $whereConditions = [];
    
    if ($search) {
        $whereConditions[] = "(sc.code LIKE ? OR c.title LIKE ?)";
        $params = ["%$search%", "%$search%"];
    }
    
    if ($courseFilter) {
        $whereConditions[] = "sc.course_id = ?";
        $params[] = $courseFilter;
    }
    
    if ($statusFilter) {
        if ($statusFilter === 'used') {
            $whereConditions[] = "sc.is_used = 1";
        } elseif ($statusFilter === 'unused') {
            $whereConditions[] = "sc.is_used = 0";
        } elseif ($statusFilter === 'expired') {
            // سيتم تفعيل هذا بعد تحديث قاعدة البيانات
            // $whereConditions[] = "sc.expiry_date IS NOT NULL AND sc.expiry_date < CURDATE()";
        } elseif ($statusFilter === 'valid') {
            // سيتم تفعيل هذا بعد تحديث قاعدة البيانات
            // $whereConditions[] = "(sc.expiry_date IS NULL OR sc.expiry_date >= CURDATE())";
        }
    }
    
    if ($discountFilter) {
        // سيتم تفعيل هذا بعد تحديث قاعدة البيانات
        /*
        if ($discountFilter === 'percentage') {
            $whereConditions[] = "sc.discount_type = 'percentage'";
        } elseif ($discountFilter === 'fixed') {
            $whereConditions[] = "sc.discount_type = 'fixed'";
        } elseif ($discountFilter === 'none') {
            $whereConditions[] = "(sc.discount_type IS NULL OR sc.discount_type = 'none')";
        }
        */
    }
    
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    // Get total count for pagination
    $countSql = str_replace("SELECT sc.*, c.title as course_title, u.name as used_by_name", "SELECT COUNT(*) as count", $sql);
    $totalCodesCount = fetchOne($countSql, $params)['count'];
    
    $sql .= " ORDER BY sc.id DESC LIMIT ? OFFSET ?";
    $params[] = $itemsPerPage;
    $params[] = $offset;
    $codes = fetchAll($sql, $params);
}

// Calculate pagination
$totalPages = ceil($totalCodesCount / $itemsPerPage);
$totalPages = max(1, $totalPages); // Ensure at least 1 page

// Get all courses for dropdown
$courses = getAllCourses();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة أكواد الاشتراك - لوحة تحكم المدير</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="subscription-codes-styles.css">
</head>
<body>
    <?php include 'admin-header.php'; ?>
    <?php include 'admin-sidebar.php'; ?>

    <div class="admin-content">
        <!-- Page Header -->
        <?php include 'includes/page-header.php'; ?>

        <!-- Alerts -->
        <?php include 'includes/alerts.php'; ?>

        <!-- Statistics -->
        <?php include 'includes/statistics.php'; ?>

        <!-- Main Action Cards -->
        <div class="main-actions-section">
            <div class="action-cards-grid">
                <!-- Generate Codes Card -->
                <div class="action-card" onclick="toggleSection('generate')">
                    <div class="action-card-icon">
                        <i class="fas fa-magic"></i>
                    </div>
                    <div class="action-card-content">
                        <h3>توليد كوبونات</h3>
                        <p>إنشاء أكواد اشتراك جديدة</p>
                    </div>
                    <div class="action-card-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>

                <!-- Search Card -->
                <div class="action-card" onclick="toggleSection('search')">
                    <div class="action-card-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <div class="action-card-content">
                        <h3>البحث والفلترة</h3>
                        <p>البحث في الأكواد وتصفيتها</p>
                    </div>
                    <div class="action-card-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>

                <!-- View Codes Card -->
                <div class="action-card" onclick="toggleSection('view')">
                    <div class="action-card-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="action-card-content">
                        <h3>عرض الكوبونات</h3>
                        <p>عرض وإدارة جميع الأكواد</p>
                    </div>
                    <div class="action-card-arrow">
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Generate Codes Section -->
        <div id="generate-section" class="content-section" style="display: none;">
            <div class="section-header">
                <h2><i class="fas fa-magic"></i> توليد كوبونات جديدة</h2>
                <button class="btn btn-outline" onclick="toggleSection('generate')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php include 'includes/generate-form.php'; ?>
        </div>

        <!-- Search Section -->
        <div id="search-section" class="content-section" style="display: none;">
            <div class="section-header">
                <h2><i class="fas fa-search"></i> البحث والفلترة المتقدمة</h2>
                <button class="btn btn-outline" onclick="toggleSection('search')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php include 'includes/search-filter.php'; ?>
        </div>

        <!-- View Codes Section -->
        <div id="view-section" class="content-section" style="display: none;">
            <div class="section-header">
                <h2><i class="fas fa-list"></i> عرض الكوبونات</h2>
                <button class="btn btn-outline" onclick="toggleSection('view')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <!-- Navigation Tabs -->
            <?php include 'includes/navigation-tabs.php'; ?>
            <!-- Codes List -->
            <?php include 'includes/codes-list.php'; ?>
        </div>
    </div>

    <script src="subscription-codes-script.js"></script>
</body>
</html>
