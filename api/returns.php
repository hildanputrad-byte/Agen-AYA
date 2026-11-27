<?php
require_once __DIR__.'/../config/config.php'; require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('../admin/pengembalian.php');} check_csrf();
$id=(int)($_POST['id']??0); $status=(string)($_POST['status']??'');
if(!in_array($status,['Diajukan','Diproses','Disetujui','Ditolak','Selesai'],true)){flash('error','Status tidak valid.');redirect('../admin/pengembalian.php');}
$s=db()->prepare('UPDATE return_exchanges SET status=?,admin_note=? WHERE id=?');
$s->execute([$status,trim((string)($_POST['admin_note']??'')),$id]);
flash('success','Status pengembalian/penukaran diperbarui.'); redirect('../admin/pengembalian.php');