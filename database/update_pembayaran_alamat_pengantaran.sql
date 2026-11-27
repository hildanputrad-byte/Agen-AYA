USE agen_aya;

CREATE TABLE IF NOT EXISTS customer_addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    label VARCHAR(60) NOT NULL DEFAULT 'Rumah',
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_customer_addresses_customer (customer_id),
    CONSTRAINT fk_customer_addresses_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE orders
    ADD COLUMN payment_proof VARCHAR(255) NULL AFTER payment_status,
    ADD COLUMN delivery_estimate VARCHAR(160) NULL AFTER delivery_method;

INSERT INTO customer_addresses (
    customer_id, label, recipient_name, phone, address, is_default
)
SELECT
    id, 'Alamat utama', name, COALESCE(phone, ''), address, 1
FROM customers
WHERE address IS NOT NULL
  AND TRIM(address) <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM customer_addresses ca
      WHERE ca.customer_id = customers.id
  );
