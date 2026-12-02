<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

requireAdmin();

$database = new Database();
$conn = $database->getConnection();

// الحصول على إحصائيات المراقبة
$stats_query = "
    SELECT 
        COUNT(DISTINCT qa.id) as total_attempts,
        COUNT(DISTINCT CASE WHEN qa.status = 'in_progress' THEN qa.id END) as active_attempts,
        COUNT(DISTINCT qa.user_id) as total_students,
        COUNT(DISTINCT qa.quiz_id) as total_quizzes
    FROM quiz_attempts qa
    WHERE qa.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مراقبة الاختبارات - البث المباشر</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin-styles.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --danger-gradient: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        body {
            background: #f8f9fa;
        }

        .main-content {
            margin-right: 260px;
            padding: 2rem;
            transition: margin-right 0.3s ease;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-right: 0;
                padding: 1rem;
            }
        }

        /* Page Header */
        .page-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        /* Stats Cards */
        .stats-row {
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.primary::before { background: var(--primary-gradient); }
        .stat-card.success::before { background: var(--success-gradient); }
        .stat-card.danger::before { background: var(--danger-gradient); }
        .stat-card.info::before { background: var(--info-gradient); }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }

        .stat-card.primary .stat-icon { background: var(--primary-gradient); }
        .stat-card.success .stat-icon { background: var(--success-gradient); }
        .stat-card.danger .stat-icon { background: var(--danger-gradient); }
        .stat-card.info .stat-icon { background: var(--info-gradient); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0.5rem 0;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Control Panel */
        .control-panel {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .control-panel h5 {
            color: #1f2937;
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .control-input-group {
            display: flex;
            gap: 0.75rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .control-input-group input {
            flex: 1;
            min-width: 200px;
            max-width: 300px;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: border-color 0.3s ease;
        }

        .control-input-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-modern {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-primary-modern {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        /* Live Streams Grid */
        #live-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        @media (max-width: 768px) {
            #live-container {
                grid-template-columns: 1fr;
            }
        }

        .live-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .live-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        }

        .live-box {
            position: relative;
            background: #000;
        }

        .live-video {
            width: 100%;
            background: #000;
            aspect-ratio: 4/3;
            display: block;
            object-fit: cover;
        }

        .status-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(17, 24, 39, 0.85);
            color: #fff;
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .status-badge.connected {
            background: rgba(16, 185, 129, 0.9);
        }

        .status-badge i {
            font-size: 0.6rem;
        }

        .live-indicator {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #ef4444;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .live-indicator::before {
            content: '';
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            animation: blink 1s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        .meta {
            padding: 1rem;
            background: linear-gradient(to bottom, #ffffff, #f9fafb);
        }

        .meta .name {
            font-weight: 700;
            color: #1f2937;
            font-size: 1rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .meta .name i {
            color: #667eea;
        }

        .meta .line {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .meta .line i {
            width: 16px;
            color: #9ca3af;
            font-size: 0.75rem;
        }

        .meta .quiz {
            font-size: 0.8rem;
            color: #667eea;
            margin-top: 0.75rem;
            padding: 0.5rem;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 8px;
            font-weight: 600;
        }

        .actions {
            display: flex;
            gap: 0.5rem;
            padding: 1rem;
            border-top: 1px solid #f3f4f6;
            background: white;
        }

        .btn-ghost {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            background: white;
            color: #374151;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-ghost:hover {
            border-color: #667eea;
            color: #667eea;
            background: rgba(102, 126, 234, 0.05);
            transform: translateY(-2px);
        }

        .btn-ghost.purple {
            border-color: #10b981;
            color: #059669;
            background: rgba(16, 185, 129, 0.05);
        }

        .btn-ghost.purple:hover {
            border-color: #059669;
            background: rgba(16, 185, 129, 0.1);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            color: #374151;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #9ca3af;
        }

        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php include 'admin-sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="page-header">
                <h1>
                    <i class="fas fa-video"></i>
                    مراقبة الاختبارات - البث المباشر
                </h1>
                <p>مراقبة فورية للطلاب أثناء تأدية الاختبارات مع عرض مباشر للفيديو والبيانات</p>
            </div>

            <!-- Statistics Cards -->
            <div class="row stats-row">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stat-card primary">
                        <div class="stat-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="stat-value"><?= $stats['total_attempts'] ?? 0 ?></div>
                        <div class="stat-label">إجمالي المحاولات (24 ساعة)</div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-circle-dot"></i>
                        </div>
                        <div class="stat-value" id="active-count"><?= $stats['active_attempts'] ?? 0 ?></div>
                        <div class="stat-label">المحاولات النشطة الآن</div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stat-card info">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value"><?= $stats['total_students'] ?? 0 ?></div>
                        <div class="stat-label">عدد الطلاب</div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="stat-card danger">
                        <div class="stat-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-value"><?= $stats['total_quizzes'] ?? 0 ?></div>
                        <div class="stat-label">الاختبارات النشطة</div>
                    </div>
                </div>
            </div>

            <!-- Control Panel -->
            <div class="control-panel">
                <h5>
                    <i class="fas fa-sliders-h"></i>
                    لوحة التحكم
                </h5>
                <div class="control-input-group">
                    <input 
                        id="live-attempt" 
                        type="number" 
                        placeholder="أدخل رقم المحاولة للمشاهدة المباشرة..." 
                        class="form-control"
                    >
                    <button id="live-watch" class="btn-modern btn-primary-modern">
                        <i class="fas fa-play-circle"></i>
                        بدء المشاهدة
                    </button>
                    <video id="webrtc-view" autoplay playsinline style="display:none;"></video>
                </div>
            </div>

            <!-- Live Streams Section -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-broadcast-tower text-danger"></i>
                            البث المباشر النشط
                        </h5>
                        <span class="badge bg-success" id="stream-count">0 بث نشط</span>
                    </div>
                    <div id="live-container"></div>
                    <div id="empty-state" class="empty-state" style="display:none;">
                        <i class="fas fa-video-slash"></i>
                        <h3>لا يوجد بث مباشر حالياً</h3>
                        <p>سيتم عرض البث المباشر للطلاب تلقائياً عند بدء الاختبارات</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Manual Watch Button Functionality
        (function() {
            const liveBtn = document.getElementById('live-watch');
            const liveInput = document.getElementById('live-attempt');
            const viewEl = document.getElementById('webrtc-view');
            
            liveBtn.addEventListener('click', async function() {
                try {
                    const attempt = (liveInput.value || '').trim();
                    if (!attempt) {
                        alert('الرجاء إدخال رقم المحاولة');
                        return;
                    }
                    
                    if (!window.LiveRTC) {
                        const s = document.createElement('script');
                        s.src = '../assets/js/webrtc.js';
                        s.onload = async function() {
                            await startView();
                        };
                        document.body.appendChild(s);
                    } else {
                        await startView();
                    }
                } catch(e) {
                    console.error(e);
                }
            });

            async function startView() {
                try {
                    await window.LiveRTC.createViewer(String(liveInput.value.trim()));
                    if (viewEl) {
                        viewEl.style.display = 'block';
                        viewEl.style.width = '100%';
                        viewEl.style.maxWidth = '600px';
                        viewEl.style.border = '3px solid #667eea';
                        viewEl.style.borderRadius = '15px';
                        viewEl.style.marginTop = '1rem';
                    }
                } catch(e) {
                    console.error(e);
                    alert('فشل الاتصال بالبث المباشر');
                }
            }
        })();

        // Automatic Live Stream Display
        (function() {
            const liveContainer = document.getElementById('live-container');
            const emptyState = document.getElementById('empty-state');
            const streamCount = document.getElementById('stream-count');
            const activeCountEl = document.getElementById('active-count');
            const roomsMap = new Map();

            async function ensureScript() {
                return new Promise((resolve) => {
                    if (window.LiveRTC) return resolve();
                    const s = document.createElement('script');
                    s.src = '../assets/js/webrtc.js';
                    s.onload = () => resolve();
                    document.body.appendChild(s);
                });
            }

            function updateEmptyState() {
                const count = roomsMap.size;
                if (count === 0) {
                    emptyState.style.display = 'block';
                    liveContainer.style.display = 'none';
                } else {
                    emptyState.style.display = 'none';
                    liveContainer.style.display = 'grid';
                }
                streamCount.textContent = count + ' بث نشط';
                if (activeCountEl) {
                    activeCountEl.textContent = count;
                }
            }

            async function startViewer(attemptId, info) {
                if (roomsMap.has(attemptId)) return;
                if (document.querySelector('[data-attempt-id="' + attemptId + '"]')) return;
                
                await ensureScript();
                
                // Create card
                const card = document.createElement('div');
                card.className = 'live-card';
                card.setAttribute('data-attempt-id', attemptId);
                
                // Create video element
                const video = document.createElement('video');
                video.autoplay = true;
                video.playsInline = true;
                video.muted = true;
                video.className = 'live-video';
                video.id = 'webrtc-view-' + attemptId;
                
                // Create status badge
                const statusBar = document.createElement('div');
                statusBar.className = 'status-badge';
                statusBar.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> جارٍ الاتصال...';
                
                // Create live indicator
                const liveIndicator = document.createElement('div');
                liveIndicator.className = 'live-indicator';
                liveIndicator.textContent = 'LIVE';
                
                // Create meta box
                const metaBox = document.createElement('div');
                metaBox.className = 'meta';
                
                const name = info && info.user_name ? info.user_name : ('محاولة #' + attemptId);
                const phone = info && info.user_phone ? info.user_phone : '';
                const email = info && info.user_email ? info.user_email : '';
                const grade = info && info.user_grade ? info.user_grade : '';
                const school = info && info.user_school ? info.user_school : '';
                const quizTitle = info && info.quiz_title ? info.quiz_title : '';
                
                let metaHTML = '<div class="name"><i class="fas fa-user"></i> ' + name + '</div>';
                
                if (phone) {
                    metaHTML += '<div class="line"><i class="fas fa-phone"></i> ' + phone + '</div>';
                }
                if (email) {
                    metaHTML += '<div class="line"><i class="fas fa-envelope"></i> ' + email + '</div>';
                }
                if (grade || school) {
                    metaHTML += '<div class="line"><i class="fas fa-graduation-cap"></i> ' + [grade, school].filter(Boolean).join(' • ') + '</div>';
                }
                if (quizTitle) {
                    metaHTML += '<div class="quiz"><i class="fas fa-file-alt"></i> ' + quizTitle + '</div>';
                }
                
                metaBox.innerHTML = metaHTML;
                
                // Create video box
                const box = document.createElement('div');
                box.className = 'live-box';
                box.appendChild(video);
                box.appendChild(statusBar);
                box.appendChild(liveIndicator);
                
                // Create actions
                const actions = document.createElement('div');
                actions.className = 'actions';
                
                if (phone) {
                    const callBtn = document.createElement('a');
                    callBtn.href = 'tel:' + phone;
                    callBtn.className = 'btn-ghost purple';
                    callBtn.innerHTML = '<i class="fas fa-phone"></i> اتصال';
                    actions.appendChild(callBtn);
                }
                
                const copyBtn = document.createElement('button');
                copyBtn.type = 'button';
                copyBtn.className = 'btn-ghost';
                copyBtn.innerHTML = '<i class="far fa-copy"></i> نسخ';
                copyBtn.addEventListener('click', () => {
                    const lines = [name, phone, email, [grade, school].filter(Boolean).join(' - ')].filter(Boolean).join('\n');
                    try {
                        navigator.clipboard.writeText(lines);
                        copyBtn.innerHTML = '<i class="fas fa-check"></i> تم';
                        setTimeout(() => {
                            copyBtn.innerHTML = '<i class="far fa-copy"></i> نسخ';
                        }, 2000);
                    } catch(e) {
                        console.error(e);
                    }
                });
                actions.appendChild(copyBtn);
                
                // Assemble card
                card.appendChild(box);
                card.appendChild(metaBox);
                card.appendChild(actions);
                liveContainer.appendChild(card);
                
                roomsMap.set(attemptId, { card, video, connecting: false });
                updateEmptyState();
                
                // Connect to stream
                let retryCount = 0;
                async function connect() {
                    const state = roomsMap.get(attemptId);
                    if (!state || state.connecting) return;
                    
                    state.connecting = true;
                    const originalGet = document.getElementById;
                    document.getElementById = function(id) {
                        if (id === 'webrtc-view') return video;
                        return originalGet.call(document, id);
                    };
                    
                    try {
                        statusBar.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> جارٍ الاتصال...';
                        await window.LiveRTC.createViewer(String(attemptId));
                        statusBar.className = 'status-badge connected';
                        statusBar.innerHTML = '<i class="fas fa-check-circle"></i> متصل';
                        
                        video.addEventListener('loadedmetadata', function() {
                            try {
                                video.play && video.play().catch(() => {});
                            } catch(e) {}
                        }, { once: true });
                    } catch(e) {
                        console.error(e);
                        statusBar.innerHTML = '<i class="fas fa-times-circle"></i> غير متصل';
                        
                        if (retryCount < 3) {
                            retryCount++;
                            setTimeout(connect, 3000);
                        }
                    } finally {
                        document.getElementById = originalGet;
                        const s2 = roomsMap.get(attemptId);
                        if (s2) s2.connecting = false;
                    }
                }
                
                connect();
                
                // Check stream health
                const healthCheck = setInterval(() => {
                    if (!video.srcObject || 
                        (video.srcObject.getVideoTracks && video.srcObject.getVideoTracks().length === 0)) {
                        try {
                            card.remove();
                        } catch(e) {}
                        clearInterval(healthCheck);
                        roomsMap.delete(attemptId);
                        updateEmptyState();
                    }
                }, 10000);
            }

            async function pollRooms() {
                try {
                    const res = await fetch('ajax/get_live_rooms.php');
                    const rooms = await res.json();
                    const activeIds = new Set();
                    
                    for (const r of rooms) {
                        activeIds.add(String(r.attempt_id));
                        startViewer(String(r.attempt_id), r);
                    }
                    
                    // Remove inactive rooms
                    for (const [id, obj] of roomsMap) {
                        if (!activeIds.has(id)) {
                            try {
                                obj.card.remove();
                            } catch(e) {}
                            roomsMap.delete(id);
                        }
                    }
                    
                    updateEmptyState();
                } catch(e) {
                    console.error('خطأ في تحميل الغرف النشطة:', e);
                }
                
                setTimeout(pollRooms, 5000);
            }
            
            // Initial state
            updateEmptyState();
            
            // Start polling
            pollRooms();
        })();
    </script>
</body>
</html>


