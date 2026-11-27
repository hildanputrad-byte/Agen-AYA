<?php

$page_title = 'Laporan Pengeluaran Supplier';
require_once __DIR__ . '/../config/config.php';
$u = require_role('Admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM supplier_expenses WHERE id = ?');
        $stmt->execute([$id]);

        flash('success', 'Catatan pengeluaran dihapus.');
        redirect('pengeluaran.php');
    }

    $date = $_POST['expense_date'] ?? date('Y-m-d');
    $supplier = trim($_POST['supplier_name'] ?? '');
    $productName = trim($_POST['product_name'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0) ?: null;
    $quantity = (float) ($_POST['quantity'] ?? 0);
    $unit = trim($_POST['unit'] ?? 'pcs');
    $unitPrice = (float) ($_POST['unit_price'] ?? 0);
    $method = trim($_POST['payment_method'] ?? 'Tunai');
    $invoice = trim($_POST['invoice_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        && checkdate(
            (int) substr($date, 5, 2),
            (int) substr($date, 8, 2),
            (int) substr($date, 0, 4)
        );

    if (
        !$validDate
        || $supplier === ''
        || $productName === ''
        || $quantity <= 0
        || $unitPrice < 0
    ) {
        flash('error', 'Lengkapi tanggal, supplier, produk, jumlah, dan harga beli dengan benar.');
        redirect('pengeluaran.php');
    }

    $total = $quantity * $unitPrice;
    $stmt = $pdo->prepare(
        'INSERT INTO supplier_expenses (
            expense_date,
            supplier_name,
            product_id,
            product_name,
            quantity,
            unit,
            unit_price,
            total,
            payment_method,
            invoice_number,
            notes,
            created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $date,
        $supplier,
        $productId,
        $productName,
        $quantity,
        $unit,
        $unitPrice,
        $total,
        $method,
        $invoice ?: null,
        $notes ?: null,
        (int) $u['id'],
    ]);

    flash('success', 'Pengeluaran pembelian supplier berhasil dicatat. Stok tidak diubah otomatis.');
    redirect('pengeluaran.php');
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = date('Y-m-d');
}

if ($from > $to) {
    [$from, $to] = [$to, $from];
}

if (isset($_GET['export'])) {
    $stmt = $pdo->prepare(
        'SELECT expense_date, supplier_name, product_name, quantity, unit,
                unit_price, total, payment_method, invoice_number, notes
         FROM supplier_expenses
         WHERE expense_date BETWEEN ? AND ?
         ORDER BY expense_date DESC, id DESC'
    );
    $stmt->execute([$from, $to]);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-pengeluaran-aya-' . $from . '-' . $to . '.csv"');

    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv(
        $output,
        ['Tanggal', 'Supplier', 'Produk', 'Jumlah', 'Satuan', 'Harga Beli', 'Total', 'Metode Pembayaran', 'No Nota', 'Catatan'],
        ';'
    );

    foreach ($stmt as $row) {
        foreach ($row as $key => $value) {
            if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
                $row[$key] = "'" . $value;
            }
        }

        fputcsv($output, $row, ';');
    }

    fclose($output);
    exit;
}

$summaryStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(total), 0) total_expense,
            COUNT(*) transactions,
            COALESCE(SUM(quantity), 0) quantity
     FROM supplier_expenses
     WHERE expense_date BETWEEN ? AND ?'
);
$summaryStmt->execute([$from, $to]);
$stats = $summaryStmt->fetch();

$salesStmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) sales FROM orders WHERE payment_status='Dibayar' AND order_status<>'Dibatalkan' AND DATE(created_at) BETWEEN ? AND ?");
$salesStmt->execute([$from,$to]);
$salesAmount=(float)$salesStmt->fetchColumn();
$expenseAmount=(float)$stats['total_expense'];
$profitEstimate=$salesAmount-$expenseAmount;

$recordsStmt = $pdo->prepare(
    'SELECT se.*, u.name admin_name
     FROM supplier_expenses se
     LEFT JOIN users u ON u.id = se.created_by
     WHERE se.expense_date BETWEEN ? AND ?
     ORDER BY se.expense_date DESC, se.id DESC'
);
$recordsStmt->execute([$from, $to]);
$records = $recordsStmt->fetchAll();
$products = $pdo->query('SELECT id, name, unit FROM products ORDER BY name')->fetchAll();

// Template dimuat setelah POST dan export selesai, agar header redirect/download tetap valid.
require '_head.php';
?>

<div class="admin-top">
    <div>
        <span class="eyebrow">KEUANGAN &amp; PEMBELIAN</span>
        <h1>Laporan Pengeluaran</h1>
        <p class="muted">Catat pembelian barang dari supplier untuk memantau biaya operasional dan pengadaan.</p>
    </div>
    <a class="btn btn-outline" href="pengeluaran.php?from=<?= e($from) ?>&amp;to=<?= e($to) ?>&amp;export=1">
        Export Excel / CSV
    </a>
</div>

<form class="admin-card filterbar" method="get">
    <div class="field">
        <label for="from">Mulai</label>
        <input id="from" type="date" name="from" value="<?= e($from) ?>">
    </div>
    <div class="field">
        <label for="to">Sampai</label>
        <input id="to" type="date" name="to" value="<?= e($to) ?>">
    </div>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <a class="btn btn-outline" href="pengeluaran.php">Reset</a>
</form>

