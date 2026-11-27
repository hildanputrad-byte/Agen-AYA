<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Metode request tidak diizinkan.']);
}

$customer = current_customer();
if (!$customer) {
    respond(401, ['success' => false, 'message' => 'Silakan login kembali.']);
}

$csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '');
if ($csrf === '' || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    respond(419, ['success' => false, 'message' => 'Sesi keamanan berakhir. Muat ulang halaman.']);
}

if (MIDTRANS_SERVER_KEY === 'ISI_SERVER_KEY_SANDBOX_DI_SINI' || MIDTRANS_CLIENT_KEY === 'ISI_CLIENT_KEY_SANDBOX_DI_SINI') {
    respond(503, ['success' => false, 'message' => 'Isi Client Key dan Server Key Sandbox pada config/midtrans.php terlebih dahulu.']);
}

$orderId = (int) ($_POST['order_id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ? LIMIT 1');
$stmt->execute([$orderId, $customer['id']]);
$order = $stmt->fetch();

if (!$order) {
    respond(404, ['success' => false, 'message' => 'Pesanan tidak ditemukan.']);
}
if (($order['order_status'] ?? '') === 'Dibatalkan' || ($order['payment_status'] ?? '') === 'Dibatalkan') {
    respond(422, ['success' => false, 'message' => 'Pesanan yang dibatalkan tidak dapat dibayar.']);
}
if (($order['payment_status'] ?? '') === 'Dibayar') {
    respond(409, ['success' => false, 'message' => 'Pesanan ini sudah dibayar.']);
}

$midtransOrderId = 'AYA-' . $order['order_number'];
$amount = (int) round((float) $order['total']);
if ($amount < 1) {
    respond(422, ['success' => false, 'message' => 'Total transaksi tidak valid.']);
}

$payload = [
    'transaction_details' => [
        'order_id' => $midtransOrderId,
        'gross_amount' => $amount,
    ],
    'customer_details' => [
        'first_name' => (string) $order['customer_name'],
        'email' => (string) ($customer['email'] ?? ''),
        'phone' => (string) $order['customer_phone'],
    ],
    'item_details' => [[
        'id' => 'ORDER-' . $orderId,
        'price' => $amount,
        'quantity' => 1,
        'name' => 'Pesanan Agen AYA ' . $order['order_number'],
    ]],
];

$ch = curl_init(midtrans_api_base() . '/snap/v1/transactions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
    CURLOPT_USERPWD => MIDTRANS_SERVER_KEY . ':',
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 30,
]);
$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false || $httpCode < 200 || $httpCode >= 300) {
    error_log('Midtrans create transaction failed: HTTP ' . $httpCode . ' ' . $curlError . ' ' . (string) $response);
    respond(502, ['success' => false, 'message' => 'Midtrans gagal membuat transaksi. Periksa konfigurasi dan koneksi server lokal.']);
}

$result = json_decode($response, true);
if (empty($result['token'])) {
    error_log('Midtrans response invalid: ' . (string) $response);
    respond(502, ['success' => false, 'message' => 'Token pembayaran tidak diterima dari Midtrans.']);
}

$update = $pdo->prepare("UPDATE orders
    SET midtrans_order_id = ?, midtrans_token = ?, payment_method = 'Midtrans Snap', payment_status = 'Menunggu Pembayaran'
    WHERE id = ? AND customer_id = ?");
$update->execute([$midtransOrderId, $result['token'], $orderId, $customer['id']]);

respond(200, ['success' => true, 'token' => $result['token'], 'client_key' => MIDTRANS_CLIENT_KEY]);
