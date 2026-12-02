<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$success = '';
$error = '';

// Handle payment approval/rejection
if (isset($_POST['approve_payment'])) {
    $paymentId = (int)$_POST['payment_id'];
    $payment = fetchOne("SELECT * FROM payments WHERE id = ?", [$paymentId]);
    
    if ($payment) {
        try {
            // Update payment status
            executeQuery("UPDATE payments SET status = 'completed' WHERE id = ?", [$paymentId]);
            
            // Enroll user in course
            $database = new Database();
            $conn = $database->getConnection();
            enrollUserInCourse($conn, $payment['user_id'], $payment['course_id']);
            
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
        // Note: payments table doesn't include rejection_reason/rejected_at in current schema
        executeQuery("UPDATE payments SET status = 'failed' WHERE id = ?", [$paymentId]);
        $success = 'تم رفض طلب الدفع بنجاح!';
    } catch (Exception $e) {
        $error = 'حدث خطأ أثناء رفض طلب الدفع.';
    }
}

// Get all payments with filters
$statusFilter = $_GET['status'] ?? 'all';
$methodFilter = $_GET['method'] ?? 'all';

$whereConditions = [];
$params = [];

if ($statusFilter !== 'all') {
    $dbStatus = $statusFilter;
    if ($statusFilter === 'approved') { $dbStatus = 'completed'; }
    if ($statusFilter === 'rejected') { $dbStatus = 'failed'; }
    $whereConditions[] = "p.status = ?";
    $params[] = $dbStatus;
}

if ($methodFilter !== 'all') {
    $whereConditions[] = "p.payment_method = ?";
    $params[] = $methodFilter;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$payments = fetchAll("
    SELECT p.*, u.name as user_name, u.email as user_email, c.title as course_title,
           p.wallet_number, p.sender_number, p.amount as transferred_amount
    FROM payments p
    JOIN users u ON p.user_id = u.id
    JOIN courses c ON p.course_id = c.id
    $whereClause
    ORDER BY p.created_at DESC
", $params);

// Get statistics
$totalPayments = fetchOne("SELECT COUNT(*) as count FROM payments")['count'] ?? 0;
$pendingPayments = fetchOne("SELECT COUNT(*) as count FROM payments WHERE status = 'pending'")['count'] ?? 0;
$approvedPayments = fetchOne("SELECT COUNT(*) as count FROM payments WHERE status = 'completed'")['count'] ?? 0;
$rejectedPayments = fetchOne("SELECT COUNT(*) as count FROM payments WHERE status = 'failed'")['count'] ?? 0;
$totalAmount = fetchOne("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'")['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المدفوعات - لوحة التحكم</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <style>
        body {
            font-family: 'Tajawal', 'Cairo', sans-serif;
            background: #f8fafc;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.15);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.2);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .status-pending {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: white;
        }
        
        .status-approved {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        
        .status-rejected {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        
        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .btn-approve {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        
        .btn-reject {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        
        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .card-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .table-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-bottom: 2px solid #e2e8f0;
        }
        
        .table-row:hover {
            background: #f8fafc;
        }
        
        .user-avatar {
            background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.2);
        }
        
        .modal-overlay {
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(2px);
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .alert-success {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1px solid #a7f3d0;
            border-radius: 8px;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 1px solid #fca5a5;
            border-radius: 8px;
        }
        
        .form-input {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .form-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-btn {
            background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
            border-radius: 8px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.2);
        }
        
        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'admin-header.php'; ?>
    
    <div class="flex">
        <?php include 'admin-sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">إدارة المدفوعات</h1>
                    <p class="text-gray-600">عرض وإدارة جميع طلبات الدفع</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert-success p-4 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-xl mr-3 text-green-600"></i>
                            <span class="text-green-800 font-medium"><?php echo htmlspecialchars($success); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert-error p-4 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-xl mr-3 text-red-600"></i>
                            <span class="text-red-800 font-medium"><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="stats-card p-6 text-white">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-3xl font-bold"><?php echo $totalPayments; ?></div>
                                <div class="text-sm opacity-90">إجمالي الطلبات</div>
                            </div>
                            <i class="fas fa-credit-card text-3xl opacity-80"></i>
                        </div>
                    </div>
                    
                    <div class="bg-yellow-500 text-white p-6 rounded-2xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-3xl font-bold"><?php echo $pendingPayments; ?></div>
                                <div class="text-sm opacity-90">طلبات معلقة</div>
                            </div>
                            <i class="fas fa-clock text-3xl opacity-80"></i>
                        </div>
                    </div>
                    
                    <div class="bg-green-500 text-white p-6 rounded-2xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-3xl font-bold"><?php echo $approvedPayments; ?></div>
                                <div class="text-sm opacity-90">طلبات مقبولة</div>
                            </div>
                            <i class="fas fa-check-circle text-3xl opacity-80"></i>
                        </div>
                    </div>
                    
                    <div class="bg-red-500 text-white p-6 rounded-2xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-3xl font-bold"><?php echo number_format($totalAmount, 2); ?></div>
                                <div class="text-sm opacity-90">إجمالي المبالغ</div>
                            </div>
                            <i class="fas fa-money-bill-wave text-3xl opacity-80"></i>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card-container p-6 mb-8">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">فلاتر البحث</h2>
                    <form method="GET" class="flex flex-wrap gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                            <select name="status" class="form-input px-4 py-2 w-full">
                                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>جميع الحالات</option>
                                <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>معلق</option>
                                <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>مكتمل</option>
                                <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>فشل</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">طريقة الدفع</label>
                            <select name="method" class="form-input px-4 py-2 w-full">
                                <option value="all" <?php echo $methodFilter === 'all' ? 'selected' : ''; ?>>جميع الطرق</option>
                                <option value="vodafone_cash" <?php echo $methodFilter === 'vodafone_cash' ? 'selected' : ''; ?>>فودافون كاش</option>
                                <option value="subscription_code" <?php echo $methodFilter === 'subscription_code' ? 'selected' : ''; ?>>كود اشتراك</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="search-btn text-white px-6 py-2 rounded-lg">
                                <i class="fas fa-search mr-2"></i>
                                بحث
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Payments List (Responsive: table on md+, cards on mobile) -->
                <div class="card-container overflow-hidden">
                    <div class="px-6 py-4 table-header">
                        <h2 class="text-xl font-bold text-gray-800">قائمة المدفوعات</h2>
                    </div>
                    <?php if (empty($payments)): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-inbox text-gray-400 text-6xl mb-4"></i>
                            <p class="text-gray-500 text-lg">لا توجد مدفوعات</p>
                        </div>
                    <?php else: ?>
                        <!-- Desktop/Table view -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="table-header">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">المستخدم</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">الكورس</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">المبلغ</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">طريقة الدفع</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">تفاصيل التحويل</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">الحالة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">التاريخ</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-600 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($payments as $payment): ?>
                                        <tr class="table-row">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full user-avatar flex items-center justify-center">
                                                            <i class="fas fa-user text-white"></i>
                                                        </div>
                                                    </div>
                                                    <div class="mr-4">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($payment['user_name']); ?></div>
                                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($payment['user_email']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($payment['course_title']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo number_format($payment['amount'], 2); ?> ج.م</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900">
                                                    <?php echo $payment['payment_method'] === 'vodafone_cash' ? 'فودافون كاش' : 'كود اشتراك'; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($payment['payment_method'] === 'vodafone_cash' && $payment['wallet_number']): ?>
                                                    <div class="text-sm text-gray-900">
                                                        <div class="mb-1">
                                                            <span class="font-medium text-gray-700">رقم المحفظة:</span>
                                                            <span class="text-gray-900"><?php echo htmlspecialchars($payment['wallet_number']); ?></span>
                                                        </div>
                                                        <?php if ($payment['sender_number']): ?>
                                                            <div>
                                                                <span class="font-medium text-gray-700">الرقم المتحول منه:</span>
                                                                <span class="text-gray-900"><?php echo htmlspecialchars($payment['sender_number']); ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-sm text-gray-500">-</div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $statusClass = '';
                                                $statusText = '';
                                                switch ($payment['status']) {
                                                    case 'pending':
                                                        $statusClass = 'status-pending';
                                                        $statusText = 'معلق';
                                                        break;
                                                    case 'completed':
                                                        $statusClass = 'status-approved';
                                                        $statusText = 'مكتمل';
                                                        break;
                                                    case 'failed':
                                                        $statusClass = 'status-rejected';
                                                        $statusText = 'فشل';
                                                        break;
                                                }
                                                ?>
                                                <span class="status-badge <?php echo $statusClass; ?>">
                                                    <?php echo $statusText; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('Y/m/d H:i', strtotime($payment['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2 space-x-reverse">
                                                    <?php if ($payment['status'] === 'pending'): ?>
                                                        <button type="button" onclick="approvePayment(<?php echo $payment['id']; ?>)" class="btn-action btn-approve">
                                                            <i class="fas fa-check mr-1"></i>
                                                            موافقة
                                                        </button>
                                                        <button type="button" onclick="rejectPayment(<?php echo $payment['id']; ?>)" class="btn-action btn-reject">
                                                            <i class="fas fa-times mr-1"></i>
                                                            رفض
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($payment['payment_proof']): ?>
                                                        <button type="button" onclick="openProofModal('<?php echo htmlspecialchars('../' . $payment['payment_proof']); ?>')" class="btn-action bg-blue-600 text-white">
                                                            <i class="fas fa-eye mr-1"></i>
                                                            إثبات
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile/Card view -->
                        <div class="block md:hidden p-4 space-y-4">
                            <?php foreach ($payments as $payment): ?>
                                <div class="border border-gray-200 rounded-xl shadow-sm p-4 bg-white">
                                    <div class="flex items-center justify-between mb-3">
                                        <div class="flex items-center">
                                            <div class="h-10 w-10 rounded-full user-avatar flex items-center justify-center">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                            <div class="mr-3">
                                                <div class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($payment['user_name']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($payment['user_email']); ?></div>
                                            </div>
                                        </div>
                                        <?php
                                        $statusClass = '';
                                        $statusText = '';
                                        switch ($payment['status']) {
                                            case 'pending':
                                                $statusClass = 'status-pending';
                                                $statusText = 'معلق';
                                                break;
                                            case 'completed':
                                                $statusClass = 'status-approved';
                                                $statusText = 'مكتمل';
                                                break;
                                            case 'failed':
                                                $statusClass = 'status-rejected';
                                                $statusText = 'فشل';
                                                break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $statusClass; ?> text-xs py-1"><?php echo $statusText; ?></span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 text-sm mb-3">
                                        <div>
                                            <div class="text-gray-500">الكورس</div>
                                            <div class="font-medium text-gray-900 truncate"><?php echo htmlspecialchars($payment['course_title']); ?></div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-gray-500">المبلغ</div>
                                            <div class="font-bold text-gray-900"><?php echo number_format($payment['amount'], 2); ?> ج.م</div>
                                        </div>
                                        <div>
                                            <div class="text-gray-500">طريقة الدفع</div>
                                            <div class="text-gray-900"><?php echo $payment['payment_method'] === 'vodafone_cash' ? 'فودافون كاش' : 'كود اشتراك'; ?></div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-gray-500">التاريخ</div>
                                            <div class="text-gray-700 text-xs"><?php echo date('Y/m/d H:i', strtotime($payment['created_at'])); ?></div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <?php if ($payment['payment_method'] === 'vodafone_cash' && $payment['wallet_number']): ?>
                                            <div class="bg-gray-50 rounded-lg p-3 text-sm">
                                                <div class="mb-1">
                                                    <span class="text-gray-500">رقم المحفظة:</span>
                                                    <span class="font-medium text-gray-900"><?php echo htmlspecialchars($payment['wallet_number']); ?></span>
                                                </div>
                                                <?php if ($payment['sender_number']): ?>
                                                    <div>
                                                        <span class="text-gray-500">الرقم المتحول منه:</span>
                                                        <span class="font-medium text-gray-900"><?php echo htmlspecialchars($payment['sender_number']); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <?php if ($payment['status'] === 'pending'): ?>
                                            <button type="button" onclick="approvePayment(<?php echo $payment['id']; ?>)" class="flex-1 btn-action btn-approve py-2">
                                                <i class="fas fa-check mr-1"></i>
                                                موافقة
                                            </button>
                                            <button type="button" onclick="rejectPayment(<?php echo $payment['id']; ?>)" class="flex-1 btn-action btn-reject py-2">
                                                <i class="fas fa-times mr-1"></i>
                                                رفض
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($payment['payment_proof']): ?>
                                            <button type="button" onclick="openProofModal('<?php echo htmlspecialchars('../' . $payment['payment_proof']); ?>')" class="btn-action bg-blue-600 text-white py-2 px-3">
                                                <i class="fas fa-eye mr-1"></i>
                                                إثبات
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Approval Modal -->
    <div id="approvalModal" class="fixed inset-0 modal-overlay hidden z-50">
        <div class="flex items-center justify-center min-h-screen">
            <div class="modal-content p-8 max-w-md w-full mx-4">
                <h3 class="text-lg font-bold text-gray-900 mb-4">تأكيد الموافقة</h3>
                <p class="text-gray-600 mb-6">هل أنت متأكد من الموافقة على هذا الدفع؟ سيتم تسجيل المستخدم في الكورس تلقائياً.</p>
                <form method="POST" id="approvalForm">
                    <input type="hidden" name="payment_id" id="approvalPaymentId">
                    <div class="flex space-x-3 space-x-reverse">
                        <button type="submit" name="approve_payment" class="flex-1 btn-action btn-approve py-2 px-4">
                            <i class="fas fa-check mr-2"></i>
                            موافقة
                        </button>
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-400">
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Rejection Modal -->
    <div id="rejectionModal" class="fixed inset-0 modal-overlay hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="modal-content p-8 max-w-md w-full mx-4 relative">
                <h3 class="text-lg font-bold text-gray-900 mb-4">رفض الدفع</h3>
                <p class="text-gray-600 mb-4">يرجى إدخال سبب رفض الدفع:</p>
                <form method="POST" id="rejectionForm">
                    <input type="hidden" name="payment_id" id="rejectionPaymentId">
                    <textarea name="rejection_reason" rows="3" 
                              class="form-input w-full px-3 py-2"
                              placeholder="سبب الرفض..." required></textarea>
                    <div class="flex space-x-3 space-x-reverse mt-4">
                        <button type="submit" name="reject_payment" class="flex-1 btn-action btn-reject py-2 px-4">
                            <i class="fas fa-times mr-2"></i>
                            رفض
                        </button>
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-400">
                            إلغاء
                        </button>
                    </div>
                </form>
                <button type="button" onclick="closeModal()" class="absolute top-3 left-3 text-gray-400 hover:text-gray-600" aria-label="إغلاق">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Proof Modal -->
    <div id="proofModal" class="fixed inset-0 modal-overlay hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="modal-content max-w-3xl w-full mx-4 relative p-0 overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b">
                    <h3 class="text-lg font-bold text-gray-900">عرض الإثبات</h3>
                    <button type="button" onclick="closeProofModal()" class="text-gray-400 hover:text-gray-600" aria-label="إغلاق">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="bg-black flex items-center justify-center" style="max-height: 80vh;">
                    <img id="proofImage" src="" alt="إثبات الدفع" class="max-h-screen w-auto object-contain">
                </div>
                <div class="px-4 py-3 border-t bg-white flex justify-end">
                    <button type="button" onclick="closeProofModal()" class="bg-gray-200 text-gray-800 py-2 px-4 rounded-lg hover:bg-gray-300">إغلاق</button>
                </div>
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

        // Proof modal handlers
        function openProofModal(src) {
            var img = document.getElementById('proofImage');
            img.src = src;
            document.getElementById('proofModal').classList.remove('hidden');
        }
        function closeProofModal() {
            document.getElementById('proofModal').classList.add('hidden');
            var img = document.getElementById('proofImage');
            img.src = '';
        }
    </script>
</body>
</html>
