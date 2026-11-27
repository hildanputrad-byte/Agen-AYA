-- Migrasi tambahan Agen AYA: pengiriman berbasis radius, koordinat, ulasan produk, dan pengeluaran supplier.
-- Jalankan sekali pada database agen_aya yang sudah ada.
CREATE TABLE IF NOT EXISTS shipping_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
INSERT IGNORE INTO shipping_settings (setting_key, setting_value) VALUES
('store_lat', ''), ('store_lng', ''), ('store_address', ''),
('base_fee', '5000'), ('base_distance_km', '3'), ('extra_fee_per_km', '1000'),
('minimum_fee', '5000'), ('max_distance_km', '10');

SET @has_order_lat = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='delivery_lat');
SET @sql_order_lat = IF(@has_order_lat=0, 'ALTER TABLE orders ADD COLUMN delivery_lat DECIMAL(10,7) NULL AFTER customer_address', 'SELECT 1');
PREPARE s1 FROM @sql_order_lat; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @has_order_lng = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='delivery_lng');
SET @sql_order_lng = IF(@has_order_lng=0, 'ALTER TABLE orders ADD COLUMN delivery_lng DECIMAL(10,7) NULL AFTER delivery_lat', 'SELECT 1');
PREPARE s2 FROM @sql_order_lng; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @has_delivery_distance = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='delivery_distance_km');
SET @sql_delivery_distance = IF(@has_delivery_distance=0, 'ALTER TABLE orders ADD COLUMN delivery_distance_km DECIMAL(8,2) NULL AFTER delivery_lng', 'SELECT 1');
PREPARE s_dist FROM @sql_delivery_distance; EXECUTE s_dist; DEALLOCATE PREPARE s_dist;

SET @has_address_lat = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_addresses' AND COLUMN_NAME='latitude');
SET @sql_address_lat = IF(@has_address_lat=0, 'ALTER TABLE customer_addresses ADD COLUMN latitude DECIMAL(10,7) NULL', 'SELECT 1');
PREPARE s3 FROM @sql_address_lat; EXECUTE s3; DEALLOCATE PREPARE s3;
SET @has_address_lng = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='customer_addresses' AND COLUMN_NAME='longitude');
SET @sql_address_lng = IF(@has_address_lng=0, 'ALTER TABLE customer_addresses ADD COLUMN longitude DECIMAL(10,7) NULL', 'SELECT 1');
PREPARE s4 FROM @sql_address_lng; EXECUTE s4; DEALLOCATE PREPARE s4;

SET @has_promo_price = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='promo_price');
SET @sql_promo_price = IF(@has_promo_price=0, 'ALTER TABLE products ADD COLUMN promo_price DECIMAL(14,2) NULL AFTER price', 'SELECT 1');
PREPARE s_promo FROM @sql_promo_price; EXECUTE s_promo; DEALLOCATE PREPARE s_promo;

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


-- Ongkir manual (tanpa peta/Leaflet): tipe instant dan reguler, jarak input pelanggan.
SET @has_shipping_service = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='shipping_service');
SET @sql_shipping_service = IF(@has_shipping_service=0, 'ALTER TABLE orders ADD COLUMN shipping_service VARCHAR(30) NULL AFTER delivery_method', 'SELECT 1');
PREPARE s_shipservice FROM @sql_shipping_service; EXECUTE s_shipservice; DEALLOCATE PREPARE s_shipservice;
SET @has_manual_distance = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders' AND COLUMN_NAME='manual_distance_km');
SET @sql_manual_distance = IF(@has_manual_distance=0, 'ALTER TABLE orders ADD COLUMN manual_distance_km DECIMAL(8,2) NULL AFTER shipping_service', 'SELECT 1');
PREPARE s_manualdist FROM @sql_manual_distance; EXECUTE s_manualdist; DEALLOCATE PREPARE s_manualdist;
INSERT IGNORE INTO shipping_settings(setting_key,setting_value) VALUES
('instant_base_fee','12000'),('instant_included_km','2'),('instant_per_km','2500'),('instant_minimum_fee','12000'),('instant_max_distance_km','15'),
('regular_base_fee','7000'),('regular_included_km','3'),('regular_per_km','1000'),('regular_minimum_fee','7000'),('regular_max_distance_km','20');
