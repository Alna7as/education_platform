<div class="fade-in">
    <div class="card-header">
        <h3>
            <i class="fas fa-plus"></i>
            إنشاء أكواد جديدة
        </h3>
    </div>
    <div class="card-body">
        <!-- Generate Multiple Codes Form -->
        <form method="POST" class="generate-form">
            <input type="hidden" name="form_token" value="<?php echo uniqid(); ?>">
            <div class="form-row">
               <div class="form-group">
                   <label for="course_id" class="form-label">الدورة:</label>
                   <select name="course_id" id="course_id" class="form-control" required>
                       <option value="">اختر دورة...</option>
                       <?php foreach ($courses as $course): ?>
                           <option value="<?php echo $course['id']; ?>">
                               <?php echo htmlspecialchars($course['title']); ?>
                           </option>
                       <?php endforeach; ?>
                   </select>
               </div>
               <div class="form-group">
                   <label for="count" class="form-label">عدد الأكواد:</label>
                   <input type="number" name="count" id="count" class="form-control" min="1" max="100" value="10" required>
               </div>
               <div class="form-group">
                   <label for="prefix" class="form-label">بادئة الكود:</label>
                   <input type="text" name="prefix" id="prefix" class="form-control" placeholder="مثال: CHEM" maxlength="10">
               </div>
               <div class="form-group">
                   <label for="code_length" class="form-label">طول الكود:</label>
                   <input type="number" name="code_length" id="code_length" class="form-control" min="4" max="20" value="8" required>
               </div>
                <div class="form-group">
                    <label for="code_type" class="form-label">نوع الكود:</label>
                    <select name="code_type" id="code_type" class="form-control" required>
                        <option value="mixed">أرقام وحروف</option>
                        <option value="numbers">أرقام فقط</option>
                        <option value="letters">حروف فقط</option>
                        <option value="custom">مخصص</option>
                    </select>
                </div>
                <div class="form-group custom-code-group" style="display: none;">
                    <label for="custom_code" class="form-label">الكود المخصص:</label>
                    <input type="text" name="custom_code" id="custom_code" class="form-control" placeholder="أدخل الكود المخصص" maxlength="20">
                </div>
                <div class="form-group">
                    <label for="expiry_date" class="form-label">تاريخ الصلاحية:</label>
                    <input type="date" name="expiry_date" id="expiry_date" class="form-control" min="<?php echo date('Y-m-d'); ?>">
                    <small class="form-text text-muted">اتركه فارغاً إذا كان الكود صالح دائماً</small>
                </div>
                <div class="form-group">
                    <label for="discount_type" class="form-label">نوع الخصم:</label>
                    <select name="discount_type" id="discount_type" class="form-control" required>
                        <option value="">اختر نوع الخصم...</option>
                        <option value="percentage">نسبة مئوية (%)</option>
                        <option value="fixed">مبلغ ثابت (ج.م)</option>
                        <option value="none">بدون خصم</option>
                    </select>
                </div>
                <div class="form-group discount-value-group" style="display: none;">
                    <label for="discount_value" class="form-label">قيمة الخصم:</label>
                    <input type="number" name="discount_value" id="discount_value" class="form-control" min="0" step="0.01" placeholder="أدخل قيمة الخصم">
                    <small class="form-text text-muted">
                        <span class="percentage-text" style="display: none;">أقصى نسبة: 100%</span>
                        <span class="fixed-text" style="display: none;">أقصى مبلغ: 1000 ج.م</span>
                    </small>
                </div>
                <div class="form-group">
                    <label for="usage_limit" class="form-label">عدد مرات الاستخدام:</label>
                    <input type="number" name="usage_limit" id="usage_limit" class="form-control" min="1" value="1" placeholder="عدد المرات">
                    <small class="form-text text-muted">اتركه 1 للاستخدام مرة واحدة فقط</small>
                </div>
               <div class="form-group">
                   <button type="submit" name="generate_codes" class="btn btn-primary">
                       <i class="fas fa-magic"></i>
                       إنشاء مجموعة أكواد
                   </button>
               </div>
           </div>
       </form>

       <!-- Generate Single Code Form -->
       <div class="form-divider">
           <span>أو</span>
       </div>
       
        <form method="POST" class="generate-single-form">
            <input type="hidden" name="form_token" value="<?php echo uniqid(); ?>">
            <div class="form-row">
               <div class="form-group">
                   <label for="single_course_id" class="form-label">الدورة:</label>
                   <select name="single_course_id" id="single_course_id" class="form-control" required>
                       <option value="">اختر دورة...</option>
                       <?php foreach ($courses as $course): ?>
                           <option value="<?php echo $course['id']; ?>">
                               <?php echo htmlspecialchars($course['title']); ?>
                           </option>
                       <?php endforeach; ?>
                   </select>
               </div>
               <div class="form-group">
                   <label for="single_prefix" class="form-label">بادئة الكود:</label>
                   <input type="text" name="single_prefix" id="single_prefix" class="form-control" placeholder="مثال: CHEM" maxlength="10">
               </div>
               <div class="form-group">
                   <label for="single_code_length" class="form-label">طول الكود:</label>
                   <input type="number" name="single_code_length" id="single_code_length" class="form-control" min="4" max="20" value="8" required>
               </div>
                <div class="form-group">
                    <label for="single_code_type" class="form-label">نوع الكود:</label>
                    <select name="single_code_type" id="single_code_type" class="form-control" required>
                        <option value="mixed">أرقام وحروف</option>
                        <option value="numbers">أرقام فقط</option>
                        <option value="letters">حروف فقط</option>
                        <option value="custom">مخصص</option>
                    </select>
                </div>
                <div class="form-group single-custom-code-group" style="display: none;">
                    <label for="single_custom_code" class="form-label">الكود المخصص:</label>
                    <input type="text" name="single_custom_code" id="single_custom_code" class="form-control" placeholder="أدخل الكود المخصص" maxlength="20">
                </div>
                <div class="form-group">
                    <label for="single_expiry_date" class="form-label">تاريخ الصلاحية:</label>
                    <input type="date" name="single_expiry_date" id="single_expiry_date" class="form-control" min="<?php echo date('Y-m-d'); ?>">
                    <small class="form-text text-muted">اتركه فارغاً إذا كان الكود صالح دائماً</small>
                </div>
                <div class="form-group">
                    <label for="single_discount_type" class="form-label">نوع الخصم:</label>
                    <select name="single_discount_type" id="single_discount_type" class="form-control" required>
                        <option value="">اختر نوع الخصم...</option>
                        <option value="percentage">نسبة مئوية (%)</option>
                        <option value="fixed">مبلغ ثابت (ج.م)</option>
                        <option value="none">بدون خصم</option>
                    </select>
                </div>
                <div class="form-group single-discount-value-group" style="display: none;">
                    <label for="single_discount_value" class="form-label">قيمة الخصم:</label>
                    <input type="number" name="single_discount_value" id="single_discount_value" class="form-control" min="0" step="0.01" placeholder="أدخل قيمة الخصم">
                    <small class="form-text text-muted">
                        <span class="single-percentage-text" style="display: none;">أقصى نسبة: 100%</span>
                        <span class="single-fixed-text" style="display: none;">أقصى مبلغ: 1000 ج.م</span>
                    </small>
                </div>
                <div class="form-group">
                    <label for="single_usage_limit" class="form-label">عدد مرات الاستخدام:</label>
                    <input type="number" name="single_usage_limit" id="single_usage_limit" class="form-control" min="1" value="1" placeholder="عدد المرات">
                    <small class="form-text text-muted">اتركه 1 للاستخدام مرة واحدة فقط</small>
                </div>
               <div class="form-group">
                   <button type="submit" name="generate_single_code" class="btn btn-success">
                       <i class="fas fa-plus"></i>
                       إنشاء كود واحد
                   </button>
               </div>
           </div>
       </form>
    </div>
</div>
