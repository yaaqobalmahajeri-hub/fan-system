# دليل الأمان والحوكمة - نظام FAS

## نظرة عامة

يعد الأمان والحوكمة من الركائز الأساسية في تصميم نظام FAS. تم تصميم النظام وفقاً لأفضل الممارسات الأمنية العالمية ويتوافق مع معايير الصناعة مثل OWASP، PCI DSS، وISO 27001.

## بنية الأمان

### 1. نموذج الأمان المتعدد الطبقات

```
┌─────────────────────────────────────────────────────────────┐
│                    User Interface Layer                     │
│  • HTTPS/TLS 1.3  • Input Validation  • XSS Protection     │
├─────────────────────────────────────────────────────────────┤
│                    Authentication Layer                     │
│  • JWT Tokens  • 2FA/OTP  • Session Management             │
├─────────────────────────────────────────────────────────────┤
│                    Authorization Layer                      │
│  • RBAC  • ABAC  • Permission Matrix                      │
├─────────────────────────────────────────────────────────────┤
│                    Application Layer                        │
│  • CSRF Protection  • Rate Limiting  • Audit Logging       │
├─────────────────────────────────────────────────────────────┤
│                    Data Layer                               │
│  • Encryption  • Hashing  • Backup Security               │
├─────────────────────────────────────────────────────────────┤
│                    Infrastructure Layer                     │
│  • Network Security  • Firewall  • Intrusion Detection    │
└─────────────────────────────────────────────────────────────┘
```

### 2. مكونات الأمان الرئيسية

#### A. المصادقة (Authentication)
- **JWT Tokens**: رموز مصادقة آمنة بعمر محدد
- **Refresh Tokens**: لتحديث التوكنات دون إعادة تسجيل الدخول
- **Device Fingerprinting**: تتبع الأجهزة للكشف عن الأنشطة المشبوهة
- **Biometric Support**: دعم للمصادقة البيومترية عند التوفر

#### B. التفويض (Authorization)
- **RBAC (Role-Based Access Control)**: تحكم قائم على الأدوار
- **ABAC (Attribute-Based Access Control)**: تحكم قائم على السمات
- **PBAC (Permission-Based Access Control)**: تحكم قائم على الصلاحيات
- **Dynamic Permissions**: صلاحيات ديناميكية حسب السياق

#### C. التشفير (Encryption)
- **TLS 1.3**: لتشفير البيانات أثناء النقل
- **AES-256**: لتشفير البيانات في الراحة
- **RSA-2048**: لتشفير المفاتيح
- **Hashing**: bcrypt و Argon2 لكلمات المرور

## إدارة الوصول

### 1. نموذج RBAC

#### الأدوار الأساسية
```
┌─────────────────────────────────────────────────────────────┐
│                    Role Hierarchy                           │
├─────────────────────────────────────────────────────────────┤
│  System Administrator (Admin)                              │
│  └── Full system access                                    │
├─────────────────────────────────────────────────────────────┤
│  Financial Manager (financial_manager)                     │
│  └── Financial oversight and reporting                     │
├─────────────────────────────────────────────────────────────┤
│  Senior Accountant (senior_accountant)                     │
│  └── Approval and review functions                         │
├─────────────────────────────────────────────────────────────┤
│  Accountant (accountant)                                   │
│  └── Journal entry and basic functions                     │
├─────────────────────────────────────────────────────────────┤
│  Internal Auditor (internal_auditor)                       │
│  └── Audit and compliance review                           │
├─────────────────────────────────────────────────────────────┤
│  Risk Manager (risk_manager)                               │
│  └── Risk management and analysis                          │
├─────────────────────────────────────────────────────────────┤
│  Compliance Officer (compliance_officer)                   │
│  └── Regulatory compliance and reporting                   │
└─────────────────────────────────────────────────────────────┘
```

#### مصفوفة الصلاحيات
| الصلاحية | Admin | Financial Manager | Senior Accountant | Accountant | Auditor |
|----------|-------|-------------------|-------------------|------------|---------|
| View Journals | ✅ | ✅ | ✅ | ✅ | ✅ |
| Create Journals | ✅ | ✅ | ✅ | ✅ | ❌ |
| Approve Journals | ✅ | ✅ | ✅ | ❌ | ❌ |
| Delete Journals | ✅ | ❌ | ❌ | ❌ | ❌ |
| View Reports | ✅ | ✅ | ✅ | ✅ | ✅ |
| Generate Reports | ✅ | ✅ | ✅ | ✅ | ✅ |
| Admin Access | ✅ | ❌ | ❌ | ❌ | ❌ |
| Audit Logs | ✅ | ✅ | ✅ | ❌ | ✅ |

