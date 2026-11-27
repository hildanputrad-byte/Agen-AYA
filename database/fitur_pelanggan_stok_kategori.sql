USE agen_aya;

-- Tambahan gambar kategori untuk kebutuhan katalog.
ALTER TABLE categories ADD COLUMN image VARCHAR(255) NULL AFTER description;

-- Riwayat perubahan stok yang dilakukan Admin.
CREATE TABLE IF NOT EXISTS stock_movements (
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
