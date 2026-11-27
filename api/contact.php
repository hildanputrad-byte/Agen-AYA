<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../customer/kontak.php');
}

check_csrf();

$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
$customer = current_customer();

try {
    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        throw new RuntimeException('Semua kolom wajib diisi.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Format email tidak valid.');
    }

    if (
        mb_strlen($name) > 120
        || mb_strlen($email) > 160
        || mb_strlen($subject) > 180
        || mb_strlen($message) > 5000
    ) {
        throw new RuntimeException('Ada isian yang melebihi batas karakter.');
    }

    $statement = db()->prepare(
        'INSERT INTO contact_messages
            (customer_id, name, email, subject, message)
         VALUES (?, ?, ?, ?, ?)'
    );

    $statement->execute([
        $customer['id'] ?? null,
        $name,
        $email,
        $subject,
        $message,
    ]);

    flash('success', 'Pesan berhasil dikirim. Terima kasih telah menghubungi Agen AYA.');
} catch (Throwable $error) {
    flash('error', $error->getMessage());
}

redirect('../customer/kontak.php');
