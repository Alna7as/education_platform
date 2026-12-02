<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
requireAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$messageId = isset($_GET['message_id']) ? (int)$_GET['message_id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_read'])) {
        $messageId = (int)$_POST['message_id'];
        executeQuery("UPDATE messages SET is_read = 1, read_at = NOW() WHERE id = ?", [$messageId]);
        $success = "تم تحديد الرسالة كمقروءة";
    } elseif (isset($_POST['mark_unread'])) {
        $messageId = (int)$_POST['message_id'];
        executeQuery("UPDATE messages SET is_read = 0, read_at = NULL WHERE id = ?", [$messageId]);
        $success = "تم تحديد الرسالة كغير مقروءة";
    } elseif (isset($_POST['delete_message'])) {
        $messageId = (int)$_POST['message_id'];
        executeQuery("DELETE FROM messages WHERE id = ?", [$messageId]);
        $success = "تم حذف الرسالة بنجاح";
    } elseif (isset($_POST['reply_message'])) {
        $messageId = (int)$_POST['message_id'];
        $reply = sanitize($_POST['reply']);
        
        if (!empty($reply)) {
            // Update message with reply
            executeQuery("UPDATE messages SET reply = ?, replied_at = NOW() WHERE id = ?", [$reply, $messageId]);
            
            // Get message details for email
            $message = fetchOne("SELECT * FROM messages WHERE id = ?", [$messageId]);
            if ($message) {
                // Send email reply (placeholder - implement actual email sending)
                $emailSent = sendEmail(
                    $message['email'],
                    'رد على رسالتك - منصة الكيمياء التعليمية',
                    "مرحباً {$message['name']},\n\n" . $reply . "\n\nمع تحياتنا,\nفريق منصة الكيمياء التعليمية"
                );
            }
            
            $success = "تم إرسال الرد بنجاح";
        } else {
            $error = "يرجى كتابة رد";
        }
    }
}

// Get statistics
$totalMessages = fetchOne("SELECT COUNT(*) as count FROM messages")['count'];
$unreadMessages = fetchOne("SELECT COUNT(*) as count FROM messages WHERE is_read = 0")['count'];
$repliedMessages = fetchOne("SELECT COUNT(*) as count FROM messages WHERE reply IS NOT NULL")['count'];

// Get messages based on action
$messages = [];
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

