
<?php
session_start();
require_once 'config/database.php';

// Mengambil ID produk dari URL
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil informasi produk
$stmt = $conn->prepare("
    SELECT
        products.*,
        categories.nama_kategori
    FROM products
    LEFT JOIN categories
        ON products.category_id = categories.id
    WHERE products.id = ?
");

$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika produk tidak ditemukan
if (!$product) {
    header("Location: index.php");
    exit;
}

$pesan = "";

// Memproses tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {

    $jumlah = (int) ($_POST['jumlah'] ?? 1);

    if ($jumlah <= 0) {
        $pesan = "Jumlah produk tidak valid.";
    } elseif ($product['stok'] <= 0) {
        $pesan = "Maaf, stok produk sedang habis.";
    } else {

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $jumlah_sekarang = $_SESSION['cart'][$id] ?? 0;

        if (($jumlah_sekarang + $jumlah) > $product['stok']) {
            $pesan = "Jumlah melebihi stok yang tersedia.";
        } else {
            $_SESSION['cart'][$id] = $jumlah_sekarang + $jumlah;

            $_SESSION['cart_message'] =
                "Produk berhasil ditambahkan ke keranjang.";

            header("Location: keranjang.php");
            exit;
        }
    }
}

// Menghitung isi keranjang
$total_keranjang = 0;

if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $jumlah_cart) {
        $total_keranjang += $jumlah_cart;
    }
}

