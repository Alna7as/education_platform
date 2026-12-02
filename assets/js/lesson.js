/**
 * Lesson Page JavaScript - مبسط
 * Simplified Lesson Page JavaScript
 */

// Global variables
let progressInterval;
let isCompleted = false;
let screenCaptureDetected = false;
let blackScreenTimeout = null;
let ytPlayer = null; // YouTube player instance
let ytReady = false; // YouTube API readiness
let ytUpdateInterval = null; // Interval for UI updates
let ytLastSavedTime = 0; // Last saved time checkpoint for progress

// Lesson data from PHP
const LESSON_ID = window.lessonId || null;
const PREV_LESSON_ID = window.prevLessonId || null;
const NEXT_LESSON_ID = window.nextLessonId || null;

/**
 * Download PDF function
 */
function downloadPDF(pdfPath) {
    const link = document.createElement('a');
    link.href = 'uploads/pdfs/' + pdfPath;
    link.download = pdfPath;
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

/**
 * Screen Capture Detection - اكتشاف التقاط الشاشة
 */
function showBlackScreen() {
    if (screenCaptureDetected) return;
    
    screenCaptureDetected = true;
    
    // إيقاف الفيديو فوراً
    const video = document.querySelector('video');
    const iframe = document.querySelector('iframe');
    if (video) {
        video.pause();
        video.style.display = 'none';
    }
    if (iframe) {
        iframe.style.display = 'none';
    }
    
    // إخفاء المحتوى كاملاً
    const lessonContent = document.querySelector('.lesson-main');
    if (lessonContent) {
        lessonContent.style.display = 'none';
    }
    
    // إنشاء الشاشة السوداء
    const blackScreen = document.createElement('div');
    blackScreen.id = 'black-screen';
    blackScreen.style.cssText = `
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        background: #000 !important;
        z-index: 999999 !important;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        color: #fff !important;
        font-family: 'Arial', sans-serif !important;
        font-size: 24px !important;
        text-align: center !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        outline: none !important;
    `;
    
    blackScreen.innerHTML = `
        <div style="padding: 40px; max-width: 600px;">
            <div style="font-size: 80px; margin-bottom: 20px;">🚫</div>
            <h1 style="color: #ff6b6b; margin-bottom: 20px; font-size: 32px;">تم اكتشاف نشاط مشبوه</h1>
            <p style="color: #ffd93d; margin-bottom: 15px; font-size: 18px;">يرجى التوقف عن التقاط الشاشة</p>
            <p style="color: #ccc; font-size: 16px; margin-bottom: 30px;">سيتم إخفاء المحتوى مؤقتاً</p>
            <div style="background: rgba(255,107,107,0.1); padding: 20px; border-radius: 10px; border: 1px solid #ff6b6b;">
                <p style="margin: 0; color: #ff6b6b; font-size: 14px;">سيتم إعادة المحتوى تلقائياً خلال 10 ثواني</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(blackScreen);
    
    // منع أي تفاعل مع الشاشة السوداء
    blackScreen.addEventListener('contextmenu', e => e.preventDefault());
    blackScreen.addEventListener('selectstart', e => e.preventDefault());
    blackScreen.addEventListener('dragstart', e => e.preventDefault());
    
    // إخفاء الشاشة السوداء بعد 10 ثواني
    blackScreenTimeout = setTimeout(() => {
        hideBlackScreen();
    }, 10000);
}

function hideBlackScreen() {
    const blackScreen = document.getElementById('black-screen');
    if (blackScreen) {
        blackScreen.style.opacity = '0';
        blackScreen.style.transition = 'opacity 0.5s ease';
        
        setTimeout(() => {
            blackScreen.remove();
            screenCaptureDetected = false;
            
            // إعادة إظهار المحتوى
            const lessonContent = document.querySelector('.lesson-main');
            if (lessonContent) {
                lessonContent.style.display = 'block';
            }
            
            // إعادة تشغيل الفيديو
            const video = document.querySelector('video');
            const iframe = document.querySelector('iframe');
            if (video) {
                video.style.display = 'block';
                video.play();
            }
            if (iframe) {
                iframe.style.display = 'block';
            }
        }, 500);
    }
    
    if (blackScreenTimeout) {
        clearTimeout(blackScreenTimeout);
        blackScreenTimeout = null;
    }
}

/**
 * Mobile Screen Capture Detection - اكتشاف التقاط الشاشة على الموبايل
 */
function detectMobileScreenCapture() {
    console.log('📱 تم تفعيل نظام اكتشاف التقاط الشاشة للموبايل');
    
    // طريقة 1: مراقبة تغيير التركيز (مهم للموبايل)
    let focusLost = false;
    let focusTimer = null;
    
    window.addEventListener('blur', function() {
        console.log('⚠️ تم فقدان التركيز على الموبايل');
        focusLost = true;
        focusTimer = setTimeout(() => {
            if (focusLost) {
                console.log('🚨 تم اكتشاف نشاط مشبوه - فقدان التركيز على الموبايل');
                showBlackScreen();
            }
        }, 1000); // ثانية واحدة على الموبايل
    });
    
    window.addEventListener('focus', function() {
        focusLost = false;
        if (focusTimer) {
            clearTimeout(focusTimer);
        }
    });
    
    // طريقة 2: مراقبة تغيير حجم النافذة (مهم للموبايل)
    let resizeTimer = null;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            const heightDiff = window.outerHeight - window.innerHeight;
            const widthDiff = window.outerWidth - window.innerWidth;
            
            if (heightDiff > 20 || widthDiff > 20) {
                console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم النافذة على الموبايل');
                showBlackScreen();
            }
        }, 200);
    });
    
    // طريقة 3: مراقبة تغيير الخصائص (مهم للموبايل)
    let lastWidth = window.innerWidth;
    let lastHeight = window.innerHeight;
    
    setInterval(() => {
        if (window.innerWidth !== lastWidth || window.innerHeight !== lastHeight) {
            console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير الخصائص على الموبايل');
            lastWidth = window.innerWidth;
            lastHeight = window.innerHeight;
            showBlackScreen();
        }
    }, 500);
    
    // طريقة 4: مراقبة تغيير التركيز على العناصر (مهم للموبايل)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            console.log('🚨 تم اكتشاف نشاط مشبوه - إخفاء الصفحة على الموبايل');
            showBlackScreen();
        }
    });
    
    // طريقة 5: مراقبة تغيير خصائص الشاشة (مهم للموبايل)
    let lastScreenWidth = screen.width;
    let lastScreenHeight = screen.height;
    
    setInterval(() => {
        if (screen.width !== lastScreenWidth || screen.height !== lastScreenHeight) {
            console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير خصائص الشاشة على الموبايل');
            showBlackScreen();
        }
    }, 800);
}

/**
 * Screen Capture Detection Methods - طرق اكتشاف التقاط الشاشة
 */
function detectScreenCapture() {
    console.log('🔒 تم تفعيل نظام اكتشاف التقاط الشاشة');
    
    // التحقق من نوع الجهاز
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    const isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    
    if (isMobile || isTouchDevice) {
        console.log('📱 تم اكتشاف جهاز موبايل - تفعيل الحماية الخاصة');
        detectMobileScreenCapture();
    } else {
        console.log('💻 تم اكتشاف جهاز كمبيوتر - تفعيل الحماية العادية');
    }
    
    // طريقة 1: مراقبة تغيير التركيز (محسنة) - معطلة مؤقتاً
    // let focusLost = false;
    // let focusTimer = null;
    
    // window.addEventListener('blur', function() {
    //     console.log('⚠️ تم فقدان التركيز');
    //     focusLost = true;
    //     focusTimer = setTimeout(() => {
    //         if (focusLost) {
    //             console.log('🚨 تم اكتشاف نشاط مشبوه - فقدان التركيز');
    //             showBlackScreen();
    //         }
    //     }, 1500); // 1.5 ثانية
    // });
    
    // window.addEventListener('focus', function() {
    //     focusLost = false;
    //     if (focusTimer) {
    //         clearTimeout(focusTimer);
    //     }
    // });
    
    // طريقة 2: مراقبة تغيير حجم النافذة (محسنة) - معطلة مؤقتاً
    // let resizeTimer = null;
    // window.addEventListener('resize', function() {
    //     clearTimeout(resizeTimer);
    //     resizeTimer = setTimeout(() => {
    //         const heightDiff = window.outerHeight - window.innerHeight;
    //         const widthDiff = window.outerWidth - window.innerWidth;
    //         
    //         if (heightDiff > 50 || widthDiff > 50) {
    //             console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم النافذة');
    //             showBlackScreen();
    //         }
    //     }, 300);
    // });
    
    // طريقة 3: مراقبة Developer Tools (محسنة) - معطلة مؤقتاً
    // let devToolsOpen = false;
    // setInterval(() => {
    //     const heightDiff = window.outerHeight - window.innerHeight;
    //     const widthDiff = window.outerWidth - window.innerWidth;
    //     
    //     if (heightDiff > 100 || widthDiff > 100) {
    //         if (!devToolsOpen) {
    //             devToolsOpen = true;
    //             console.log('🚨 تم اكتشاف نشاط مشبوه - Developer Tools');
    //             showBlackScreen();
    //         }
    //     } else {
    //         devToolsOpen = false;
    //     }
    // }, 500);
    
    // طريقة 4: مراقبة تغيير الخصائص (محسنة) - معطلة مؤقتاً
    // let lastWidth = window.innerWidth;
    // let lastHeight = window.innerHeight;
    
    // setInterval(() => {
    //     if (window.innerWidth !== lastWidth || window.innerHeight !== lastHeight) {
    //         console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير الخصائص');
    //         lastWidth = window.innerWidth;
    //         lastHeight = window.innerHeight;
    //         showBlackScreen();
    //     }
    // }, 800);
    
    // طريقة 5: مراقبة تغيير التركيز على العناصر (محسنة) - معطلة مؤقتاً
    // document.addEventListener('visibilitychange', function() {
    //     if (document.hidden) {
    //         console.log('🚨 تم اكتشاف نشاط مشبوه - إخفاء الصفحة');
    //         showBlackScreen();
    //     }
    // });
    
    // طريقة 6: مراقبة تغيير خصائص الشاشة - معطلة مؤقتاً
    // let lastScreenWidth = screen.width;
    // let lastScreenHeight = screen.height;
    
    // setInterval(() => {
    //     if (screen.width !== lastScreenWidth || screen.height !== lastScreenHeight) {
    //         console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير خصائص الشاشة');
    //         showBlackScreen();
    //     }
    // }, 1000);
}

/**
 * Enhanced Protection - حماية محسنة
 */
document.addEventListener('keydown', function(e) {
    console.log('🔍 تم الضغط على مفتاح:', e.key, 'Ctrl:', e.ctrlKey, 'Shift:', e.shiftKey);
    
    // منع Print Screen
    if (e.key === 'PrintScreen') {
        console.log('🚨 تم اكتشاف Print Screen!');
        e.preventDefault();
        showBlackScreen();
        return false;
    }
    
    // منع F12 (Developer Tools)
    if (e.key === 'F12') {
        console.log('🚨 تم اكتشاف F12!');
        e.preventDefault();
        showMessage('أدوات المطور غير مسموحة', 'warning');
        return false;
    }
    
    // منع اختصارات التقاط الشاشة
    if (e.ctrlKey && e.shiftKey && e.key === 'S') {
        console.log('🚨 تم اكتشاف Ctrl+Shift+S!');
        e.preventDefault();
        showBlackScreen();
        return false;
    }
    
    // منع اختصارات أخرى
    if (e.ctrlKey && e.key === 'u') {
        console.log('🚨 تم اكتشاف Ctrl+U!');
        e.preventDefault();
        showBlackScreen();
        return false;
    }
    
    // منع اختصارات أخرى
    if (e.ctrlKey && e.key === 's') {
        console.log('🚨 تم اكتشاف Ctrl+S!');
        e.preventDefault();
        showBlackScreen();
        return false;
    }
    
    // Keyboard Navigation
    if (PREV_LESSON_ID && e.key === 'ArrowRight' && !e.ctrlKey && !e.altKey) {
        window.location.href = `lesson.php?id=${PREV_LESSON_ID}`;
    }
    
    if (NEXT_LESSON_ID && e.key === 'ArrowLeft' && !e.ctrlKey && !e.altKey) {
        window.location.href = `lesson.php?id=${NEXT_LESSON_ID}`;
    }
});

/**
 * Enhanced Right Click Protection
 */
document.addEventListener('contextmenu', function(e) {
    console.log('🚨 تم اكتشاف النقر بالزر الأيمن!');
    e.preventDefault();
    showBlackScreen();
    return false;
});

/**
 * Progress Tracking
 */
function saveProgress(watchedDuration, isCompleted) {
    if (!LESSON_ID) return;
    
    fetch('ajax/save_lesson_progress.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            lesson_id: LESSON_ID,
            watched_duration: watchedDuration,
            is_completed: isCompleted
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Progress saved:', data);
            if (isCompleted) {
                updateLessonStatus();
            }
        } else {
            console.error('Failed to save progress:', data.error);
        }
    })
    .catch(error => {
        console.error('Error saving progress:', error);
    });
}

function updateLessonStatus() {
    const currentLesson = document.querySelector('.lesson-item.current');
    if (currentLesson) {
        currentLesson.classList.add('completed');
        currentLesson.classList.remove('current');
        const statusIcon = currentLesson.querySelector('.lesson-status');
        if (statusIcon) {
            statusIcon.textContent = '✓';
        }
    }
}

/**
 * Message System
 */
function showMessage(message, type) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `message message-${type}`;
    messageDiv.innerHTML = `
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    messageDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 12px;
        color: white;
        font-weight: 600;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
    `;
    
    if (type === 'success') {
        messageDiv.style.background = 'linear-gradient(135deg, #4CAF50, #45a049)';
    } else if (type === 'error') {
        messageDiv.style.background = 'linear-gradient(135deg, #8a2be2, #6a1b9a)';
    } else if (type === 'warning') {
        messageDiv.style.background = 'linear-gradient(135deg, #ff9800, #f57c00)';
    } else if (type === 'info') {
        messageDiv.style.background = 'linear-gradient(135deg, #2196F3, #1976D2)';
    }
    
    document.body.appendChild(messageDiv);
    
    setTimeout(() => {
        messageDiv.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            messageDiv.remove();
        }, 300);
    }, 3000);
}

/**
 * Video Error Handling
 */
function handleBunnyError(iframe) {
    console.log('Bunny CDN iframe failed to load');
    const errorDiv = document.getElementById('bunny-error');
    if (errorDiv) {
        errorDiv.style.display = 'block';
    }
}

function retryBunnyVideo() {
    const iframe = document.querySelector('iframe');
    const errorDiv = document.getElementById('bunny-error');
    
    if (iframe && errorDiv) {
        errorDiv.style.display = 'none';
        const src = iframe.src;
        iframe.src = '';
        setTimeout(() => {
            iframe.src = src;
        }, 100);
    }
}

// -------------------------------
// YouTube IFrame API Integration
// -------------------------------
function loadYouTubeAPIAndInit() {
    if (window.YT && window.YT.Player) {
        initYouTubePlayer();
        return;
    }
    if (window._ytApiLoading) return;
    window._ytApiLoading = true;
    const tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    const firstScriptTag = document.getElementsByTagName('script')[0];
    firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
}

function initYouTubePlayer() {
    const iframeEl = document.getElementById('youtube-player');
    if (!iframeEl) return;
    try {
        ytPlayer = new YT.Player('youtube-player', {
            events: {
                onReady: onYouTubePlayerReady,
                onStateChange: onYouTubePlayerStateChange
            }
        });
    } catch (e) {
        console.error('Failed to init YT Player:', e);
    }
}

window.onYouTubeIframeAPIReady = function() {
    ytReady = true;
    initYouTubePlayer();
};

function formatTime(totalSeconds) {
    const sec = Math.max(0, Math.floor(totalSeconds || 0));
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    const mm = (h > 0 ? String(m).padStart(2, '0') : String(m));
    const hh = String(h);
    const ss = String(s).padStart(2, '0');
    return h > 0 ? `${hh}:${mm}:${ss}` : `${mm}:${ss}`;
}

function bindYouTubeCustomControls(container) {
    if (!container) return;
    const btnPlay = container.querySelector('.ctrl-play');
    const inputSeek = container.querySelector('.ctrl-seek');
    const spanTime = container.querySelector('.ctrl-time');
    const btnMute = container.querySelector('.ctrl-mute');
    const inputVolume = container.querySelector('.ctrl-volume');
    const btnFullscreen = container.querySelector('.ctrl-fullscreen');

    function updateTimeUI() {
        if (!ytPlayer || typeof ytPlayer.getCurrentTime !== 'function') return;
        const current = ytPlayer.getCurrentTime();
        const duration = ytPlayer.getDuration && ytPlayer.getDuration() || 0;
        if (inputSeek && duration) {
            inputSeek.max = String(Math.floor(duration));
            inputSeek.value = String(Math.floor(current));
        }
        if (spanTime) {
            spanTime.textContent = `${formatTime(current)} / ${formatTime(duration)}`;
        }

        // progress saving every 30s
        const currentInt = Math.floor(current);
        if (currentInt - ytLastSavedTime >= 30) {
            saveProgress(currentInt, false);
            ytLastSavedTime = currentInt;
        }
    }

    if (btnPlay) {
        btnPlay.addEventListener('click', function() {
            if (!ytPlayer) return;
            const state = ytPlayer.getPlayerState();
            if (state === YT.PlayerState.PLAYING) {
                ytPlayer.pauseVideo();
            } else {
                ytPlayer.playVideo();
            }
        });
    }

    if (inputSeek) {
        inputSeek.addEventListener('input', function() {
            if (!ytPlayer) return;
            const seconds = parseFloat(this.value || '0');
            if (!isNaN(seconds)) {
                ytPlayer.seekTo(seconds, true);
            }
        });
    }

    if (btnMute) {
        btnMute.addEventListener('click', function() {
            if (!ytPlayer) return;
            if (ytPlayer.isMuted && ytPlayer.isMuted()) {
                ytPlayer.unMute();
            } else {
                ytPlayer.mute();
            }
        });
    }

    if (inputVolume) {
        // initialize from player when ready
        inputVolume.addEventListener('input', function() {
            if (!ytPlayer) return;
            const vol = Math.max(0, Math.min(1, parseFloat(this.value)));
            ytPlayer.setVolume(Math.round(vol * 100));
        });
    }

    if (btnFullscreen) {
        btnFullscreen.addEventListener('click', function() {
            const mediaWrapper = container.querySelector('.player__media') || container;
            if (!document.fullscreenElement) {
                if (mediaWrapper.requestFullscreen) mediaWrapper.requestFullscreen();
            } else {
                if (document.exitFullscreen) document.exitFullscreen();
            }
        });
    }

    // Keep UI in sync while playing
    function startUpdateInterval() {
        if (ytUpdateInterval) return;
        ytUpdateInterval = setInterval(updateTimeUI, 500);
    }
    function stopUpdateInterval() {
        if (ytUpdateInterval) {
            clearInterval(ytUpdateInterval);
            ytUpdateInterval = null;
        }
    }

    container._ytStartUpdate = startUpdateInterval;
    container._ytStopUpdate = stopUpdateInterval;
    updateTimeUI();
}

function onYouTubePlayerReady() {
    const ytContainer = document.querySelector('.player[data-type="youtube"]');
    if (!ytContainer) return;
    bindYouTubeCustomControls(ytContainer);

    // Initialize volume slider from player volume
    try {
        const volEl = ytContainer.querySelector('.ctrl-volume');
        if (volEl && ytPlayer && typeof ytPlayer.getVolume === 'function') {
            const v = ytPlayer.getVolume(); // 0..100
            volEl.value = String((v / 100).toFixed(2));
        }
    } catch (e) {}
}

function onYouTubePlayerStateChange(event) {
    const ytContainer = document.querySelector('.player[data-type="youtube"]');
    if (!ytContainer) return;
    const state = event.data;
    if (state === YT.PlayerState.PLAYING) {
        ytContainer._ytStartUpdate && ytContainer._ytStartUpdate();
    } else if (state === YT.PlayerState.PAUSED || state === YT.PlayerState.BUFFERING) {
        ytContainer._ytStopUpdate && ytContainer._ytStopUpdate();
    } else if (state === YT.PlayerState.ENDED) {
        ytContainer._ytStopUpdate && ytContainer._ytStopUpdate();
        try {
            const duration = ytPlayer && ytPlayer.getDuration ? Math.floor(ytPlayer.getDuration()) : 0;
            if (duration > 0) {
                saveProgress(duration, true);
                showMessage('تم إكمال الدرس بنجاح! 🎉', 'success');
            }
        } catch (e) {}
        isCompleted = true;
    }
}

/**
 * Initialize everything when DOM is loaded
 */
document.addEventListener('DOMContentLoaded', function() {
    // تفعيل اكتشاف التقاط الشاشة
    detectScreenCapture();
    // Handle video elements
    const video = document.querySelector('video');
    const iframe = document.querySelector('iframe');
    const ytContainer = document.querySelector('.player[data-type="youtube"]');
    
    if (ytContainer) {
        // YouTube player with custom controls
        loadYouTubeAPIAndInit();

        // Security hooks similar to iframe
        const ytIframe = document.getElementById('youtube-player');
        if (ytIframe) {
            ytIframe.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                console.log('🚨 تم اكتشاف النقر بالزر الأيمن على YouTube iframe');
                showBlackScreen();
            });
            // Mobile specific
            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            if (isMobile) {
                ytIframe.addEventListener('touchstart', function() {
                    console.log('📱 تم النقر على YouTube iframe على الموبايل');
                });
                const iframeObserver = new ResizeObserver(() => {
                    console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم YouTube iframe على الموبايل');
                    showBlackScreen();
                });
                iframeObserver.observe(ytIframe);
            }
        }
    } else if (video) {
        let lastSavedTime = 0;
        
        // حماية الفيديو من التقاط الشاشة
        video.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            console.log('🚨 تم اكتشاف نشاط مشبوه - النقر بالزر الأيمن على الفيديو');
            showBlackScreen();
        });
        
        // حماية خاصة للموبايل
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        if (isMobile) {
            // منع النقر المطول على الفيديو (مهم للموبايل)
            video.addEventListener('touchstart', function(e) {
                console.log('📱 تم النقر على الفيديو على الموبايل');
            });
            
            // مراقبة تغيير حجم الفيديو على الموبايل
            const observer = new ResizeObserver(() => {
                console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم الفيديو على الموبايل');
                showBlackScreen();
            });
            observer.observe(video);
        }
        
        // حماية إضافية للفيديو
        video.addEventListener('loadstart', function() {
            console.log('📹 بدء تحميل الفيديو');
        });
        
        video.addEventListener('timeupdate', function() {
            const currentTime = Math.floor(video.currentTime);
            if (currentTime - lastSavedTime >= 30) {
                saveProgress(currentTime, false);
                lastSavedTime = currentTime;
            }
        });
        
        video.addEventListener('ended', function() {
            saveProgress(Math.floor(video.duration), true);
            showMessage('تم إكمال الدرس بنجاح! 🎉', 'success');
        });
        
        // مراقبة تغيير حجم الفيديو - معطلة مؤقتاً
        // const observer = new ResizeObserver(() => {
        //     console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم الفيديو');
        //     showBlackScreen();
        // });
        // observer.observe(video);
        
        // حماية إضافية للفيديو
        video.style.userSelect = 'none';
        video.style.webkitUserSelect = 'none';
        video.style.mozUserSelect = 'none';
        video.style.msUserSelect = 'none';
        
    } else if (iframe) {
        let startTime = Date.now();
        
        // حماية الـ iframe من التقاط الشاشة
        iframe.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            console.log('🚨 تم اكتشاف نشاط مشبوه - النقر بالزر الأيمن على الـ iframe');
            showBlackScreen();
        });
        
        // حماية خاصة للموبايل
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        if (isMobile) {
            // منع النقر المطول على الـ iframe (مهم للموبايل)
            iframe.addEventListener('touchstart', function(e) {
                console.log('📱 تم النقر على الـ iframe على الموبايل');
            });
            
            // مراقبة تغيير حجم الـ iframe على الموبايل
            const iframeObserver = new ResizeObserver(() => {
                console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم الـ iframe على الموبايل');
                showBlackScreen();
            });
            iframeObserver.observe(iframe);
        }
        
        // مراقبة تغيير حجم الـ iframe - معطلة مؤقتاً
        // const iframeObserver = new ResizeObserver(() => {
        //     console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير حجم الـ iframe');
        //     showBlackScreen();
        // });
        // iframeObserver.observe(iframe);
        
        // حماية إضافية للـ iframe
        iframe.style.userSelect = 'none';
        iframe.style.webkitUserSelect = 'none';
        iframe.style.mozUserSelect = 'none';
        iframe.style.msUserSelect = 'none';
        
        progressInterval = setInterval(function() {
            if (!isCompleted) {
                const elapsedSeconds = Math.floor((Date.now() - startTime) / 1000);
                
                if (elapsedSeconds % 30 === 0 && elapsedSeconds > 0) {
                    saveProgress(elapsedSeconds, false);
                }
                
                if (elapsedSeconds >= 300) { // 5 minutes
                    saveProgress(elapsedSeconds, true);
                    showMessage('تم إكمال الدرس بنجاح! 🎉', 'success');
                    isCompleted = true;
                    clearInterval(progressInterval);
                }
            }
        }, 1000);
        
        window.addEventListener('beforeunload', function() {
            if (progressInterval) {
                clearInterval(progressInterval);
            }
        });
    }
    
    // Handle lesson item clicks
    document.querySelectorAll('.lesson-item').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const lessonId = this.onclick.toString().match(/lesson\.php\?id=(\d+)/)[1];
            window.location.href = 'lesson.php?id=' + lessonId;
        });
    });
    
    // Check Bunny iframe loading
    const bunnyIframe = document.querySelector('iframe[src*="mediadelivery.net"]');
    if (bunnyIframe) {
        setTimeout(() => {
            try {
                const iframeDoc = bunnyIframe.contentDocument || bunnyIframe.contentWindow.document;
                if (!iframeDoc || iframeDoc.body.innerHTML.trim() === '') {
                    handleBunnyError(bunnyIframe);
                }
            } catch (e) {
                console.log('Bunny CDN iframe loaded successfully (cross-origin)');
            }
        }, 3000);
    }
    
    // حماية خاصة للموبايل
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    if (isMobile) {
        console.log('📱 تم اكتشاف جهاز موبايل - تفعيل الحماية الخاصة');
        
        // منع النقر المطول على الصفحة (مهم للموبايل)
        document.addEventListener('touchstart', function(e) {
            console.log('📱 تم النقر على الصفحة على الموبايل');
        });
        
        // منع النقر المطول على الصفحة (مهم للموبايل)
        document.addEventListener('touchend', function(e) {
            console.log('📱 تم رفع الإصبع من الصفحة على الموبايل');
        });
        
        // مراقبة تغيير خصائص الشاشة على الموبايل
        let lastScreenWidth = screen.width;
        let lastScreenHeight = screen.height;
        
        setInterval(() => {
            if (screen.width !== lastScreenWidth || screen.height !== lastScreenHeight) {
                console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير خصائص الشاشة على الموبايل');
                showBlackScreen();
            }
        }, 1000);
    }
    
    // حماية إضافية للصفحة - معطلة مؤقتاً
    // document.addEventListener('selectstart', function(e) {
    //     e.preventDefault();
    //     console.log('🚨 تم اكتشاف نشاط مشبوه - محاولة اختيار النص');
    //     showBlackScreen();
    // });
    
    // document.addEventListener('dragstart', function(e) {
    //     e.preventDefault();
    //     console.log('🚨 تم اكتشاف نشاط مشبوه - محاولة السحب');
    //     showBlackScreen();
    // });
    
    // مراقبة تغيير الخصائص - معطلة مؤقتاً
    // let lastScreenWidth = screen.width;
    // let lastScreenHeight = screen.height;
    
    // setInterval(() => {
    //     if (screen.width !== lastScreenWidth || screen.height !== lastScreenHeight) {
    //         console.log('🚨 تم اكتشاف نشاط مشبوه - تغيير خصائص الشاشة');
    //         showBlackScreen();
    //     }
    // }, 2000);
});

// Export functions for global access
window.downloadPDF = downloadPDF;
window.handleBunnyError = handleBunnyError;
window.retryBunnyVideo = retryBunnyVideo;
window.showMessage = showMessage;
window.showBlackScreen = showBlackScreen; // للاختبار
window.hideBlackScreen = hideBlackScreen; // للاختبار

// دالة اختبار النظام
window.testBlackScreen = function() {
    console.log('🧪 اختبار نظام الشاشة السوداء...');
    showBlackScreen();
};

// دالة اختبار المفاتيح
window.testKeys = function() {
    console.log('🧪 اختبار المفاتيح...');
    console.log('جرب الضغط على:');
    console.log('- Print Screen');
    console.log('- F12');
    console.log('- Ctrl + U');
    console.log('- Ctrl + S');
    console.log('- Ctrl + Shift + S');
    console.log('- النقر بالزر الأيمن');
};

// دالة تشخيص النظام
window.diagnoseSystem = function() {
    console.log('🔍 تشخيص النظام:');
    console.log('screenCaptureDetected:', screenCaptureDetected);
    console.log('isCompleted:', isCompleted);
    console.log('LESSON_ID:', LESSON_ID);
    console.log('PREV_LESSON_ID:', PREV_LESSON_ID);
    console.log('NEXT_LESSON_ID:', NEXT_LESSON_ID);
    
    const video = document.querySelector('video');
    const iframe = document.querySelector('iframe');
    console.log('Video element:', video ? 'موجود' : 'غير موجود');
    console.log('Iframe element:', iframe ? 'موجود' : 'غير موجود');
    
    // تشخيص نوع الجهاز
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    const isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    console.log('نوع الجهاز:', isMobile ? 'موبايل' : 'كمبيوتر');
    console.log('جهاز لمس:', isTouchDevice ? 'نعم' : 'لا');
    console.log('User Agent:', navigator.userAgent);
    
    console.log('✅ النظام جاهز للعمل');
};

// رسالة تأكيد تفعيل النظام
console.log('✅ تم تحميل نظام الحماية بنجاح!');
console.log('🔒 النظام جاهز لاكتشاف التقاط الشاشة');
console.log('⚠️ تم تعطيل المراقبة التلقائية لتجنب الإزعاج');
console.log('🎯 النظام يعمل فقط عند:');
console.log('   - الضغط على Print Screen');
console.log('   - النقر بالزر الأيمن (على الكمبيوتر)');
console.log('   - الضغط على F12');
console.log('   - استخدام اختصارات لوحة المفاتيح المشبوهة');
console.log('   - فقدان التركيز (على الموبايل)');
console.log('   - تغيير حجم النافذة (على الموبايل)');
console.log('   - إخفاء الصفحة (على الموبايل)');
console.log('🧪 يمكنك اختبار النظام باستخدام:');
console.log('   - testBlackScreen() - لاختبار الشاشة السوداء');
console.log('   - testKeys() - لمعرفة المفاتيح الممنوعة');
console.log('   - diagnoseSystem() - لتشخيص النظام');