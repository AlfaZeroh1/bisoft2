-- Invoice generator tables.
-- The admin creates these automatically the first time you open Invoices;
-- run this file by hand only if your MySQL user is not allowed to CREATE tables:
--   mysql -u <user> -p bisoft_cms < database/invoices.sql

CREATE TABLE IF NOT EXISTS invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(40) NOT NULL,
  doc_type VARCHAR(20) NOT NULL DEFAULT 'invoice',
  title VARCHAR(200) NOT NULL DEFAULT '',
  summary TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  currency CHAR(3) NOT NULL DEFAULT 'KES',
  issue_date DATE NOT NULL,
  due_date DATE NULL,
  reference VARCHAR(120) NOT NULL DEFAULT '',
  client_name VARCHAR(160) NOT NULL,
  client_company VARCHAR(160) NOT NULL DEFAULT '',
  client_email VARCHAR(160) NOT NULL DEFAULT '',
  client_phone VARCHAR(60) NOT NULL DEFAULT '',
  client_address TEXT NULL,
  client_tax_id VARCHAR(60) NOT NULL DEFAULT '',
  discount_type VARCHAR(10) NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax_label VARCHAR(40) NOT NULL DEFAULT 'VAT',
  tax_rate DECIMAL(6,3) NOT NULL DEFAULT 0,
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  terms TEXT NULL,
  payment_info TEXT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invoice_no (invoice_no),
  KEY idx_inv_status (status),
  KEY idx_inv_issue (issue_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Line items / bill of quantities (kind = 'item' or 'section' heading)
CREATE TABLE IF NOT EXISTS invoice_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  kind VARCHAR(10) NOT NULL DEFAULT 'item',
  description VARCHAR(500) NOT NULL DEFAULT '',
  details TEXT NULL,
  unit VARCHAR(30) NOT NULL DEFAULT '',
  qty DECIMAL(14,3) NOT NULL DEFAULT 1,
  rate DECIMAL(14,2) NOT NULL DEFAULT 0,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  KEY idx_item_invoice (invoice_id),
  CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every version of every invoice: who changed what, plus a full frozen copy
CREATE TABLE IF NOT EXISTS invoice_revisions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL,
  version INT UNSIGNED NOT NULL,
  action VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NULL,
  user_name VARCHAR(120) NOT NULL DEFAULT '',
  changes TEXT NULL,
  snapshot MEDIUMTEXT NOT NULL,
  file VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rev_invoice (invoice_id, version),
  CONSTRAINT fk_rev_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (`key`, `value`) VALUES ('inv_schema', '1') ON DUPLICATE KEY UPDATE `value` = '1';
