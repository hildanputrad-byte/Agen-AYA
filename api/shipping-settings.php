<?php
require_once __DIR__ . '/../config/config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin/pengiriman.php');
check_csrf();
$pdo = db();
$keys = ['instant_base_fee','instant_included_km','instant_per_km','instant_minimum_fee','instant_max_distance_km','regular_base_fee','regular_included_km','regular_per_km','regular_minimum_fee','regular_max_distance_km'];
$values = [];
foreach ($keys as $key) {
    $value = trim((string)($_POST[$key] ?? ''));
    if ($value === '' || !is_numeric($value) || (float)$value < 0) { flash('error','Semua tarif dan jarak harus berupa angka nol atau lebih.'); redirect('../admin/pengiriman.php'); }
    $values[$key] = $value;
}
$save = $pdo->prepare('INSERT INTO shipping_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
foreach($values as $key=>$value) $save->execute([$key,$value]);
if ((float)$values['instant_max_distance_km'] < (float)$values['instant_included_km'] || (float)$values['regular_max_distance_km'] < (float)$values['regular_included_km']) { flash('error','Batas jarak maksimum harus sama dengan atau lebih besar dari jarak tarif dasar.'); redirect('../admin/pengiriman.php'); }
// Simpan tarif pickup dan status metode delivery.
$pickupFee = max(0,(float)($_POST['pickup_fee']??0));
$pdo->prepare('UPDATE shipping_options SET fee=?,active=? WHERE method=?')->execute([$pickupFee,(int)($_POST['pickup_active']??1),'pickup']);
$pdo->prepare('UPDATE shipping_options SET active=? WHERE method=?')->execute([(int)($_POST['delivery_active']??1),'delivery']);
flash('success','Pengaturan ongkir manual berhasil disimpan.');
redirect('../admin/pengiriman.php');