### 2. نموذج ABAC

#### السمات المستخدمة
- **User Attributes**: الرتبة، القسم، الموقع، سنوات الخبرة
- **Resource Attributes**: نوع القيد، المبلغ، الحساب، الفترة
- **Environment Attributes**: الوقت، الموقع الجغرافي، الجهاز
- **Context Attributes**: حالة النظام، الأنشطة الحالية

#### قواعد ABAC
```json
{
  "rule_id": "approve_high_value_journals",
  "description": "Senior managers can approve journals > 50,000 SAR",
  "condition": {
    "and": [
      {"equals": {"user.role": "senior_accountant"}},
      {"greater_than": {"journal.amount": 50000}},
      {"during_business_hours": true}
    ]
  },
  "effect": "permit"
}
```

## المصادقة الثنائية العامل (2FA)

### 1. طرق المصادقة

#### A. SMS OTP
- إرسال رمز لمرة واحدة عبر الرسائل القصيرة
- صلاحية الرمز: 5 دقائق
- محاولات خاطئة: 3 محاولات

#### B. Authenticator Apps
- **Google Authenticator**
- **Microsoft Authenticator**
- **Authy**
- **FreeOTP**

#### C. Email OTP
- إرسال رمز لمرة واحدة عبر البريد الإلكتروني
- صلاحية الرمز: 10 دقائق
- تشفير الرسائل: TLS

#### D. Hardware Tokens
- **YubiKey**: دعم لـ FIDO2/WebAuthn
- **RSA SecurID**: توكنات الأجهزة التقليدية

### 2. تفعيل 2FA

```php
// تفعيل 2FA للمستخدم
public function enable2FA($userId, $method) {
    $secret = $this->generateSecret();
    
    // تخزين السر في قاعدة البيانات
    $this->db->update('users', [
        'two_factor_enabled' => true,
        'two_factor_method' => $method,
        'two_factor_secret' => $this->encrypt($secret),
        'backup_codes' => json_encode($this->generateBackupCodes())
    ], ['id' => $userId]);
    
    // إرسال رمز QR للمصادقة
    $qrCode = $this->generateQRCode($user->email, $secret);
    
    return [
        'qr_code' => $qrCode,
        'backup_codes' => $backupCodes
    ];
}
```

## حماية البيانات

### 1. تشفير البيانات الحساسة

#### A. تشفير PII (المعلومات الشخصية)
```php
class DataEncryption {
    private $key;
    private $cipher = 'AES-256-CBC';
    
    public function encrypt($data) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->cipher));
        $encrypted = openssl_encrypt($data, $this->cipher, $this->key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }
    
    public function decrypt($data) {
        $data = base64_decode($data);
        $ivLength = openssl_cipher_iv_length($this->cipher);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        return openssl_decrypt($encrypted, $this->cipher, $this->key, 0, $iv);
    }
}
```

#### B. تشفير قاعدة البيانات
```sql
-- تشفير عمود معين
ALTER TABLE users MODIFY COLUMN personal_id VARBINARY(255);

-- استخدام TDE (Transparent Data Encryption)
CREATE TABLE encrypted_journals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    journal_data BLOB,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENCRYPTION='Y';
```

### 2. حماية كلمات المرور

#### A. bcrypt Hashing
```php
// Hashing password
$passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

// Verifying password
if (password_verify($password, $passwordHash)) {
    // Password is correct
}
```

#### B. Argon2 (Recommended)
```php
// Argon2 hashing (PHP 7.2+)
$passwordHash = password_hash($password, PASSWORD_ARGON2ID, [
    'memory_cost' => 1 << 17,    // 128 MB
    'time_cost' => 4,            // 4 iterations
    'threads' => 2               // 2 threads
]);
```

## سجلات التدقيق (Audit Logs)

### 1. بنية سجلات التدقيق

