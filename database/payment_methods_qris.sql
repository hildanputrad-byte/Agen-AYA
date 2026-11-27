-- Migrasi aman untuk menambahkan kolom gambar QRIS.
-- File ini dapat dijalankan saat tabel payment_methods sudah ada.
USE agen_aya;

CREATE TABLE IF NOT EXISTS payment_methods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    instructions TEXT NULL,
    requires_proof TINYINT(1) NOT NULL DEFAULT 1,
    qris_image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET @qris_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'payment_methods'
      AND COLUMN_NAME = 'qris_image'
);

SET @qris_alter_sql = IF(
    @qris_column_exists = 0,
    'ALTER TABLE payment_methods ADD COLUMN qris_image VARCHAR(255) NULL AFTER instructions',
    'SELECT ''Kolom qris_image sudah tersedia'' AS pesan'
);

PREPARE qris_stmt FROM @qris_alter_sql;
EXECUTE qris_stmt;
DEALLOCATE PREPARE qris_stmt;

-- Mengaitkan QRIS bawaan dengan gambar bawaan project jika belum ada gambar.
UPDATE payment_methods
SET qris_image = 'assets/images/qris_aya.jpeg'
WHERE name LIKE '%QRIS%'
  AND (qris_image IS NULL OR qris_image = '');
