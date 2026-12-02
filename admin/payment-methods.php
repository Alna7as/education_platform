<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
requireAdmin();

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_payment_methods'])) {
        $vodafoneWallet = sanitize($_POST['vodafone_wallet'] ?? '');
        $vodafoneInstructions = sanitize($_POST['vodafone_instructions'] ?? '');
        
        // Update payment methods in database
        try {
            // Update Vodafone Cash settings
            executeQuery("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES ('vodafone_wallet', ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?
            ", [$vodafoneWallet, $vodafoneWallet]);
            
            executeQuery("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES ('vodafone_instructions', ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?
            ", [$vodafoneInstructions, $vodafoneInstructions]);
            
            $success = 'تم تحديث طرق الدفع بنجاح!';
        } catch (Exception $e) {
            $error = 'حدث خطأ أثناء تحديث طرق الدفع.';
        }
    }
    
    // Handle adding new payment method
    if (isset($_POST['add_payment_method'])) {
        $name = sanitize($_POST['name'] ?? '');
        $nameAr = sanitize($_POST['name_ar'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $descriptionAr = sanitize($_POST['description_ar'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fas fa-credit-card');
        $code = sanitize($_POST['code'] ?? '');
        $accountNumber = sanitize($_POST['account_number'] ?? '');
        $importantInstructions = sanitize($_POST['important_instructions'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $requiresApproval = isset($_POST['requires_approval']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        try {
            executeQuery("
                INSERT INTO payment_methods (name, name_ar, description, description_ar, icon, code, account_number, important_instructions, is_active, requires_approval, sort_order) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [$name, $nameAr, $description, $descriptionAr, $icon, $code, $accountNumber, $importantInstructions, $isActive, $requiresApproval, $sortOrder]);
            
            $success = 'تم إضافة طريقة الدفع بنجاح!';
        } catch (Exception $e) {
            $error = 'حدث خطأ أثناء إضافة طريقة الدفع. تأكد من أن الكود غير مكرر.';
        }
    }
    
    // Handle updating payment method
    if (isset($_POST['update_payment_method'])) {
        $id = (int)$_POST['payment_method_id'];
        $name = sanitize($_POST['name'] ?? '');
        $nameAr = sanitize($_POST['name_ar'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $descriptionAr = sanitize($_POST['description_ar'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fas fa-credit-card');
        $code = sanitize($_POST['code'] ?? '');
        $accountNumber = sanitize($_POST['account_number'] ?? '');
        $importantInstructions = sanitize($_POST['important_instructions'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $requiresApproval = isset($_POST['requires_approval']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        try {
            executeQuery("
                UPDATE payment_methods 
                SET name = ?, name_ar = ?, description = ?, description_ar = ?, icon = ?, code = ?, account_number = ?, important_instructions = ?, is_active = ?, requires_approval = ?, sort_order = ? 
                WHERE id = ?
            ", [$name, $nameAr, $description, $descriptionAr, $icon, $code, $accountNumber, $importantInstructions, $isActive, $requiresApproval, $sortOrder, $id]);
            
            $success = 'تم تحديث طريقة الدفع بنجاح!';
        } catch (Exception $e) {
            $error = 'حدث خطأ أثناء تحديث طريقة الدفع.';
        }
    }
    
    // Handle deleting payment method
    if (isset($_POST['delete_payment_method'])) {
        $id = (int)$_POST['payment_method_id'];
        
        try {
            executeQuery("DELETE FROM payment_methods WHERE id = ?", [$id]);
            $success = 'تم حذف طريقة الدفع بنجاح!';
        } catch (Exception $e) {
            $error = 'حدث خطأ أثناء حذف طريقة الدفع.';
        }
    }
}

// Get current settings
$vodafoneWallet = fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'vodafone_wallet'")['setting_value'] ?? '01000000000';
$vodafoneInstructions = fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'vodafone_instructions'")['setting_value'] ?? 'بعد إتمام الدفع، سيتم مراجعة الطلب من قبل الإدارة خلال 24 ساعة.';

// Get all payment methods
$paymentMethods = fetchAll("SELECT * FROM payment_methods ORDER BY sort_order ASC, id ASC");

// Get payment method for editing
$editPaymentMethod = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $editPaymentMethod = fetchOne("SELECT * FROM payment_methods WHERE id = ?", [$editId]);
}

// Get pending payments
$pendingPayments = fetchAll("
    SELECT p.*, u.name as user_name, u.email as user_email, c.title as course_title
    FROM payments p
    JOIN users u ON p.user_id = u.id
    JOIN courses c ON p.course_id = c.id
    WHERE p.status = 'pending'
    ORDER BY p.created_at DESC
");

// Handle payment approval/rejection
if (isset($_POST['approve_payment'])) {
    $paymentId = (int)$_POST['payment_id'];
    $payment = fetchOne("SELECT * FROM payments WHERE id = ?", [$paymentId]);
    
    if ($payment) {
        try {
            // Update payment status
            executeQuery("UPDATE payments SET status = 'approved', approved_at = NOW() WHERE id = ?", [$paymentId]);
            
            // Enroll user in course
            enrollUser($payment['user_id'], $payment['course_id']);
            
            $success = 'تم الموافقة على الدفع وتسجيل المستخدم في الكورس بنجاح!';
        } catch (Exception $e) {
            $error = 'حدث خطأ أثناء الموافقة على الدفع.';
        }
    }
}

if (isset($_POST['reject_payment'])) {
    $paymentId = (int)$_POST['payment_id'];
    $rejectionReason = sanitize($_POST['rejection_reason'] ?? '');
    
    try {
        executeQuery("UPDATE payments SET status = 'rejected', rejection_reason = ?, rejected_at = NOW() WHERE id = ?", [$rejectionReason, $paymentId]);
        $success = 'تم رفض طلب الدفع بنجاح!';
    } catch (Exception $e) {
        $error = 'حدث خطأ أثناء رفض طلب الدفع.';
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طرق الدفع - لوحة التحكم</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <style>
        :root {
            --primary-color: #006666;
            --primary-dark: #004d4d;
            --secondary-color: #20B2AA;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #3b82f6;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        body {
            font-family: 'Tajawal', 'Cairo', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        
        .main-container {
            background: var(--light-bg);
            border-radius: 24px;
            box-shadow: var(--shadow-xl);
            margin: 1rem;
            overflow: hidden;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .page-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .page-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 400;
        }
        
        .payment-card {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #0891b2 100%);
            border-radius: 24px;
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
        }
        
        .payment-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .form-card {
            background: var(--card-bg);
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        
        .form-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .form-input {
            background: var(--light-bg);
            border: 2px solid var(--border-color);
            border-radius: 16px;
            transition: all 0.3s ease;
            font-size: 1rem;
        }
        
        .form-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            background: white;
        }
        
        .form-label {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
        }
        
        .form-label i {
            margin-left: 0.5rem;
            width: 20px;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            border-radius: 16px;
            padding: 1rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .status-pending {
            background: linear-gradient(135deg, var(--warning-color), #d97706);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .status-approved {
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .status-rejected {
            background: linear-gradient(135deg, var(--danger-color), #dc2626);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .btn-action {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }
        
        .btn-approve {
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .btn-reject {
            background: linear-gradient(135deg, var(--danger-color), #dc2626);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info-color), #2563eb);
            color: white;
            box-shadow: var(--shadow-md);
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .table-container {
            background: var(--card-bg);
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        
        .table-header {
            background: linear-gradient(135deg, var(--light-bg) 0%, #f1f5f9 100%);
            border-bottom: 2px solid var(--border-color);
        }
        
        .table-header th {
            color: var(--text-primary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.75rem;
        }
        
        .table-row {
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--border-color);
        }
        
        .table-row:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transform: scale(1.01);
        }
        
        .user-avatar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-md);
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #0891b2 100%);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .stats-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 8s ease-in-out infinite;
        }
        
        .stats-number {
            font-size: 3rem;
            font-weight: 800;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stats-label {
            font-size: 0.875rem;
            opacity: 0.9;
            font-weight: 500;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border: 2px solid var(--success-color);
            border-radius: 16px;
            color: #065f46;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 2px solid var(--danger-color);
            border-radius: 16px;
            color: #991b1b;
        }
        
        .empty-state {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 4rem 2rem;
            text-align: center;
            box-shadow: var(--shadow-lg);
            border: 2px dashed var(--border-color);
        }
        
        .empty-state i {
            color: var(--text-secondary);
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .modal-content {
            background: var(--card-bg);
            border-radius: 24px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border-color);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--light-bg) 0%, #f1f5f9 100%);
            border-bottom: 2px solid var(--border-color);
            border-radius: 24px 24px 0 0;
        }
        
        .section-title {
            color: var(--text-primary);
            font-weight: 700;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .section-title i {
            color: var(--primary-color);
            font-size: 1.75rem;
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .stats-number {
                font-size: 2rem;
            }
            
            .btn-action {
                padding: 0.5rem 1rem;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'admin-header.php'; ?>
    
    <div class="flex">
        <?php include 'admin-sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-7xl mx-auto"><br><br><br><br><br><br>
                <!-- Header -->
                <div class="page-header mb-8">
                    <h1 class="page-title">طرق الدفع</h1>
                    <p class="page-subtitle">إدارة طرق الدفع وطلبات الدفع المعلقة</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert-success p-6 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-2xl mr-4"></i>
                            <span class="font-semibold"><?php echo htmlspecialchars($success); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert-error p-6 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-2xl mr-4"></i>
                            <span class="font-semibold"><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Payment Methods Management -->
                <div class="mb-8">
                    <h2 class="section-title mb-8">
                        <i class="fas fa-credit-card"></i>
                        إدارة طرق الدفع
                    </h2>
                    
                    <!-- Add/Edit Payment Method Form -->
                    <div class="form-card p-8 mb-8">
                        <h3 class="text-xl font-bold mb-6">
                            <?php echo $editPaymentMethod ? 'تعديل طريقة الدفع' : 'إضافة طريقة دفع جديدة'; ?>
                        </h3>
                        
                        <form method="POST">
                            <?php if ($editPaymentMethod): ?>
                                <input type="hidden" name="payment_method_id" value="<?php echo $editPaymentMethod['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-tag text-blue-500"></i>
                                        اسم طريقة الدفع (إنجليزي):
                                    </label>
                                    <input type="text" name="name" 
                                           value="<?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['name']) : ''; ?>" 
                                           class="form-input w-full px-4 py-3" required>
                                </div>
                                
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-tag text-green-500"></i>
                                        اسم طريقة الدفع (عربي):
                                    </label>
                                    <input type="text" name="name_ar" 
                                           value="<?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['name_ar']) : ''; ?>" 
                                           class="form-input w-full px-4 py-3" required>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-info-circle text-blue-500"></i>
                                        الوصف (إنجليزي):
                                    </label>
                                    <textarea name="description" rows="3" 
                                              class="form-input w-full px-4 py-3"><?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['description']) : ''; ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-info-circle text-green-500"></i>
                                        الوصف (عربي):
                                    </label>
                                    <textarea name="description_ar" rows="3" 
                                              class="form-input w-full px-4 py-3"><?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['description_ar']) : ''; ?></textarea>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-code text-purple-500"></i>
                                        كود طريقة الدفع:
                                    </label>
                                    <input type="text" name="code" 
                                           value="<?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['code']) : ''; ?>" 
                                           class="form-input w-full px-4 py-3" required>
                                </div>
                                
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-wallet text-green-500"></i>
                                        رقم الحساب/المحفظة/اسم المستخدم:
                                    </label>
                                    <input type="text" name="account_number" 
                                           value="<?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['account_number']) : ''; ?>" 
                                           class="form-input w-full px-4 py-3" 
                                           placeholder="مثال: 01000000000 أو اسم المستخدم">
                                </div>
                                
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-icons text-orange-500"></i>
                                        الأيقونة:
                                    </label>
                                    <input type="text" name="icon" 
                                           value="<?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['icon']) : 'fas fa-credit-card'; ?>" 
                                           class="form-input w-full px-4 py-3" placeholder="fas fa-credit-card">
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-exclamation-triangle text-red-500"></i>
                                        تعليمات مهمة:
                                    </label>
                                    <textarea name="important_instructions" rows="3" 
                                              class="form-input w-full px-4 py-3"
                                              placeholder="مثال: تأكد من إرسال إثبات الدفع أو اكتب اسمك في ملاحظات التحويل"><?php echo $editPaymentMethod ? htmlspecialchars($editPaymentMethod['important_instructions']) : ''; ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-sort text-gray-500"></i>
                                        ترتيب العرض:
                                    </label>
                                    <input type="number" name="sort_order" 
                                           value="<?php echo $editPaymentMethod ? $editPaymentMethod['sort_order'] : '0'; ?>" 
                                           class="form-input w-full px-4 py-3" min="0">
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-6 mt-6">
                                <label class="flex items-center">
                                    <input type="checkbox" name="is_active" value="1" 
                                           <?php echo ($editPaymentMethod && $editPaymentMethod['is_active']) || !$editPaymentMethod ? 'checked' : ''; ?>
                                           class="mr-2">
                                    <span class="text-sm font-medium">مفعل</span>
                                </label>
                                
                                <label class="flex items-center">
                                    <input type="checkbox" name="requires_approval" value="1" 
                                           <?php echo ($editPaymentMethod && $editPaymentMethod['requires_approval']) || !$editPaymentMethod ? 'checked' : ''; ?>
                                           class="mr-2">
                                    <span class="text-sm font-medium">يحتاج موافقة إدارية</span>
                                </label>
                            </div>
                            
                            <div class="flex gap-4 mt-8">
                                <button type="submit" name="<?php echo $editPaymentMethod ? 'update_payment_method' : 'add_payment_method'; ?>" 
                                        class="btn-primary">
                                    <i class="fas fa-save mr-2"></i>
                                    <?php echo $editPaymentMethod ? 'تحديث' : 'إضافة'; ?>
                                </button>
                                
                                <?php if ($editPaymentMethod): ?>
                                    <a href="payment-methods.php" class="btn-action bg-gray-500 text-white">
                                        <i class="fas fa-times mr-2"></i>
                                        إلغاء
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Payment Methods List -->
                    <div class="table-container">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-semibold">طرق الدفع المتاحة</h3>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead class="table-header">
                                    <tr>
                                        <th class="px-6 py-4 text-right">الاسم</th>
                                        <th class="px-6 py-4 text-right">الكود</th>
                                        <th class="px-6 py-4 text-right">رقم الحساب</th>
                                        <th class="px-6 py-4 text-right">الأيقونة</th>
                                        <th class="px-6 py-4 text-right">الحالة</th>
                                        <th class="px-6 py-4 text-right">الترتيب</th>
                                        <th class="px-6 py-4 text-right">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white">
                                    <?php if (empty($paymentMethods)): ?>
                                        <tr>
                                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                                لا توجد طرق دفع متاحة
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($paymentMethods as $method): ?>
                                            <tr class="table-row">
                                                <td class="px-6 py-4">
                                                    <div>
                                                        <div class="font-semibold"><?php echo htmlspecialchars($method['name_ar']); ?></div>
                                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($method['name']); ?></div>
                                                        <?php if (!empty($method['important_instructions'])): ?>
                                                            <div class="text-xs text-red-600 mt-1">
                                                                <i class="fas fa-exclamation-triangle"></i>
                                                                <?php echo htmlspecialchars($method['important_instructions']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <code class="bg-gray-100 px-2 py-1 rounded text-sm"><?php echo htmlspecialchars($method['code']); ?></code>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="text-sm font-medium text-gray-900">
                                                        <?php echo !empty($method['account_number']) ? htmlspecialchars($method['account_number']) : 'غير محدد'; ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <i class="<?php echo htmlspecialchars($method['icon']); ?> text-lg"></i>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <span class="status-badge <?php echo $method['is_active'] ? 'status-approved' : 'status-rejected'; ?>">
                                                        <?php echo $method['is_active'] ? 'مفعل' : 'معطل'; ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <?php echo $method['sort_order']; ?>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex space-x-2 space-x-reverse">
                                                        <a href="?edit=<?php echo $method['id']; ?>" class="btn-action btn-info">
                                                            <i class="fas fa-edit"></i>
                                                            تعديل
                                                        </a>
                                                        <form method="POST" class="inline" onsubmit="return confirm('هل أنت متأكد من حذف طريقة الدفع هذه؟')">
                                                            <input type="hidden" name="payment_method_id" value="<?php echo $method['id']; ?>">
                                                            <button type="submit" name="delete_payment_method" class="btn-action btn-reject">
                                                                <i class="fas fa-trash"></i>
                                                                حذف
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Payment Methods Settings -->
                    <div class="form-card p-8">
                        <h2 class="section-title mb-8">
                            <i class="fas fa-cog"></i>
                            إعدادات فودافون كاش
                        </h2>
                        
                        <form method="POST">
                            <div class="mb-8">
                                <label class="form-label">
                                    <i class="fas fa-wallet text-orange-500"></i>
                                    رقم محفظة فودافون كاش:
                                </label>
                                <input type="text" name="vodafone_wallet" value="<?php echo htmlspecialchars($vodafoneWallet); ?>" 
                                       class="form-input w-full px-6 py-4"
                                       placeholder="أدخل رقم المحفظة">
                            </div>
                            
                            <div class="mb-8">
                                <label class="form-label">
                                    <i class="fas fa-info-circle text-blue-500"></i>
                                    تعليمات الدفع:
                                </label>
                                <textarea name="vodafone_instructions" rows="4" 
                                          class="form-input w-full px-6 py-4"
                                          placeholder="أدخل تعليمات الدفع"><?php echo htmlspecialchars($vodafoneInstructions); ?></textarea>
                            </div>
                            
                            <button type="submit" name="update_payment_methods" 
                                    class="btn-primary w-full">
                                <i class="fas fa-save mr-2"></i>
                                حفظ الإعدادات
                            </button>
                        </form>
                    </div>

                    <!-- Payment Statistics -->
                    <div class="stats-card p-8 text-white">
                        <h2 class="text-2xl font-bold mb-8 flex items-center">
                            <i class="fas fa-chart-bar mr-3"></i>
                            إحصائيات الدفع
                        </h2>
                        
                        <div class="grid grid-cols-2 gap-6">
                            <div class="text-center">
                                <div class="stats-number"><?php echo count($pendingPayments); ?></div>
                                <div class="stats-label">طلبات معلقة</div>
                            </div>
                            <div class="text-center">
                                <div class="stats-number">
                                    <?php 
                                    $totalPayments = fetchOne("SELECT COUNT(*) as count FROM payments")['count'] ?? 0;
                                    echo $totalPayments;
                                    ?>
                                </div>
                                <div class="stats-label">إجمالي الطلبات</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Payments -->
                <div class="mt-12">
                    <h2 class="section-title mb-8">
                        <i class="fas fa-clock text-orange-500"></i>
                        طلبات الدفع المعلقة
                    </h2>
                    
                    <?php if (empty($pendingPayments)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p class="text-xl font-semibold text-gray-600">لا توجد طلبات دفع معلقة</p>
                        </div>
                    <?php else: ?>
                        <div class="table-container">
                            <div class="overflow-x-auto">
                                <table class="min-w-full">
                                    <thead class="table-header">
                                        <tr>
                                            <th class="px-8 py-6 text-right">المستخدم</th>
                                            <th class="px-8 py-6 text-right">الكورس</th>
                                            <th class="px-8 py-6 text-right">المبلغ</th>
                                            <th class="px-8 py-6 text-right">طريقة الدفع</th>
                                            <th class="px-8 py-6 text-right">التاريخ</th>
                                            <th class="px-8 py-6 text-right">الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white">
                                        <?php foreach ($pendingPayments as $payment): ?>
                                            <tr class="table-row">
                                                <td class="px-8 py-6 whitespace-nowrap">
                                                    <div class="flex items-center">
                                                        <div class="user-avatar">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                        <div class="mr-4">
                                                            <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($payment['user_name']); ?></div>
                                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($payment['user_email']); ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-8 py-6 whitespace-nowrap">
                                                    <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($payment['course_title']); ?></div>
                                                </td>
                                                <td class="px-8 py-6 whitespace-nowrap">
                                                    <div class="text-lg font-bold text-gray-900"><?php echo number_format($payment['amount'], 2); ?> ج.م</div>
                                                </td>
                                                <td class="px-8 py-6 whitespace-nowrap">
                                                    <span class="status-badge status-pending">
                                                        <i class="fas fa-wallet"></i>
                                                        <?php echo $payment['payment_method'] === 'vodafone_cash' ? 'فودافون كاش' : $payment['payment_method']; ?>
                                                    </span>
                                                </td>
                                                <td class="px-8 py-6 whitespace-nowrap text-sm text-gray-500">
                                                    <?php echo date('Y/m/d H:i', strtotime($payment['created_at'])); ?>
                                                </td>
                                                <td class="px-8 py-6 whitespace-nowrap text-sm font-medium">
                                                    <div class="flex space-x-3 space-x-reverse">
                                                        <button onclick="approvePayment(<?php echo $payment['id']; ?>)" 
                                                                class="btn-action btn-approve">
                                                            <i class="fas fa-check"></i>
                                                            موافقة
                                                        </button>
                                                        <button onclick="rejectPayment(<?php echo $payment['id']; ?>)" 
                                                                class="btn-action btn-reject">
                                                            <i class="fas fa-times"></i>
                                                            رفض
                                                        </button>
                                                        <?php if ($payment['payment_proof']): ?>
                                                            <a href="../uploads/payments/<?php echo htmlspecialchars($payment['payment_proof']); ?>" 
                                                               target="_blank" class="btn-action btn-info">
                                                                <i class="fas fa-eye"></i>
                                                                إثبات
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Approval Modal -->
    <div id="approvalModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="modal-content max-w-md w-full">
            <div class="modal-header p-6">
                <h3 class="text-xl font-bold text-gray-900">تأكيد الموافقة</h3>
            </div>
            <div class="p-6">
                <p class="text-gray-600 mb-6 text-center">هل أنت متأكد من الموافقة على هذا الدفع؟ سيتم تسجيل المستخدم في الكورس تلقائياً.</p>
                <form method="POST" id="approvalForm">
                    <input type="hidden" name="payment_id" id="approvalPaymentId">
                    <div class="flex space-x-3 space-x-reverse">
                        <button type="submit" name="approve_payment" class="btn-action btn-approve flex-1">
                            <i class="fas fa-check"></i>
                            موافقة
                        </button>
                        <button type="button" onclick="closeModal()" class="btn-action bg-gray-500 text-white flex-1">
                            <i class="fas fa-times"></i>
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Rejection Modal -->
    <div id="rejectionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="modal-content max-w-md w-full">
            <div class="modal-header p-6">
                <h3 class="text-xl font-bold text-gray-900">رفض الدفع</h3>
            </div>
            <div class="p-6">
                <p class="text-gray-600 mb-4">يرجى إدخال سبب رفض الدفع:</p>
                <form method="POST" id="rejectionForm">
                    <input type="hidden" name="payment_id" id="rejectionPaymentId">
                    <textarea name="rejection_reason" rows="3" 
                              class="form-input w-full px-4 py-3 mb-6"
                              placeholder="سبب الرفض..." required></textarea>
                    <div class="flex space-x-3 space-x-reverse">
                        <button type="submit" name="reject_payment" class="btn-action btn-reject flex-1">
                            <i class="fas fa-times"></i>
                            رفض
                        </button>
                        <button type="button" onclick="closeModal()" class="btn-action bg-gray-500 text-white flex-1">
                            <i class="fas fa-times"></i>
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function approvePayment(paymentId) {
            document.getElementById('approvalPaymentId').value = paymentId;
            document.getElementById('approvalModal').classList.remove('hidden');
        }

        function rejectPayment(paymentId) {
            document.getElementById('rejectionPaymentId').value = paymentId;
            document.getElementById('rejectionModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('approvalModal').classList.add('hidden');
            document.getElementById('rejectionModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('approvalModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        document.getElementById('rejectionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
