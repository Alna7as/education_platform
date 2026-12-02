(function(){
	'use strict';
	
	// Enhanced reveal animations with intersection observer
	const observerOptions = {
		threshold: 0.1,
		rootMargin: '0px 0px -50px 0px'
	};
	
	const observer = new IntersectionObserver((entries) => {
		entries.forEach(entry => {
			if (entry.isIntersecting) {
				entry.target.classList.add('in');
			}
		});
	}, observerOptions);
	
	document.querySelectorAll('.reveal').forEach(el => {
		observer.observe(el);
	});

	// Enhanced password toggle with better UX
	document.querySelectorAll('[data-toggle="password"]').forEach(btn => {
		btn.addEventListener('click', (e) => {
			e.preventDefault();
			const input = document.getElementById(btn.getAttribute('data-target'));
			if (!input) return;
			
			const isPassword = input.type === 'password';
			input.type = isPassword ? 'text' : 'password';
			btn.classList.toggle('on');
			
			// Add visual feedback
			btn.style.transform = 'translateY(-50%) scale(0.9)';
			setTimeout(() => {
				btn.style.transform = 'translateY(-50%) scale(1)';
			}, 150);
			
			// Focus back to input
			setTimeout(() => input.focus(), 100);
		});
	});

	// Field validation function
	function validateField(input, showError = false) {
		const value = input.value.trim();
		const isRequired = input.hasAttribute('data-required');
		let isValid = true;
		let errorMessage = '';
		
		if (isRequired && !value) {
			isValid = false;
			errorMessage = 'هذا الحقل مطلوب';
		} else if (input.type === 'email' && value) {
			const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			if (!emailRegex.test(value)) {
				isValid = false;
				errorMessage = 'يرجى إدخال بريد إلكتروني صحيح';
			}
		}
		
		input.setAttribute('data-invalid', !isValid);
		
		if (showError && !isValid) {
			showFieldError(input, errorMessage);
		}
		
		return isValid;
	}
	
	// Show field error
	function showFieldError(input, message) {
		const wrapper = input.closest('.input-wrapper');
		if (!wrapper) return;
		
		// Remove existing error
		const existingError = wrapper.querySelector('.field-error');
		if (existingError) {
			existingError.remove();
		}
		
		// Add new error
		const errorDiv = document.createElement('div');
		errorDiv.className = 'field-error';
		errorDiv.textContent = message;
		errorDiv.style.cssText = `
			color: #dc2626;
			font-size: 12px;
			margin-top: 4px;
			animation: slideIn 0.3s ease-out;
		`;
		
		wrapper.appendChild(errorDiv);
		
		// Add shake animation
		input.style.animation = 'shake 0.5s ease-in-out';
		setTimeout(() => {
			input.style.animation = '';
		}, 500);
	}

	// Enhanced form validation and UX
	const form = document.querySelector('form[data-validate]');
	if (form) {
		const inputs = form.querySelectorAll('.form-input');
		
		// Real-time validation and visual feedback
		inputs.forEach(input => {
			// Mark field as filled
			const updateFieldState = () => {
				const wrapper = input.closest('.input-wrapper');
				if (wrapper) {
					wrapper.classList.toggle('filled', !!input.value.trim());
					wrapper.classList.toggle('error', input.hasAttribute('data-invalid'));
				}
			};
			
			// Initial state
			updateFieldState();
			
			// Real-time validation
			input.addEventListener('input', () => {
				updateFieldState();
				validateField(input);
			});
			
			input.addEventListener('blur', () => {
				updateFieldState();
				validateField(input, true);
			});
			
			input.addEventListener('focus', () => {
				const wrapper = input.closest('.input-wrapper');
				if (wrapper) {
					wrapper.classList.add('focused');
				}
			});
		});
		
		// Enhanced form submission - فقط للنماذج التي ليست register
		if (!form.classList.contains('register-form')) {
			form.addEventListener('submit', (e) => {
				e.preventDefault();
				
				const submitBtn = form.querySelector('.login-btn, .register-btn');
				const btnText = submitBtn.querySelector('.btn-text');
				const btnLoader = submitBtn.querySelector('.btn-loader');
				
				// Validate all fields
				let isFormValid = true;
				inputs.forEach(input => {
					if (!validateField(input, true)) {
						isFormValid = false;
					}
				});
				
				if (!isFormValid) {
					// Focus first invalid field
					const firstInvalid = form.querySelector('[data-invalid="true"]');
					if (firstInvalid) {
						firstInvalid.focus();
					}
					return;
				}
				
				// Show loading state
				submitBtn.classList.add('loading');
				submitBtn.disabled = true;
				
				// تحديد النص المناسب حسب نوع النموذج
				if (form.action.includes('process_register.php')) {
					btnText.textContent = 'جاري الانضمام للمختبر...';
				} else {
					btnText.textContent = 'جاري تسجيل الدخول...';
				}
				
				// Simulate form submission (replace with actual submission)
				setTimeout(() => {
					form.submit();
				}, 1000);
			});
		}
		
		// Enter key navigation
		inputs.forEach((input, index) => {
			input.addEventListener('keydown', (e) => {
				if (e.key === 'Enter') {
					e.preventDefault();
					const nextInput = inputs[index + 1];
					if (nextInput) {
						nextInput.focus();
					} else {
						form.requestSubmit();
					}
				}
			});
		});
	}

	// Enhanced button interactions
	document.querySelectorAll('.login-btn, .signup-link').forEach(btn => {
		btn.addEventListener('click', (e) => {
			// Create ripple effect
			const ripple = document.createElement('span');
			ripple.className = 'btn-ripple';
			
			const rect = btn.getBoundingClientRect();
			const size = Math.max(rect.width, rect.height);
			const x = e.clientX - rect.left - size / 2;
			const y = e.clientY - rect.top - size / 2;
			
			ripple.style.cssText = `
				position: absolute;
				width: ${size}px;
				height: ${size}px;
				left: ${x}px;
				top: ${y}px;
				background: rgba(255, 255, 255, 0.3);
				border-radius: 50%;
				transform: scale(0);
				animation: ripple 0.6s ease-out;
				pointer-events: none;
			`;
			
			btn.appendChild(ripple);
			setTimeout(() => ripple.remove(), 600);
		});
	});
	
	// Add shake animation keyframes
	const style = document.createElement('style');
	style.textContent = `
		@keyframes shake {
			0%, 100% { transform: translateX(0); }
			10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); }
			20%, 40%, 60%, 80% { transform: translateX(2px); }
		}
		
		@keyframes ripple {
			to {
				transform: scale(2);
				opacity: 0;
			}
		}
		
		.input-wrapper.error .form-input {
			border-bottom-color: #dc2626;
		}
		
		.input-wrapper.error .form-label {
			color: #dc2626;
		}
		
		.input-wrapper.focused .form-input {
			border-bottom-color: var(--primary);
		}
		
		.input-wrapper.filled .form-label {
			top: -8px;
			font-size: 12px;
			color: var(--primary);
			transform: scale(0.9);
		}
	`;
	document.head.appendChild(style);
	
	// Auto-focus first input
	const firstInput = document.querySelector('.form-input');
	if (firstInput) {
		setTimeout(() => firstInput.focus(), 500);
	}
	
	// Add loading state management
	window.showLoading = function(button) {
		button.classList.add('loading');
		button.disabled = true;
	};
	
	window.hideLoading = function(button) {
		button.classList.remove('loading');
		button.disabled = false;
	};
	
	// Add smooth scrolling for better UX
	document.documentElement.style.scrollBehavior = 'smooth';
	
	// Performance optimization: Debounce input events
	function debounce(func, wait) {
		let timeout;
		return function executedFunction(...args) {
			const later = () => {
				clearTimeout(timeout);
				func(...args);
			};
			clearTimeout(timeout);
			timeout = setTimeout(later, wait);
		};
	}
	
	// Apply debouncing to input validation
	document.querySelectorAll('.form-input').forEach(input => {
		const debouncedValidation = debounce(() => {
			validateField(input);
		}, 300);
		
		input.addEventListener('input', debouncedValidation);
	});
	
	// Enhanced validation for register form
	const registerForm = document.querySelector('.register-form');
	if (registerForm) {
		const passwordInput = registerForm.querySelector('#password');
		const confirmPasswordInput = registerForm.querySelector('#password_confirm');
		
		// Password strength validation
		if (passwordInput) {
			passwordInput.addEventListener('input', function() {
				const password = this.value;
				const strength = getPasswordStrength(password);
				updatePasswordStrengthIndicator(this, strength);
			});
		}
		
		// Password confirmation validation
		if (confirmPasswordInput) {
			confirmPasswordInput.addEventListener('input', function() {
				const password = passwordInput.value;
				const confirmPassword = this.value;
				
				if (confirmPassword && password !== confirmPassword) {
					showFieldError(this, 'كلمة المرور غير متطابقة');
				} else {
					clearFieldError(this);
				}
			});
		}
		
		// Phone number validation
		const phoneInputs = registerForm.querySelectorAll('input[type="tel"]');
		phoneInputs.forEach(input => {
			input.addEventListener('input', function() {
				const phone = this.value.replace(/\D/g, '');
				if (phone && !isValidEgyptianPhone(phone)) {
					showFieldError(this, 'يرجى إدخال رقم هاتف مصري صحيح');
				} else {
					clearFieldError(this);
				}
			});
		});
		
		// National ID validation
		const nationalIdInput = registerForm.querySelector('#national_id');
		if (nationalIdInput) {
			nationalIdInput.addEventListener('input', function() {
				const nationalId = this.value.replace(/\D/g, '');
				if (nationalId && !isValidEgyptianNationalId(nationalId)) {
					showFieldError(this, 'يرجى إدخال رقم قومي صحيح');
				} else {
					clearFieldError(this);
				}
			});
		}
	}
	
	// Password strength checker
	function getPasswordStrength(password) {
		let strength = 0;
		
		if (password.length >= 8) strength++;
		if (/[a-z]/.test(password)) strength++;
		if (/[A-Z]/.test(password)) strength++;
		if (/[0-9]/.test(password)) strength++;
		if (/[^A-Za-z0-9]/.test(password)) strength++;
		
		return strength;
	}
	
	// Update password strength indicator
	function updatePasswordStrengthIndicator(input, strength) {
		const wrapper = input.closest('.input-wrapper');
		let indicator = wrapper.querySelector('.password-strength');
		
		if (!indicator) {
			indicator = document.createElement('div');
			indicator.className = 'password-strength';
			indicator.style.cssText = `
				margin-top: 8px;
				height: 4px;
				background: #e5e7eb;
				border-radius: 2px;
				overflow: hidden;
			`;
			wrapper.appendChild(indicator);
		}
		
		const colors = ['#ef4444', '#f59e0b', '#eab308', '#22c55e', '#16a34a'];
		const width = (strength / 5) * 100;
		const color = colors[Math.min(strength, 4)];
		
		indicator.innerHTML = `<div style="width: ${width}%; height: 100%; background: ${color}; transition: all 0.3s ease;"></div>`;
	}
	
	// Egyptian phone number validation
	function isValidEgyptianPhone(phone) {
		const phoneRegex = /^01[0-9]{9}$/;
		return phoneRegex.test(phone);
	}
	
	// Egyptian National ID validation
	function isValidEgyptianNationalId(nationalId) {
		if (nationalId.length !== 14) return false;
		
		// Basic checksum validation
		let sum = 0;
		for (let i = 0; i < 13; i++) {
			sum += parseInt(nationalId[i]) * (14 - i);
		}
		
		const remainder = sum % 11;
		const checkDigit = remainder < 2 ? remainder : 11 - remainder;
		
		return checkDigit === parseInt(nationalId[13]);
	}
	
	// Clear field error
	function clearFieldError(input) {
		const wrapper = input.closest('.input-wrapper');
		if (wrapper) {
			const error = wrapper.querySelector('.field-error');
			if (error) {
				error.remove();
			}
			input.removeAttribute('data-invalid');
		}
	}
	
	// Enhanced form submission for register
	if (registerForm) {
		registerForm.addEventListener('submit', function(e) {
			console.log('Register form submitted!'); // للتتبع
			
			const submitBtn = this.querySelector('.register-btn');
			const btnText = submitBtn.querySelector('.btn-text');
			
			// Validate all fields
			let isFormValid = true;
			const inputs = this.querySelectorAll('.form-input[data-required]');
			
			inputs.forEach(input => {
				if (!validateField(input, true)) {
					isFormValid = false;
				}
			});
			
			// Check password confirmation
			const password = this.querySelector('#password').value;
			const confirmPassword = this.querySelector('#password_confirm').value;
			
			if (password !== confirmPassword) {
				isFormValid = false;
				showFieldError(this.querySelector('#password_confirm'), 'كلمة المرور غير متطابقة');
			}
			
			if (!isFormValid) {
				console.log('Form validation failed'); // للتتبع
				const firstInvalid = this.querySelector('[data-invalid="true"]');
				if (firstInvalid) {
					firstInvalid.focus();
				}
				return;
			}
			
			console.log('Form validation passed, submitting...'); // للتتبع
			
			// Show loading state
			submitBtn.classList.add('loading');
			submitBtn.disabled = true;
			btnText.textContent = 'جاري إنشاء الحساب...';
			
			// إرسال النموذج مباشرة
			this.submit();
		});
	}
	
})();


