-- Revisi checkout, konfirmasi COD/Tunai, dan preferensi notifikasi Agen AYA.
-- Jalankan pada database agen_aya melalui phpMyAdmin.
-- Dapat dijalankan ulang tanpa menggandakan metode Tunai/kolom preferensi.
USE agen_aya;

-- Pastikan alamat pesanan dapat NULL untuk metode Ambil di Tempat.
ALTER TABLE orders MODIFY COLUMN customer_address TEXT NULL;

-- Pastikan kolom preferensi notifikasi tersedia pada tabel pelanggan.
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

-- Pastikan tabel metode pembayaran tersedia.
CREATE TABLE IF NOT EXISTS payment_methods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    instructions TEXT NULL,
    requires_proof TINYINT(1) NOT NULL DEFAULT 1,
    qris_image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tunai tersedia sebagai metode pembayaran COD/tunai.
INSERT IGNORE INTO payment_methods
    (name, description, instructions, requires_proof, qris_image)
VALUES
    ('Transfer Bank BCA', 'Transfer ke rekening BCA Agen AYA.',
     'Bank: BCA. Nomor Rekening: 0010388139. Atas Nama: Agen AYA. Setelah transfer, unggah bukti pembayaran.',
     1, NULL),
    ('QRIS BCA', 'Pembayaran menggunakan QRIS.',
     'Silakan scan QRIS Agen AYA, lalu unggah bukti pembayaran.',
     1, NULL),
    ('Tunai', 'Pembayaran tunai saat pesanan diterima atau diambil.',
     'Untuk pesanan Diantar, bayar tunai kepada petugas saat pesanan diterima. Untuk Ambil di Tempat, bayar saat mengambil pesanan. Admin akan mengonfirmasi pembayaran.',
     0, NULL);

-- Pastikan metode Tunai tidak meminta upload bukti, termasuk pada database lama.
UPDATE payment_methods
SET requires_proof = 0,
    instructions = 'Untuk pesanan Diantar, bayar tunai kepada petugas saat pesanan diterima. Untuk Ambil di Tempat, bayar saat mengambil pesanan. Admin akan mengonfirmasi pembayaran.'
WHERE name = 'Tunai';

-- Menghindari ENUM yang menolak metode pembayaran yang dikelola Admin.
ALTER TABLE orders
    MODIFY COLUMN payment_method VARCHAR(100) NOT NULL DEFAULT 'Transfer Bank BCA';