// Mengambil rekomendasi produk dari kategori yang sama
$stmt = $conn->prepare("
    SELECT *
    FROM products
    WHERE category_id = ?
    AND id != ?
    AND stok > 0
    ORDER BY created_at DESC
    LIMIT 4
");

$stmt->execute([
    $product['category_id'],
    $id
]);

$recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Jika tidak ada produk dalam kategori yang sama,
// tampilkan produk terbaru lainnya
if (count($recommendations) === 0) {

    $stmt = $conn->prepare("
        SELECT *
        FROM products
        WHERE id != ?
        AND stok > 0
        ORDER BY created_at DESC
        LIMIT 4
    ");

    $stmt->execute([$id]);

    $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($product['nama_produk']) ?> | UMKM Mart</title>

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
    align-items: center;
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

/* BREADCRUMB */
.breadcrumb {
    font-size: 13px;
    color: #64748B;
    margin-bottom: 25px;
    line-height: 1.7;
}

.breadcrumb a {
    color: #16A34A;
    text-decoration: none;
}

.breadcrumb a:hover {
    color: #166534;
}

/* PRODUCT DETAIL */
.product-detail {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 45px;
    background: white;
    padding: 30px;
    border-radius: 12px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.03);
}

.product-image {
    width: 100%;
    height: 420px;
    object-fit: cover;
    border-radius: 10px;
    background: #DCFCE7;
    display: block;
}

.product-info {
    padding: 10px 0;
}

.category {
    color: #16A34A;
    font-size: 13px;
    margin-bottom: 15px;
    font-weight: 600;
}

.product-info h1 {
    font-size: 29px;
    margin-bottom: 18px;
    line-height: 1.4;
    color: #1E293B;
}

.price {
    font-size: 27px;
    color: #166534;
    font-weight: bold;
    margin-bottom: 18px;
}

.stock {
    color: #64748B;
    font-size: 14px;
    margin-bottom: 25px;
}

/* DESCRIPTION */
.description {
    border-top: 1px solid #E2E8F0;
    padding-top: 20px;
    margin-bottom: 25px;
}

.description h3 {
    font-size: 17px;
    margin-bottom: 12px;
    color: #166534;
}

.description p {
    font-size: 14px;
    color: #64748B;
    line-height: 1.8;
    white-space: pre-line;
}

/* QUANTITY */
.quantity-group {
    margin-bottom: 20px;
}

.quantity-group label {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 10px;
}

.quantity-group input {
    width: 120px;
    padding: 12px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
}

.quantity-group input:focus {
    border-color: #16A34A;
    box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
}

/* ADD TO CART */
.add-button {
    width: 100%;
    padding: 15px;
    background: #16A34A;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.add-button:hover {
    background: #15803D;
}

.add-button:disabled {
    background: #94A3B8;
    cursor: not-allowed;
}

/* ALERT */
.alert {
    background: #FEE2E2;
    color: #991B1B;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
    border: 1px solid #FECACA;
}

/* RECOMMENDATION SECTION */
.section {
    margin-top: 55px;
}

.section h2 {
    font-size: 23px;
    margin-bottom: 25px;
    color: #166534;
}

/* PRODUCT GRID */
.product-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

.product-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #E2E8F0;
    transition: 0.2s;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 5px 18px rgba(22, 101, 52, 0.10);
}

.recommend-image {
    width: 100%;
    height: 170px;
    object-fit: cover;
    background: #DCFCE7;
    display: block;
}

.recommend-info {
    padding: 17px;
}

.recommend-info h3 {
    font-size: 15px;
    margin-bottom: 10px;
    line-height: 1.5;
}

.recommend-price {
    color: #166534;
    font-weight: bold;
    font-size: 15px;
    margin-bottom: 12px;
}

.detail-button {
    display: block;
    background: #DCFCE7;
    color: #166534;
    text-align: center;
    text-decoration: none;
    padding: 10px;
    border-radius: 6px;
    font-size: 13px;
    transition: 0.2s;
}

.detail-button:hover {
    background: #BBF7D0;
}

.empty {
    color: #64748B;
    font-size: 14px;
}

/* FOOTER */
footer {
    background: #14532D;
    color: white;
    text-align: center;
    padding: 30px;
    margin-top: 50px;
}

footer p {
    color: #DCFCE7;
    font-size: 13px;
    margin-top: 8px;
}

/* TABLET */
@media (max-width: 1024px) {
    .container {
        padding: 35px 20px;
    }

    .product-detail {
        gap: 25px;
        padding: 25px;
    }

    .product-image {
        height: 350px;
    }

    .product-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

/* TABLET KECIL */
@media (max-width: 850px) {
    .product-detail {
        grid-template-columns: 1fr;
        gap: 25px;
    }

    .product-image {
        height: 380px;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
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

    .breadcrumb {
        margin-bottom: 18px;
    }

    .product-detail {
        padding: 18px;
        gap: 20px;
    }

    .product-image {
        height: 270px;
    }

    .product-info h1 {
        font-size: 24px;
    }

    .price {
        font-size: 23px;
    }

    .section {
        margin-top: 40px;
    }

    .section h2 {
        font-size: 20px;
    }

    .product-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .recommend-image {
        height: 220px;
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

    .product-image {
        height: 220px;
    }

    .product-info h1 {
        font-size: 21px;
    }

    .product-detail {
        padding: 14px;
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

        <a href="keranjang.php">
            Keranjang (<?= $total_keranjang ?>)
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="riwayat.php">Riwayat Pesanan</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Daftar</a>
        <?php endif; ?>
    </div>

</nav>

<main class="container">

    <div class="breadcrumb">
        <a href="index.php">Beranda</a>
        /
        <?= htmlspecialchars($product['nama_produk']) ?>
    </div>

    <?php if ($pesan): ?>
        <div class="alert">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- Detail produk -->
    <section class="product-detail">

        <div>

            <?php if (!empty($product['gambar'])): ?>

                <img
                    src="assets/images/<?= htmlspecialchars($product['gambar']) ?>"
                    class="product-image"
                    alt="<?= htmlspecialchars($product['nama_produk']) ?>"
                >

            <?php else: ?>

                <div class="product-image"></div>

            <?php endif; ?>

        </div>

        <div class="product-info">

            <p class="category">
                <?= htmlspecialchars($product['nama_kategori'] ?? 'Umum') ?>
            </p>

            <h1>
                <?= htmlspecialchars($product['nama_produk']) ?>
            </h1>

            <p class="price">
                Rp <?= number_format($product['harga'], 0, ',', '.') ?>
            </p>

            <p class="stock">
                Stok tersedia: <?= $product['stok'] ?>
            </p>

            <div class="description">

                <h3>Deskripsi Produk</h3>

                <p><?= htmlspecialchars($product['deskripsi'] ?: 'Belum ada deskripsi produk.') ?></p>

            </div>

            <form method="POST">

                <div class="quantity-group">

                    <label for="jumlah">Jumlah Produk</label>

                    <input
                        type="number"
                        id="jumlah"
                        name="jumlah"
                        value="1"
                        min="1"
                        max="<?= $product['stok'] ?>"
                        required
                        <?= $product['stok'] <= 0 ? 'disabled' : '' ?>
                    >

                </div>

                <button
                    type="submit"
                    name="add_cart"
                    class="add-button"
                    <?= $product['stok'] <= 0 ? 'disabled' : '' ?>
                >
                    <?= $product['stok'] <= 0 ? 'Stok Habis' : 'Tambah ke Keranjang' ?>
                </button>

            </form>

        </div>

    </section>

    <!-- Rekomendasi produk -->
    <section class="section">

        <h2>Produk Lainnya</h2>

        <?php if (count($recommendations) > 0): ?>

            <div class="product-grid">

                <?php foreach ($recommendations as $item): ?>

                    <div class="product-card">

                        <?php if (!empty($item['gambar'])): ?>

                            <img
                                src="assets/images/<?= htmlspecialchars($item['gambar']) ?>"
                                class="recommend-image"
                                alt="<?= htmlspecialchars($item['nama_produk']) ?>"
                            >

                        <?php else: ?>

                            <div class="recommend-image"></div>

                        <?php endif; ?>

                        <div class="recommend-info">

                            <h3>
                                <?= htmlspecialchars($item['nama_produk']) ?>
                            </h3>

                            <p class="recommend-price">
                                Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                            </p>

                            <a
                                href="detail.php?id=<?= $item['id'] ?>"
                                class="detail-button"
                            >
                                Lihat Produk
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="empty">
                Belum ada produk lainnya.
            </p>

        <?php endif; ?>

    </section>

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