(function(){
  const BASE = (location.pathname.indexOf('/admin/') !== -1) ? '../' : '';
  const SIGNAL_URL = BASE + 'ajax/webrtc_signal.php';

  async function signal(room, role, action, payload){
    const res = await fetch(SIGNAL_URL, {
      method: 'POST', headers: { 'Content-Type':'application/json' },
      body: JSON.stringify({ room, role, action, payload })
    });
    if (!res.ok) throw new Error('signal http ' + res.status);
    return await res.json();
  }

  async function createPublisher(room){
    const pc = new RTCPeerConnection({ iceServers: [{ urls: ['stun:stun.l.google.com:19302'] }] });
    const localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
    localStream.getTracks().forEach(t => pc.addTrack(t, localStream));

    const offer = await pc.createOffer({ offerToReceiveAudio: false, offerToReceiveVideo: false });
    await pc.setLocalDescription(offer);
    await signal(room, 'publisher', 'offer', offer);

    // مرشحّات ICE من الناشر -> خادم الإشارة
    pc.onicecandidate = async (e) => {
      if (e.candidate) await signal(room, 'publisher', 'candidate', e.candidate);
    };

    // مراقبة وصول answer من المشاهد
    const poll = async () => {
      const st = await signal(room, 'publisher', 'fetch', null);
      if (st && st.viewer && st.viewer.answer && !pc.currentRemoteDescription) {
        await pc.setRemoteDescription(new RTCSessionDescription(st.viewer.answer));
      }
      if (st && st.viewer && Array.isArray(st.viewer.candidates)) {
        for (const c of st.viewer.candidates) {
          try { await pc.addIceCandidate(new RTCIceCandidate(c)); } catch(e){}
        }
      }
      setTimeout(poll, 2000);
    };
    poll();

    // معاينة محلية صغيرة
    const preview = document.getElementById('webrtc-preview');
    if (preview) { try { preview.srcObject = localStream; } catch(e){} }

    // نبضات حياة لتحديث حالة الغرفة (للكشف عن الإنهاء)
    let heartbeatTimer = null;
    const heartbeat = async ()=>{
      try { await signal(room, 'publisher', 'fetch', null); } catch(e){}
      heartbeatTimer = setTimeout(heartbeat, 5000);
    };
    heartbeat();

    // تنظيف عند الإغلاق
    const cleanup = async ()=>{
      try { await signal(room, 'publisher', 'reset', null); } catch(e){}
      try { localStream.getTracks().forEach(t=>t.stop()); } catch(e){}
      try { pc.close(); } catch(e){}
      if (heartbeatTimer) clearTimeout(heartbeatTimer);
    };
    window.addEventListener('beforeunload', cleanup);
    window.addEventListener('pagehide', cleanup);

    return pc;
  }

  async function createViewer(room){
    const pc = new RTCPeerConnection({ iceServers: [{ urls: ['stun:stun.l.google.com:19302'] }] });
    pc.ontrack = (e) => {
      const el = document.getElementById('webrtc-view');
      if (el && e.streams && e.streams[0]) {
        try { el.srcObject = e.streams[0]; el.muted = true; el.playsInline = true; el.style.display='block'; el.play && el.play().catch(()=>{}); } catch(err){}
        try {
          const s = e.streams[0];
          s.addEventListener && s.addEventListener('inactive', ()=>{ try { el.srcObject = null; } catch(_){} });
        } catch(_){}
      }
    };

    // جلب عرض الناشر وإنشاء answer
    const st = await signal(room, 'viewer', 'fetch', null);
    if (!st || !st.publisher || !st.publisher.offer) throw new Error('no publisher offer');
    await pc.setRemoteDescription(new RTCSessionDescription(st.publisher.offer));

    const answer = await pc.createAnswer();
    await pc.setLocalDescription(answer);
    await signal(room, 'viewer', 'answer', answer);

    pc.onicecandidate = async (e) => {
      if (e.candidate) await signal(room, 'viewer', 'candidate', e.candidate);
    };

    // استهلاك مرشحات ICE من الناشر
    const poll = async () => {
      const st2 = await signal(room, 'viewer', 'fetch', null);
      if (st2 && st2.publisher && Array.isArray(st2.publisher.candidates)) {
        for (const c of st2.publisher.candidates) {
          try { await pc.addIceCandidate(new RTCIceCandidate(c)); } catch(e){}
        }
      }
      setTimeout(poll, 2000);
    };
    poll();
    return pc;
  }

  window.LiveRTC = { createPublisher, createViewer };
})();


