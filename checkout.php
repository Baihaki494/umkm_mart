
<?php
session_start();
require_once 'config/database.php';

// Checkout wajib login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$error = "";
$success = false;
$order_id = null;

// Memastikan keranjang tersedia
if (empty($_SESSION['cart'])) {
    header("Location: keranjang.php");
    exit;
}

// Mengambil data pelanggan
$stmt = $conn->prepare("
    SELECT nama, email FROM users WHERE id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Fungsi mengambil ulang produk dan menghitung total
function getCheckoutProducts($conn, $cart) {
    if (empty($cart)) {
        return [[], 0];
    }

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $conn->prepare("
        SELECT * FROM products
        WHERE id IN ($placeholders)
        ORDER BY nama_produk ASC
    ");

    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    $total = 0;

    foreach ($products as $product) {
        $id = (int) $product['id'];
        $jumlah = (int) ($cart[$id] ?? 0);

        if ($jumlah <= 0) {
            continue;
        }

        $subtotal = (float) $product['harga'] * $jumlah;

        $product['jumlah'] = $jumlah;
        $product['subtotal'] = $subtotal;

        $items[] = $product;
        $total += $subtotal;
    }

    return [$items, $total];
}

[$products, $total] = getCheckoutProducts($conn, $_SESSION['cart']);

// Memproses checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {

    $nama_penerima = trim($_POST['nama_penerima'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $metode = $_POST['metode'] ?? '';

    $metode_valid = ['Transfer Bank', 'E-Wallet', 'COD'];

    if (
        $nama_penerima === '' ||
        $alamat === '' ||
        $no_hp === '' ||
        !preg_match('/^[0-9+\-\s]{8,20}$/', $no_hp) ||
        !in_array($metode, $metode_valid, true)
    ) {
        $error = "Periksa kembali data penerima dan metode pembayaran.";
    } else {
        try {
            $conn->beginTransaction();

            // Ambil ulang harga dan stok dari database
            [$products, $total] = getCheckoutProducts(
                $conn,
                $_SESSION['cart']
            );

            if (empty($products)) {
                throw new Exception("Keranjang belanja kosong.");
            }

            // Periksa stok dan kunci data produk
            $lock = $conn->prepare("
                SELECT stok FROM products
                WHERE id = ?
                FOR UPDATE
            ");

            foreach ($products as $product) {
                $lock->execute([$product['id']]);
                $current = $lock->fetch(PDO::FETCH_ASSOC);

                if (!$current || $product['jumlah'] > $current['stok']) {
                    throw new Exception(
                        "Stok produk " . $product['nama_produk'] .
                        " tidak mencukupi."
                    );
                }
            }

            // Simpan pesanan
            $stmt = $conn->prepare("
                INSERT INTO orders (user_id, total_harga, status)
                VALUES (?, ?, 'Menunggu')
            ");

            $stmt->execute([$user_id, $total]);

            $order_id = $conn->lastInsertId();

            // Simpan detail produk
            $detail_stmt = $conn->prepare("
                INSERT INTO order_details
                (order_id, product_id, jumlah, harga)
                VALUES (?, ?, ?, ?)
            ");

            // Kurangi stok produk
            $stock_stmt = $conn->prepare("
                UPDATE products
                SET stok = stok - ?
                WHERE id = ? AND stok >= ?
            ");

            foreach ($products as $product) {

                $detail_stmt->execute([
                    $order_id,
                    $product['id'],
                    $product['jumlah'],
                    $product['harga']
                ]);

                $stock_stmt->execute([
                    $product['jumlah'],
                    $product['id'],
                    $product['jumlah']
                ]);

                if ($stock_stmt->rowCount() !== 1) {
                    throw new Exception(
                        "Gagal memperbarui stok produk."
                    );
                }
            }

            $conn->commit();

            // Kosongkan keranjang setelah transaksi berhasil
            unset($_SESSION['cart']);

            $_SESSION['checkout_success'] = [
                'order_id' => $order_id,
                'total' => $total,
                'metode' => $metode,
                'nama' => $nama_penerima,
                'alamat' => $alamat,
                'no_hp' => $no_hp
            ];

            header("Location: checkout.php?success=1");
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e instanceof PDOException
                ? "Transaksi gagal disimpan. Silakan coba kembali."
                : $e->getMessage();
        }
    }
}

// Menampilkan halaman sukses
if (isset($_GET['success']) && isset($_SESSION['checkout_success'])) {
    $success = true;
    $order = $_SESSION['checkout_success'];
}

// Mengambil ulang isi keranjang jika belum berhasil
if (!$success && !empty($_SESSION['cart'])) {
    [$products, $total] = getCheckoutProducts(
        $conn,
        $_SESSION['cart']
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | UMKM Mart</title>

    <style>
        
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #F8FAFC;
    color: #1E293B;
}

.navbar {
    background: #FFFFFF;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.logo {
    color: #166534;
    font-size: 23px;
    font-weight: bold;
    text-decoration: none;
}

.nav-links {
    display: flex;
    gap: 25px;
}

.nav-links a {
    color: #334155;
    text-decoration: none;
    font-size: 14px;
    transition: 0.2s;
}

.nav-links a:hover {
    color: #16A34A;
}

.container {
    max-width: 1100px;
    margin: auto;
    padding: 40px 25px;
}

.page-header {
    margin-bottom: 25px;
}

.page-header h1 {
    font-size: 27px;
    margin-bottom: 8px;
    color: #1E293B;
}

.page-header p {
    color: #64748B;
    font-size: 14px;
}

.checkout-layout {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 25px;
    align-items: start;
}

.form-card,
.summary-card {
    background: #FFFFFF;
    padding: 27px;
    border-radius: 12px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 3px 12px rgba(0,0,0,0.03);
}

.form-card h2,
.summary-card h2 {
    font-size: 19px;
    margin-bottom: 22px;
    color: #1E293B;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 9px;
    color: #334155;
}

input,
textarea,
select {
    width: 100%;
    padding: 13px;
    border: 1px solid #CBD5E1;
    border-radius: 7px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    background: #FFFFFF;
    color: #1E293B;
    transition: 0.2s;
}

input:focus,
textarea:focus,
select:focus {
    outline: none;
    border-color: #16A34A;
    box-shadow: 0 0 0 3px rgba(22,163,74,0.1);
}

textarea {
    min-height: 110px;
    resize: vertical;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #E2E8F0;
    font-size: 13px;
}

.summary-item span:first-child {
    color: #64748B;
    line-height: 1.6;
}

.summary-item strong {
    color: #334155;
    white-space: nowrap;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #E2E8F0;
    font-weight: bold;
}

.summary-total strong {
    color: #166534;
    font-size: 19px;
}

.checkout-button {
    width: 100%;
    padding: 14px;
    background: #16A34A;
    color: #FFFFFF;
    border: none;
    border-radius: 7px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 22px;
    transition: 0.2s;
}

.checkout-button:hover {
    background: #15803D;
}

.back-link {
    display: block;
    text-align: center;
    color: #166534;
    text-decoration: none;
    font-size: 13px;
    margin-top: 17px;
}

.back-link:hover {
    color: #16A34A;
}

.alert {
    padding: 14px;
    background: #FEE2E2;
    color: #991B1B;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
    border: 1px solid #FECACA;
}

.success-card {
    background: #FFFFFF;
    max-width: 600px;
    margin: 30px auto;
    padding: 40px;
    border-radius: 12px;
    text-align: center;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
}

.success-icon {
    width: 65px;
    height: 65px;
    background: #DCFCE7;
    color: #166534;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 30px;
}

.success-card h2 {
    margin-bottom: 12px;
    color: #166534;
}

.success-card p {
    color: #64748B;
    font-size: 14px;
    line-height: 1.8;
}

.success-details {
    text-align: left;
    background: #F8FAFC;
    padding: 18px;
    border-radius: 8px;
    margin: 22px 0;
    line-height: 2;
    font-size: 14px;
    border: 1px solid #E2E8F0;
}

.success-button {
    display: inline-block;
    padding: 13px 20px;
    background: #16A34A;
    color: #FFFFFF;
    text-decoration: none;
    border-radius: 7px;
    font-size: 14px;
    transition: 0.2s;
}

.success-button:hover {
    background: #15803D;
}

footer {
    background: #14532D;
    color: #FFFFFF;
    text-align: center;
    padding: 30px;
    margin-top: 40px;
}

footer p {
    color: #DCFCE7;
    font-size: 13px;
    margin-top: 8px;
}

@media (max-width: 850px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 550px) {
    .navbar {
        flex-direction: column;
        gap: 15px;
        padding: 18px 5%;
    }

    .nav-links {
        gap: 15px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .container {
        padding: 30px 15px;
    }

    .page-header h1 {
        font-size: 23px;
    }

    .form-card,
    .summary-card {
        padding: 20px;
    }

    .success-card {
        padding: 25px 18px;
    }

    .success-details {
        padding: 14px;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .summary-total strong {
        font-size: 17px;
    }
}

@media (max-width: 360px) {
    .nav-links {
        gap: 10px;
    }

    .nav-links a {
        font-size: 12px;
    }

    .summary-item {
        font-size: 12px;
    }
}
    </style>
</head>

<body>

<nav class="navbar">

    <a href="index.php" class="logo">UMKM Mart</a>

    <div class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="riwayat.php">Riwayat Pesanan</a>
    </div>

</nav>

<main class="container">

    <?php if ($success): ?>

        <div class="success-card">

            <div class="success-icon">✓</div>

            <h2>Pesanan Berhasil Dibuat!</h2>

            <p>
                Terima kasih telah berbelanja di UMKM Mart.
                Pesanan kamu sudah masuk ke sistem.
            </p>

            <div class="success-details">

                <p>
                    <strong>Nomor Pesanan:</strong>
                    #<?= htmlspecialchars((string) $order['order_id']) ?>
                </p>

                <p>
                    <strong>Nama Penerima:</strong>
                    <?= htmlspecialchars($order['nama']) ?>
                </p>

                <p>
                    <strong>Alamat:</strong>
                    <?= nl2br(htmlspecialchars($order['alamat'])) ?>
                </p>

                <p>
                    <strong>No. HP:</strong>
                    <?= htmlspecialchars($order['no_hp']) ?>
                </p>

                <p>
                    <strong>Metode Pembayaran:</strong>
                    <?= htmlspecialchars($order['metode']) ?>
                </p>

                <p>
                    <strong>Total:</strong>
                    Rp <?= number_format($order['total'], 0, ',', '.') ?>
                </p>

                <p>
                    <strong>Status:</strong> Menunggu
                </p>

                <p>
                    <strong>Simulasi:</strong> Pesanan tercatat. Pembayaran belum diproses oleh penyedia pembayaran.
                </p>

            </div>

            <a href="riwayat.php" class="success-button">
                Lihat Riwayat Pesanan
            </a>

        </div>

    <?php else: ?>

        <div class="page-header">

            <h1>Checkout</h1>

            <p>
                Lengkapi informasi penerima untuk menyelesaikan pesanan.
            </p>

        </div>

        <?php if ($error): ?>
            <div class="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>

            <div class="form-card">
                Keranjang kosong atau produk tidak tersedia.
                <a href="keranjang.php">Kembali ke keranjang</a>
            </div>

        <?php else: ?>

            <form method="POST">

                <div class="checkout-layout">

                    <div class="form-card">

                        <h2>Informasi Penerima</h2>

                        <div class="form-group">
                            <label for="nama_penerima">Nama Penerima</label>

                            <input
                                type="text"
                                id="nama_penerima"
                                name="nama_penerima"
                                value="<?= htmlspecialchars($_POST['nama_penerima'] ?? $user['nama']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="no_hp">Nomor HP</label>

                            <input
                                type="tel"
                                id="no_hp"
                                name="no_hp"
                                placeholder="Contoh: 081234567890"
                                value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="alamat">Alamat Pengiriman</label>

                            <textarea
                                id="alamat"
                                name="alamat"
                                placeholder="Masukkan alamat lengkap penerima"
                                required
                            ><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="metode">Metode Pembayaran</label>

                            <select id="metode" name="metode" required>

                                <option value="">Pilih metode pembayaran</option>

                                <?php
                                $selected_metode = $_POST['metode'] ?? '';
                                ?>

                                <option value="Transfer Bank"
                                    <?= $selected_metode === 'Transfer Bank' ? 'selected' : '' ?>>
                                    Transfer Bank
                                </option>

                                <option value="E-Wallet"
                                    <?= $selected_metode === 'E-Wallet' ? 'selected' : '' ?>>
                                    E-Wallet
                                </option>

                                <option value="COD"
                                    <?= $selected_metode === 'COD' ? 'selected' : '' ?>>
                                    COD (Bayar di Tempat)
                                </option>

                            </select>
                        </div>

                    </div>

                    <div class="summary-card">

                        <h2>Ringkasan Pesanan</h2>

                        <?php foreach ($products as $product): ?>

                            <div class="summary-item">

                                <span>
                                    <?= htmlspecialchars($product['nama_produk']) ?>
                                    x <?= $product['jumlah'] ?>
                                </span>

                                <strong>
                                    Rp <?= number_format($product['subtotal'], 0, ',', '.') ?>
                                </strong>

                            </div>

                        <?php endforeach; ?>

                        <div class="summary-total">

                            <span>Total Pembayaran</span>

                            <strong>
                                Rp <?= number_format($total, 0, ',', '.') ?>
                            </strong>

                        </div>

                        <button
                            type="submit"
                            name="checkout"
                            class="checkout-button"
                        >
                            Buat Pesanan
                        </button>

                        <a href="keranjang.php" class="back-link">
                            ← Kembali ke Keranjang
                        </a>

                    </div>

                </div>

            </form>

        <?php endif; ?>

    <?php endif; ?>

</main>

<footer>

    <h3>UMKM Mart</h3>

    <p>
        Mendukung UMKM lokal melalui platform belanja online.
    </p>

    <p>
        &copy; <?= date('Y') ?> UMKM Mart. All Rights Reserved.
    </p>

</footer>

</body>
</html>