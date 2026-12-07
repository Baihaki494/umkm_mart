
<?php
session_start();
require_once 'config/database.php';

// Memastikan session keranjang tersedia
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$pesan = "";

// Mengubah jumlah produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {

    $product_id = (int) ($_POST['product_id'] ?? 0);
    $jumlah = (int) ($_POST['jumlah'] ?? 0);

    $stmt = $conn->prepare("
        SELECT stok FROM products WHERE id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        unset($_SESSION['cart'][$product_id]);
        $pesan = "Produk tidak ditemukan.";
    } elseif ($jumlah <= 0) {
        unset($_SESSION['cart'][$product_id]);
        $pesan = "Produk berhasil dihapus dari keranjang.";
    } elseif ($jumlah > $product['stok']) {
        $_SESSION['cart'][$product_id] = (int) $product['stok'];
        $pesan = "Jumlah disesuaikan dengan stok yang tersedia.";
    } else {
        $_SESSION['cart'][$product_id] = $jumlah;
        $pesan = "Keranjang berhasil diperbarui.";
    }
}

// Menghapus produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_cart'])) {

    $product_id = (int) ($_POST['product_id'] ?? 0);

    unset($_SESSION['cart'][$product_id]);

    $pesan = "Produk berhasil dihapus dari keranjang.";
}

// Mengambil data produk dalam keranjang
$cart_products = [];
$total = 0;
$total_item = 0;

if (!empty($_SESSION['cart'])) {

    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));

    $stmt = $conn->prepare("
        SELECT * FROM products
        WHERE id IN ($placeholders)
    ");

    $stmt->execute($product_ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {

        $id = (int) $product['id'];
        $jumlah = (int) $_SESSION['cart'][$id];

        // Membatasi jumlah sesuai stok
        if ($jumlah > (int) $product['stok']) {
            $jumlah = (int) $product['stok'];
            $_SESSION['cart'][$id] = $jumlah;
        }

        if ($jumlah <= 0) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $subtotal = $product['harga'] * $jumlah;

        $product['jumlah'] = $jumlah;
        $product['subtotal'] = $subtotal;

        $cart_products[] = $product;

        $total += $subtotal;
        $total_item += $jumlah;
    }
}

// Menghitung ulang jumlah keranjang
$_SESSION['cart'] = array_filter(
    $_SESSION['cart'],
    function ($jumlah) {
        return $jumlah > 0;
    }
);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja | UMKM Mart</title>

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

/* NAVBAR */
.navbar {
    background: white;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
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

/* MAIN CONTAINER */
.container {
    max-width: 1250px;
    margin: auto;
    padding: 40px 25px;
}

/* PAGE HEADER */
.page-header {
    margin-bottom: 25px;
}

.page-header h1 {
    font-size: 27px;
    margin-bottom: 8px;
    color: #166534;
}

.page-header p {
    color: #64748B;
    font-size: 14px;
    line-height: 1.6;
}

/* ALERT */
.alert {
    padding: 14px;
    background: #DCFCE7;
    color: #166534;
    border: 1px solid #BBF7D0;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
}

/* CART LAYOUT */
.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 330px;
    gap: 25px;
    align-items: start;
}

.cart-card,
.summary-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
}

.cart-card h2,
.summary-card h2 {
    font-size: 19px;
    margin-bottom: 20px;
    color: #166534;
}

/* CART ITEM */
.cart-item {
    display: grid;
    grid-template-columns: 85px minmax(0, 1fr) auto;
    gap: 17px;
    align-items: center;
    padding: 18px 0;
    border-bottom: 1px solid #E2E8F0;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-image {
    width: 85px;
    height: 85px;
    object-fit: cover;
    border-radius: 8px;
    background: #DCFCE7;
}

.item-info {
    min-width: 0;
}

.item-info h3 {
    font-size: 15px;
    margin-bottom: 8px;
    line-height: 1.5;
}

.item-price {
    color: #166534;
    font-weight: bold;
    font-size: 14px;
}

.stock-info {
    color: #64748B;
    font-size: 12px;
    margin-top: 6px;
}

/* QUANTITY FORM */
.quantity-form {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-top: 12px;
    flex-wrap: wrap;
}

.quantity-form input {
    width: 65px;
    padding: 8px;
    border: 1px solid #CBD5E1;
    border-radius: 5px;
    outline: none;
}

.quantity-form input:focus {
    border-color: #16A34A;
}

.update-button {
    padding: 8px 10px;
    background: #16A34A;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    transition: 0.2s;
}

.update-button:hover {
    background: #15803D;
}

/* REMOVE BUTTON */
.remove-button {
    padding: 8px 10px;
    background: #FEE2E2;
    color: #DC2626;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 10px;
    transition: 0.2s;
}

.remove-button:hover {
    background: #FECACA;
}

/* SUBTOTAL */
.item-subtotal {
    font-weight: bold;
    color: #166534;
    font-size: 14px;
    text-align: right;
    white-space: nowrap;
}

/* SUMMARY */
.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 17px;
    font-size: 14px;
    color: #64748B;
}

.summary-row strong {
    color: #334155;
    text-align: right;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    border-top: 1px solid #E2E8F0;
    padding-top: 18px;
    margin-top: 18px;
    font-size: 17px;
    font-weight: bold;
}

.summary-total strong {
    color: #166534;
    text-align: right;
}

/* CHECKOUT */
.checkout-button {
    display: block;
    width: 100%;
    padding: 14px;
    background: #16A34A;
    color: white;
    text-align: center;
    text-decoration: none;
    border-radius: 7px;
    font-weight: bold;
    margin-top: 22px;
    transition: 0.2s;
}

.checkout-button:hover {
    background: #15803D;
}