<div class="admin-grid">
    <div class="stat">
        <span>Total Pengeluaran</span>
        <strong><?= rupiah((float) $stats['total_expense']) ?></strong>
        <small>Periode <?= e(date('d/m/Y', strtotime($from))) ?> – <?= e(date('d/m/Y', strtotime($to))) ?></small>
    </div>
    <div class="stat">
        <span>Transaksi Pembelian</span>
        <strong><?= number_format((int) $stats['transactions'], 0, ',', '.') ?></strong>
        <small>Catatan pengeluaran supplier</small>
    </div>
    <div class="stat">
        <span>Total Kuantitas</span>
        <strong><?= number_format((float) $stats['quantity'], 2, ',', '.') ?></strong>
        <small>Jumlah produk yang dicatat</small>
    </div>
    <div class="stat"><span>Penjualan Dibayar</span><strong><?= rupiah($salesAmount) ?></strong><small>Subtotal produk, transaksi dibayar</small></div>
    <div class="stat"><span>Estimasi Selisih Penjualan - Pembelian</span><strong style="color:<?= $profitEstimate>=0?'var(--success)':'var(--danger)' ?>"><?= rupiah($profitEstimate) ?></strong><small>Belum termasuk biaya operasional lain dan bukan laba bersih akuntansi</small></div>
</div>

<section class="admin-card">
    <div class="section-head">
        <div>
            <h2>Tambah Pembelian Supplier</h2>
            <p class="muted">Pencatatan pengeluaran tidak otomatis mengubah stok. Stok masuk dicatat pada menu Manajemen Stok.</p>
        </div>
    </div>

    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">

        <div class="field">
            <label for="expense_date">Tanggal Pembelian</label>
            <input id="expense_date" type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="field">
            <label for="supplier_name">Supplier</label>
            <input id="supplier_name" name="supplier_name" placeholder="Nama supplier / toko grosir" required>
        </div>
        <div class="field">
            <label for="expenseProduct">Produk (opsional pilih produk terdaftar)</label>
            <select id="expenseProduct" name="product_id">
                <option value="">Produk belum dipilih</option>
                <?php foreach ($products as $product): ?>
                    <option
                        value="<?= (int) $product['id'] ?>"
                        data-name="<?= e($product['name']) ?>"
                        data-unit="<?= e($product['unit']) ?>"
                    >
                        <?= e($product['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="expenseProductName">Nama Produk Dibeli</label>
            <input id="expenseProductName" name="product_name" required placeholder="Nama produk">
        </div>
        <div class="field">
            <label for="expenseQuantity">Jumlah</label>
            <input id="expenseQuantity" name="quantity" type="number" min="0.01" step="0.01" required>
        </div>
        <div class="field">
            <label for="expenseUnit">Satuan</label>
            <input id="expenseUnit" name="unit" value="pcs" required>
        </div>
        <div class="field">
            <label for="expenseUnitPrice">Harga Beli per Satuan (Rp)</label>
            <input id="expenseUnitPrice" name="unit_price" type="number" min="0" step="1" required>
        </div>
        <div class="field">
            <label for="expenseTotal">Total Pengeluaran</label>
            <input id="expenseTotal" value="Rp 0" readonly>
        </div>
        <div class="field">
            <label for="payment_method">Metode Pembayaran</label>
            <select id="payment_method" name="payment_method">
                <option>Tunai</option>
                <option>Transfer</option>
                <option>QRIS</option>
                <option>Tempo / Hutang</option>
                <option>Lainnya</option>
            </select>
        </div>
        <div class="field">
            <label for="invoice_number">Nomor Nota (opsional)</label>
            <input id="invoice_number" name="invoice_number">
        </div>
        <div class="field full">
            <label for="notes">Catatan</label>
            <textarea id="notes" name="notes" rows="2" placeholder="Keterangan pembelian, jatuh tempo, dan lain-lain."></textarea>
        </div>
        <div class="field full">
            <button class="btn btn-primary" type="submit">Simpan Pengeluaran</button>
        </div>
    </form>
</section>

<section class="admin-card">
    <div class="section-head">
        <div>
            <h2>Riwayat Pengeluaran Supplier</h2>
            <p class="muted">Daftar transaksi pembelian pada rentang tanggal terpilih.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Total</th>
                    <th>Pembayaran / Nota</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?= e(date('d/m/Y', strtotime($record['expense_date']))) ?></td>
                        <td><strong><?= e($record['supplier_name']) ?></strong></td>
                        <td><?= e($record['product_name']) ?></td>
                        <td><?= e(number_format((float) $record['quantity'], 2, ',', '.')) ?> <?= e($record['unit']) ?></td>
                        <td><?= rupiah((float) $record['unit_price']) ?></td>
                        <td><strong><?= rupiah((float) $record['total']) ?></strong></td>
                        <td>
                            <?= e($record['payment_method']) ?><br>
                            <small><?= e($record['invoice_number'] ?: '-') ?></small>
                        </td>
                        <td><?= e($record['notes'] ?: '-') ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Hapus catatan ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$records): ?>
                    <tr>
                        <td colspan="9" class="muted">Belum ada data pengeluaran pada periode ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
    (function () {
        const quantity = document.getElementById('expenseQuantity');
        const price = document.getElementById('expenseUnitPrice');
        const total = document.getElementById('expenseTotal');
        const productSelect = document.getElementById('expenseProduct');
        const productName = document.getElementById('expenseProductName');
        const unit = document.getElementById('expenseUnit');

        function calculateTotal() {
            const amount = Number(quantity.value || 0) * Number(price.value || 0);
            total.value = 'Rp ' + Math.round(amount).toLocaleString('id-ID');
        }

        quantity.addEventListener('input', calculateTotal);
        price.addEventListener('input', calculateTotal);

        productSelect.addEventListener('change', function () {
            const selected = productSelect.options[productSelect.selectedIndex];

            if (selected.value) {
                productName.value = selected.dataset.name || '';
                unit.value = selected.dataset.unit || 'pcs';
            }
        });
    })();
</script>

<?php require '_foot.php'; ?>
