<?php

require_once __DIR__ . '/../config/config.php';

$customer = require_customer();

$addressQuery = db()->prepare(
'SELECT * FROM customer_addresses WHERE customer_id=? ORDER BY is_default DESC, id DESC'
);
$addressQuery->execute([$customer['id']]);
$savedAddresses = $addressQuery->fetchAll();

$shippingOptions = db()->query(
'SELECT * FROM shipping_options WHERE active=1 ORDER BY id'
)->fetchAll();
$shippingFees = [];
foreach ($shippingOptions as $shippingOption) {
$shippingFees[$shippingOption['method']] = (float)$shippingOption['fee'];
}
$pickupFee = $shippingFees['pickup'] ?? 0;
$deliveryFee = $shippingFees['delivery'] ?? 0;
$shippingConfig = ['instant_base_fee'=>12000,'instant_included_km'=>2,'instant_per_km'=>2500,'instant_minimum_fee'=>12000,'instant_max_distance_km'=>15,'regular_base_fee'=>7000,'regular_included_km'=>3,'regular_per_km'=>1000,'regular_minimum_fee'=>7000,'regular_max_distance_km'=>20];
try { foreach (db()->query('SELECT setting_key,setting_value FROM shipping_settings')->fetchAll() as $setting) if(array_key_exists($setting['setting_key'],$shippingConfig)) $shippingConfig[$setting['setting_key']]=$setting['setting_value']; } catch(Throwable $e) {}
/*
|--------------------------------------------------------------------------
| Pastikan Keranjang Tidak Kosong
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['cart'])) {
flash('error', 'Keranjang masih kosong.');
redirect('produk.php');
}

/*
|--------------------------------------------------------------------------
| Ambil Data Keranjang
|--------------------------------------------------------------------------
*/

$cart = $_SESSION['cart'];

$in = implode(
',',
array_fill(0, count($cart), '?')
);

$stmt = db()->prepare(
"SELECT *
FROM products
WHERE id IN ($in)
AND status = 'Aktif'"
);

$stmt->execute(array_keys($cart));

$items = [];
$total = 0;

/*
|--------------------------------------------------------------------------
| Hitung Total Pesanan
|--------------------------------------------------------------------------
*/

foreach ($stmt as $product) {

$quantity = min(
(int) $cart[$product['id']],
(int) $product['stock']
);

// Lewati produk jika jumlahnya tidak tersedia
if ($quantity <= 0) {
continue;
}

$subtotal = $quantity * product_price($product);

$items[] = [
'p' => $product,
'q' => $quantity,
];

$total += $subtotal;
}

