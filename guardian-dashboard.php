<?php
require_once 'config/config.php';
require_once 'includes/functions.php';

// فرض صلاحية ولي الأمر
$guardian = requireGuardian();

// بيانات الطلاب المرتبطين
$students = getGuardianStudents($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة ولي الأمر</title>
    <link rel="stylesheet" href="theme.css">
    <link rel="stylesheet" href="student-dashboard.css">
    <link rel="stylesheet" href="auth.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/mobile-header.php'; ?>
    <main class="main-content" style="padding: 1rem 1.25rem;">
        <h1 style="margin:0 0 1rem;">مرحباً، <?php echo htmlspecialchars($guardian['name'] ?? 'ولي الأمر'); ?></h1>
        <div class="content-section" style="background:#fff;border-radius:12px;padding:1rem;">
            <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h2 class="section-title"><i class="fas fa-users"></i> الطلاب المرتبطون</h2>
                <div>
                    <button id="exportCsvBtn" class="btn btn-outline"><i class="fas fa-file-csv"></i> تصدير CSV</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table" id="studentsTable">
                    <thead>
                        <tr>
                            <th>الطالب</th>
                            <th>المرحلة</th>
                            <th>المدرسة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $stu): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($stu['name']); ?></td>
                                    <td><?php echo htmlspecialchars($stu['grade'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($stu['school'] ?? ''); ?></td>
                                    <td>
                                        <button class="btn btn-primary" data-student-id="<?php echo (int)$stu['id']; ?>" onclick="viewStudent(<?php echo (int)$stu['id']; ?>)">
                                            <i class="fas fa-eye"></i> عرض
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center;color:#666;">لا يوجد طلاب مرتبطون</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="studentDetail" class="content-section" style="margin-top:1rem;background:#fff;border-radius:12px;padding:1rem;display:none;">
            <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h2 class="section-title"><i class="fas fa-user-graduate"></i> تفاصيل الطالب</h2>
                <div>
                    <button id="exportStudentCsvBtn" class="btn btn-outline"><i class="fas fa-file-csv"></i> تقرير الطالب CSV</button>
                </div>
            </div>
            <div id="overview" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem;"></div>
            <div class="tabs">
                <button class="tab-btn active" data-tab="courses">الكورسات</button>
                <button class="tab-btn" data-tab="quizzes">الاختبارات</button>
                <button class="tab-btn" data-tab="activity">النشاط</button>
                <button class="tab-btn" data-tab="proctor">المراقبة</button>
            </div>
            <div id="tab-courses" class="tab-pane" style="margin-top:1rem;"></div>
            <div id="tab-quizzes" class="tab-pane" style="display:none;margin-top:1rem;"></div>
            <div id="tab-activity" class="tab-pane" style="display:none;margin-top:1rem;"></div>
            <div id="tab-proctor" class="tab-pane" style="display:none;margin-top:1rem;"></div>
        </div>
    </main>

    <script>
    function setActiveTab(key){
        document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p=>p.style.display='none');
        document.querySelector(`[data-tab="${key}"]`).classList.add('active');
        document.getElementById('tab-'+key).style.display='block';
    }
    document.querySelectorAll('.tab-btn').forEach(btn=>{
        btn.addEventListener('click',()=>setActiveTab(btn.dataset.tab));
    });

    let currentStudentId = null;
    function viewStudent(studentId){
        currentStudentId = studentId;
        document.getElementById('studentDetail').style.display='block';
        // Overview
        fetch(`ajax/guardian/get_student_overview.php?student_id=${studentId}`)
            .then(r=>r.json()).then(data=>{
                const o = data||{};
                document.getElementById('overview').innerHTML = `
                    <div class="stat-card"><div class="stat-icon"><i class="fas fa-list"></i></div><div class="stat-content"><h3>${o.enrollments||0}</h3><p>إجمالي الاشتراكات</p></div></div>
                    <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-content"><h3>${o.completed_courses||0}</h3><p>مكتمل</p></div></div>
                    <div class="stat-card"><div class="stat-icon"><i class="fas fa-percentage"></i></div><div class="stat-content"><h3>${o.avg_progress||0}%</h3><p>متوسط التقدم</p></div></div>
                    <div class="stat-card"><div class="stat-icon"><i class="fas fa-sign-in-alt"></i></div><div class="stat-content"><h3>${o.last_login? new Date(o.last_login).toLocaleString('ar-EG'):'—'}</h3><p>آخر دخول</p></div></div>`;
            });
        // Courses progress
        fetch(`ajax/guardian/get_student_course_progress.php?student_id=${studentId}`)
            .then(r=>r.json()).then(rows=>{
                const arr = rows||[];
                let html = '<div class="table-responsive"><table class="table"><thead><tr><th>الكورس</th><th>تقدم الطالب</th><th>متوسط الدفعة</th></tr></thead><tbody>';
                arr.forEach(x=>{
                    html += `<tr><td>${x.course_title}</td><td>${x.progress}%</td><td>${x.class_avg}%</td></tr>`;
                });
                html += '</tbody></table></div>';
                document.getElementById('tab-courses').innerHTML = html;
            });
        // Quizzes
        fetch(`ajax/guardian/get_student_quizzes.php?student_id=${studentId}`)
            .then(r=>r.json()).then(rows=>{
                const arr = rows||[];
                let html = '<div class="table-responsive"><table class="table"><thead><tr><th>الاختبار</th><th>الدرجة</th><th>الأسئلة</th><th>المدة</th><th>الوقت</th></tr></thead><tbody>';
                arr.forEach(x=>{
                    html += `<tr><td>${x.quiz_title}</td><td>${x.score}</td><td>${x.correct}/${x.total}</td><td>${x.time_taken}s</td><td>${x.completed_at||''}</td></tr>`;
                });
                html += '</tbody></table></div>';
                document.getElementById('tab-quizzes').innerHTML = html;
            });
        // Proctor logs
        fetch(`ajax/guardian/get_proctor_logs.php?student_id=${studentId}`)
            .then(r=>r.json()).then(rows=>{
                const arr = rows||[];
                let html = '<div class="proctor-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.5rem;">';
                arr.forEach(x=>{
                    html += `<div title="${x.timestamp}"><img src="${x.snapshot_url}" style="width:100%;height:80px;object-fit:cover;border-radius:8px;"><div style="font-size:.8rem;color:#555;margin-top:.25rem;">${x.flags||''}</div></div>`;
                });
                html += '</div>';
                document.getElementById('tab-proctor').innerHTML = html;
            });
        setActiveTab('courses');
    }

    // CSV Export (قائمة الطلاب)
    document.getElementById('exportCsvBtn').addEventListener('click', ()=>{
        let csv = 'name,grade,school\n';
        document.querySelectorAll('#studentsTable tbody tr').forEach(tr=>{
            const tds = tr.querySelectorAll('td');
            if (tds.length>=3) csv += `${tds[0].innerText},${tds[1].innerText},${tds[2].innerText}\n`;
        });
        const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = 'students.csv'; a.click();
        URL.revokeObjectURL(url);
    });

    // CSV Report (تفاصيل طالب واحد)
    document.getElementById('exportStudentCsvBtn').addEventListener('click', ()=>{
        if (!currentStudentId) return;
        window.open(`ajax/guardian/export_student_report.php?student_id=${currentStudentId}`, '_blank');
    });
    </script>
</body>
</html>


