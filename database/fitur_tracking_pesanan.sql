USE agen_aya;

-- Jalankan satu kali pada database Agen AYA yang sudah memiliki shipping_records.
ALTER TABLE shipping_records
    ADD COLUMN courier_name VARCHAR(100) NULL AFTER shipping_status,
    ADD COLUMN courier_phone VARCHAR(25) NULL AFTER courier_name;

CREATE TABLE IF NOT EXISTS shipping_tracking_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shipping_id INT UNSIGNED NOT NULL,
    shipping_status ENUM(
        'Menunggu Diproses',
        'Diproses',
        'Dalam Pengiriman',
        'Terkirim'
    ) NOT NULL,
    note VARCHAR(500) NULL,
    updated_by VARCHAR(100) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_shipping_history (shipping_id, created_at),
    CONSTRAINT fk_shipping_history_record
        FOREIGN KEY (shipping_id)
        REFERENCES shipping_records(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Catat status terakhir untuk data pengiriman yang sudah ada.
INSERT INTO shipping_tracking_history (
    shipping_id,
    shipping_status,
    note,
    created_at
)
SELECT
    id,
    shipping_status,
    COALESCE(admin_note, 'Riwayat awal tracking'),
    COALESCE(updated_at, created_at)
FROM shipping_records
WHERE NOT EXISTS (
    SELECT 1
    FROM shipping_tracking_history history
    WHERE history.shipping_id = shipping_records.id
);
