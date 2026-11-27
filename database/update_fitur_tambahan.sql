-- Jalankan sekali melalui phpMyAdmin pada database Agen AYA yang sedang digunakan.
-- Tidak menghapus tabel atau data lama.
CREATE TABLE IF NOT EXISTS wishlists (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist_customer_product (customer_id, product_id),
    CONSTRAINT fk_wishlist_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blog_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    excerpt VARCHAR(500) NULL,
    content MEDIUMTEXT NOT NULL,
    status ENUM('Draft','Terbit') NOT NULL DEFAULT 'Draft',
    published_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_blog_status_published (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS claimed_coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    coupon_id INT UNSIGNED NOT NULL,
    status ENUM('Diklaim','Digunakan') NOT NULL DEFAULT 'Diklaim',
    used_order_id INT UNSIGNED NULL,
    claimed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME NULL,
    UNIQUE KEY uq_claim_customer_coupon (customer_id, coupon_id),
    INDEX idx_claim_customer_status (customer_id, status),
    CONSTRAINT fk_claim_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_claim_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    CONSTRAINT fk_claim_order FOREIGN KEY (used_order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS shipping_options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    method ENUM('pickup','delivery') NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL,
    fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    description VARCHAR(255) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO shipping_options(method,label,fee,description,active) VALUES
('pickup','Ambil di Tempat',0,'Ambil pesanan langsung di Agen AYA.',1),
('delivery','Diantar',0,'Pesanan diantar ke alamat pelanggan. Biaya dapat diatur admin.',1);

-- Tambahkan kolom biaya pengiriman hanya jika belum ada.
-- Jalankan perintah ALTER ini satu kali. Jika kolom sudah ada, lewati baris ini.
ALTER TABLE orders ADD COLUMN shipping_fee DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER discount;
