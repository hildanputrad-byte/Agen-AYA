CREATE DATABASE IF NOT EXISTS agen_aya
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE agen_aya;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Kasir') NOT NULL DEFAULT 'Kasir',
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    address TEXT NULL,
    profile_photo VARCHAR(255) NULL,
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
 ) ENGINE=InnoDB;

CREATE TABLE customer_addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    label VARCHAR(60) NOT NULL DEFAULT 'Rumah',
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_customer_addresses_customer (customer_id),
    CONSTRAINT fk_customer_addresses_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    image VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name VARCHAR(160) NOT NULL,
    price DECIMAL(14,2) NOT NULL DEFAULT 0,
    promo_price DECIMAL(14,2) NULL,
    stock INT NOT NULL DEFAULT 0,
    unit VARCHAR(30) NOT NULL DEFAULT 'pcs',
    image VARCHAR(255) NULL,
    description TEXT NULL,
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    movement_type ENUM('Masuk','Keluar','Penyesuaian') NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    stock_before INT NOT NULL,
    stock_after INT NOT NULL,
    note VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_stock_product_created (product_id, created_at),
    CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_stock_movements_user FOREIGN KEY (created_by)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE promotions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NULL,
    order_number VARCHAR(40) NOT NULL UNIQUE,
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    customer_address TEXT NULL,
    delivery_lat DECIMAL(10,7) NULL,
    delivery_lng DECIMAL(10,7) NULL,
    delivery_distance_km DECIMAL(8,2) NULL,
    delivery_method ENUM('pickup', 'delivery') NOT NULL,
    delivery_estimate VARCHAR(160) NULL,
    payment_method ENUM(
        'Transfer Bank BCA',
        'QRIS BCA',
        'Tunai'
    ) NOT NULL DEFAULT 'Transfer Bank BCA',
    payment_status ENUM(
        'Menunggu Pembayaran',
        'Dibayar',
        'Pembatalan'
    ) NOT NULL DEFAULT 'Menunggu Pembayaran',
    payment_proof VARCHAR(255) NULL,
    order_status ENUM(
        'Baru',
        'Diproses',
        'Selesai',
        'Dibatalkan'
    ) NOT NULL DEFAULT 'Baru',
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
    discount DECIMAL(14,2) NOT NULL DEFAULT 0,
    shipping_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    coupon_code VARCHAR(50) NULL,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    cancellation_status ENUM(
        'Tidak Ada',
        'Diajukan',
        'Disetujui',
        'Ditolak'
    ) NOT NULL DEFAULT 'Tidak Ada',
    cancellation_reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_orders_customer_id (customer_id),

    FOREIGN KEY (customer_id)
        REFERENCES customers(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    price DECIMAL(14,2) NOT NULL,
    quantity INT NOT NULL,
    unit VARCHAR(30) NOT NULL,
    total DECIMAL(14,2) NOT NULL,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE,

    FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE customer_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    service_rating TINYINT UNSIGNED NOT NULL,
    product_rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_service_rating
        CHECK (service_rating BETWEEN 1 AND 5),

    CONSTRAINT chk_product_rating
        CHECK (product_rating BETWEEN 1 AND 5),

    FOREIGN KEY (customer_id)
        REFERENCES customers(id)
        ON DELETE CASCADE,

    FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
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

CREATE TABLE wishlists (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist_customer_product (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE blog_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    excerpt VARCHAR(500) NULL,
    content MEDIUMTEXT NOT NULL,
    status ENUM('Draft','Terbit') NOT NULL DEFAULT 'Draft',
    published_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_blog_status_published (status, published_at)
) ENGINE=InnoDB;

CREATE TABLE claimed_coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    coupon_id INT UNSIGNED NOT NULL,
    status ENUM('Diklaim','Digunakan') NOT NULL DEFAULT 'Diklaim',
    used_order_id INT UNSIGNED NULL,
    claimed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME NULL,
    UNIQUE KEY uq_claim_customer_coupon (customer_id, coupon_id),
    INDEX idx_claim_customer_status (customer_id, status),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (used_order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE shipping_options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    method ENUM('pickup','delivery') NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL,
    fee DECIMAL(14,2) NOT NULL DEFAULT 0,
    description VARCHAR(255) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO shipping_options(method,label,fee,description,active) VALUES
('pickup','Ambil di Tempat',0,'Ambil pesanan langsung di Agen AYA.',1),
('delivery','Diantar',0,'Pesanan diantar ke alamat pelanggan. Biaya dapat diatur admin.',1);

INSERT INTO users (
    name,
    username,
    password_hash,
    role,
    status
) VALUES
(
    'Administrator',
    'admin',
    '$2y$12$1jUKtdYYxbgOQ.yvR1p9mu/KhnF4ElyrJhJSRK2qFbyk5vdThGUYG',
    'Admin',
    'Aktif'
),
(
    'Kasir Agen AYA',
    'kasir',
    '$2y$12$d0eSdEhkTVCEb7aqqlrbFOstG4Nc2xSo6wgvkpawxT0r1UyV9uDnK',
    'Kasir',
    'Aktif'
);

INSERT INTO categories (
    name,
    description
) VALUES
(
    'Gas LPG',
    'Gas LPG untuk kebutuhan rumah tangga'
),
(
    'Air Mineral',
    'Air minum kemasan'
),
(
    'Kebutuhan Lain',
    'Produk kebutuhan harian'
);

INSERT INTO products (
    category_id,
    name,
    price,
    stock,
    unit,
    description,
    status
) VALUES
(
    1,
    'Gas LPG 3 Kg',
    22000,
    25,
    'tabung',
    'Gas LPG 3 Kg untuk kebutuhan rumah tangga.',
    'Aktif'
),
(
    1,
    'Gas LPG 5,5 Kg',
    105000,
    12,
    'tabung',
    'Gas LPG 5,5 Kg untuk kebutuhan rumah tangga.',
    'Aktif'
),
(
    2,
    'Air Mineral 600 ml',
    3500,
    100,
    'botol',
    'Air mineral kemasan 600 ml.',
    'Aktif'
),
(
    2,
    'Air Mineral 1,5 L',
    6000,
    80,
    'botol',
    'Air mineral kemasan 1,5 liter.',
    'Aktif'
);

INSERT INTO promotions (
    title,
    description,
    image,
    status
) VALUES
(
    'Promo Gas Hemat',
    'Pesan gas LPG dengan mudah melalui Agen AYA.',
    'assets/images/promo1.png',
    'Aktif'
),
(
    'Belanja Praktis',
    'Katalog lengkap, checkout mudah, pembayaran fleksibel.',
    'assets/images/promo2.png',
    'Aktif'
),
(
    'Layanan Agen AYA',
    'Nikmati layanan antar sesuai area toko.',
    'assets/images/promo3.png',
    'Aktif'
);


-- Fitur tambahan revisi profesional: tarif radius, ulasan produk, dan biaya pengadaan.
CREATE TABLE IF NOT EXISTS shipping_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
INSERT IGNORE INTO shipping_settings(setting_key,setting_value) VALUES
('store_lat',''),('store_lng',''),('store_address',''),('base_fee','5000'),('base_distance_km','3'),('extra_fee_per_km','1000'),('minimum_fee','5000'),('max_distance_km','10');

CREATE TABLE IF NOT EXISTS product_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_review_order_product (order_id, product_id),
    INDEX idx_product_reviews_product (product_id, created_at),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS supplier_expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_date DATE NOT NULL,
    supplier_name VARCHAR(160) NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    quantity DECIMAL(12,2) NOT NULL,
    unit VARCHAR(30) NOT NULL DEFAULT 'pcs',
    unit_price DECIMAL(14,2) NOT NULL,
    total DECIMAL(14,2) NOT NULL,
    payment_method VARCHAR(60) NOT NULL DEFAULT 'Tunai',
    invoice_number VARCHAR(100) NULL,
    notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_supplier_expense_date (expense_date),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
