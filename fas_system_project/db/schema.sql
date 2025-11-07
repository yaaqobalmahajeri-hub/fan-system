-- FAS System Database Schema
-- Financial Accounting System - Integrated Digital Platform

-- Users and Authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    department VARCHAR(50),
    employee_id VARCHAR(20),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Roles for RBAC
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions for RBAC
CREATE TABLE permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(150) NOT NULL,
    module VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role-Permission mapping
CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    INDEX idx_role (role_id),
    INDEX idx_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User-Role mapping
CREATE TABLE user_roles (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    assigned_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id),
    INDEX idx_user (user_id),
    INDEX idx_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User Preferences
CREATE TABLE user_prefs (
    user_id INT PRIMARY KEY,
    language VARCHAR(10) DEFAULT 'ar',
    currency VARCHAR(3) DEFAULT 'SAR',
    date_format VARCHAR(20) DEFAULT 'Hijri',
    timezone VARCHAR(50) DEFAULT 'Asia/Riyadh',
    theme VARCHAR(20) DEFAULT 'blue-white',
    notifications_email BOOLEAN DEFAULT TRUE,
    notifications_sms BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chart of Accounts
CREATE TABLE chart_of_accounts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    account_code VARCHAR(20) UNIQUE NOT NULL,
    account_name_ar VARCHAR(200) NOT NULL,
    account_name_en VARCHAR(200),
    account_type ENUM('asset', 'liability', 'equity', 'revenue', 'expense') NOT NULL,
    parent_account_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    is_system_account BOOLEAN DEFAULT FALSE,
    level INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_account_id) REFERENCES chart_of_accounts(id),
    INDEX idx_account_code (account_code),
    INDEX idx_account_type (account_type),
    INDEX idx_parent (parent_account_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal Entries Header
CREATE TABLE journals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    journal_number VARCHAR(50) UNIQUE NOT NULL,
    journal_date DATE NOT NULL,
    reference_number VARCHAR(50),
    description TEXT NOT NULL,
    total_debit DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_credit DECIMAL(15,2) NOT NULL DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'SAR',
    exchange_rate DECIMAL(10,6) DEFAULT 1.000000,
    status ENUM('draft', 'pending', 'approved', 'rejected', 'posted') DEFAULT 'draft',
    created_by INT NOT NULL,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    period_month INT NOT NULL,
    period_year INT NOT NULL,
    is_reversed BOOLEAN DEFAULT FALSE,
    reversed_by INT,
    reversed_at TIMESTAMP NULL,
    reversal_journal_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    FOREIGN KEY (reversed_by) REFERENCES users(id),
    FOREIGN KEY (reversal_journal_id) REFERENCES journals(id),
    INDEX idx_journal_number (journal_number),
    INDEX idx_journal_date (journal_date),
    INDEX idx_status (status),
    INDEX idx_period (period_year, period_month),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal Entry Lines
CREATE TABLE journal_lines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    journal_id INT NOT NULL,
    line_number INT NOT NULL,
    account_id INT NOT NULL,
    description TEXT,
    debit_amount DECIMAL(15,2) DEFAULT 0,
    credit_amount DECIMAL(15,2) DEFAULT 0,
    cost_center VARCHAR(50),
    project_code VARCHAR(50),
    department_code VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (journal_id) REFERENCES journals(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id),
    INDEX idx_journal (journal_id),
    INDEX idx_account (account_id),
    INDEX idx_line_number (journal_id, line_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Attachments
CREATE TABLE attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    entity_type ENUM('journal', 'invoice', 'expense', 'asset') NOT NULL,
    entity_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    file_type VARCHAR(100),
    uploaded_by INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_uploaded_by (uploaded_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Log
CREATE TABLE audit_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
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
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_user (user_id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created (created_at),
    INDEX idx_blockchain (blockchain_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Suggestions
CREATE TABLE ai_suggestions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT,
    suggestion_type ENUM('account_mapping', 'anomaly_detection', 'forecast', 'compliance') NOT NULL,
    suggestion_data JSON NOT NULL,
    confidence_score DECIMAL(5,2),
    is_accepted BOOLEAN DEFAULT NULL,
    feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_user (user_id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_type (suggestion_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Anomaly Flags
CREATE TABLE anomaly_flags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    anomaly_type ENUM('unusual_amount', 'invalid_account', 'timing_issue', 'duplicate_entry', 'policy_violation') NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    description TEXT NOT NULL,
    detected_by ENUM('ai', 'rule', 'manual') DEFAULT 'ai',
    status ENUM('open', 'investigating', 'resolved', 'false_positive') DEFAULT 'open',
    assigned_to INT,
    resolved_by INT,
    resolved_at TIMESTAMP NULL,
    resolution_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (resolved_by) REFERENCES users(id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_status (status),
    INDEX idx_severity (severity),
    INDEX idx_assigned (assigned_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Closing Runs
CREATE TABLE closing_runs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    period_month INT NOT NULL,
    period_year INT NOT NULL,
    status ENUM('draft', 'in_progress', 'completed', 'failed') DEFAULT 'draft',
    started_by INT NOT NULL,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    backup_path VARCHAR(500),
    total_entries_processed INT DEFAULT 0,
    errors_count INT DEFAULT 0,
    FOREIGN KEY (started_by) REFERENCES users(id),
    UNIQUE KEY uk_period (period_year, period_month),
    INDEX idx_status (status),
    INDEX idx_started_by (started_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Closing Tasks
CREATE TABLE closing_tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    closing_run_id INT NOT NULL,
    task_name VARCHAR(100) NOT NULL,
    task_order INT NOT NULL,
    status ENUM('pending', 'running', 'completed', 'failed', 'skipped') DEFAULT 'pending',
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (closing_run_id) REFERENCES closing_runs(id) ON DELETE CASCADE,
    INDEX idx_closing_run (closing_run_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- XBRL Reports
CREATE TABLE xbrl_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_name VARCHAR(200) NOT NULL,
    taxonomy VARCHAR(100) NOT NULL,
    period_month INT NOT NULL,
    period_year INT NOT NULL,
    status ENUM('draft', 'generated', 'validated', 'submitted', 'accepted', 'rejected') DEFAULT 'draft',
    file_path VARCHAR(500),
    validation_errors JSON,
    submitted_by INT,
    submitted_at TIMESTAMP NULL,
    supervisory_response JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (submitted_by) REFERENCES users(id),
    INDEX idx_period (period_year, period_month),
    INDEX idx_status (status),
    INDEX idx_taxonomy (taxonomy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- XBRL Taxonomies
CREATE TABLE xbrl_taxonomies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    version VARCHAR(20) NOT NULL,
    namespace VARCHAR(200) NOT NULL,
    schema_location VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_name_version (name, version),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supervisory Endpoints
CREATE TABLE supervisory_endpoints (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    endpoint_url VARCHAR(500) NOT NULL,
    api_key VARCHAR(255),
    auth_method ENUM('api_key', 'oauth', 'certificate') DEFAULT 'api_key',
    supported_taxonomies JSON,
    is_active BOOLEAN DEFAULT TRUE,
    last_tested TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supervisory Dispatch Log
CREATE TABLE supervisory_dispatch_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    xbrl_report_id INT NOT NULL,
    endpoint_id INT NOT NULL,
    status ENUM('pending', 'sent', 'failed', 'retry', 'accepted', 'rejected') DEFAULT 'pending',
    request_payload JSON,
    response_data JSON,
    error_message TEXT,
    retry_count INT DEFAULT 0,
    sent_at TIMESTAMP NULL,
    response_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (xbrl_report_id) REFERENCES xbrl_reports(id),
    FOREIGN KEY (endpoint_id) REFERENCES supervisory_endpoints(id),
    INDEX idx_report (xbrl_report_id),
    INDEX idx_endpoint (endpoint_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type ENUM('info', 'warning', 'error', 'success') DEFAULT 'info',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(500),
    action_text VARCHAR(100),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bank Statements
CREATE TABLE bank_statements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    account_id VARCHAR(50) NOT NULL,
    statement_date DATE NOT NULL,
    opening_balance DECIMAL(15,2) NOT NULL,
    closing_balance DECIMAL(15,2) NOT NULL,
    file_name VARCHAR(255),
    file_path VARCHAR(500),
    import_status ENUM('pending', 'processed', 'failed') DEFAULT 'pending',
    imported_by INT,
    imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (imported_by) REFERENCES users(id),
    INDEX idx_account (account_id),
    INDEX idx_date (statement_date),
    INDEX idx_status (import_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bank Transactions
CREATE TABLE bank_transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    statement_id INT NOT NULL,
    transaction_date DATE NOT NULL,
    transaction_id VARCHAR(100),
    description TEXT,
    amount DECIMAL(15,2) NOT NULL,
    transaction_type ENUM('debit', 'credit') NOT NULL,
    balance DECIMAL(15,2),
    reference_number VARCHAR(100),
    counterparty VARCHAR(200),
    matched_status ENUM('unmatched', 'matched', 'exception') DEFAULT 'unmatched',
    matched_journal_id INT,
    match_confidence DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (statement_id) REFERENCES bank_statements(id) ON DELETE CASCADE,
    FOREIGN KEY (matched_journal_id) REFERENCES journals(id),
    INDEX idx_statement (statement_id),
    INDEX idx_date (transaction_date),
    INDEX idx_status (matched_status),
    INDEX idx_journal (matched_journal_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accounts Payable Invoices
CREATE TABLE ap_invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vendor_name VARCHAR(200) NOT NULL,
    vendor_code VARCHAR(50),
    invoice_number VARCHAR(100) NOT NULL,
    po_number VARCHAR(100),
    invoice_date DATE NOT NULL,
    due_date DATE,
    total_amount DECIMAL(15,2) NOT NULL,
    tax_amount DECIMAL(15,2) DEFAULT 0,
    currency VARCHAR(3) DEFAULT 'SAR',
    status ENUM('draft', 'pending', 'approved', 'paid', 'cancelled') DEFAULT 'draft',
    ocr_confidence DECIMAL(5,2),
    created_by INT NOT NULL,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    INDEX idx_vendor (vendor_code),
    INDEX idx_invoice_number (invoice_number),
    INDEX idx_status (status),
    INDEX idx_date (invoice_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accounts Receivable Contracts
CREATE TABLE ar_contracts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(200) NOT NULL,
    customer_code VARCHAR(50),
    contract_number VARCHAR(100) UNIQUE NOT NULL,
    contract_value DECIMAL(15,2) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    billing_frequency ENUM('monthly', 'quarterly', 'semi-annual', 'annual') DEFAULT 'monthly',
    status ENUM('draft', 'active', 'paused', 'completed', 'cancelled') DEFAULT 'draft',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_customer (customer_code),
    INDEX idx_contract_number (contract_number),
    INDEX idx_status (status),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fixed Assets
CREATE TABLE fa_assets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    asset_code VARCHAR(50) UNIQUE NOT NULL,
    asset_name VARCHAR(200) NOT NULL,
    asset_category VARCHAR(50) NOT NULL,
    acquisition_date DATE NOT NULL,
    acquisition_cost DECIMAL(15,2) NOT NULL,
    useful_life_months INT NOT NULL,
    depreciation_method ENUM('straight_line', 'declining_balance', 'units_of_production') DEFAULT 'straight_line',
    residual_value DECIMAL(15,2) DEFAULT 0,
    status ENUM('active', 'disposed', 'sold', 'impaired') DEFAULT 'active',
    location VARCHAR(100),
    vendor_name VARCHAR(200),
    invoice_number VARCHAR(100),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_asset_code (asset_code),
    INDEX idx_category (asset_category),
    INDEX idx_status (status),
    INDEX idx_acquisition_date (acquisition_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Expense Reports
CREATE TABLE expense_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_number VARCHAR(50) UNIQUE NOT NULL,
    employee_id INT NOT NULL,
    report_date DATE NOT NULL,
    total_amount DECIMAL(15,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'SAR',
    status ENUM('draft', 'submitted', 'approved', 'rejected', 'paid') DEFAULT 'draft',
    purpose TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    INDEX idx_employee (employee_id),
    INDEX idx_status (status),
    INDEX idx_date (report_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blockchain Ledger for Audit Trail
CREATE TABLE blockchain_ledger (
    id INT PRIMARY KEY AUTO_INCREMENT,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    entity_hash VARCHAR(64) NOT NULL,
    previous_hash VARCHAR(64) NOT NULL,
    block_data JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified BOOLEAN DEFAULT FALSE,
    verified_at TIMESTAMP NULL,
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_hash (entity_hash),
    INDEX idx_previous (previous_hash),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Default Data
INSERT INTO roles (name, display_name, description) VALUES
('admin', 'مدير النظام', 'Full system access and administration'),
('accountant', 'محاسب', 'Journal entry and basic accounting functions'),
('senior_accountant', 'رئيس حسابات', 'Approval and review functions'),
('internal_auditor', 'مراجع داخلي', 'Audit and compliance review'),
('financial_manager', 'مدير مالي', 'Financial management and reporting'),
('risk_manager', 'مدير مخاطر', 'Risk management and analysis'),
('compliance_officer', 'مسؤول امتثال', 'Regulatory compliance and reporting');

INSERT INTO permissions (name, display_name, module, action, description) VALUES
('view_journals', 'عرض القيود', 'journals', 'view', 'View journal entries'),
('create_journals', 'إنشاء قيود', 'journals', 'create', 'Create journal entries'),
('approve_journals', 'اعتماد قيود', 'journals', 'approve', 'Approve journal entries'),
('view_reports', 'عرض التقارير', 'reports', 'view', 'View financial reports'),
('generate_xbrl', 'توليد XBRL', 'xbrl', 'generate', 'Generate XBRL reports'),
('admin_access', 'وصول إداري', 'admin', 'access', 'Administrative access');

INSERT INTO chart_of_accounts (account_code, account_name_ar, account_name_en, account_type, is_system_account) VALUES
('1001', 'النقدية في الصندوق', 'Cash on Hand', 'asset', TRUE),
('1002', 'النقدية في البنوك', 'Cash in Banks', 'asset', TRUE),
('1201', 'الذمم المدينة', 'Accounts Receivable', 'asset', TRUE),
('2001', 'الذمم الدائنة', 'Accounts Payable', 'liability', TRUE),
('3001', 'رأس المال', 'Capital', 'equity', TRUE),
('4001', 'الإيرادات', 'Revenue', 'revenue', TRUE),
('5001', 'المصروفات', 'Expenses', 'expense', TRUE);

INSERT INTO xbrl_taxonomies (name, version, namespace, schema_location) VALUES
('IFRS', '2021', 'http://xbrl.ifrs.org/taxonomy/2021', 'https://xbrl.ifrs.org/taxonomy/2021/full_ifrs');