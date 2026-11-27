-- Jalankan setelah database agen_aya dan tabel orders dibuat.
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

-- Tambahkan kolom qris_image pada instalasi lama jika belum tersedia.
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

-- Data awal tidak akan diduplikasi ketika file dijalankan kembali.
INSERT IGNORE INTO payment_methods
    (name, description, instructions, requires_proof, qris_image)
VALUES
    (
        'Transfer Bank BCA',
        'Transfer ke rekening BCA Agen AYA.',
        'Bank: BCA. Nomor Rekening: 0010388139. Atas Nama: Agen AYA.',
        1,
        NULL
    ),
    (
        'QRIS BCA',
        'Pembayaran menggunakan QRIS.',
        'Silakan scan gambar QRIS Agen AYA untuk melakukan pembayaran.',
        1,
        'assets/images/qris_aya.jpeg'
    ),
    (
        'Tunai',
        'Pembayaran secara langsung kepada Agen AYA.',
        'Silakan lakukan pembayaran tunai kepada pihak Agen AYA.',
        0,
        NULL
    );

-- Mengizinkan metode pembayaran baru disimpan sebagai teks bebas.
ALTER TABLE orders
    MODIFY COLUMN payment_method VARCHAR(100)
    NOT NULL DEFAULT 'Transfer Bank BCA';