```sql
CREATE TABLE audit_log (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    blockchain_hash VARCHAR(64),
    INDEX idx_user (user_id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. تسجيل الأنشطة

```php
class AuditLogger {
    public function log($userId, $action, $entityType, $entityId, $oldValues, $newValues) {
        $auditData = [
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => json_encode($oldValues),
            'new_values' => json_encode($newValues),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'blockchain_hash' => $this->generateBlockchainHash($auditData)
        ];
        
        $this->db->insert('audit_log', $auditData);
    }
}
```

### 3. الأنشطة المسجلة
- تسجيل الدخول/الخروج
- إنشاء/تعديل/حذف القيود
- اعتماد/رفض القيود
- إنشاء تقارير
- تغييرات الصلاحيات
- تصدير البيانات
- تغييرات الإعدادات

## Blockchain Audit Trail

### 1. بنية السلسلة

```
Block 1 (Genesis)
├── Entity Type: system
├── Entity ID: 0
├── Data Hash: 000000...
├── Previous Hash: 000000...
└── Timestamp: 2024-01-01 00:00:00

Block 2
├── Entity Type: journal
├── Entity ID: 1001
├── Data Hash: abc123...
├── Previous Hash: 000000...
└── Timestamp: 2024-01-01 10:30:00

Block 3
├── Entity Type: journal_approval
├── Entity ID: 1001
├── Data Hash: def456...
├── Previous Hash: abc123...
└── Timestamp: 2024-01-01 11:00:00
```

### 2. تطبيق Blockchain

```php
class BlockchainService {
    private $db;
    
    public function createHash($entityType, $entityId, $data) {
        $previousBlock = $this->getLatestBlock();
        $blockData = [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'previous_hash' => $previousBlock['entity_hash'] ?? '0',
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $blockData['entity_hash'] = $this->calculateHash($blockData);
        
        $this->db->insert('blockchain_ledger', $blockData);
        
        return $blockData['entity_hash'];
    }
    
    private function calculateHash($data) {
        return hash('sha256', json_encode($data));
    }
    
    public function verifyChain() {
        $blocks = $this->db->fetchAll("SELECT * FROM blockchain_ledger ORDER BY id");
        
        for ($i = 1; $i < count($blocks); $i++) {
            $current = $blocks[$i];
            $previous = $blocks[$i - 1];
            
            if ($current['previous_hash'] !== $previous['entity_hash']) {
                return false;
            }
            
            $calculatedHash = $this->calculateHash([
                'entity_type' => $current['entity_type'],
                'entity_id' => $current['entity_id'],
                'previous_hash' => $current['previous_hash'],
                'data' => json_decode($current['block_data'], true),
                'timestamp' => $current['created_at']
            ]);
            
            if ($calculatedHash !== $current['entity_hash']) {
                return false;
            }
        }
        
        return true;
    }
}
```

## حماية التطبيق

### 1. CSRF Protection

```php
class CSRFProtection {
    public function generateToken() {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }
    
    public function validateToken($token) {
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            throw new SecurityException('Invalid CSRF token');
        }
        return true;
    }
}
```

### 2. Rate Limiting

```php
class RateLimiter {
    private $redis;
    
    public function check($identifier, $limit, $window) {
        $key = "rate_limit:{$identifier}";
        $current = $this->redis->incr($key);
        
        if ($current === 1) {
            $this->redis->expire($key, $window);
        }
        
        if ($current > $limit) {
            throw new RateLimitException('Rate limit exceeded');
        }
        
        return true;
    }
}
```

### 3. Input Validation

```php
class InputValidator {
    public function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            
            if ($rule['required'] && empty($value)) {
                $errors[$field] = "{$field} is required";
                continue;
            }
            
            if (isset($rule['type']) && !$this->validateType($value, $rule['type'])) {
                $errors[$field] = "{$field} must be of type {$rule['type']}";
            }
            
            if (isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[$field] = "{$field} must be less than {$rule['max_length']} characters";
            }
        }
        
        return $errors;
    }
}
```

## النسخ الاحتياطي والاسترداد

### 1. استراتيجية النسخ الاحتياطي

```bash
#!/bin/bash
# Backup script

# Database backup
mysqldump -u username -p fas_system | gzip > backup_$(date +%Y%m%d_%H%M%S).sql.gz

# Files backup
tar -czf files_backup_$(date +%Y%m%d_%H%M%S).tar.gz /var/www/fas/uploads/

# Configuration backup
cp /var/www/fas/.env config_backup_$(date +%Y%m%d_%H%M%S).env

# Upload to cloud storage
aws s3 cp backup_*.sql.gz s3://fas-backups/database/
aws s3 cp files_backup_*.tar.gz s3://fas-backups/files/
```

### 2. اختبار الاسترداد

```bash
#!/bin/bash
# Recovery test script