.continue-shopping {
    display: block;
    text-align: center;
    color: #16A34A;
    text-decoration: none;
    font-size: 13px;
    margin-top: 15px;
}

.continue-shopping:hover {
    color: #166534;
}

/* EMPTY CART */
.empty {
    background: white;
    padding: 50px 20px;
    text-align: center;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
}

.empty h2 {
    margin-bottom: 12px;
    color: #166534;
}

.empty p {
    color: #64748B;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 22px;
}

.shop-button {
    display: inline-block;
    background: #16A34A;
    color: white;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    transition: 0.2s;
}

.shop-button:hover {
    background: #15803D;
}

/* FOOTER */
footer {
    background: #14532D;
    color: white;
    text-align: center;
    padding: 30px;
    margin-top: 40px;
}

footer p {
    color: #DCFCE7;
    font-size: 13px;
    margin-top: 8px;
}

/* TABLET */
@media (max-width: 850px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }

    .summary-card {
        width: 100%;
    }
}

/* MOBILE */
@media (max-width: 550px) {
    .navbar {
        flex-direction: column;
        gap: 15px;
        padding: 16px 5%;
    }

    .logo {
        font-size: 21px;
    }

    .nav-links {
        justify-content: center;
        flex-wrap: wrap;
        gap: 12px 16px;
    }

    .nav-links a {
        font-size: 12px;
    }

    .container {
        padding: 25px 15px;
    }

    .page-header h1 {
        font-size: 23px;
    }

    .cart-card,
    .summary-card {
        padding: 17px;
    }

    .cart-card h2,
    .summary-card h2 {
        font-size: 17px;
    }

    .cart-item {
        grid-template-columns: 65px minmax(0, 1fr);
        gap: 12px;
        align-items: start;
    }

    .cart-image {
        width: 65px;
        height: 65px;
    }

    .item-info h3 {
        font-size: 14px;
    }

    .item-subtotal {
        grid-column: 2;
        text-align: left;
        font-size: 13px;
    }

    .quantity-form input {
        width: 55px;
    }

    footer {
        padding: 28px 15px;
    }
}

/* HP SANGAT KECIL */
@media (max-width: 360px) {
    .nav-links {
        gap: 10px;
    }

    .nav-links a {
        font-size: 11px;
    }

    .cart-card,
    .summary-card {
        padding: 14px;
    }

    .cart-item {
        gap: 9px;
    }

    .quantity-form {
        gap: 5px;
    }

    .update-button,
    .remove-button {
        font-size: 12px;
        padding: 7px 9px;
    }
}
    </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar">

    <a href="index.php" class="logo">UMKM Mart</a>

    <div class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="riwayat.php">Riwayat Pesanan</a>
    </div>

</nav>

<main class="container">

    <div class="page-header">
        <h1>Keranjang Belanja</h1>
        <p>Periksa produk pilihanmu sebelum melanjutkan pembayaran.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (count($cart_products) > 0): ?>

        <div class="cart-layout">

            <!-- Daftar produk -->
            <div class="cart-card">

                <h2>Produk dalam Keranjang (<?= $total_item ?>)</h2>

                <?php foreach ($cart_products as $product): ?>

                    <div class="cart-item">

                        <?php if (!empty($product['gambar'])): ?>

                            <img
                                src="assets/images/<?= htmlspecialchars($product['gambar']) ?>"
                                class="cart-image"
                                alt="<?= htmlspecialchars($product['nama_produk']) ?>"
                            >

                        <?php else: ?>

                            <div class="cart-image"></div>

                        <?php endif; ?>

                        <div class="item-info">

                            <h3>
                                <?= htmlspecialchars($product['nama_produk']) ?>
                            </h3>

                            <p class="item-price">
                                Rp <?= number_format($product['harga'], 0, ',', '.') ?>
                            </p>

                            <p class="stock-info">
                                Stok tersedia: <?= $product['stok'] ?>
                            </p>

                            <form method="POST" class="quantity-form">

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= $product['id'] ?>"
                                >

                                <input
                                    type="number"
                                    name="jumlah"
                                    value="<?= $product['jumlah'] ?>"
                                    min="0"
                                    max="<?= $product['stok'] ?>"
                                    required
                                >

                                <button
                                    type="submit"
                                    name="update_cart"
                                    class="update-button"
                                >
                                    Update
                                </button>

                            </form>

                            <form method="POST"
                                onsubmit="return confirm('Hapus produk dari keranjang?')">

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= $product['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    name="remove_cart"
                                    class="remove-button"
                                >
                                    Hapus
                                </button>

                            </form>

                        </div>

                        <div class="item-subtotal">
                            Rp <?= number_format($product['subtotal'], 0, ',', '.') ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <!-- Ringkasan belanja -->
            <div class="summary-card">

                <h2>Ringkasan Belanja</h2>

                <div class="summary-row">
                    <span>Total Produk</span>
                    <strong><?= $total_item ?> item</strong>
                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong>
                        Rp <?= number_format($total, 0, ',', '.') ?>
                    </strong>
                </div>

                <div class="summary-total">
                    <span>Total</span>
                    <strong>
                        Rp <?= number_format($total, 0, ',', '.') ?>
                    </strong>
                </div>

                <a href="checkout.php" class="checkout-button">
                    Lanjut Checkout
                </a>

                <a href="index.php" class="continue-shopping">
                    ← Lanjut Belanja
                </a>

            </div>

        </div>

    <?php else: ?>

        <div class="empty">

            <h2>Keranjang Masih Kosong</h2>

            <p>
                Kamu belum menambahkan produk ke keranjang.
                Yuk, temukan produk UMKM favoritmu.
            </p>

            <a href="index.php" class="shop-button">
                Mulai Belanja
            </a>

        </div>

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