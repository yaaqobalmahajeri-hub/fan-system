-- FAS System Seed Data
-- Sample data for testing and demonstration

-- Create test users
INSERT INTO users (username, email, password_hash, full_name, department, employee_id) VALUES
('admin', 'admin@fas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مدير النظام', 'IT', 'EMP001'),
('accountant1', 'accountant1@fas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'أحمد محمد', 'Finance', 'EMP002'),
('senior_acc', 'senior@fas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'سارة أحمد', 'Finance', 'EMP003'),
('auditor1', 'auditor1@fas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'محمد علي', 'Audit', 'EMP004'),
('fm_manager', 'fm@fas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'فاطمة حسن', 'Finance', 'EMP005');

-- Assign roles to users
INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES
(1, 1, 1), -- admin -> admin
(2, 3, 1), -- accountant1 -> accountant
(3, 4, 1), -- senior_acc -> senior_accountant
(4, 5, 1), -- auditor1 -> internal_auditor
(5, 6, 1); -- fm_manager -> financial_manager

-- Assign permissions to roles
INSERT INTO role_permissions (role_id, permission_id) VALUES
-- Admin role (role_id=1) gets all permissions
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6),
-- Accountant role (role_id=3)
(3, 1), (3, 2), (3, 4),
-- Senior Accountant role (role_id=4)
(4, 1), (4, 2), (4, 3), (4, 4),
-- Internal Auditor role (role_id=5)
(5, 1), (5, 4),
-- Financial Manager role (role_id=6)
(6, 1), (6, 3), (6, 4), (6, 5);

-- Set user preferences
INSERT INTO user_prefs (user_id, language, currency, date_format) VALUES
(1, 'ar', 'SAR', 'Hijri'),
(2, 'ar', 'SAR', 'Hijri'),
(3, 'ar', 'SAR', 'Hijri'),
(4, 'ar', 'SAR', 'Hijri'),
(5, 'ar', 'SAR', 'Hijri');

-- Sample journal entries
INSERT INTO journals (journal_number, journal_date, reference_number, description, total_debit, total_credit, status, created_by, period_month, period_year) VALUES
('JV-2024-001', '2024-01-15', 'REF001', 'تسجيل مصروفات إدارية', 5000.00, 5000.00, 'approved', 2, 1, 2024),
('JV-2024-002', '2024-01-20', 'REF002', 'تحصيل إيرادات شهر يناير', 15000.00, 15000.00, 'approved', 2, 1, 2024),
('JV-2024-003', '2024-01-25', 'REF003', 'شراء أثاث مكتبي', 8000.00, 8000.00, 'posted', 3, 1, 2024);

-- Journal entry lines
INSERT INTO journal_lines (journal_id, line_number, account_id, description, debit_amount, credit_amount) VALUES
(1, 1, 6, 'مصروفات إدارية', 5000.00, 0),
(1, 2, 2, 'النقدية في البنوك', 0, 5000.00),
(2, 1, 1, 'النقدية في البنوك', 15000.00, 0),
(2, 2, 5, 'الإيرادات', 0, 15000.00),
(3, 1, 6, 'مصروفات إدارية', 8000.00, 0),
(3, 2, 2, 'النقدية في البنوك', 0, 8000.00);

-- Sample AI suggestions
INSERT INTO ai_suggestions (user_id, entity_type, entity_id, suggestion_type, suggestion_data, confidence_score) VALUES
(2, 'journal', 1, 'account_mapping', '{"suggested_account": "5001", "reason": "Based on description pattern"}', 85.50),
(3, 'journal', 2, 'anomaly_detection', '{"anomaly_type": "unusual_amount", "details": "Amount exceeds normal range"}', 92.30);

-- Sample anomaly flags
INSERT INTO anomaly_flags (entity_type, entity_id, anomaly_type, severity, description, assigned_to) VALUES
('journal', 1, 'unusual_amount', 'medium', 'المبلغ غير المعتاد في هذا النوع من القيود', 4),
('journal', 2, 'invalid_account', 'low', 'اختيار الحساب يحتاج مراجعة', 3);

-- Sample notifications
INSERT INTO notifications (user_id, type, title, message, action_url, action_text) VALUES
(3, 'info', 'قيد جديد للمراجعة', 'يوجد قيد جديد يحتاج إلى اعتمادك', '/journals/3', 'اعتماد'),
(4, 'warning', 'شذوذ محاسبي مكتشف', 'تم اكتشاف شذوذ في قيد محاسبي', '/anomalies/1', 'مراجعة'),
(5, 'success', 'تم إرسال تقرير XBRL', 'تم إرسال تقرير XBRL بنجاح إلى الجهة الإشرافية', '/xbrl/reports', 'عرض');

-- Sample bank statements
INSERT INTO bank_statements (account_id, statement_date, opening_balance, closing_balance, imported_by) VALUES
('BANK-001', '2024-01-31', 100000.00, 125000.00, 2),
('BANK-002', '2024-01-31', 50000.00, 45000.00, 2);

-- Sample bank transactions
INSERT INTO bank_transactions (statement_id, transaction_date, transaction_id, description, amount, transaction_type, counterparty) VALUES
(1, '2024-01-15', 'TXN001', 'تحويل راتب', 25000.00, 'credit', 'Company Payroll'),
(1, '2024-01-20', 'TXN002', 'دفعة عميل', 15000.00, 'debit', 'Customer ABC'),
(2, '2024-01-25', 'TXN003', 'سداد فاتورة', 5000.00, 'credit', 'Vendor XYZ');

-- Sample AP invoices
INSERT INTO ap_invoices (vendor_name, vendor_code, invoice_number, po_number, invoice_date, due_date, total_amount, status, created_by) VALUES
('شركة التوريدات', 'SUP001', 'INV-001', 'PO-2024-001', '2024-01-10', '2024-02-10', 12500.00, 'approved', 2),
('المورد المتحد', 'SUP002', 'INV-002', 'PO-2024-002', '2024-01-15', '2024-02-15', 8500.00, 'pending', 2);

-- Sample AR contracts
INSERT INTO ar_contracts (customer_name, customer_code, contract_number, contract_value, start_date, end_date, billing_frequency, status, created_by) VALUES
('العميل الأول', 'CUST001', 'CON-2024-001', 120000.00, '2024-01-01', '2024-12-31', 'monthly', 'active', 2),
('العميل الثاني', 'CUST002', 'CON-2024-002', 60000.00, '2024-01-15', '2024-07-15', 'quarterly', 'active', 2);

-- Sample fixed assets
INSERT INTO fa_assets (asset_code, asset_name, asset_category, acquisition_date, acquisition_cost, useful_life_months, depreciation_method, location, vendor_name, invoice_number, created_by) VALUES
('AST-001', 'جهاز كمبيوتر محمول', 'Equipment', '2024-01-05', 5000.00, 36, 'straight_line', 'Office 101', 'Tech Supplier', 'INV-TECH-001', 2),
('AST-002', 'مكتب تنفيذي', 'Furniture', '2024-01-10', 3000.00, 60, 'straight_line', 'Office 102', 'Furniture Co', 'INV-FURN-001', 2);

-- Sample expense reports
INSERT INTO expense_reports (report_number, employee_id, report_date, total_amount, purpose, status, approved_by) VALUES
('EXP-2024-001', 2, '2024-01-20', 1200.00, 'سفر عمل إلى فرع الرياض', 'approved', 3),
('EXP-2024-002', 2, '2024-01-25', 800.00, 'مصاريف مهام خارجية', 'submitted', NULL);