?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
        >
        <title>Checkout - Agen AYA</title>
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
        <main class="container">
            <!-- =====================================================
            HEADER CHECKOUT
            ====================================================== -->
            <div class="catalog-header">
                <span class="eyebrow">
                    PESANAN
                </span>
                <h1>
                    Checkout
                </h1>
                <p class="muted">
                    Lengkapi data pelanggan dan pilih pengantaran.
                </p>
            </div>
            <!-- =====================================================
            CHECKOUT LAYOUT
            ====================================================== -->
            <div class="checkout-layout">
                <!-- =================================================
                FORM DATA PELANGGAN
                ================================================== -->
                <form
                class="card"
                method="post"
                action="../api/order.php"
                >
                <!-- CSRF TOKEN -->
                <?= csrf_field() ?>
                <!-- Nama -->
                <div class="field">
                    <label for="customer_name">
                        Nama Lengkap
                    </label>
                    <input
                    type="text"
                    id="customer_name"
                    name="customer_name"
                    value="<?= e($customer['name']) ?>"
                    required
                    >
                </div>
                <!-- Nomor WhatsApp -->
                <div
                class="field"
                style="margin-top: 12px"
                >
                <label for="customer_phone">
                    Nomor WhatsApp
                </label>
                <input
                type="text"
                id="customer_phone"
                name="customer_phone"
                value="<?= e($customer['phone'] ?? '') ?>"
                required
                >
            </div>
            <!-- Alamat pengiriman -->
            <div class="field" style="margin-top: 12px">
                <label for="saved_address">Pilih Alamat Tersimpan</label>
                <select id="saved_address" name="saved_address_id">
                    <option value="">Isi alamat secara manual</option>
                    <?php foreach ($savedAddresses as $savedAddress): ?>
                    <option
                    value="<?= (int) $savedAddress['id'] ?>"
                    data-name="<?= e($savedAddress['recipient_name']) ?>"
                    data-phone="<?= e($savedAddress['phone']) ?>"
                    data-address="<?= e($savedAddress['address']) ?>"
                    >
                    <?= e($savedAddress['label']) ?>
                    <?= $savedAddress['is_default'] ? ' (Utama)' : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
            <small class="muted">Alamat dapat dikelola dari Profil Saya → Daftar Alamat.</small>
        </div>
        <div class="field" id="customerAddressField" style="margin-top: 12px">
            <label for="customer_address">Alamat Lengkap <span id="addressRequiredLabel">(wajib untuk pengantaran)</span></label>
            <textarea id="customer_address" name="customer_address" rows="4">
                <?= e($customer['address'] ?? '') ?>
            </textarea>
        </div>
        <section id="manualDeliveryPanel" class="checkout-map-panel" hidden>
            <div class="section-head"><div><h3>Perkiraan Jarak Pengiriman</h3><p class="muted">Masukkan perkiraan jarak dari Agen AYA ke alamat Anda. Ongkir dihitung dari tarif Admin dan dapat dikonfirmasi sebelum pesanan diproses.</p></div></div>
            <div class="field"><label for="manual_distance_km">Jarak (km)</label><input type="number" id="manual_distance_km" name="manual_distance_km" min="0.1" step="0.1" placeholder="Contoh: 4.5"><small class="muted">Jika tidak mengetahui jarak, masukkan perkiraan.</small></div>
            <div class="field"><label for="shipping_service">Jenis layanan</label><select id="shipping_service" name="shipping_service"><option value="regular">Reguler</option><option value="instant">Instant</option></select></div>
            <div class="delivery-estimate" id="deliveryEstimate" aria-live="polite"></div>
        </section>
        <!-- =================================================
        METODE PENGANTARAN
        ================================================== -->
        <h3>
            Pengantaran
        </h3>
        <!-- Pickup -->
        <label class="delivery-option">
            <input
            type="radio"
            name="delivery_method"
            value="pickup"
            data-fee="<?= e((string)$pickupFee) ?>"
            <?= isset($shippingFees['pickup']) ? 'checked' : 'disabled' ?>
            >
            <span>
                <b>
                    Ambil di Tempat
                </b>
                <small
                class="muted"
                style="display: block"
                >
                Ambil langsung di Agen AYA.
            </small>
        </span>
    </label>
    <!-- Delivery -->
    <label class="delivery-option">
        <input
        type="radio"
        name="delivery_method"
        value="delivery"
        data-fee="<?= e((string)$deliveryFee) ?>"
        data-active="<?= isset($shippingFees['delivery']) ? '1' : '0' ?>"
        <?= isset($shippingFees['delivery']) ? '' : 'disabled' ?>
        >
        <span>
            <b>
                Diantar ke Alamat (Instant / Reguler)
            </b>
            <small
            class="muted"
            style="display: block"
            >
            Pilih layanan Instant atau Reguler dan masukkan perkiraan jarak. Ongkir mengikuti pengaturan Admin.
        </small>
    </span>
</label>
<!-- Tombol -->
<button
type="submit"
class="btn btn-primary w-full"
style="margin-top: 16px"
>
Lanjut ke Pembayaran
</button>
</form>
<!-- =================================================
RINGKASAN PESANAN
================================================== -->
<aside class="summary">
    <h2>
        Pesanan
    </h2>
    <?php foreach ($items as $item): ?>
    <div class="summary-row">
        <span>
            <?= e($item['p']['name']) ?>
            ×
            <?= $item['q'] ?>
        </span>
        <b>
            <?= rupiah(
            product_price($item['p']) * $item['q']
            ) ?>
        </b>
    </div>
    <?php endforeach; ?>
    <div class="summary-row">
        <span id="shippingFeeLabel">Ongkos kirim (Ambil di Agen)</span>
        <b id="shippingFeeText">
            <?= rupiah($pickupFee) ?>
        </b>
    </div>
    <p class="muted shipping-note" id="shippingNote">Biaya pengiriman mengikuti metode yang dipilih.</p>
    <!-- Total -->
    <div class="summary-total">
        <span>
            Total
        </span>
        <b>
            <span id="checkoutGrandTotal" data-subtotal="<?= e((string)$total) ?>">
                <?= rupiah($total + $pickupFee) ?>
            </span>
        </b>
    </div>
