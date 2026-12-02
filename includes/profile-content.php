<?php
/**
 * محتوى الملف الشخصي
 * Profile Section Content
 */

// الحصول على معلومات المستخدم الحالية
$currentUser = getCurrentUser($conn);
?>

<div class="profile-content">
    <div class="content-header">
        <h1>👤 ملفي الشخصي</h1>
        <p>إدارة معلوماتك الشخصية وإعدادات الحساب</p>
    </div>
    
    <div class="profile-container">
        <div class="profile-sidebar">
            <div class="profile-avatar">
                <div class="avatar-circle">
                    <span><?php echo strtoupper(substr($currentUser['name'], 0, 1)); ?></span>
                </div>
                <h3><?php echo htmlspecialchars($currentUser['name']); ?></h3>
                <p><?php echo htmlspecialchars($currentUser['email']); ?></p>
            </div>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo $userStats['level'] ?? 1; ?></span>
                    <span class="stat-label">المستوى</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $userStats['points'] ?? 0; ?></span>
                    <span class="stat-label">النقاط</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $userStats['total_enrollments'] ?? 0; ?></span>
                    <span class="stat-label">الكورسات</span>
                </div>
            </div>
        </div>
        
        <div class="profile-main">
            <div class="profile-sections">
                <!-- المعلومات الشخصية -->
                <div class="profile-section">
                    <h3 class="section-title">المعلومات الشخصية</h3>
                    <form class="profile-form" id="personalInfoForm">
                        <div class="form-group">
                            <label for="name">الاسم الكامل</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($currentUser['name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">البريد الإلكتروني</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">رقم الهاتف</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="birth_date">تاريخ الميلاد</label>
                            <input type="date" id="birth_date" name="birth_date" value="<?php echo $currentUser['birth_date'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="bio">نبذة شخصية</label>
                            <textarea id="bio" name="bio" rows="4" placeholder="اكتب نبذة عن نفسك..."><?php echo htmlspecialchars($currentUser['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                    </form>
                </div>
                
                <!-- تغيير كلمة المرور -->
                <div class="profile-section">
                    <h3 class="section-title">تغيير كلمة المرور</h3>
                    <form class="profile-form" id="passwordForm">
                        <div class="form-group">
                            <label for="current_password">كلمة المرور الحالية</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">كلمة المرور الجديدة</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">تأكيد كلمة المرور</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">تغيير كلمة المرور</button>
                    </form>
                </div>
                
               
            </div>
        </div>
    </div>
</div>

<style>
.profile-content {
    padding: 20px;
}

.profile-container {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.profile-sidebar {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 8px 25px rgba(0, 168, 168, 0.1);
    border: 1px solid rgba(0, 168, 168, 0.1);
    height: fit-content;
}

.profile-avatar {
    text-align: center;
    margin-bottom: 25px;
}

.avatar-circle {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, #00A8A8, #00E5E5);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    font-size: 2.5rem;
    font-weight: bold;
    color: white;
}

.profile-avatar h3 {
    margin: 0 0 5px 0;
    color: #333;
    font-size: 1.3rem;
}

.profile-avatar p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
}

.profile-stats {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: rgba(0, 168, 168, 0.05);
    border-radius: 10px;
}

.stat-number {
    font-size: 1.5rem;
    font-weight: bold;
    color: #00A8A8;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
}

.profile-main {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 8px 25px rgba(0, 168, 168, 0.1);
    border: 1px solid rgba(0, 168, 168, 0.1);
}

.profile-sections {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.profile-section {
    border-bottom: 1px solid rgba(0, 168, 168, 0.1);
    padding-bottom: 25px;
}

.profile-section:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.section-title {
    color: #00A8A8;
    font-size: 1.3rem;
    margin: 0 0 20px 0;
    padding-bottom: 10px;
    border-bottom: 2px solid rgba(0, 168, 168, 0.1);
}

.profile-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 8px;
    color: #333;
    font-weight: 600;
}

.form-group input,
.form-group textarea {
    padding: 12px 15px;
    border: 2px solid rgba(0, 168, 168, 0.1);
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #00A8A8;
}

.checkbox-group {
    flex-direction: row;
    align-items: center;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    margin-bottom: 0 !important;
}

.checkbox-label input[type="checkbox"] {
    width: 20px;
    height: 20px;
    margin: 0;
}

.btn {
    padding: 12px 24px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    align-self: flex-start;
}

.btn-primary {
    background: linear-gradient(135deg, #00A8A8 0%, #00E5E5 50%, #00FFFF 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 168, 168, 0.3);
}

/* Responsive */
@media (max-width: 768px) {
    .profile-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .profile-sidebar {
        order: 2;
    }
    
    .profile-main {
        order: 1;
    }
}
</style>
