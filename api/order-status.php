<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer('../customer/login.php');

$orderNumber = trim((string) ($_GET['order'] ?? ''));

if ($orderNumber === '') {
json_response(
[
'ok' => false,
'message' => 'Data pesanan tidak lengkap.',
],
400
);
}

$s = db()->prepare(
'SELECT
id,
order_number,
customer_name,
customer_phone,
payment_method,
payment_status,
order_status,
cancellation_status,
cancellation_reason,
delivery_method,
delivery_estimate,
subtotal,
discount,
coupon_code,
total,
updated_at,
created_at
FROM orders
WHERE order_number=?
AND customer_id=?
LIMIT 1'
);

$s->execute([
$orderNumber,
$customer['id'],
]);

$o = $s->fetch();

if (!$o) {
json_response(
[
'ok' => false,
'message' => 'Pesanan tidak ditemukan.',
],
404
);
}

$o['display_status'] = customer_order_status($o);

$shippingQuery = db()->prepare(
    'SELECT id, shipping_status, courier_name, courier_phone,
            estimated_arrival, admin_note
     FROM shipping_records
     WHERE order_id = ?
     LIMIT 1'
);
$shippingQuery->execute([(int) $o['id']]);
$shipping = $shippingQuery->fetch() ?: null;

$history = [];
if ($shipping) {
    $historyQuery = db()->prepare(
        'SELECT shipping_status, note, updated_by, created_at
         FROM shipping_tracking_history
         WHERE shipping_id = ?
         ORDER BY created_at DESC, id DESC'
    );
    $historyQuery->execute([(int) $shipping['id']]);
    $history = $historyQuery->fetchAll();
}


json_response([
'ok' => true,
'order' => $o,
'shipping' => $shipping,
'history' => $history,
]);
