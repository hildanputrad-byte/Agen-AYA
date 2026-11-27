USE agen_aya;

ALTER TABLE orders
    ADD COLUMN subtotal DECIMAL(14,2) NOT NULL DEFAULT 0
        AFTER order_status,

    ADD COLUMN discount DECIMAL(14,2) NOT NULL DEFAULT 0
        AFTER subtotal,

    ADD COLUMN coupon_code VARCHAR(50) NULL
        AFTER discount,

    ADD COLUMN cancellation_status ENUM(
        'Tidak Ada',
        'Diajukan',
        'Disetujui',
        'Ditolak'
    ) NOT NULL DEFAULT 'Tidak Ada'
        AFTER total,

    ADD COLUMN cancellation_reason TEXT NULL
        AFTER cancellation_status,

    ADD COLUMN updated_at TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
        AFTER created_at;

UPDATE orders
SET subtotal = total
WHERE subtotal = 0
  AND total > 0;

CREATE TABLE IF NOT EXISTS coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
    min_order DECIMAL(14,2) NOT NULL DEFAULT 0,
    max_discount DECIMAL(14,2) NOT NULL DEFAULT 0,
    start_at DATETIME NULL,
    end_at DATETIME NULL,
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    show_customer TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
