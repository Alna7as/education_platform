(function() {
	var storageKey = 'site-theme';
	var root = document.documentElement;

	function applyTheme(theme) {
		if (theme === 'dark') {
			root.setAttribute('data-theme', 'dark');
		} else {
			root.removeAttribute('data-theme');
		}
	}

	function getPreferred() {
		var saved = null;
		try { saved = localStorage.getItem(storageKey); } catch (e) {}
		if (saved === 'light' || saved === 'dark') return saved;
		return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
	}

	function toggleTheme() {
		var current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
		var next = current === 'dark' ? 'light' : 'dark';
		applyTheme(next);
		try { localStorage.setItem(storageKey, next); } catch (e) {}
		updateToggleText(next);
	}

	function updateToggleText(theme) {
		var btns = document.querySelectorAll('[data-theme-toggle]');
		btns.forEach(function(btn){
			// Mark button as initialized to prevent conflicts
			btn.setAttribute('data-initialized', 'true');
			
			var icon = btn.querySelector('i[id="themeIcon"]');
			if (icon) {
				// Update FontAwesome icons
				if (theme === 'dark') {
					icon.className = 'fas fa-sun';
					btn.setAttribute('aria-label', 'التبديل إلى الوضع الفاتح');
				} else {
					icon.className = 'fas fa-moon';
					btn.setAttribute('aria-label', 'التبديل إلى الوضع الداكن');
				}
			} else {
				// Fallback to SVG icons
				if (theme === 'dark') {
					btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" stroke="currentColor" stroke-width="2"/></svg><span>وضع فاتح</span>';
					btn.setAttribute('aria-label', 'التبديل إلى الوضع الفاتح');
				} else {
					btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="5" stroke="currentColor" stroke-width="2"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span>وضع داكن</span>';
					btn.setAttribute('aria-label', 'التبديل إلى الوضع الداكن');
				}
			}
		});
	}

	function ensureToggleButtons() {
		// Try to place in header containers if available
		var headerCtas = document.querySelectorAll('.header-cta');
		if (headerCtas.length) {
			headerCtas.forEach(function(cta){
				if (!cta.querySelector('[data-theme-toggle]')) {
					var btn = document.createElement('button');
					btn.className = 'theme-toggle header-btn header-btn-outline';
					btn.type = 'button';
					btn.setAttribute('data-theme-toggle', '');
					cta.prepend(btn);
				}
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function(){
		var preferred = getPreferred();
		applyTheme(preferred);
		ensureToggleButtons();
		updateToggleText(preferred);
		
		// Use event delegation to handle clicks on theme toggle buttons
		document.addEventListener('click', function(e){
			var btn = e.target.closest('[data-theme-toggle]');
			if (btn && !btn.hasAttribute('data-processing')) {
				btn.setAttribute('data-processing', 'true');
				toggleTheme();
				// Remove processing flag after a short delay
				setTimeout(function() {
					btn.removeAttribute('data-processing');
				}, 100);
			}
		});
	});
})();


