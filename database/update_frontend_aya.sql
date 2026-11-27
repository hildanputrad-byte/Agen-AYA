-- Migrasi fitur frontend Agen AYA: Tentang, Kontak, FAQ, preferensi notifikasi.
-- Aman dijalankan berulang kali pada database agen_aya.
USE agen_aya;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('Baru', 'Dibaca', 'Dibalas') NOT NULL DEFAULT 'Baru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_messages_status_created (status, created_at),
    CONSTRAINT fk_contact_messages_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

SET @has_email_notifications = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'customers'
      AND COLUMN_NAME = 'email_notifications'
);
SET @sql_email_notifications = IF(
    @has_email_notifications = 0,
    'ALTER TABLE customers ADD COLUMN email_notifications TINYINT(1) NOT NULL DEFAULT 1 AFTER status',
    'SELECT ''Kolom email_notifications sudah tersedia'' AS info'
);
PREPARE stmt_email_notifications FROM @sql_email_notifications;
EXECUTE stmt_email_notifications;
DEALLOCATE PREPARE stmt_email_notifications;

SET @has_whatsapp_notifications = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'customers'
      AND COLUMN_NAME = 'whatsapp_notifications'
);
SET @sql_whatsapp_notifications = IF(
    @has_whatsapp_notifications = 0,
    'ALTER TABLE customers ADD COLUMN whatsapp_notifications TINYINT(1) NOT NULL DEFAULT 1 AFTER email_notifications',
    'SELECT ''Kolom whatsapp_notifications sudah tersedia'' AS info'
);
PREPARE stmt_whatsapp_notifications FROM @sql_whatsapp_notifications;
EXECUTE stmt_whatsapp_notifications;
DEALLOCATE PREPARE stmt_whatsapp_notifications;

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('about_vision', 'Menjadi agen penyedia gas LPG dan air mineral yang mudah dijangkau, terpercaya, dan mengutamakan pelayanan pelanggan.'),
('about_mission', 'Menyediakan produk berkualitas, memberikan informasi yang jelas, mempermudah pemesanan, serta melayani pengantaran secara bertanggung jawab.'),
('contact_map_url', 'https://www.google.com/maps?q=Jl.+Pramuka+Raya,+Pancoran+Mas,+Kota+Depok,+Jawa+Barat&output=embed');