</aside>
</div>
</main>
<?php include __DIR__ . '/../components/customer_footer.php'; ?>
<script>
    (function () {
        const selector = document.getElementById('saved_address');
        const address = document.getElementById('customer_address');
        const addressField = document.getElementById('customerAddressField');
        const requiredLabel = document.getElementById('addressRequiredLabel');
        const deliveryChoices = document.querySelectorAll('input[name="delivery_method"]');

        if (selector) {
            selector.addEventListener('change', function () {
                const option = this.options[this.selectedIndex];
                if (!this.value || !option) return;
                document.getElementById('customer_name').value = option.dataset.name || document.getElementById('customer_name').value;
                document.getElementById('customer_phone').value = option.dataset.phone || document.getElementById('customer_phone').value;
                address.value = option.dataset.address || '';
                // Alamat tersimpan digunakan tanpa peta; jarak pengiriman diisi manual pada checkout.
            });
        }

        function updateAddressRequirement() {
            const selected = document.querySelector('input[name="delivery_method"]:checked');
            const needsAddress = !!selected && selected.value === 'delivery';
            address.required = needsAddress;
            if (addressField) {
                addressField.hidden = !needsAddress;
                addressField.style.display = needsAddress ? 'flex' : 'none';
            }
            if (requiredLabel) requiredLabel.hidden = !needsAddress;
            if (!needsAddress) address.setCustomValidity('');
        }

        deliveryChoices.forEach(choice => choice.addEventListener('change', updateAddressRequirement));
        updateAddressRequirement();
    })();
</script>
<script>
(function(){
 const choices=document.querySelectorAll('input[name="delivery_method"]');
 const panel=document.getElementById('manualDeliveryPanel'),distanceInput=document.getElementById('manual_distance_km'),service=document.getElementById('shipping_service');
 const estimate=document.getElementById('deliveryEstimate'),feeText=document.getElementById('shippingFeeText'),feeLabel=document.getElementById('shippingFeeLabel'),note=document.getElementById('shippingNote'),total=document.getElementById('checkoutGrandTotal');
 const subtotal=Number(total.dataset.subtotal||0),pickup=Number(document.querySelector('input[value="pickup"]')?.dataset.fee||0);
 const cfg=<?= json_encode($shippingConfig) ?>;const money=n=>'Rp '+Math.round(n).toLocaleString('id-ID');
 function calc(){const isDelivery=document.querySelector('input[name="delivery_method"]:checked')?.value==='delivery';panel.hidden=!isDelivery;if(!isDelivery){feeText.textContent=money(pickup);feeLabel.textContent='Ongkos kirim (Ambil di Agen)';note.textContent='Tidak ada ongkir untuk pengambilan langsung.';total.textContent=money(subtotal+pickup);return;}
 const km=Number(distanceInput.value||0),type=service.value,base=Number(cfg[type+'_base_fee']||0),included=Number(cfg[type+'_included_km']||0),per=Number(cfg[type+'_per_km']||0),minimum=Number(cfg[type+'_minimum_fee']||0),max=Number(cfg[type+'_max_distance_km']||0);
 if(km<=0){feeText.textContent='Masukkan jarak';total.textContent=money(subtotal);estimate.innerHTML='<p class="delivery-warning">Masukkan jarak perkiraan untuk menghitung ongkir.</p>';note.textContent='Ongkir dihitung menggunakan jarak manual dan tarif Admin.';return;}
 if(max>0&&km>max){feeText.textContent='Di luar jangkauan';total.textContent=money(subtotal);estimate.innerHTML='<p class="delivery-warning">Jarak melampaui batas '+max+' km untuk layanan '+type+'. Pilih layanan lain atau Ambil di Agen.</p>';return;}
 const fee=Math.max(minimum,base+Math.ceil(Math.max(0,km-included))*per);feeText.textContent=money(fee);feeLabel.textContent='Ongkir ('+(type==='instant'?'Instant':'Reguler')+')';total.textContent=money(subtotal+fee);estimate.innerHTML='<p class="delivery-success">Estimasi ongkir <strong>'+money(fee)+'</strong> · '+km.toFixed(1)+' km · '+(type==='instant'?'Instant':'Reguler')+'.</p>';note.textContent='Perhitungan manual berdasarkan jarak yang dimasukkan. Admin dapat mengonfirmasi biaya.';
 }
 choices.forEach(c=>c.addEventListener('change',calc));distanceInput?.addEventListener('input',calc);service?.addEventListener('change',calc);calc();
 document.querySelector('form[action="../api/order.php"]')?.addEventListener('submit',e=>{if(document.querySelector('input[name="delivery_method"]:checked')?.value==='delivery'){const km=Number(distanceInput.value||0),max=Number(cfg[service.value+'_max_distance_km']||0);if(km<=0){e.preventDefault();alert('Masukkan perkiraan jarak pengiriman terlebih dahulu.');}else if(max>0&&km>max){e.preventDefault();alert('Jarak melebihi batas layanan '+service.value+' ('+max+' km). Pilih layanan lain atau Ambil di Agen.');}}});
})();
</script>
</body>
</html>
