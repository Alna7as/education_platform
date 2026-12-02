<?php
// تضمين هذا المكوّن داخل صفحة الاختبار قبل البدء
// المتطلبات: تعريف $attemptId في الصفحة المستضيفة
?>
<div id="proctor-consent" style="position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:9999;">
    <div style="background:#fff;border-radius:12px;width:min(520px,92vw);padding:1rem 1.25rem;">
        <h3 style="margin:0 0 .5rem;">المراقبة بالكاميرا</h3>
        <p style="margin:.25rem 0;color:#555;">سيتم استخدام كاميرا الجهاز لالتقاط صور منخفضة الدقة أثناء أداء الاختبار لأغراض نزاهة الامتحان.
        لن يتم تسجيل الصوت. بالاستمرار أنت توافق على سياسة الخصوصية.</p>
        <div style="display:flex;gap:.5rem;justify-content:flex-end;margin-top:1rem;">
            <button id="consent-decline" class="btn btn-outline">رفض</button>
            <button id="consent-accept" class="btn btn-primary">موافق وابدأ</button>
        </div>
    </div>
    <script src="assets/js/quiz-proctor.js"></script>
    <script>
      window.QUIZ_ATTEMPT_ID = <?php echo isset($attemptId) ? intval($attemptId) : 'null'; ?>;
      document.getElementById('consent-accept').addEventListener('click', function(){
        document.getElementById('proctor-consent').style.display='none';
        if (window.Proctoring) { window.Proctoring.start(); }
      });
      document.getElementById('consent-decline').addEventListener('click', async function(){
        // عند الرفض: إظهار تنبيه وإبقاء طبقة الموافقة فوق الصفحة
        alert('لا يمكن بدء الاختبار بدون تشغيل الكاميرا. يرجى السماح باستخدام الكاميرا.');
        try {
          await fetch('ajax/save_snapshot.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({attempt_id: window.QUIZ_ATTEMPT_ID, image_base64:'', flags:{flag:'camera_denied', message:'user_declined'}})});
        } catch(e) {}
        // لا نخفي الـ overlay حتى يقبل المستخدم
      });
    </script>
</div>


