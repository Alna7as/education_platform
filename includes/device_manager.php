<?php
/**
 * مدير الأجهزة - نظام إدارة أجهزة المستخدمين
 * Device Manager - User Device Management System
 */

class DeviceManager {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * إنشاء بصمة فريدة للجهاز
     * Generate unique device fingerprint
     */
    public function generateDeviceFingerprint($userAgent, $ipAddress, $additionalData = []) {
        $fingerprint = [
            'user_agent' => $userAgent,
            'ip' => $ipAddress,
            'screen_resolution' => $additionalData['screen_resolution'] ?? '',
            'timezone' => $additionalData['timezone'] ?? '',
            'language' => $additionalData['language'] ?? '',
            'platform' => $additionalData['platform'] ?? ''
        ];
        
        return hash('sha256', json_encode($fingerprint));
    }
    
    /**
     * استخراج معلومات الجهاز من User Agent
     * Extract device info from User Agent
     */
    public function parseUserAgent($userAgent) {
        $deviceInfo = [
            'device_name' => 'جهاز غير معروف',
            'device_type' => 'unknown',
            'browser' => 'غير معروف',
            'os' => 'غير معروف'
        ];
        
        // تحديد نوع الجهاز
        if (preg_match('/Mobile|Android|iPhone|iPad/', $userAgent)) {
            if (preg_match('/iPad/', $userAgent)) {
                $deviceInfo['device_type'] = 'tablet';
                $deviceInfo['device_name'] = 'iPad';
            } elseif (preg_match('/iPhone/', $userAgent)) {
                $deviceInfo['device_type'] = 'mobile';
                $deviceInfo['device_name'] = 'iPhone';
            } elseif (preg_match('/Android/', $userAgent)) {
                $deviceInfo['device_type'] = preg_match('/Mobile/', $userAgent) ? 'mobile' : 'tablet';
                $deviceInfo['device_name'] = 'جهاز أندرويد';
            } else {
                $deviceInfo['device_type'] = 'mobile';
                $deviceInfo['device_name'] = 'هاتف محمول';
            }
        } else {
            $deviceInfo['device_type'] = 'desktop';
            $deviceInfo['device_name'] = 'جهاز كمبيوتر';
        }
        
        // تحديد المتصفح
        if (preg_match('/Chrome\/([0-9.]+)/', $userAgent, $matches)) {
            $deviceInfo['browser'] = 'Chrome ' . $matches[1];
        } elseif (preg_match('/Firefox\/([0-9.]+)/', $userAgent, $matches)) {
            $deviceInfo['browser'] = 'Firefox ' . $matches[1];
        } elseif (preg_match('/Safari\/([0-9.]+)/', $userAgent, $matches)) {
            $deviceInfo['browser'] = 'Safari ' . $matches[1];
        } elseif (preg_match('/Edge\/([0-9.]+)/', $userAgent, $matches)) {
            $deviceInfo['browser'] = 'Edge ' . $matches[1];
        }
        
        // تحديد نظام التشغيل
        if (preg_match('/Windows NT ([0-9.]+)/', $userAgent, $matches)) {
            $version = $matches[1];
            $windowsVersions = [
                '10.0' => 'Windows 10/11',
                '6.3' => 'Windows 8.1',
                '6.2' => 'Windows 8',
                '6.1' => 'Windows 7'
            ];
            $deviceInfo['os'] = $windowsVersions[$version] ?? 'Windows';
        } elseif (preg_match('/Mac OS X ([0-9_]+)/', $userAgent, $matches)) {
            $deviceInfo['os'] = 'macOS ' . str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Android ([0-9.]+)/', $userAgent, $matches)) {
            $deviceInfo['os'] = 'Android ' . $matches[1];
        } elseif (preg_match('/iPhone OS ([0-9_]+)/', $userAgent, $matches)) {
            $deviceInfo['os'] = 'iOS ' . str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Linux/', $userAgent)) {
            $deviceInfo['os'] = 'Linux';
        }
        
        return $deviceInfo;
    }
    
