# دليل تكامل نظام FAS مع الأنظمة الأخرى

## نظرة عامة

يوفر نظام FAS واجهات تكامل متعددة للربط مع الأنظمة الخارجية، مما يسمح بتبادل البيانات بشكل آمن وفعال. يدعم النظام معايير واسعة للتكامل تشمل REST APIs، ملفات CSV، وتنسيقات XBRL.

## أنواع التكامل

### 1. التكامل مع أنظمة التدقيق الذكية

#### الوصف
يتيح تكامل النظام مع أنظمة التدقيق الذكية نقل بيانات القيود والتقارير بشكل آلي لتسهيل عمليات التدقيق الخارجي والداخلي.

#### نقاط الاتصال
- **GET /api/audit/journals**: سحب قائمة القيود المحاسبية
- **GET /api/audit/journals/{id}**: سحب تفاصيل قيد محدد
- **GET /api/audit/attachments**: سحب المرفقات المرتبطة بالقيود
- **GET /api/audit/logs**: سحب سجلات التدقيق

#### تنسيق البيانات
```json
{
  "journal_id": 1234,
  "journal_number": "JV-2024-001",
  "date": "2024-01-15",
  "description": "تسجيل مصروفات إدارية",
  "total_amount": 5000.00,
  "status": "approved",
  "created_by": "accountant1",
  "approved_by": "senior_acc",
  "lines": [
    {
      "account_code": "5001",
      "account_name": "المصروفات",
      "debit_amount": 5000.00,
      "credit_amount": 0.00,
      "description": "مصروفات إدارية شهر يناير"
    }
  ],
  "attachments": [
    {
      "file_name": "invoice_001.pdf",
      "file_type": "application/pdf",
      "uploaded_at": "2024-01-15T10:30:00Z"
    }
  ]
}
```

#### إعدادات الأمان
- **المصادقة**: API Key أو OAuth 2.0
- **التشفير**: HTTPS إجباري
- **Rate Limiting**: 1000 طلب/ساعة
- **IP Whitelisting**: حسب الطلب

### 2. التكامل مع أنظمة الرقابة المالية

#### الوصف
يتيح إرسال التقارير المالية والبيانات إلى الجهات الرقابية مثل البنك المركزي أو وزارة المالية بشكل آلي ومتوافق مع المعايير.

#### نقاط الاتصال
- **POST /api/supervisory/xbrl/submit**: إرسال تقارير XBRL
- **GET /api/supervisory/status**: التحقق من حالة الإرسال
- **POST /api/supervisory/retry/{id}**: إعادة إرسال تقرير فاشل
- **GET /api/supervisory/history**: سجل الإرسالات

#### تنسيق تقارير XBRL
```xml
<?xml version="1.0" encoding="UTF-8"?>
<xbrl 
    xmlns="http://www.xbrl.org/2003/instance"
    xmlns:ifrs="http://xbrl.ifrs.org/taxonomy/2021/full_ifrs"
    xmlns:fas="http://fas-system.com/taxonomy/2024">
    
    <context id="CurrentPeriod">
        <entity>
            <identifier scheme="http://fas-system.com">COMP123</identifier>
        </entity>
        <period>
            <startDate>2024-01-01</startDate>
            <endDate>2024-12-31</endDate>
        </period>
    </context>
    
    <ifrs:Assets contextRef="CurrentPeriod" unitRef="SAR" decimals="0">1500000</ifrs:Assets>
    <ifrs:Liabilities contextRef="CurrentPeriod" unitRef="SAR" decimals="0">800000</ifrs:Liabilities>
    <fas:Revenue contextRef="CurrentPeriod" unitRef="SAR" decimals="0">2500000</fas:Revenue>
</xbrl>
```

#### معايير الامتثال
- **IFRS Taxonomy**: الإصدار 2021
- **SASB Standards**: حسب القطاع
- **Local Regulations**: لوائح البنك المركزي السعودي
- **Validation Rules**: DQC Rules

### 3. التكامل مع أنظمة الموارد البشرية

#### الوصف
ربط بيانات الموظفين وسلم الرواتب والمصروفات مع نظام المحاسبة لتسهيل عمليات الصرف والتسوية.

#### نقاط الاتصال
- **GET /api/hr/employees**: سحب قائمة الموظفين
- **GET /api/hr/salary-structure**: سحب هياكل الرواتب
- **POST /api/hr/expense-claims**: استلام مطالبات المصروفات
- **GET /api/hr/approval-hierarchy**: سحب هيكل الاعتمادات

#### تنسيق بيانات الموظفين
```json
{
  "employee_id": "EMP001",
  "full_name": "أحمد محمد عبد الله",
  "department": "المالية",
  "position": "محاسب أول",
  "manager_id": "EMP002",
  "approval_limit": 5000,
  "bank_account": "SA1234567890",
  "active": true,
  "join_date": "2023-01-15"
}
```

