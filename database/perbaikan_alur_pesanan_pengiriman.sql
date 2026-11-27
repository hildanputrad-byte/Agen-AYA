USE agen_aya;

-- Jalankan satu kali pada database yang sudah memiliki shipping_records.
ALTER TABLE shipping_records
    ADD COLUMN processed_at DATETIME NULL AFTER order_id;

-- Pembayaran memiliki status Dibatalkan setelah Admin menyetujui
-- permintaan pembatalan dari Customer.
ALTER TABLE orders
    MODIFY payment_status ENUM(
        'Menunggu Pembayaran',
        'Dibayar',
        'Pembatalan',
        'Dibatalkan'
    ) NOT NULL DEFAULT 'Menunggu Pembayaran';

-- Untuk pesanan lama yang sudah berstatus Diproses, isi waktu proses
-- menggunakan updated_at sebagai perkiraan waktu transisi.
UPDATE shipping_records sr
JOIN orders o ON o.id = sr.order_id
SET sr.processed_at = o.updated_at
WHERE sr.processed_at IS NULL
  AND o.order_status = 'Diproses';

-- Hapus catatan otomatis untuk pesanan yang masih Baru. Pesanan dan item
-- tidak dihapus; catatan pengiriman akan dibuat saat Admin memilih Diproses.
DELETE sr
FROM shipping_records sr
JOIN orders o ON o.id = sr.order_id
WHERE o.order_status = 'Baru';
