<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid JSON']);
    exit;
}

$orderId = (string) ($input['order_id'] ?? '');
$statusCode = (string) ($input['status_code'] ?? '');
$grossAmount = (string) ($input['gross_amount'] ?? '');
$signature = (string) ($input['signature_key'] ?? '');
$expected = hash('sha512', $orderId . $statusCode . $grossAmount . MIDTRANS_SERVER_KEY);

if ($orderId === '' || $signature === '' || !hash_equals($expected, $signature)) {
    http_response_code(403);
    echo json_encode(['message' => 'Invalid signature']);
    exit;
}

$transactionStatus = (string) ($input['transaction_status'] ?? '');
$fraudStatus = (string) ($input['fraud_status'] ?? '');
$paymentType = (string) ($input['payment_type'] ?? '');

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, total, payment_status FROM orders WHERE midtrans_order_id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        http_response_code(404);
        echo json_encode(['message' => 'Order not found']);
        exit;
    }

    if (abs((float) $grossAmount - (float) $order['total']) > 0.01) {
        http_response_code(422);
        echo json_encode(['message' => 'Amount mismatch']);
        exit;
    }

    $paymentStatus = 'Menunggu Pembayaran';
    if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
        $paymentStatus = 'Dibayar';
    } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
        $paymentStatus = 'Dibatalkan';
    }

    $update = $pdo->prepare('UPDATE orders SET payment_status = ?, midtrans_transaction_status = ?, midtrans_payment_type = ?, midtrans_fraud_status = ? WHERE id = ?');
    $update->execute([$paymentStatus, $transactionStatus, $paymentType, $fraudStatus, $order['id']]);

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    error_log('Midtrans notification error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['message' => 'Internal server error']);
}
