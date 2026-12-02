document.addEventListener('DOMContentLoaded', function() {
    // Enhanced animations with staggered effects
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                // Staggered animation delay
                setTimeout(() => {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    entry.target.classList.add('fade-in-complete');
                }, index * 100);
            }
        });
    }, observerOptions);
    
    // Enhanced fade-in animation for all elements
    document.querySelectorAll('.fade-in').forEach((el, index) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        el.style.transitionDelay = `${index * 0.1}s`;
        observer.observe(el);
    });

    // Enhanced hover effects for code cards with 3D transforms
    document.querySelectorAll('.code-card').forEach((card, index) => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02) rotateX(2deg)';
            this.style.boxShadow = '0 20px 60px rgba(0, 0, 0, 0.15), 0 8px 25px rgba(0, 0, 0, 0.1)';
            
            // Add glow effect
            this.style.filter = 'drop-shadow(0 0 20px rgba(2, 132, 199, 0.3))';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1) rotateX(0deg)';
            this.style.boxShadow = '';
            this.style.filter = '';
        });
        
        // Add click animation
        card.addEventListener('click', function() {
            this.style.transform = 'translateY(-8px) scale(0.98)';
            setTimeout(() => {
                this.style.transform = 'translateY(-8px) scale(1.02) rotateX(2deg)';
            }, 150);
        });
    });

    // Enhanced stat cards animation
    document.querySelectorAll('.stat-card').forEach((card, index) => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
            
            // Animate the icon
            const icon = this.querySelector('.stat-icon');
            if (icon) {
                icon.style.transform = 'scale(1.1) rotate(5deg)';
            }
            
            // Animate the number
            const number = this.querySelector('.stat-number');
            if (number) {
                number.style.transform = 'scale(1.05)';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            
            const icon = this.querySelector('.stat-icon');
            if (icon) {
                icon.style.transform = 'scale(1) rotate(0deg)';
            }
            
            const number = this.querySelector('.stat-number');
            if (number) {
                number.style.transform = 'scale(1)';
            }
        });
    });

    // Enhanced action cards animation
    document.querySelectorAll('.action-card').forEach((card, index) => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02) rotateX(2deg)';
            
            // Animate the icon
            const icon = this.querySelector('.action-card-icon');
            if (icon) {
                icon.style.transform = 'scale(1.1) rotate(5deg)';
            }
            
            // Animate the arrow
            const arrow = this.querySelector('.action-card-arrow');
            if (arrow) {
                arrow.style.transform = 'translateX(8px) translateY(2px)';
                arrow.style.opacity = '1';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1) rotateX(0deg)';
            
            const icon = this.querySelector('.action-card-icon');
            if (icon) {
                icon.style.transform = 'scale(1) rotate(0deg)';
            }
            
            const arrow = this.querySelector('.action-card-arrow');
            if (arrow) {
                arrow.style.transform = 'translateX(0) translateY(0)';
                arrow.style.opacity = '0.6';
            }
        });
    });

    // Handle custom code field visibility
    const codeTypeSelect = document.getElementById('code_type');
    const customCodeGroup = document.querySelector('.custom-code-group');
    
    if (codeTypeSelect) {
        codeTypeSelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                customCodeGroup.style.display = 'block';
            } else {
                customCodeGroup.style.display = 'none';
            }
        });
    }

    // Handle single custom code field visibility
    const singleCodeTypeSelect = document.getElementById('single_code_type');
    const singleCustomCodeGroup = document.querySelector('.single-custom-code-group');
    
    if (singleCodeTypeSelect) {
        singleCodeTypeSelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                singleCustomCodeGroup.style.display = 'block';
            } else {
                singleCustomCodeGroup.style.display = 'none';
            }
        });
    }

    // Handle discount type field visibility
    const discountTypeSelect = document.getElementById('discount_type');
    const discountValueGroup = document.querySelector('.discount-value-group');
    const percentageText = document.querySelector('.percentage-text');
    const fixedText = document.querySelector('.fixed-text');
    
    if (discountTypeSelect) {
        discountTypeSelect.addEventListener('change', function() {
            if (this.value === 'percentage' || this.value === 'fixed') {
                discountValueGroup.style.display = 'block';
                if (this.value === 'percentage') {
                    percentageText.style.display = 'inline';
                    fixedText.style.display = 'none';
                    document.getElementById('discount_value').max = '100';
                } else {
                    percentageText.style.display = 'none';
                    fixedText.style.display = 'inline';
                    document.getElementById('discount_value').max = '1000';
                }
            } else {
                discountValueGroup.style.display = 'none';
            }
        });
    }

    // Handle single discount type field visibility
    const singleDiscountTypeSelect = document.getElementById('single_discount_type');
    const singleDiscountValueGroup = document.querySelector('.single-discount-value-group');
    const singlePercentageText = document.querySelector('.single-percentage-text');
    const singleFixedText = document.querySelector('.single-fixed-text');
    
    if (singleDiscountTypeSelect) {
        singleDiscountTypeSelect.addEventListener('change', function() {
            if (this.value === 'percentage' || this.value === 'fixed') {
                singleDiscountValueGroup.style.display = 'block';
                if (this.value === 'percentage') {
                    singlePercentageText.style.display = 'inline';
                    singleFixedText.style.display = 'none';
                    document.getElementById('single_discount_value').max = '100';
                } else {
                    singlePercentageText.style.display = 'none';
                    singleFixedText.style.display = 'inline';
                    document.getElementById('single_discount_value').max = '1000';
                }
            } else {
                singleDiscountValueGroup.style.display = 'none';
            }
        });
    }

    // Handle jump to page input
    const jumpInput = document.getElementById('jumpPage');
    if (jumpInput) {
        jumpInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                jumpToPage();
            }
        });
    }
    
    // Initialize sections based on URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const section = urlParams.get('section');
    const action = urlParams.get('action');
    
    if (section) {
        toggleSection(section);
    } else if (action) {
        // If there's an action parameter, show the view section
        toggleSection('view');
    }
});