### 4. التكامل مع أنظمة المشتريات

#### الوصف
ربط طلبات الشراء واستلام البضائع بشكل آلي مع فواتير الموردين لضمان الدقة والمطابقة.

#### نقاط الاتصال
- **GET /api/procurement/purchase-orders**: سحب أوامر الشراء
- **GET /api/procurement/grn**: سحب إشعارات الاستلام
- **POST /api/procurement/invoice-match**: مطابقة الفواتير آلياً
- **GET /api/procurement/vendor-master**: قاعدة بيانات الموردين

#### عملية المطابقة الثلاثية
```
PO (أمر الشراء) → GRN (إشعار الاستلام) → Invoice (الفاتورة)
```

#### معايير المطابقة
- **الكمية**: ±2% tolerance
- **السعر**: ±1% tolerance
- **الجودة**: حسب المواصفات
- **المواعيد**: حسب العقد

### 5. التكامل مع أنظمة البنوك

#### الوصف
ربط مباشر مع أنظمة البنوك لاستيراد كشوف الحسابات وتنفيذ المدفوعات بشكل آلي.

#### معايير الربط
- **Open Banking API**: PSD2 Compliance
- **ISO 20022**: تنسيق الرسائل المالية
- **SWIFT**: للتحويلات الدولية
- **SARIE**: للتحويلات المحلية

#### نقاط الاتصال
- **GET /api/banking/statements**: استيراد كشوف الحسابات
- **POST /api/banking/payments**: تنفيذ المدفوعات
- **GET /api/banking/balances**: الاستعلام عن الأرصدة
- **POST /api/banking/bulk-payments**: المدفوعات الجماعية

#### تنسيق CAMT.053
```xml
<Document xmlns="urn:iso:std:iso:20022:tech:xsd:camt.053.001.02">
    <BkToCstmrStmt>
        <Stmt>
            <Id>STMT/001</Id>
            <CreDtTm>2024-01-31T12:00:00</CreDtTm>
            <Acct>
                <Id>
                    <IBAN>SA1234567890123456789012</IBAN>
                </Id>
                <Ownr>
                    <Nm>شركة الأعمال المالية</Nm>
                </Ownr>
            </Acct>
            <Bal>
                <Tp>
                    <CdOrPrtry>
                        <Cd>OPBD</Cd>
                    </CdOrPrtry>
                </Tp>
                <Amt Ccy="SAR">100000.00</Amt>
                <CdtDbtInd>CRDT</CdtDbtInd>
                <Dt>
                    <Dt>2024-01-31</Dt>
                </Dt>
            </Bal>
        </Stmt>
    </BkToCstmrStmt>
</Document>
```

### 6. التكامل مع أنظمة نقاط البيع (POS)

#### الوصف
ربط فروع المبيعات مع النظام المحاسبي المركزي لترحيل المبيعات اليومية بشكل آلي.

#### نقاط الاتصال
- **POST /api/pos/daily-sales**: استلام مجاميع المبيعات اليومية
- **GET /api/pos/inventory**: مزامنة المخزون
- **POST /api/pos/cash-deposits**: إيداعات النقدية
- **GET /api/pos/reconciliation**: تسوية الفروع

#### تنسيق بيانات المبيعات
```json
{
  "branch_id": "BR001",
  "terminal_id": "POS001",
  "transaction_date": "2024-01-31",
  "summary": {
    "total_sales": 15000.00,
    "cash_sales": 10000.00,
    "card_sales": 5000.00,
    "returns": 500.00,
    "discounts": 300.00
  },
  "tax_details": {
    "vat_amount": 750.00,
    "taxable_amount": 14250.00
  },
  "payment_methods": [
    {
      "method": "CASH",
      "amount": 10000.00,
      "count": 25
    },
    {
      "method": "CARD",
      "amount": 5000.00,
      "count": 10
    }
  ]
}
```

## إعدادات التكامل

### 1. إعداد API Keys

#### إنشاء مفتاح API
```php
// مثال PHP لإنشاء مفتاح API
$apiKey = bin2hex(random_bytes(32));
$hashedKey = password_hash($apiKey, PASSWORD_BCRYPT);

// تخزين المفتاح المشفر في قاعدة البيانات
$db->insert('api_keys', [
    'key_name' => 'Integration Key',
    'key_hash' => $hashedKey,
    'permissions' => json_encode(['read:journals', 'write:reports']),
    'expires_at' => date('Y-m-d H:i:s', strtotime('+1 year')),
    'created_by' => $userId
]);
```

