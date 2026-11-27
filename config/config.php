<?php

declare(strict_types=1);

// Seluruh waktu transaksi dan estimasi pengiriman menggunakan WIB.
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
session_start();
}

const DB_HOST = 'localhost';
const DB_NAME = 'agen_aya';
const DB_USER = 'root';
const DB_PASS = '';
const APP_NAME = 'Agen AYA';
const BCA_ACCOUNT = '0010388139';
const BCA_HOLDER = 'Agen AYA';

/** Catat kunjungan halaman toko untuk laporan analitik admin. */
function track_store_visit(string $pagePath = ''): void
{
    // Abaikan halaman admin dan permintaan non-GET agar statistik merekam kunjungan toko.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/')) return;

    try {
        if (empty($_SESSION['analytics_visitor_key'])) {
            $_SESSION['analytics_visitor_key'] = hash('sha256', session_id() . '|' . bin2hex(random_bytes(16)));
        }
        $path = $pagePath !== '' ? $pagePath : basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $stmt = db()->prepare('INSERT INTO analytics_visits (visitor_key, page_path) VALUES (?, ?)');
        $stmt->execute([$_SESSION['analytics_visitor_key'], substr($path, 0, 255)]);
    } catch (Throwable $e) {
        // Tracking tidak boleh mengganggu halaman toko jika tabel belum dipasang.
    }
}

function db(): PDO
{
static $pdo = null;

if ($pdo instanceof PDO) {
return $pdo;
}

$pdo = new PDO(
'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
DB_USER,
DB_PASS,
[
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
PDO::ATTR_EMULATE_PREPARES => false,
]
);

return $pdo;
}

function e(?string $v): string
{
return htmlspecialchars(
$v ?? '',
ENT_QUOTES,
'UTF-8'
);
}

/** Harga jual produk, menggunakan harga promo apabila nilainya valid. */
function product_price(array $product): float
{
    $normalPrice = (float) ($product['price'] ?? 0);
    $promoPrice = (float) ($product['promo_price'] ?? 0);

    if ($promoPrice > 0 && $promoPrice < $normalPrice) {
        return $promoPrice;
    }

    return $normalPrice;
}

function rupiah(float|int $v): string
{
return 'Rp ' . number_format(
(float) $v,
0,
',',
'.'
);
}

function base_url(string $path = ''): string
{
return rtrim(
dirname($_SERVER['SCRIPT_NAME'] ?? '/'),
'/\\'
) . (
$path
? '/' . ltrim($path, '/')
: ''
);
}

function redirect(string $url): never
{
header('Location: ' . $url);
exit;
}

function flash(string $type, string $message): void
{
$_SESSION['flash'] = [
'type' => $type,
'message' => $message,
];
}

function take_flash(): ?array
{
$f = $_SESSION['flash'] ?? null;

unset($_SESSION['flash']);

return $f;
}

function csrf_token(): string
{
if (empty($_SESSION['csrf'])) {
$_SESSION['csrf'] = bin2hex(
random_bytes(32)
);
}

return $_SESSION['csrf'];
}

function csrf_field(): string
{
return '<input type="hidden" name="csrf" value="' .
e(csrf_token()) .
'">';
}

function check_csrf(): void
{
if (
!hash_equals(
$_SESSION['csrf'] ?? '',
$_POST['csrf'] ?? ''
)
) {
http_response_code(419);
exit('Token keamanan tidak valid.');
}
}

function current_user(): ?array
{
return $_SESSION['user'] ?? null;
}

function login_user(array $user): void
{
session_regenerate_id(true);
unset($_SESSION['customer']);

$_SESSION['user'] = [
'id' => (int) $user['id'],
'name' => $user['name'],
'username' => $user['username'],
'role' => $user['role'],
];
}

function logout_user(): void
{
$_SESSION = [];

if (ini_get('session.use_cookies')) {
$p = session_get_cookie_params();

setcookie(
session_name(),
'',
time() - 42000,
$p['path'],
$p['domain'],
$p['secure'],
$p['httponly']
);
}

session_destroy();
}

function require_login(): array
{
$u = current_user();

if (!$u) {
redirect('../login.php');
}

return $u;
}

function require_admin(): array
{
$u = require_login();

if (!in_array(
$u['role'],
['Admin', 'Kasir'],
true
)) {
http_response_code(403);
exit('Akses ditolak.');
}

return $u;
}

