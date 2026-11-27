-- Jalankan setelah database/schema.sql pada database agen_aya.
CREATE TABLE IF NOT EXISTS return_exchange_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    jenis ENUM('Pengembalian','Penukaran') NOT NULL,
    alasan TEXT NOT NULL,
    produk_pengganti VARCHAR(255) NULL,
    bukti_catatan TEXT NULL,
    status ENUM('Diajukan','Menunggu Barang','Diperiksa','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Diajukan',
    admin_note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_return_exchange_status (status),
    INDEX idx_return_exchange_order (order_id),
    CONSTRAINT fk_return_exchange_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