# Restore database
gunzip < backup_20240131_120000.sql.gz | mysql -u username -p fas_system_test

# Restore files
tar -xzf files_backup_20240131_120000.tar.gz -C /var/www/fas_test/uploads/

# Verify integrity
php artisan db:check
php artisan files:verify
```

## مراقبة الأمان

### 1. نظام الإنذار

```php
class SecurityMonitor {
    public function checkSuspiciousActivity() {
        // Check for failed login attempts
        $failedAttempts = $this->getFailedLoginAttempts(5);
        if ($failedAttempts > 10) {
            $this->triggerAlert('high_failed_logins', $failedAttempts);
        }
        
        // Check for unusual data access
        $unusualAccess = $this->getUnusualDataAccess();
        if ($unusualAccess) {
            $this->triggerAlert('unusual_data_access', $unusualAccess);
        }
        
        // Check for privilege escalation attempts
        $privilegeAttempts = $this->getPrivilegeEscalationAttempts();
        if ($privilegeAttempts) {
            $this->triggerAlert('privilege_escalation', $privilegeAttempts);
        }
    }
}
```

### 2. لوحة معلومات الأمان

- **محاولات تسجيل الدخول الفاشلة**
- **أنشطة المستخدم المشبوهة**
- **محاولات الوصول غير المصرح به**
- **تغييرات الصلاحيات**
- **أخطاء النظام والأمان**

## الامتثال التنظيمي

### 1. معايير الامتثال
- **SOX (Sarbanes-Oxley Act)**
- **GDPR (General Data Protection Regulation)**
- **Saudi Data Protection Law**
- **IFRS Compliance**
- **Central Bank Regulations**

### 2. تقارير الامتثال
```php
class ComplianceReporter {
    public function generateComplianceReport($period) {
        $report = [
            'period' => $period,
            'access_logs' => $this->getAccessLogs($period),
            'audit_trails' => $this->getAuditTrails($period),
            'security_incidents' => $this->getSecurityIncidents($period),
            'data_access' => $this->getDataAccessReport($period),
            'user_management' => $this->getUserManagementReport($period)
        ];
        
        return $report;
    }
}
```

## أفضل الممارسات الأمنية

### 1. للمطورين
- مراجعة الكود الأمنية بانتظام
- استخدام أدوات تحليل الثغرات الأمنية
- اختبار الاختراق الداخلي
- التدريب على الأمان المستمر

### 2. للمسؤولين
- تحديثات النظام المنتظمة
- مراقبة السجلات باستمرار
- اختبار استرداد النسخ الاحتياطية
- مراجعة الصلاحيات دورياً

### 3. للمستخدمين
- كلمات مرور قوية
- عدم مشاركة الحسابات
- الإبلاغ عن الأنشطة المشبوهة
- تسجيل الخروج عند الانتهاء

## التعامل مع الحوادث الأمنية

### 1. خطة الاستجابة

#### Phase 1: Detection and Analysis
- رصد الحادث الأمني
- تقييم مدى الخطورة
- جمع الأدلة

#### Phase 2: Containment and Eradication
- عزل النظام المتأثر
- إزالة التهديد
- تحديث التدابير الأمنية

#### Phase 3: Recovery and Lessons Learned
- استعادة الخدمة
- مراجعة الحادث
- تحديث الإجراءات

### 2. فريق الاستجابة
- **Security Incident Response Team (SIRT)**
- **Communication Team**
- **Technical Team**
- **Management Team**

## الدعم والتواصل

### 1. الإبلاغ عن المشكلات الأمنية
- **البريد الإلكتروني**: security@fas-system.com
- **الهاتف**: +966 5 0000 0000 (24/7)
- **بوابة الأمان**: https://security.fas-system.com

### 2. التواصل الأمني
- **Newsletter الأمان**: شهرياً
- **تحديثات الأمان**: فورية
- **Training Sessions**: ربع سنوية
- **Security Alerts**: حسب الحاجة

---

<div align="center">
    <p><strong>فريق الأمان - نظام FAS</strong></p>
    <p>نحن ملتزمون بتوفير أعلى مستويات الأمان والحماية</p>
    <p>
        <a href="mailto:security@fas-system.com">الإبلاغ عن مشكلة أمنية</a> •
        <a href="https://security.fas-system.com">بوابة الأمان</a> •
        <a href="https://docs.fas-system.com/security">وثائق الأمان</a>
    </p>
</div>