function require_role(string $role): array
{
$u = require_login();

if ($u['role'] !== $role) {
http_response_code(403);
exit('Akses ditolak.');
}

return $u;
}

function current_customer(): ?array
{
return $_SESSION['customer'] ?? null;
}

function login_customer(array $customer): void
{
session_regenerate_id(true);
unset($_SESSION['user']);

$_SESSION['customer'] = [
'id' => (int) $customer['id'],
'name' => $customer['name'],
'email' => $customer['email'],
'username' => $customer['username'],
'phone' => $customer['phone'] ?? '',
'address' => $customer['address'] ?? '',
'profile_photo' => $customer['profile_photo'] ?? null,
'status' => $customer['status'],
];
}

function logout_customer(): void
{
unset($_SESSION['customer'], $_SESSION['user']);
}

function require_customer(string $loginUrl = 'login.php'): array
{
$customer = current_customer();

if (!$customer) {
flash(
'error',
'Silakan login atau daftar sebagai pelanggan terlebih dahulu untuk melanjutkan pembelian.'
);

redirect($loginUrl);
}

return $customer;
}

function customer_order_status(array $order): string
{
if ($order['payment_status'] !== 'Dibayar') {
return 'Belum Dibayar';
}

if ($order['order_status'] === 'Dibatalkan') {
return 'Dibatalkan';
}

if ($order['order_status'] === 'Selesai') {
return 'Selesai';
}

if ($order['delivery_method'] === 'pickup') {
return 'Pick Up';
}

if ($order['order_status'] === 'Diproses') {
return 'Dikirim';
}

return 'Diproses';
}

function cart_count(): int
{
return array_sum(
array_map(
'intval',
$_SESSION['cart'] ?? []
)
);
}

function normalize_phone(string $phone): string
{
return preg_replace(
'/[^0-9+]/',
'',
trim($phone)
);
}

function customer_phone(): string
{
return normalize_phone(
(string) (
$_SESSION['customer_phone']
?? $_COOKIE['aya_customer_phone']
?? ''
)
);
}

function remember_customer_phone(string $phone): void
{
$phone = normalize_phone($phone);

if ($phone !== '') {
$_SESSION['customer_phone'] = $phone;

setcookie(
'aya_customer_phone',
$phone,
[
'expires' => time() + 60 * 60 * 24 * 30,
'path' => '/',
'httponly' => true,
'samesite' => 'Lax',
]
);
}
}

function json_response(
array $data,
int $status = 200
): never {
http_response_code($status);

header(
'Content-Type: application/json; charset=utf-8'
);

echo json_encode(
$data,
JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

exit;
}

function upload_image(
array $file,
string $folder,
string $prefix
): ?string {
if (
($file['error'] ?? UPLOAD_ERR_NO_FILE)
=== UPLOAD_ERR_NO_FILE
) {
return null;
}

if ($file['error'] !== UPLOAD_ERR_OK) {
throw new RuntimeException(
'Upload gambar gagal.'
);
}

if ($file['size'] > 4 * 1024 * 1024) {
throw new RuntimeException(
'Ukuran gambar maksimal 4 MB.'
);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))
->file($file['tmp_name']);

$allowed = [
'image/jpeg' => 'jpg',
'image/png' => 'png',
'image/webp' => 'webp',
];

if (!isset($allowed[$mime])) {
throw new RuntimeException(
'Format gambar harus JPG, PNG, atau WEBP.'
);
}

$name = $prefix . '_' .
bin2hex(random_bytes(6)) .
'.' .
$allowed[$mime];

$root = dirname(__DIR__) .
'/uploads/' .
$folder;

if (!is_dir($root)) {
mkdir($root, 0775, true);
}

if (
!move_uploaded_file(
$file['tmp_name'],
$root . '/' . $name
)
) {
throw new RuntimeException(
'Gagal menyimpan gambar.'
);
}

return 'uploads/' . $folder . '/' . $name;
}


/**
 * Ambil nilai konfigurasi website yang disimpan oleh Admin.
 * Cache berlaku selama satu request agar query tidak berulang.
 */
function site_setting(string $key, string $default = ''): string
{
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        try {
            $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
            foreach ($rows as $row) {
                $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            // Tetap gunakan nilai default jika tabel pengaturan belum diimpor.
        }
    }

    $value = $settings[$key] ?? '';
    return $value !== '' ? $value : $default;
}
