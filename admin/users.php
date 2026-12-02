<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
requireAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $role = $_POST['role'];
        $password = $_POST['password'];
        
        // Validate required fields
        if (empty($name) || empty($email) || empty($password)) {
            $error = "جميع الحقول مطلوبة";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "البريد الإلكتروني غير صحيح";
        } else {
            // Check if email already exists
            $existingUser = fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
            if ($existingUser) {
                $error = "البريد الإلكتروني مستخدم بالفعل";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $userId = insertQuery("
                    INSERT INTO users (name, email, phone, password, role)
                    VALUES (?, ?, ?, ?, ?)
                ", [$name, $email, $phone, $hashedPassword, $role]);
                
                if ($userId) {
                    $success = "تم إضافة المستخدم بنجاح";
                } else {
                    $error = "حدث خطأ أثناء إضافة المستخدم";
                }
            }
        }
    } elseif (isset($_POST['update_user']) && $userId) {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $role = $_POST['role'];
        $password = $_POST['password'];
        
        if (empty($name) || empty($email)) {
            $error = "الاسم والبريد الإلكتروني مطلوبان";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "البريد الإلكتروني غير صحيح";
        } else {
            // Check if email exists for other users
            $existingUser = fetchOne("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $userId]);
            if ($existingUser) {
                $error = "البريد الإلكتروني مستخدم بالفعل";
            } else {
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    executeQuery("
                        UPDATE users 
                        SET name = ?, email = ?, phone = ?, password = ?, role = ?
                        WHERE id = ?
                    ", [$name, $email, $phone, $hashedPassword, $role, $userId]);
                } else {
                    executeQuery("
                        UPDATE users 
                        SET name = ?, email = ?, phone = ?, role = ?
                        WHERE id = ?
                    ", [$name, $email, $phone, $role, $userId]);
                }
                
                $success = "تم تحديث المستخدم بنجاح";
            }
        }
    } elseif (isset($_POST['delete_user']) && $userId) {
        // Don't allow admin to delete themselves
        if ($userId == $_SESSION['user_id']) {
            $error = "لا يمكنك حذف حسابك";
        } else {
            executeQuery("DELETE FROM users WHERE id = ?", [$userId]);
            $success = "تم حذف المستخدم بنجاح";
        }
    }
}

// Get statistics - Fixed to not use is_active column
$totalUsers = fetchOne("SELECT COUNT(*) as count FROM users")['count'];
$students = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'];
$admins = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")['count'];

// Get users based on action
$users = [];
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';

if ($action === 'students') {
    $users = fetchAll("
        SELECT u.*, 
               (SELECT COUNT(*) FROM enrollments WHERE user_id = u.id) as enrollments_count,
               (SELECT COUNT(*) FROM payments WHERE user_id = u.id AND status = 'approved') as payments_count
        FROM users u
        WHERE u.role = 'student'
        ORDER BY u.created_at DESC
    ");
} elseif ($action === 'admins') {
    $users = fetchAll("
        SELECT u.*
        FROM users u
        WHERE u.role = 'admin'
        ORDER BY u.created_at DESC
    ");
} else {
    // Default: show all users
    $sql = "
        SELECT u.*, 
               (SELECT COUNT(*) FROM enrollments WHERE user_id = u.id) as enrollments_count,
               (SELECT COUNT(*) FROM payments WHERE user_id = u.id AND status = 'approved') as payments_count
        FROM users u
    ";
    $params = [];
    $whereConditions = [];
    
    if ($search) {
        $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    
    if ($roleFilter) {
        $whereConditions[] = "u.role = ?";
        $params[] = $roleFilter;
    }
    
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    $sql .= " ORDER BY u.created_at DESC";
    $users = fetchAll($sql, $params);
}

// Get specific user for editing
$user = null;
if ($userId) {
    $user = fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - لوحة تحكم المدير</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <?php include 'admin-header.php'; ?>
    <?php include 'admin-sidebar.php'; ?>

    <div class="admin-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-text">
                    <h1 class="page-title">
                        <i class="fas fa-users"></i>
                        إدارة المستخدمين
                    </h1>
                    <p class="page-subtitle">إدارة حسابات الطلاب والمدراء</p>
                </div>
                <div class="header-actions">
                    <a href="users.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        إضافة مستخدم جديد
                    </a>
                </div>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger fade-in">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success fade-in">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-users" style="color: #667eea;"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalUsers; ?></div>
                    <div class="stat-label">إجمالي المستخدمين</div>
                </div>

                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-graduation-cap" style="color: #f093fb;"></i>
                    </div>
                    <div class="stat-number"><?php echo $students; ?></div>
                    <div class="stat-label">طلاب</div>
                </div>

                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-user-shield" style="color: #00f2fe;"></i>
                    </div>
                    <div class="stat-number"><?php echo $admins; ?></div>
                    <div class="stat-label">مدراء</div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="tabs-section">
            <div class="tabs">
                <a href="users.php" class="tab <?php echo !$action ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i>
                    جميع المستخدمين
                </a>
                <a href="users.php?action=students" class="tab <?php echo $action === 'students' ? 'active' : ''; ?>">
                    <i class="fas fa-graduation-cap"></i>
                    الطلاب
                </a>
                <a href="users.php?action=admins" class="tab <?php echo $action === 'admins' ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield"></i>
                    المدراء
                </a>
            </div>
        </div>

        <!-- Search and Filter Form -->
        <?php if (!$action): ?>
            <div class="card fade-in">
                <div class="card-body">
                    <form method="GET" class="search-filter-form">
                        <div class="form-group">
                            <input type="text" name="search" class="form-control" placeholder="البحث بالاسم أو البريد أو الهاتف" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="form-group">
                            <select name="role" class="form-control">
                                <option value="">جميع الأدوار</option>
                                <option value="student" <?php echo $roleFilter === 'student' ? 'selected' : ''; ?>>طالب</option>
                                <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>مدير</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                بحث
                            </button>
                            <?php if ($search || $roleFilter): ?>
                                <a href="users.php" class="btn btn-outline">
                                    <i class="fas fa-times"></i>
                                    مسح
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($action === 'add' || ($action === 'edit' && $user)): ?>
            <!-- Add/Edit User Form -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?>"></i>
                        <?php echo $action === 'add' ? 'إضافة مستخدم جديد' : 'تعديل المستخدم: ' . htmlspecialchars($user['name']); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <form method="POST" class="user-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name" class="form-label">الاسم الكامل *</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ($user ? htmlspecialchars($user['name']) : ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email" class="form-label">البريد الإلكتروني *</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ($user ? htmlspecialchars($user['email']) : ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone" class="form-label">رقم الهاتف</label>
                                <input type="tel" name="phone" id="phone" class="form-control" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ($user ? htmlspecialchars($user['phone']) : ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="role" class="form-label">الدور *</label>
                                <select name="role" id="role" class="form-control" required>
                                    <option value="student" <?php echo (isset($_POST['role']) && $_POST['role'] === 'student') || ($user && $user['role'] === 'student') ? 'selected' : ''; ?>>طالب</option>
                                    <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') || ($user && $user['role'] === 'admin') ? 'selected' : ''; ?>>مدير</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">
                                كلمة المرور <?php echo $action === 'edit' ? '(اتركها فارغة إذا لم ترد تغييرها)' : '*'; ?>
                            </label>
                            <input type="password" name="password" id="password" class="form-control" 
                                   <?php echo $action === 'add' ? 'required' : ''; ?>>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="<?php echo $action === 'add' ? 'add_user' : 'update_user'; ?>" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                <?php echo $action === 'add' ? 'إضافة المستخدم' : 'حفظ التغييرات'; ?>
                            </button>
                            <a href="users.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        <?php else: ?>
            <!-- Users List -->
            <div class="card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-list"></i>
                        <?php
                        switch ($action) {
                            case 'students':
                                echo 'الطلاب';
                                break;
                            case 'admins':
                                echo 'المدراء';
                                break;
                            default:
                                echo 'جميع المستخدمين';
                        }
                        ?>
                        (<?php echo count($users); ?>)
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users"></i>
                            <p>لا توجد مستخدمين.</p>
                        </div>
                    <?php else: ?>
                        <div class="users-grid">
                            <?php foreach ($users as $user): ?>
                                <div class="user-card">
                                    <div class="user-header">
                                        <div class="user-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div class="user-role">
                                            <span class="role-badge <?php echo $user['role']; ?>">
                                                <?php echo $user['role'] === 'student' ? 'طالب' : 'مدير'; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="user-content">
                                        <div class="user-info">
                                            <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                                            <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                                            <?php if ($user['phone']): ?>
                                                <p class="user-phone"><?php echo htmlspecialchars($user['phone']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="user-meta">
                                            <div class="meta-item">
                                                <i class="fas fa-calendar"></i>
                                                <span>تاريخ التسجيل: <?php echo date('Y-m-d', strtotime($user['created_at'])); ?></span>
                                            </div>
                                            
                                            <?php if ($user['role'] === 'student'): ?>
                                                <div class="meta-item">
                                                    <i class="fas fa-book"></i>
                                                    <span><?php echo $user['enrollments_count'] ?? 0; ?> دورة مسجل فيها</span>
                                                </div>
                                                <div class="meta-item">
                                                    <i class="fas fa-credit-card"></i>
                                                    <span><?php echo $user['payments_count'] ?? 0; ?> دفعة مكتملة</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="user-actions">
                                        <a href="users.php?action=edit&user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                            تعديل
                                        </a>
                                        
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')">
                                                <input type="hidden" name="delete_user" value="1">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                    حذف
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <style>
    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border-radius: 20px;
        padding: 2rem;
        margin-bottom: 2rem;
        color: white;
    }

    .header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .page-title {
        font-size: 2rem;
        font-weight: 700;
        margin: 0 0 0.5rem 0;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .page-subtitle {
        margin: 0;
        opacity: 0.9;
        font-size: 1.1rem;
    }

    /* Statistics */
    .stats-section {
        margin-bottom: 2rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .stat-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 2rem;
        text-align: center;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
    }

    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 16px 48px rgba(102, 126, 234, 0.25);
        border-color: rgba(102, 126, 234, 0.3);
    }

    .stat-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .stat-label {
        color: var(--text-secondary);
        font-size: 1rem;
        font-weight: 600;
    }

    /* Tabs */
    .tabs-section {
        margin-bottom: 2rem;
    }

    .tabs {
        display: flex;
        gap: 0.5rem;
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        padding: 0.5rem;
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
    }

    .tab {
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        text-decoration: none;
        color: #4a5568;
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        border: 2px solid transparent;
    }

    .tab:hover {
        background: rgba(102, 126, 234, 0.1);
        color: #667eea;
        border-color: rgba(102, 126, 234, 0.2);
        transform: translateY(-2px);
    }

    .tab.active {
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        color: white;
        border-color: rgba(102, 126, 234, 0.3);
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.3);
    }

    /* Search Form */
    .search-filter-form {
        display: flex;
        gap: 1rem;
        align-items: end;
    }

    /* Users Grid */
    .users-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 2rem;
        padding: 1rem 0;
    }

    .user-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 8px 32px rgba(102, 126, 234, 0.15);
        border: 2px solid rgba(102, 126, 234, 0.1);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .user-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #006666 0%, #20B2AA 100%);
    }

    .user-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 16px 48px rgba(102, 126, 234, 0.25);
        border-color: rgba(102, 126, 234, 0.3);
    }

    .user-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(102, 126, 234, 0.1);
    }

    .user-avatar {
        width: 65px;
        height: 65px;
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.6rem;
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.4);
        border: 3px solid rgba(255, 255, 255, 0.2);
    }

    .role-badge {
        padding: 0.6rem 1.2rem;
        border-radius: 25px;
        font-size: 0.9rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        border: 2px solid;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .role-badge.student {
        background: linear-gradient(135deg, rgba(40, 167, 69, 0.15) 0%, rgba(40, 167, 69, 0.05) 100%);
        color: #28a745;
        border-color: rgba(40, 167, 69, 0.3);
    }

    .role-badge.admin {
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.15) 0%, rgba(220, 53, 69, 0.05) 100%);
        color: #dc3545;
        border-color: rgba(220, 53, 69, 0.3);
    }

    .user-content {
        margin-bottom: 1.5rem;
    }

    .user-info h4 {
        margin: 0 0 0.5rem 0;
        font-size: 1.3rem;
        color: #2d3748;
        font-weight: 700;
        line-height: 1.4;
    }

    .user-email, .user-phone {
        margin: 0 0 0.25rem 0;
        font-size: 0.95rem;
        color: #4a5568;
        font-weight: 600;
        line-height: 1.5;
    }

    .user-meta {
        margin-top: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.8rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(102, 126, 234, 0.1);
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #4a5568;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        background: rgba(102, 126, 234, 0.08);
        border-radius: 20px;
        border: 1px solid rgba(102, 126, 234, 0.15);
    }

    .meta-item i {
        color: #667eea;
        width: 16px;
        font-size: 1rem;
    }

    .user-actions {
        display: flex;
        gap: 0.5rem;
        justify-content: flex-end;
    }

    .user-actions .btn {
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .user-actions .btn-primary {
        background: linear-gradient(135deg, #006666 0%, #20B2AA 100%);
        border: none;
        color: white;
    }

    .user-actions .btn-primary:hover {
        background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .user-actions .btn-danger {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        border: none;
        color: white;
    }

    .user-actions .btn-danger:hover {
        background: linear-gradient(135deg, #c53030 0%, #9c2626 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3);
    }

    /* Forms */
    .user-form {
        max-width: 800px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #4a5568;
        background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
        border-radius: 16px;
        border: 2px dashed rgba(102, 126, 234, 0.2);
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1.5rem;
        color: #667eea;
        opacity: 0.7;
    }

    .empty-state p {
        font-size: 1.2rem;
        margin: 0;
        font-weight: 600;
        color: #2d3748;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .header-content {
            flex-direction: column;
            text-align: center;
            gap: 1rem;
        }

        .tabs {
            flex-direction: column;
        }

        .search-filter-form {
            flex-direction: column;
        }

        .form-row {
            grid-template-columns: 1fr;
        }

        .users-grid {
            grid-template-columns: 1fr;
        }

        .user-header {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }

        .user-actions {
            justify-content: center;
            flex-wrap: wrap;
        }
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.5s ease';
            observer.observe(el);
        });

        // Add hover effects to user cards
        document.querySelectorAll('.user-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
    });
    </script>
</body>
</html>