#### التحقق من مفتاح API
```php
function validateApiKey($apiKey) {
    $hashedKeys = $db->fetchAll("SELECT key_hash, permissions, expires_at FROM api_keys WHERE active = 1");
    
    foreach ($hashedKeys as $keyData) {
        if (password_verify($apiKey, $keyData['key_hash'])) {
            if (strtotime($keyData['expires_at']) > time()) {
                return [
                    'valid' => true,
                    'permissions' => json_decode($keyData['permissions'], true)
                ];
            }
        }
    }
    
    return ['valid' => false];
}
```

### 2. إعداد OAuth 2.0

#### تسجيل تطبيق عميل
```json
{
  "client_name": "Audit System Integration",
  "client_description": "Integration with external audit system",
  "redirect_uris": ["https://audit-system.com/callback"],
  "grant_types": ["authorization_code", "refresh_token"],
  "response_types": ["code"],
  "scope": "read:journals read:reports",
  "token_endpoint_auth_method": "client_secret_basic"
}
```

#### تدفق المصادقة
```
1. Authorization Request:
GET /oauth/authorize?
    response_type=code&
    client_id=CLIENT_ID&
    redirect_uri=REDIRECT_URI&
    scope=read:journals&
    state=STATE

2. Token Exchange:
POST /oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=authorization_code&
code=AUTH_CODE&
redirect_uri=REDIRECT_URI&
client_id=CLIENT_ID&
client_secret=CLIENT_SECRET
```

### 3. إعداد Webhooks

#### تسجيل Webhook
```json
{
  "url": "https://audit-system.com/webhook",
  "events": ["journal.created", "journal.approved", "report.generated"],
  "secret": "webhook_secret_key",
  "active": true,
  "headers": {
    "X-Custom-Header": "value"
  }
}
```

#### تنسيق حمولة Webhook
```json
{
  "event": "journal.approved",
  "timestamp": "2024-01-31T10:30:00Z",
  "data": {
    "journal_id": 1234,
    "journal_number": "JV-2024-001",
    "approved_by": "senior_acc",
    "approved_at": "2024-01-31T10:30:00Z"
  },
  "signature": "sha256=abc123..."
}
```

## معالجة الأخطاء

### تنسيق رسائل الخطأ
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "بيانات الإدخال غير صحيحة",
    "details": {
      "journal_date": "تاريخ القيد مطلوب",
      "lines.0.account_id": "حساب البند مطلوب"
    },
    "request_id": "req_123456",
    "timestamp": "2024-01-31T10:30:00Z"
  }
}
```

### رموز الخطأ الشائعة
- **400**: Bad Request - طلب غير صحيح
- **401**: Unauthorized - غير مصرح
- **403**: Forbidden - ممنوع الوصول
- **404**: Not Found - المورد غير موجود
- **422**: Validation Error - خطأ في التحقق
- **429**: Rate Limit - تجاوز الحد المسموح
- **500**: Internal Server Error - خطأ داخلي

## الرصد والتتبع

### سجلات التكامل
```json
{
  "integration_id": "audit_system",
  "event_type": "api_call",
  "endpoint": "/api/journals",
  "method": "GET",
  "status_code": 200,
  "duration_ms": 150,
  "request_size": 1024,
  "response_size": 2048,
  "timestamp": "2024-01-31T10:30:00.123Z"
}
```

### مؤشرات الأداء
- **معدل الاستجابة**: < 200ms
- **معدل النجاح**: > 99.5%
- **معدل الخطأ**: < 0.1%
- **Throughput**: > 1000 طلب/دقيقة

## أفضل الممارسات

### 1. الأمان
- استخدام HTTPS دائماً
- تدوير مفاتيح API بانتظام
- تطبيق مبدأ أقل امتياز ممكن
- مراقبة الاستخدام المشبوه

### 2. الأداء
- استخدام التخزين المؤقت
- تنفيذ الطلبات بشكل غير متزامن
- ضغط البيانات الكبيرة
- استخدام التصفح (Pagination)

### 3. الموثوقية
- تنفيذ آلية إعادة المحاولة
- التعامل مع حالات الفشل بأمان
- استخدام circuit breakers
- مراقبة الصحة المستمرة

### 4. الصيانة
- توثيق التغييرات
- إشعار المستخدمين بالتحديثات
- الاختبار في بيئة منفصلة
- الاحتفاظ بالنسخ الاحتياطية

## الدعم الفني

للحصول على الدعم الفني أو الإبلاغ عن مشكلات التكامل:

- **البريد الإلكتروني**: integrations@fas-system.com
- **الهاتف**: +966 5 0000 0000
- **بوابة الدعم**: https://support.fas-system.com
- **وثائق API**: https://api-docs.fas-system.com

---

*هذا الدليل يتم تحديثه بانتظام. يرجى التحقق من الإصدار الأحدث على الموقع الرسمي.*