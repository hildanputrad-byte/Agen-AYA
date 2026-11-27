-- Jalankan sekali melalui phpMyAdmin pada database agen_aya.
-- Satu visitor_key mewakili satu sesi browser untuk menghitung pengunjung unik.
CREATE TABLE IF NOT EXISTS analytics_visits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_key CHAR(64) NOT NULL,
    page_path VARCHAR(255) NOT NULL,
    visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_analytics_visited_at (visited_at),
    INDEX idx_analytics_visitor_date (visitor_key, visited_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