    /**
     * التحقق من إمكانية تسجيل الدخول من الجهاز
     * Check if device can login
     */
    public function canDeviceLogin($userId, $deviceFingerprint) {
        try {
            // استخدام الدالة المخزنة للتحقق
            $sql = "SELECT CheckDeviceLimit(:user_id, :device_fingerprint) as result";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':device_fingerprint', $deviceFingerprint);
            $stmt->execute();
            
            $result = $stmt->fetch();
            if ($result) {
                $checkResult = json_decode($result['result'], true);
                return $checkResult;
            }
            
            return ['allowed' => false, 'reason' => 'check_failed', 'message' => 'فشل في التحقق من الجهاز'];
            
        } catch (Exception $e) {
            error_log("خطأ في التحقق من الجهاز: " . $e->getMessage());
            
            // الطريقة البديلة في حالة فشل الدالة المخزنة
            return $this->canDeviceLoginFallback($userId, $deviceFingerprint);
        }
    }
    
    /**
     * الطريقة البديلة للتحقق من الأجهزة
     * Fallback method for device check
     */
    private function canDeviceLoginFallback($userId, $deviceFingerprint) {
        try {
            // الحصول على الحد الأقصى للأجهزة
            $sql = "SELECT max_devices, role FROM users WHERE id = :user_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['allowed' => false, 'reason' => 'user_not_found', 'message' => 'المستخدم غير موجود'];
            }
            
            // الأدمن غير محدود
            if ($user['role'] === 'admin') {
                return ['allowed' => true, 'reason' => 'admin_unlimited'];
            }
            
            // التحقق من وجود الجهاز مسبقاً
            $sql = "SELECT id FROM user_devices WHERE user_id = :user_id AND device_fingerprint = :fingerprint AND is_active = 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':fingerprint', $deviceFingerprint);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return ['allowed' => true, 'reason' => 'device_exists', 'message' => 'الجهاز مسجل مسبقاً'];
            }
            
            // حساب عدد الأجهزة النشطة
            $sql = "SELECT COUNT(*) as device_count FROM user_devices WHERE user_id = :user_id AND is_active = 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            $deviceCount = $stmt->fetch()['device_count'];
            
            $maxDevices = $user['max_devices'];
            
            if ($deviceCount < $maxDevices) {
                return [
                    'allowed' => true, 
                    'reason' => 'within_limit',
                    'current_devices' => $deviceCount,
                    'max_devices' => $maxDevices
                ];
            } else {
                return [
                    'allowed' => false, 
                    'reason' => 'limit_exceeded',
                    'current_devices' => $deviceCount,
                    'max_devices' => $maxDevices,
                    'message' => 'تم الوصول للحد الأقصى من الأجهزة المسموح بها. يرجى التواصل مع الدعم الفني.'
                ];
            }
            
        } catch (Exception $e) {
            error_log("خطأ في التحقق البديل من الجهاز: " . $e->getMessage());
            return ['allowed' => false, 'reason' => 'error', 'message' => 'حدث خطأ في التحقق من الجهاز'];
        }
    }
    
    /**
     * تسجيل جهاز جديد
     * Register new device
     */
    public function registerDevice($userId, $deviceFingerprint, $deviceInfo, $ipAddress, $userAgent) {
        try {
            $sql = "CALL RegisterDevice(:user_id, :device_name, :device_fingerprint, :device_type, :browser, :os, :ip_address, :user_agent)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':device_name', $deviceInfo['device_name']);
            $stmt->bindParam(':device_fingerprint', $deviceFingerprint);
            $stmt->bindParam(':device_type', $deviceInfo['device_type']);
            $stmt->bindParam(':browser', $deviceInfo['browser']);
            $stmt->bindParam(':os', $deviceInfo['os']);
            $stmt->bindParam(':ip_address', $ipAddress);
            $stmt->bindParam(':user_agent', $userAgent);
            
            $stmt->execute();
            return true;
            
        } catch (Exception $e) {
            error_log("خطأ في تسجيل الجهاز: " . $e->getMessage());
            
            // الطريقة البديلة
            return $this->registerDeviceFallback($userId, $deviceFingerprint, $deviceInfo, $ipAddress, $userAgent);
        }
    }
    
    /**
     * الطريقة البديلة لتسجيل الجهاز
     * Fallback method for device registration
     */
    private function registerDeviceFallback($userId, $deviceFingerprint, $deviceInfo, $ipAddress, $userAgent) {
        try {
            $sql = "INSERT INTO user_devices (
                        user_id, device_name, device_fingerprint, device_type, 
                        browser, os, ip_address, user_agent, is_active, is_trusted, 
                        last_activity, created_at
                    ) VALUES (
                        :user_id, :device_name, :device_fingerprint, :device_type,
                        :browser, :os, :ip_address, :user_agent, 1, 0, NOW(), NOW()
                    ) ON DUPLICATE KEY UPDATE
                        device_name = VALUES(device_name),
                        browser = VALUES(browser),
                        os = VALUES(os),
                        ip_address = VALUES(ip_address),
                        user_agent = VALUES(user_agent),
                        last_activity = NOW(),
                        is_active = 1";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':device_name', $deviceInfo['device_name']);
            $stmt->bindParam(':device_fingerprint', $deviceFingerprint);
            $stmt->bindParam(':device_type', $deviceInfo['device_type']);
            $stmt->bindParam(':browser', $deviceInfo['browser']);
            $stmt->bindParam(':os', $deviceInfo['os']);
            $stmt->bindParam(':ip_address', $ipAddress);
            $stmt->bindParam(':user_agent', $userAgent);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("خطأ في الطريقة البديلة لتسجيل الجهاز: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تحديث آخر نشاط للجهاز
     * Update device last activity
     */
    public function updateDeviceActivity($userId, $deviceFingerprint) {
        try {
            $sql = "UPDATE user_devices 
                    SET last_activity = NOW(), updated_at = NOW() 
                    WHERE user_id = :user_id AND device_fingerprint = :fingerprint AND is_active = 1";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':fingerprint', $deviceFingerprint);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("خطأ في تحديث نشاط الجهاز: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * الحصول على أجهزة المستخدم
     * Get user devices
     */
    public function getUserDevices($userId) {
        try {
            // تسجيل للتشخيص
            error_log("DeviceManager: طلب أجهزة للمستخدم رقم: " . $userId);
            
            $sql = "SELECT 
                        id, user_id, device_name, device_fingerprint, device_type, 
                        browser, os, ip_address, is_active, is_trusted, 
                        last_activity, created_at, updated_at
                    FROM user_devices 
                    WHERE user_id = :user_id 
                    ORDER BY last_activity DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // تسجيل النتيجة
            error_log("DeviceManager: تم العثور على " . count($devices) . " جهاز");
            
            return $devices;
            
        } catch (Exception $e) {
            error_log("خطأ في الحصول على أجهزة المستخدم: " . $e->getMessage());
            error_log("SQL Error: " . print_r($this->conn->errorInfo(), true));
            return [];
        }
    }
    
    /**
     * إلغاء تفعيل جهاز
     * Deactivate device
     */
    public function deactivateDevice($deviceId, $adminUserId = null) {
        try {
            if ($adminUserId) {
                $sql = "CALL DeactivateDevice(:device_id, :admin_user_id)";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindParam(':device_id', $deviceId);
                $stmt->bindParam(':admin_user_id', $adminUserId);
            } else {
                $sql = "UPDATE user_devices SET is_active = 0, updated_at = NOW() WHERE id = :device_id";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindParam(':device_id', $deviceId);
            }
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("خطأ في إلغاء تفعيل الجهاز: " . $e->getMessage());
            return false;
        }
    }

    /**
     * تفعيل جهاز
     * Activate device
     */
    public function activateDevice($deviceId, $adminUserId = null) {
        try {
            if ($adminUserId) {
                // إن كانت هناك دالة مخزنة مناظرة يمكن استخدامها، وإلا نستخدم التحديث المباشر
                $sql = "UPDATE user_devices SET is_active = 1, updated_at = NOW() WHERE id = :device_id";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindParam(':device_id', $deviceId);
            } else {
                $sql = "UPDATE user_devices SET is_active = 1, updated_at = NOW() WHERE id = :device_id";
                $stmt = $this->conn->prepare($sql);
                $stmt->bindParam(':device_id', $deviceId);
            }
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("خطأ في تفعيل الجهاز: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تحديث الحد الأقصى للأجهزة للمستخدم
     * Update user max devices limit
     */
    public function updateUserMaxDevices($userId, $maxDevices) {
        try {
            $sql = "UPDATE users SET max_devices = :max_devices WHERE id = :user_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':max_devices', $maxDevices);
            $stmt->bindParam(':user_id', $userId);
            
            return $stmt->execute();
            
        } catch (Exception $e) {
            error_log("خطأ في تحديث حد الأجهزة: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * الحصول على إحصائيات الأجهزة
     * Get device statistics
     */
    public function getDeviceStats($userId = null) {
        try {
            if ($userId) {
                $sql = "SELECT 
                            COUNT(*) as total_devices,
                            COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_devices,
                            COUNT(CASE WHEN device_type = 'mobile' THEN 1 END) as mobile_devices,
                            COUNT(CASE WHEN device_type = 'desktop' THEN 1 END) as desktop_devices,
                            COUNT(CASE WHEN device_type = 'tablet' THEN 1 END) as tablet_devices
                        FROM user_devices 
                        WHERE user_id = :user_id";
                
                $stmt = $this->conn->prepare($sql);
                $stmt->bindParam(':user_id', $userId);
            } else {
                $sql = "SELECT 
                            COUNT(*) as total_devices,
                            COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_devices,
                            COUNT(CASE WHEN device_type = 'mobile' THEN 1 END) as mobile_devices,
                            COUNT(CASE WHEN device_type = 'desktop' THEN 1 END) as desktop_devices,
                            COUNT(CASE WHEN device_type = 'tablet' THEN 1 END) as tablet_devices,
                            COUNT(DISTINCT user_id) as total_users
                        FROM user_devices";
                
                $stmt = $this->conn->prepare($sql);
            }
            
            $stmt->execute();
            return $stmt->fetch();
            
        } catch (Exception $e) {
            error_log("خطأ في الحصول على إحصائيات الأجهزة: " . $e->getMessage());
            return [];
        }
    }
}
?>
