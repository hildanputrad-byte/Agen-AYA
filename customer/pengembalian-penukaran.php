<?php
require_once __DIR__ . '/../config/config.php';

$customer = require_customer('login.php');
$pdo = db();

// Mengambil daftar pesanan yang sudah selesai
// dan belum pernah diajukan pengembalian atau penukaran.
$ordersStmt = $pdo->prepare("
    SELECT
        o.id,
        o.order_number,
        o.created_at,
        o.total
    FROM orders o
    WHERE o.customer_id = ?
      AND o.order_status = 'Selesai'
      AND NOT EXISTS (
          SELECT 1
          FROM return_exchange_requests r
          WHERE r.order_id = o.id
      )
    ORDER BY o.created_at DESC
");

$ordersStmt->execute([$customer['id']]);
$eligibleOrders = $ordersStmt->fetchAll();

// Mengambil riwayat pengajuan pelanggan
$historyStmt = $pdo->prepare("
    SELECT
        r.*,
        o.order_number
    FROM return_exchange_requests r
    JOIN orders o ON o.id = r.order_id
    WHERE o.customer_id = ?
    ORDER BY r.created_at DESC
");

$historyStmt->execute([$customer['id']]);
$requests = $historyStmt->fetchAll();

$flash = take_flash();
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pengembalian & Penukaran - Agen AYA</title>

    <link
        rel="stylesheet"
        href="../assets/css/app.css?v=aya-mobile-fix-20261126"
    >
<?php if (site_setting('favicon_path') !== ''): ?>
<link rel="icon" href="../<?= e(site_setting('favicon_path')) ?>">
<?php endif; ?>
</head>

<body>

<?php include __DIR__ . '/../components/customer_nav.php'; ?>

<main class="container section">

    <div class="catalog-header">
        <span class="eyebrow">LAYANAN PELANGGAN</span>

        <h1>Pengembalian & Penukaran Barang</h1>

        <p class="muted">
            Ajukan pengembalian atau penukaran untuk pesanan
            yang sudah selesai, lalu pantau status pengajuan
            di halaman ini.
        </p>
    </div>

    <?php if ($flash): ?>
        <div class="flash <?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>


    <!-- FORM PENGAJUAN -->
    <section class="card" style="margin-bottom:22px">

        <h2>Buat Pengajuan</h2>

        <?php if (!$eligibleOrders): ?>

            <p class="muted">
                Belum ada pesanan selesai yang dapat diajukan.
                Setiap pesanan hanya dapat memiliki satu pengajuan
                pengembalian atau penukaran.
            </p>

        <?php else: ?>

            <form
                method="post"
                action="../Api/return-exchange.php"
                class="form-grid"
                enctype="multipart/form-data"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="action"
                    value="create_return_exchange"
                >


                <!-- PILIH PESANAN -->
                <div class="field full">

                    <label for="order_id">
                        Pilih Pesanan
                    </label>

                    <select
                        id="order_id"
                        name="order_id"
                        required
                    >

                        <option value="">
                            Pilih pesanan selesai
                        </option>

                        <?php foreach ($eligibleOrders as $order): ?>

                            <option value="<?= (int) $order['id'] ?>">

                                <?= e($order['order_number']) ?>

                                ·

                                <?= e(date(
                                    'd/m/Y',
                                    strtotime($order['created_at'])
                                )) ?>

                                ·

                                <?= rupiah((float) $order['total']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- JENIS PENGAJUAN -->
                <div class="field full">

                    <label for="jenis">
                        Jenis Pengajuan
                    </label>

                    <select
                        id="jenis"
                        name="jenis"
                        required
                    >

                        <option value="">
                            Pilih jenis pengajuan
                        </option>

                        <option value="Pengembalian">
                            Pengembalian Barang
                        </option>

                        <option value="Penukaran">
                            Penukaran Barang
                        </option>

                    </select>

                    <small class="muted">
                        Pilih pengembalian jika ingin mengembalikan
                        barang, atau penukaran jika ingin mengganti barang.
                    </small>

                </div>


                <!-- ALASAN -->
                <div class="field full">

                    <label for="alasan">
                        Alasan Pengembalian / Penukaran
                    </label>

                    <textarea
                        id="alasan"
                        name="alasan"
                        rows="4"
                        maxlength="2000"
                        required
                        placeholder="Jelaskan alasan pengajuan secara lengkap..."
                    ></textarea>

                </div>


                <!-- PRODUK PENGGANTI -->
                <div
                    class="field full"
                    id="replacement-field"
                    hidden
                >

                    <label for="produk_pengganti">
                        Produk Pengganti yang Diinginkan
                    </label>

                    <input
                        id="produk_pengganti"
                        name="produk_pengganti"
                        maxlength="255"
                        placeholder="Tuliskan nama atau varian produk pengganti"
                    >

                </div>


                <!-- UPLOAD FOTO BUKTI -->
                <div class="field full">

                    <label for="bukti_foto">
                        Foto Bukti Barang Rusak / Tidak Berfungsi
                    </label>

                    <input
                        type="file"
                        id="bukti_foto"
                        name="bukti_foto"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                    >

                    <small class="muted">
                        Silakan unggah foto kondisi barang sebagai
                        bukti pengajuan pengembalian atau penukaran.
                        Format yang diperbolehkan JPG, JPEG, PNG,
                        atau WEBP. Ukuran maksimal 5 MB.
                    </small>

                    <div
                        id="preview-container"
                        style="display:none; margin-top:12px"
                    >

                        <p class="muted">
                            Preview foto:
                        </p>

                        <img
                            id="preview-foto"
                            src=""
                            alt="Preview foto bukti"
                            style="
                                max-width:220px;
                                max-height:220px;
                                object-fit:contain;
                                border-radius:10px;
                                border:1px solid #ddd;
                            "
                        >

                    </div>

                </div>


                <!-- CATATAN TAMBAHAN -->
                <div class="field full">

                    <label for="bukti_catatan">
                        Bukti / Catatan Tambahan (Opsional)
                    </label>

                    <textarea
                        id="bukti_catatan"
                        name="bukti_catatan"
                        rows="3"
                        maxlength="2000"
                        placeholder="Tuliskan informasi tambahan mengenai kondisi barang..."
                    ></textarea>

                </div>


                <!-- TOMBOL KIRIM -->
                <div class="actions full">

                    <button
                        class="btn btn-primary"
                        type="submit"
                    >
                        Kirim Pengajuan
                    </button>

                </div>

            </form>

        <?php endif; ?>

    </section>


    <!-- RIWAYAT PENGAJUAN -->
    <section class="card">

        <div class="section-head">

            <div>

                <h2>Riwayat Pengajuan Saya</h2>

                <p class="muted">
                    Lihat status dan catatan dari admin.
                </p>

            </div>

        </div>


        <?php if (!$requests): ?>

            <div class="empty">
                Belum ada pengajuan pengembalian atau penukaran.
            </div>

        <?php else: ?>

            <div class="table-wrap">

                <table class="table">

                    <thead>

                        <tr>
                            <th>ID / Pesanan</th>
                            <th>Jenis</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Catatan Admin</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($requests as $r): ?>

                            <tr>

                                <td>
                                    #<?= (int) $r['id'] ?>

                                    <br>

                                    <small>
                                        <?= e($r['order_number']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= e($r['jenis']) ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd/m/Y H:i',
                                        strtotime($r['created_at'])
                                    )) ?>
                                </td>

                                <td>
                                    <span class="status-pill">
                                        <?= e($r['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(
                                        $r['admin_note'] ?: 'Belum ada catatan'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <p style="margin-top:16px">

        <a
            class="btn btn-outline"
            href="layanan.php"
        >
            Kembali ke Layanan Saya
        </a>

    </p>

</main>


<script>
const typeSelect = document.getElementById('jenis');

const replacementField =
    document.getElementById('replacement-field');

const replacementInput =
    document.getElementById('produk_pengganti');

function updateReplacementField() {

    const exchange = typeSelect.value === 'Penukaran';

    replacementField.hidden = !exchange;

    replacementInput.required = exchange;
}

if (typeSelect) {
    typeSelect.addEventListener(
        'change',
        updateReplacementField
    );
    updateReplacementField();
}

// Preview foto sebelum dikirim
const fotoInput = document.getElementById('bukti_foto');
const previewContainer =
    document.getElementById('preview-container');
const previewFoto =
    document.getElementById('preview-foto');
if (fotoInput) {
    fotoInput.addEventListener('change', function () {
        const file = this.files[0];
        previewContainer.style.display = 'none';
        previewFoto.removeAttribute('src');
        if (!file) {
            return;
        }
        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];
        const maxSize = 5 * 1024 * 1024;
        if (!allowedTypes.includes(file.type)) {
            alert(
                'Format foto harus JPG, PNG, atau WEBP.'
            );
            this.value = '';
            return;
        }
        if (file.size > maxSize) {
            alert(
                'Ukuran foto maksimal adalah 5 MB.'
            );
            this.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (event) {
            previewFoto.src = event.target.result;
            previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
}
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>