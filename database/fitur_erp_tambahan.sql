-- Fitur tambahan sesuai daftar kebutuhan ERP (backend)
CREATE TABLE IF NOT EXISTS site_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO site_settings(setting_key,setting_value) VALUES
('site_name','Agen AYA'),('site_description','Toko kebutuhan rumah tangga'),
('contact_phone',''),('contact_email',''),('contact_address',''),
('logo_path','assets/images/logo.png'),('favicon_path','');

CREATE TABLE IF NOT EXISTS return_exchanges (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL,
 customer_id INT UNSIGNED NULL,
 request_type ENUM('Pengembalian','Penukaran') NOT NULL,
 reason TEXT NOT NULL,
 customer_note TEXT NULL,
 status ENUM('Diajukan','Diproses','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Diajukan',
 admin_note TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_return_status(status),
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS crm_interactions (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 customer_id INT UNSIGNED NOT NULL,
 interaction_type VARCHAR(60) NOT NULL DEFAULT 'Catatan',
 note TEXT NOT NULL,
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_crm_customer(customer_id),
 FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE,
 FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visitor_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visitor_hash CHAR(64) NOT NULL,
 page_path VARCHAR(255) NOT NULL,
 visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_visitor_date(visited_at),
 INDEX idx_visitor_hash(visitor_hash)
) ENGINE=InnoDB;