if ($action === 'unread') {
    $messages = fetchAll("
        SELECT * FROM messages 
        WHERE is_read = 0 
        ORDER BY created_at DESC
    ");
} elseif ($action === 'replied') {
    $messages = fetchAll("
        SELECT * FROM messages 
        WHERE reply IS NOT NULL 
        ORDER BY replied_at DESC
    ");
} elseif ($action === 'unreplied') {
    $messages = fetchAll("
        SELECT * FROM messages 
        WHERE reply IS NULL 
        ORDER BY created_at DESC
    ");
} else {
    // Default: show all messages
    $sql = "SELECT * FROM messages";
    $params = [];
    
    if ($search) {
        $sql .= " WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
    }
    
    $sql .= " ORDER BY created_at DESC";
    $messages = fetchAll($sql, $params);
}

// Get specific message for viewing
$currentMessage = null;
if ($messageId) {
    $currentMessage = fetchOne("SELECT * FROM messages WHERE id = ?", [$messageId]);
    if ($currentMessage && !$currentMessage['is_read']) {
        executeQuery("UPDATE messages SET is_read = 1, read_at = NOW() WHERE id = ?", [$messageId]);
        $currentMessage['is_read'] = 1;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الرسائل - لوحة تحكم المدير</title>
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
                        <i class="fas fa-envelope"></i>
                        إدارة الرسائل
                    </h1>
                    <p class="page-subtitle">إدارة رسائل الطلاب والرد عليها</p>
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
                        <i class="fas fa-envelope" style="color: #667eea;"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalMessages; ?></div>
                    <div class="stat-label">إجمالي الرسائل</div>
                </div>

                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-envelope-open" style="color: #f093fb;"></i>
                    </div>
                    <div class="stat-number"><?php echo $unreadMessages; ?></div>
                    <div class="stat-label">غير مقروءة</div>
                </div>

                <div class="stat-card fade-in">
                    <div class="stat-icon">
                        <i class="fas fa-reply" style="color: #56ab2f;"></i>
                    </div>
                    <div class="stat-number"><?php echo $repliedMessages; ?></div>
                    <div class="stat-label">تم الرد عليها</div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="tabs-section">
            <div class="tabs">
                <a href="messages.php" class="tab <?php echo !$action ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i>
                    جميع الرسائل
                </a>
                <a href="messages.php?action=unread" class="tab <?php echo $action === 'unread' ? 'active' : ''; ?>">
                    <i class="fas fa-envelope-open"></i>
                    غير مقروءة
                </a>
                <a href="messages.php?action=replied" class="tab <?php echo $action === 'replied' ? 'active' : ''; ?>">
                    <i class="fas fa-reply"></i>
                    تم الرد عليها
                </a>
                <a href="messages.php?action=unreplied" class="tab <?php echo $action === 'unreplied' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i>
                    لم يتم الرد عليها
                </a>
            </div>
        </div>

        <!-- Search Form -->
        <?php if (!$action): ?>
            <div class="card fade-in">
                <div class="card-body">
                    <form method="GET" class="search-form">
                        <div class="form-group">
                            <input type="text" name="search" class="form-control" placeholder="البحث في الرسائل" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            بحث
                        </button>
                        <?php if ($search): ?>
                            <a href="messages.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>
                                مسح
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="messages-container">
            <!-- Messages List -->
            <div class="messages-list-section">
                <div class="card fade-in">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-list"></i>
                            <?php
                            switch ($action) {
                                case 'unread':
                                    echo 'الرسائل غير المقروءة';
                                    break;
                                case 'replied':
                                    echo 'الرسائل المجاب عليها';
                                    break;
                                case 'unreplied':
                                    echo 'الرسائل غير المجاب عليها';
                                    break;
                                default:
                                    echo 'جميع الرسائل';
                            }
                            ?>
                            (<?php echo count($messages); ?>)
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($messages)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p>لا توجد رسائل.</p>
                            </div>
                        <?php else: ?>
                            <div class="messages-list">
                                <?php foreach ($messages as $message): ?>
                                    <div class="message-item <?php echo $messageId == $message['id'] ? 'active' : ''; ?> <?php echo !$message['is_read'] ? 'unread' : ''; ?>">
                                        <a href="messages.php?message_id=<?php echo $message['id']; ?>" class="message-link">
                                            <div class="message-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="message-content">
                                                <div class="message-header">
                                                    <strong><?php echo htmlspecialchars($message['name']); ?></strong>
                                                    <small><?php echo date('Y-m-d H:i', strtotime($message['created_at'])); ?></small>
                                                </div>
                                                <div class="message-preview">
                                                    <?php echo htmlspecialchars(substr($message['message'], 0, 50)) . (strlen($message['message']) > 50 ? '...' : ''); ?>
                                                </div>
                                                <div class="message-meta">
                                                    <?php if (!$message['is_read']): ?>
                                                        <span class="badge badge-primary">جديد</span>
                                                    <?php endif; ?>
                                                    <?php if ($message['reply']): ?>
                                                        <span class="badge badge-success">تم الرد</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Message Details -->
            <div class="message-details-section">
                <?php if ($currentMessage): ?>
                    <div class="card fade-in">
                        <div class="card-header">
                            <div class="message-header-actions">
                                <h3>رسالة من: <?php echo htmlspecialchars($currentMessage['name']); ?></h3>
                                <div class="message-actions">
                                    <?php if ($currentMessage['is_read']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="message_id" value="<?php echo $currentMessage['id']; ?>">
                                            <button type="submit" name="mark_unread" class="btn btn-sm btn-outline">
                                                <i class="fas fa-envelope"></i>
                                                تحديد كغير مقروءة
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="message_id" value="<?php echo $currentMessage['id']; ?>">
                                            <button type="submit" name="mark_read" class="btn btn-sm btn-outline">
                                                <i class="fas fa-envelope-open"></i>
                                                تحديد كمقروءة
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذه الرسالة؟')">
                                        <input type="hidden" name="message_id" value="<?php echo $currentMessage['id']; ?>">
                                        <button type="submit" name="delete_message" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                            حذف
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="message-details">
                                <div class="detail-row">
                                    <strong>الاسم:</strong> <?php echo htmlspecialchars($currentMessage['name']); ?>
                                </div>
                                <div class="detail-row">
                                    <strong>البريد الإلكتروني:</strong> 
                                    <a href="mailto:<?php echo htmlspecialchars($currentMessage['email']); ?>">
                                        <?php echo htmlspecialchars($currentMessage['email']); ?>
                                    </a>
                                </div>
                                <div class="detail-row">
                                    <strong>الهاتف:</strong> 
                                    <a href="tel:<?php echo htmlspecialchars($currentMessage['phone']); ?>">
                                        <?php echo htmlspecialchars($currentMessage['phone']); ?>
                                    </a>
                                </div>
                                <div class="detail-row">
                                    <strong>التاريخ:</strong> <?php echo date('Y-m-d H:i', strtotime($currentMessage['created_at'])); ?>
                                </div>
                                <?php if ($currentMessage['read_at']): ?>
                                    <div class="detail-row">
                                        <strong>تاريخ القراءة:</strong> <?php echo date('Y-m-d H:i', strtotime($currentMessage['read_at'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="message-content">
                                <h4>الرسالة:</h4>
                                <div class="message-text">
                                    <?php echo nl2br(htmlspecialchars($currentMessage['message'])); ?>
                                </div>
                            </div>
                            
                            <?php if ($currentMessage['reply']): ?>
                                <div class="message-reply">
                                    <h4>الرد:</h4>
                                    <div class="reply-text">
                                        <?php echo nl2br(htmlspecialchars($currentMessage['reply'])); ?>
                                    </div>
                                    <small class="text-muted">
                                        تم الرد في: <?php echo date('Y-m-d H:i', strtotime($currentMessage['replied_at'])); ?>
                                    </small>
                                </div>
                            <?php else: ?>
                                <div class="reply-form">
                                    <h4>الرد على الرسالة:</h4>
                                    <form method="POST">
                                        <input type="hidden" name="message_id" value="<?php echo $currentMessage['id']; ?>">
                                        <div class="form-group">
                                            <textarea name="reply" class="form-control" rows="5" placeholder="اكتب ردك هنا..." required></textarea>
                                        </div>
                                        <button type="submit" name="reply_message" class="btn btn-primary">
                                            <i class="fas fa-paper-plane"></i>
                                            إرسال الرد
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card fade-in">
                        <div class="card-body">
                            <div class="empty-state">
                                <i class="fas fa-envelope-open"></i>
                                <p>اختر رسالة لعرض تفاصيلها.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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
        background: white;
        border-radius: 16px;
        padding: 2rem;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        border: 1px solid var(--border-color);
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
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
        background: white;
        padding: 0.5rem;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .tab {
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        text-decoration: none;
        color: var(--text-secondary);
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .tab:hover {
        background: rgba(102, 126, 234, 0.1);
        color: var(--primary-color);
    }

    .tab.active {
        background: var(--gradient-primary);
        color: white;
    }

    /* Search Form */
    .search-form {
        display: flex;
        gap: 1rem;
        align-items: end;
    }

    /* Messages Container */
    .messages-container {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 2rem;
    }

    /* Messages List */
    .messages-list {
        max-height: 600px;
        overflow-y: auto;
    }

    .message-item {
        border-bottom: 1px solid var(--border-color);
        transition: all 0.3s ease;
    }

    .message-item:hover {
        background: rgba(102, 126, 234, 0.05);
    }

    .message-item.active {
        background: var(--gradient-primary);
        color: white;
    }

    .message-item.unread {
        background: rgba(102, 126, 234, 0.1);
        border-left: 4px solid var(--primary-color);
    }

    .message-link {
        text-decoration: none;
        color: inherit;
        display: flex;
        padding: 1rem;
        gap: 1rem;
    }

    .message-avatar {
        width: 50px;
        height: 50px;
        background: var(--gradient-primary);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .message-content {
        flex: 1;
    }

    .message-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }

    .message-preview {
        font-size: 0.9rem;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }

    .message-meta {
        display: flex;
        gap: 0.5rem;
    }

    /* Message Details */
    .message-header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .message-actions {
        display: flex;
        gap: 0.5rem;
    }

    .detail-row {
        margin-bottom: 1rem;
        padding: 0.75rem;
        background: rgba(102, 126, 234, 0.05);
        border-radius: 8px;
    }

    .message-text, .reply-text {
        background: rgba(102, 126, 234, 0.05);
        padding: 1rem;
        border-radius: 8px;
        margin: 1rem 0;
        line-height: 1.6;
    }

    .reply-form {
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid var(--border-color);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--text-muted);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .empty-state p {
        font-size: 1.1rem;
        margin: 0;
    }

    /* Responsive */
    @media (max-width: 1024px) {
        .messages-container {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .tabs {
            flex-direction: column;
        }

        .search-form {
            flex-direction: column;
        }

        .message-header-actions {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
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

        // Add hover effects to message items
        document.querySelectorAll('.message-item').forEach(item => {
            item.addEventListener('mouseenter', function() {
                if (!this.classList.contains('active')) {
                    this.style.transform = 'translateX(-5px)';
                }
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
            });
        });
    });
    </script>
</body>
</html>