function copyToClipboard(text, button) {
    // Add loading state
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> نسخ...';
    button.disabled = true;
    
    navigator.clipboard.writeText(text).then(function() {
        // Enhanced success animation
        button.classList.add('copy-success');
        button.innerHTML = '<i class="fas fa-check"></i> تم النسخ!';
        
        // Add ripple effect
        const ripple = document.createElement('span');
        ripple.className = 'ripple-effect';
        ripple.style.cssText = `
            position: absolute;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.6);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        `;
        
        button.style.position = 'relative';
        button.style.overflow = 'hidden';
        button.appendChild(ripple);
        
        // Show enhanced toast notification
        showToast('تم نسخ الكود بنجاح!', 'success');
        
        // Add glow effect to the code
        const codeElement = button.closest('.code-main').querySelector('code');
        if (codeElement) {
            codeElement.style.animation = 'glow 1s ease-in-out';
        }
        
        // Remove animation and restore button after completion
        setTimeout(() => {
            button.classList.remove('copy-success');
            button.innerHTML = originalText;
            button.disabled = false;
            
            // Remove ripple effect
            if (ripple.parentNode) {
                ripple.parentNode.removeChild(ripple);
            }
            
            // Remove glow effect
            if (codeElement) {
                codeElement.style.animation = '';
            }
        }, 1500);
        
    }, function(err) {
        console.error('فشل في نسخ الكود: ', err);
        
        // Restore button on error
        button.innerHTML = originalText;
        button.disabled = false;
        
        // Show error toast
        showToast('فشل في نسخ الكود', 'error');
    });
}

