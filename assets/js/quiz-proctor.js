// Lightweight Quiz Proctoring Script
(function(){
  const SNAP_INTERVAL_MS = (window.PROCTOR_INTERVAL_SECONDS || 60) * 1000;
  const INACTIVITY_SECONDS = window.PROCTOR_INACTIVITY_SECONDS || 45;
  const SAVE_URL = window.PROCTOR_SAVE_URL || 'ajax/save_snapshot.php';
  const ATTEMPT_ID = window.QUIZ_ATTEMPT_ID || null;

  let stream = null;
  let videoEl = null;
  let canvasEl = null;
  let ctx = null;
  let intervalHandle = null;
  let inactivityHandle = null;
  let isActive = true;

  function log(msg){ try { console.debug('[proctor]', msg); } catch(e){} }

  function resetInactivity(){
    if (inactivityHandle) clearTimeout(inactivityHandle);
    inactivityHandle = setTimeout(()=>{
      isActive = false;
      captureAndSend({ flag: 'inactivity' });
    }, INACTIVITY_SECONDS * 1000);
  }

  function listenActivity(){
    ['mousemove','keydown','scroll','click','touchstart'].forEach(evt=>{
      document.addEventListener(evt, ()=>{ isActive = true; resetInactivity(); }, {passive:true});
    });
    document.addEventListener('visibilitychange', ()=>{
      if (document.hidden) {
        captureAndSend({ flag: 'tab_hidden' });
      } else {
        resetInactivity();
      }
    });
    resetInactivity();
  }

  async function requestCamera(){
    if (!ATTEMPT_ID) { log('No attempt id, skipping proctoring'); return; }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { width: 320, height: 240 }, audio: false });
      videoEl = document.createElement('video');
      videoEl.autoplay = true;
      videoEl.playsInline = true;
      videoEl.muted = true;
      videoEl.srcObject = stream;
      // إظهار معاينة صغيرة للكاميرا
      try {
        const previewContainer = document.createElement('div');
        previewContainer.id = 'proctor-preview';
        previewContainer.style.position = 'fixed';
        previewContainer.style.bottom = '16px';
        previewContainer.style.left = '16px';
        previewContainer.style.width = '160px';
        previewContainer.style.height = '120px';
        previewContainer.style.background = '#000';
        previewContainer.style.border = '2px solid rgba(124,58,237,.8)';
        previewContainer.style.borderRadius = '10px';
        previewContainer.style.boxShadow = '0 6px 18px rgba(0,0,0,.25)';
        previewContainer.style.zIndex = '9998';
        previewContainer.style.overflow = 'hidden';
        previewContainer.style.cursor = 'pointer';

        const hint = document.createElement('div');
        hint.textContent = 'إخفاء المعاينة';
        hint.style.position = 'absolute';
        hint.style.top = '4px';
        hint.style.left = '8px';
        hint.style.fontSize = '12px';
        hint.style.color = 'rgba(255,255,255,.9)';
        hint.style.textShadow = '0 1px 2px rgba(0,0,0,.6)';

        videoEl.style.width = '100%';
        videoEl.style.height = '100%';
        videoEl.style.objectFit = 'cover';

        previewContainer.appendChild(videoEl);
        previewContainer.appendChild(hint);
        previewContainer.title = 'انقر للإخفاء';
        previewContainer.addEventListener('click', function(){
          try { previewContainer.remove(); } catch(e) {}
        });
        document.body.appendChild(previewContainer);
      } catch(e) { log(e); }
      canvasEl = document.createElement('canvas');
      canvasEl.width = 320; canvasEl.height = 240;
      ctx = canvasEl.getContext('2d');
      startLoop();
      listenActivity();
      log('Camera granted');
    } catch (e) {
      log('Camera denied');
      // إرسال علم رفض الكاميرا
      await postSnapshot(null, { flag: 'camera_denied', message: String(e && e.name || 'denied') });
      // إظهار رسالة واضحة للمستخدم
      try { alert('يجب تشغيل الكاميرا لمتابعة الاختبار. يرجى السماح للمتصفح باستخدام الكاميرا ثم إعادة المحاولة.'); } catch(_){ }
    }
  }

  function startLoop(){
    if (intervalHandle) clearInterval(intervalHandle);
    intervalHandle = setInterval(()=> captureAndSend(), SNAP_INTERVAL_MS);
    // أول لقطة فورية
    captureAndSend();
  }

  async function captureAndSend(extraFlags){
    if (!ATTEMPT_ID) return;
    let dataUrl = null;
    if (videoEl && ctx) {
      try {
        ctx.drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);
        dataUrl = canvasEl.toDataURL('image/jpeg', 0.6);
      } catch(e){ log(e); }
    }
    await postSnapshot(dataUrl, extraFlags);
  }

  async function postSnapshot(dataUrl, extraFlags){
    const body = {
      attempt_id: ATTEMPT_ID,
      image_base64: dataUrl || '',
      flags: extraFlags || (isActive ? null : { flag: 'inactive' })
    };
    try {
      await fetch(SAVE_URL, { method: 'POST', headers: { 'Content-Type':'application/json' }, body: JSON.stringify(body) });
    } catch(e){ log(e); }
  }

  window.Proctoring = { start: requestCamera };
})();


