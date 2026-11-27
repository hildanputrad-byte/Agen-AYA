USE agen_aya;

CREATE TABLE IF NOT EXISTS shipping_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    processed_at DATETIME NULL,
    shipping_status ENUM('Menunggu Diproses','Diproses','Dalam Pengiriman','Terkirim') NOT NULL DEFAULT 'Menunggu Diproses',
    estimated_arrival DATETIME NULL,
    admin_note VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_shipping_records_order
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tidak membuat catatan saat checkout. Catatan baru dibuat Admin
-- ketika status pesanan berubah dari Baru menjadi Diproses.