function showToast(message, type = 'success') {
    // Remove existing toast
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }

    // Create new toast
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
        ${message}
    `;

    // Add to page
    document.body.appendChild(toast);

    // Show toast
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);

    // Hide toast after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

function printCodes() {
    // Create print window
    const printWindow = window.open('', '_blank');
    const codes = document.querySelectorAll('.code-card');
    
    // Get pagination info from DOM
    const paginationInfo = document.querySelector('.pagination-info');
    let currentPage = 1;
    let totalPages = 1;
    let itemsPerPage = 25;
    
    if (paginationInfo) {
        const pageNumbersElement = paginationInfo.querySelector('.page-numbers');
        if (pageNumbersElement) {
            const pageText = pageNumbersElement.textContent;
            const pageMatch = pageText.match(/الصفحة (\d+) من (\d+)/);
            if (pageMatch) {
                currentPage = parseInt(pageMatch[1]);
                totalPages = parseInt(pageMatch[2]);
            }
        }
    }
    
    // Fallback: if we couldn't get page info, use defaults
    if (totalPages === 1 && codes.length === 0) {
        showToast('لا توجد أكواد للطباعة', 'error');
        return;
    }
    
    // Validate page numbers
    if (isNaN(currentPage) || isNaN(totalPages) || currentPage < 1 || totalPages < 1) {
        showToast('خطأ في قراءة معلومات الصفحات', 'error');
        return;
    }
    
    let printContent = `
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>أكواد الاشتراك - طباعة</title>
            <style>
                body { font-family: 'Cairo', sans-serif; margin: 0; padding: 20px; }
                .print-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
                .print-header h1 { margin: 0; color: #333; }
                .print-header p { margin: 5px 0; color: #666; }
                .page-info { text-align: center; margin-bottom: 20px; font-weight: bold; color: #333; }
                .codes-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
                .code-item { border: 1px solid #ddd; padding: 15px; border-radius: 8px; page-break-inside: avoid; position: relative; }
                .code-number { position: absolute; top: 5px; right: 5px; background: #667eea; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; }
                .code-text { font-size: 18px; font-weight: bold; color: #667eea; margin-bottom: 10px; margin-top: 15px; }
                .code-info { font-size: 12px; color: #666; }
                .code-info div { margin: 5px 0; }
                .status-used { color: #6c757d; }
                .status-unused { color: #28a745; }
                .page-footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
                @media print { 
                    .codes-grid { grid-template-columns: repeat(2, 1fr); }
                    .code-item { break-inside: avoid; }
                    .page-footer { position: fixed; bottom: 20px; left: 0; right: 0; }
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h1>أكواد الاشتراك</h1>
                <p>تاريخ الطباعة: ${new Date().toLocaleDateString('ar-EG')}</p>
                <p>إجمالي الأكواد: ${codes.length}</p>
            </div>
            <div class="page-info">
                الصفحة ${currentPage} من ${totalPages} | عرض ${codes.length} كود
            </div>
            <div class="codes-grid">
    `;

    codes.forEach((code, index) => {
        const codeText = code.querySelector('.code-text code').textContent;
        const courseTitle = code.querySelector('.info-item:first-child span').textContent;
        const createdAt = code.querySelector('.info-item:nth-child(2) span').textContent;
        const isUsed = code.querySelector('.code-status').classList.contains('used');
        const codeNumber = ((currentPage - 1) * itemsPerPage) + index + 1;
        
        printContent += `
            <div class="code-item">
                <div class="code-number">#${codeNumber}</div>
                <div class="code-text">${codeText}</div>
                <div class="code-info">
                    <div><strong>الدورة:</strong> ${courseTitle}</div>
                    <div><strong>تاريخ الإنشاء:</strong> ${createdAt}</div>
                    <div class="${isUsed ? 'status-used' : 'status-unused'}">
                        <strong>الحالة:</strong> ${isUsed ? 'مستخدم' : 'غير مستخدم'}
                    </div>
                </div>
            </div>
        `;
    });

    printContent += `
            </div>
            <div class="page-footer">
                صفحة ${currentPage} من ${totalPages} | تم الطباعة في ${new Date().toLocaleDateString('ar-EG')} ${new Date().toLocaleTimeString('ar-EG')}
            </div>
        </body>
        </html>
    `;

    printWindow.document.write(printContent);
    printWindow.document.close();
    
    // Wait for content to load then print
    printWindow.onload = function() {
        printWindow.print();
        printWindow.close();
    };
}

function printAllPages() {
    // Get total pages from DOM
    const paginationInfo = document.querySelector('.pagination-info');
    let totalPages = 1;
    
    if (paginationInfo) {
        const pageNumbersElement = paginationInfo.querySelector('.page-numbers');
        if (pageNumbersElement) {
            const pageText = pageNumbersElement.textContent;
            const pageMatch = pageText.match(/الصفحة (\d+) من (\d+)/);
            if (pageMatch) {
                totalPages = parseInt(pageMatch[2]);
            }
        }
    }
    
    // Fallback: if we couldn't get total pages, show error
    if (totalPages === 1 && document.querySelectorAll('.code-card').length === 0) {
        showToast('لا يمكن طباعة جميع الصفحات - لا توجد أكواد', 'error');
        return;
    }
    
    // Validate totalPages
    if (isNaN(totalPages) || totalPages < 1) {
        showToast('خطأ في قراءة عدد الصفحات', 'error');
        return;
    }
    
    const currentUrl = new URL(window.location);
    
    if (totalPages > 10) {
        if (!confirm(`سيتم طباعة ${totalPages} صفحة. هل تريد المتابعة؟`)) {
            return;
        }
    }
    
    // Create a new window for all pages
    const printWindow = window.open('', '_blank');
    let allPagesContent = `
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>أكواد الاشتراك - جميع الصفحات</title>
            <style>
                body { font-family: 'Cairo', sans-serif; margin: 0; padding: 20px; }
                .print-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
                .print-header h1 { margin: 0; color: #333; }
                .print-header p { margin: 5px 0; color: #666; }
                .page-section { page-break-after: always; margin-bottom: 40px; }
                .page-section:last-child { page-break-after: avoid; }
                .page-info { text-align: center; margin-bottom: 20px; font-weight: bold; color: #333; border: 2px solid #667eea; padding: 10px; border-radius: 8px; background: #f8f9fa; }
                .codes-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
                .code-item { border: 1px solid #ddd; padding: 15px; border-radius: 8px; page-break-inside: avoid; position: relative; }
                .code-number { position: absolute; top: 5px; right: 5px; background: #667eea; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; }
                .code-text { font-size: 18px; font-weight: bold; color: #667eea; margin-bottom: 10px; margin-top: 15px; }
                .code-info { font-size: 12px; color: #666; }
                .code-info div { margin: 5px 0; }
                .status-used { color: #6c757d; }
                .status-unused { color: #28a745; }
                .page-footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
                @media print { 
                    .codes-grid { grid-template-columns: repeat(2, 1fr); }
                    .code-item { break-inside: avoid; }
                    .page-section { page-break-after: always; }
                    .page-section:last-child { page-break-after: avoid; }
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h1>أكواد الاشتراك - جميع الصفحات</h1>
                <p>تاريخ الطباعة: ${new Date().toLocaleDateString('ar-EG')}</p>
                <p>إجمالي الصفحات: ${totalPages}</p>
            </div>
    `;

    // Function to fetch page data
    function fetchPageData(pageNum) {
        return new Promise((resolve) => {
            const url = new URL(currentUrl);
            url.searchParams.set('page', pageNum);
            
            fetch(url.toString())
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const codes = doc.querySelectorAll('.code-card');
                    resolve(codes);
                })
                .catch((error) => {
                    console.error('Error fetching page data:', error);
                    resolve([]);
                });
        });
    }

    // Fetch all pages and build content
    async function buildAllPages() {
        showToast(`جاري تحضير ${totalPages} صفحة للطباعة...`, 'success');
        
        for (let page = 1; page <= totalPages; page++) {
            const codes = await fetchPageData(page);
            
            allPagesContent += `
                <div class="page-section">
                    <div class="page-info">
                        الصفحة ${page} من ${totalPages} | عرض ${codes.length} كود
                    </div>
                    <div class="codes-grid">
            `;

            if (codes.length === 0) {
                allPagesContent += `
                    <div class="code-item">
                        <div class="code-text">لا توجد أكواد في هذه الصفحة</div>
                        <div class="code-info">
                            <div><strong>الحالة:</strong> صفحة فارغة</div>
                        </div>
                    </div>
                `;
            } else {
                codes.forEach((code, index) => {
                    const codeText = code.querySelector('.code-text code')?.textContent || '';
                    const courseTitle = code.querySelector('.info-item:first-child span')?.textContent || '';
                    const createdAt = code.querySelector('.info-item:nth-child(2) span')?.textContent || '';
                    const isUsed = code.querySelector('.code-status')?.classList.contains('used') || false;
                    const codeNumber = ((page - 1) * 25) + index + 1;
                    
                    allPagesContent += `
                        <div class="code-item">
                            <div class="code-number">#${codeNumber}</div>
                            <div class="code-text">${codeText}</div>
                            <div class="code-info">
                                <div><strong>الدورة:</strong> ${courseTitle}</div>
                                <div><strong>تاريخ الإنشاء:</strong> ${createdAt}</div>
                                <div class="${isUsed ? 'status-used' : 'status-unused'}">
                                    <strong>الحالة:</strong> ${isUsed ? 'مستخدم' : 'غير مستخدم'}
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            allPagesContent += `
                    </div>
                    <div class="page-footer">
                        صفحة ${page} من ${totalPages} | تم الطباعة في ${new Date().toLocaleDateString('ar-EG')} ${new Date().toLocaleTimeString('ar-EG')}
                    </div>
                </div>
            `;
        }

        allPagesContent += `
        </body>
        </html>
        `;

        printWindow.document.write(allPagesContent);
        printWindow.document.close();
        
        printWindow.onload = function() {
            printWindow.print();
            printWindow.close();
        };
        
        showToast(`تم تحضير ${totalPages} صفحة للطباعة بنجاح!`, 'success');
    }

    buildAllPages();
}

function selectAllCodes() {
    const checkboxes = document.querySelectorAll('.code-checkbox-input');
    let checkedCount = 0;
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
        checkedCount++;
    });
    
    showToast(`تم تحديد ${checkedCount} كود`, 'success');
}

function deselectAllCodes() {
    const checkboxes = document.querySelectorAll('.code-checkbox-input');
    let uncheckedCount = 0;
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
        uncheckedCount++;
    });
    
    showToast(`تم إلغاء تحديد ${uncheckedCount} كود`, 'success');
}

function bulkActions() {
    const selectedCodes = document.querySelectorAll('.code-checkbox-input:checked');
    if (selectedCodes.length === 0) {
        showToast('يرجى تحديد الأكواد أولاً', 'error');
        return;
    }

    const action = prompt(`تم تحديد ${selectedCodes.length} كود\n\nاختر الإجراء:\n1. حذف الأكواد المحددة\n2. تصدير الأكواد المحددة\n3. طباعة الأكواد المحددة`);
    
    switch(action) {
        case '1':
            if (confirm(`هل أنت متأكد من حذف ${selectedCodes.length} كود؟`)) {
                // Create and submit form for deletion
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                selectedCodes.forEach(checkbox => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_codes[]';
                    input.value = checkbox.value;
                    form.appendChild(input);
                });
                
                const submitInput = document.createElement('input');
                submitInput.type = 'hidden';
                submitInput.name = 'bulk_delete';
                submitInput.value = '1';
                form.appendChild(submitInput);
                
                document.body.appendChild(form);
                form.submit();
            }
            break;
        case '2':
            exportSelectedToCSV();
            break;
        case '3':
            printSelectedCodes();
            break;
        default:
            showToast('إجراء غير صحيح', 'error');
    }
}

function exportSelectedToCSV() {
    const selectedCodes = document.querySelectorAll('.code-checkbox-input:checked');
    if (selectedCodes.length === 0) {
        showToast('يرجى تحديد الأكواد أولاً', 'error');
        return;
    }

    let csvContent = 'data:text/csv;charset=utf-8,';
    csvContent += 'الكود,الدورة,تاريخ الإنشاء,الحالة,المستخدم,تاريخ الاستخدام\n';
    
    selectedCodes.forEach(checkbox => {
        const codeCard = checkbox.closest('.code-card');
        const codeText = codeCard.querySelector('.code-text code').textContent;
        const courseTitle = codeCard.querySelector('.info-item:first-child span').textContent;
        const createdAt = codeCard.querySelector('.info-item:nth-child(2) span').textContent.replace('تاريخ الإنشاء: ', '');
        const isUsed = codeCard.querySelector('.code-status').classList.contains('used');
        
        let usedBy = '';
        let usedAt = '';
        
        if (isUsed) {
            const usedByElement = codeCard.querySelector('.info-item:nth-child(3) span');
            const usedAtElement = codeCard.querySelector('.info-item:nth-child(4) span');
            if (usedByElement) usedBy = usedByElement.textContent.replace('المستخدم: ', '');
            if (usedAtElement) usedAt = usedAtElement.textContent.replace('تاريخ الاستخدام: ', '');
        }
        
        const status = isUsed ? 'مستخدم' : 'غير مستخدم';
        
        csvContent += `"${codeText}","${courseTitle}","${createdAt}","${status}","${usedBy}","${usedAt}"\n`;
    });
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `اكواد_محددة_${new Date().toISOString().split('T')[0]}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showToast(`تم تصدير ${selectedCodes.length} كود بنجاح!`, 'success');
}

function printSelectedCodes() {
    const selectedCodes = document.querySelectorAll('.code-checkbox-input:checked');
    if (selectedCodes.length === 0) {
        showToast('يرجى تحديد الأكواد أولاً', 'error');
        return;
    }

    const printWindow = window.open('', '_blank');
    let printContent = `
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>أكواد محددة - طباعة</title>
            <style>
                body { font-family: 'Cairo', sans-serif; margin: 0; padding: 20px; }
                .print-header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
                .print-header h1 { margin: 0; color: #333; }
                .print-header p { margin: 5px 0; color: #666; }
                .codes-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
                .code-item { border: 1px solid #ddd; padding: 15px; border-radius: 8px; page-break-inside: avoid; position: relative; }
                .code-number { position: absolute; top: 5px; right: 5px; background: #667eea; color: white; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; }
                .code-text { font-size: 18px; font-weight: bold; color: #667eea; margin-bottom: 10px; margin-top: 15px; }
                .code-info { font-size: 12px; color: #666; }
                .code-info div { margin: 5px 0; }
                .page-footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h1>أكواد محددة</h1>
                <p>تاريخ الطباعة: ${new Date().toLocaleDateString('ar-EG')}</p>
                <p>عدد الأكواد: ${selectedCodes.length}</p>
            </div>
            <div class="codes-grid">
    `;

    selectedCodes.forEach((checkbox, index) => {
        const codeCard = checkbox.closest('.code-card');
        const codeText = codeCard.querySelector('.code-text code').textContent;
        const courseTitle = codeCard.querySelector('.info-item:first-child span').textContent;
        const createdAt = codeCard.querySelector('.info-item:nth-child(2) span').textContent;
        
        printContent += `
            <div class="code-item">
                <div class="code-number">#${index + 1}</div>
                <div class="code-text">${codeText}</div>
                <div class="code-info">
                    <div><strong>الدورة:</strong> ${courseTitle}</div>
                    <div><strong>تاريخ الإنشاء:</strong> ${createdAt}</div>
                </div>
            </div>
        `;
    });

    printContent += `
            </div>
            <div class="page-footer">
                تم الطباعة في ${new Date().toLocaleDateString('ar-EG')} ${new Date().toLocaleTimeString('ar-EG')}
            </div>
        </body>
        </html>
    `;

    printWindow.document.write(printContent);
    printWindow.document.close();
    
    printWindow.onload = function() {
        printWindow.print();
        printWindow.close();
    };
}

function jumpToPage() {
    const jumpInput = document.getElementById('jumpPage');
    const pageNumber = parseInt(jumpInput.value);
    
    if (!pageNumber || pageNumber < 1) {
        showToast('يرجى إدخال رقم صفحة صحيح', 'error');
        return;
    }
    
    // Get current URL and parameters
    const url = new URL(window.location);
    url.searchParams.set('page', pageNumber);
    
    // Navigate to the new page
    window.location.href = url.toString();
}

function toggleSection(sectionName) {
    // Hide all sections first
    const sections = document.querySelectorAll('.content-section');
    sections.forEach(section => {
        section.style.display = 'none';
    });
    
    // Show the selected section
    const targetSection = document.getElementById(sectionName + '-section');
    if (targetSection) {
        targetSection.style.display = 'block';
        
        // Add smooth scroll to the section
        targetSection.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start' 
        });
        
        // Update URL without page reload
        const url = new URL(window.location);
        url.searchParams.set('section', sectionName);
        window.history.pushState({}, '', url);
    }
    
    // Update active card styling
    const cards = document.querySelectorAll('.action-card');
    cards.forEach(card => {
        card.classList.remove('active');
    });
    
    // Find and activate the clicked card
    const clickedCard = document.querySelector(`[onclick="toggleSection('${sectionName}')"]`);
    if (clickedCard) {
        clickedCard.classList.add('active');
    }
}
