
<?php
session_start();
require_once 'config/database.php';

// Mengambil informasi login
$is_login = isset($_SESSION['user_id']);
$nama = $_SESSION['nama'] ?? '';
$role = $_SESSION['role'] ?? '';

// Menghitung isi keranjang
$total_keranjang = 0;

if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $jumlah) {
        $total_keranjang += $jumlah;
    }
}

// Mengambil kategori
$stmt = $conn->query("
    SELECT * FROM categories
    ORDER BY nama_kategori ASC
");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil pencarian dan filter
$keyword = trim($_GET['search'] ?? '');
$category_id = (int) ($_GET['category'] ?? 0);

// Mengambil produk
$sql = "
    SELECT products.*, categories.nama_kategori
    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
    WHERE 1=1
";

$params = [];

if ($keyword !== '') {
    $sql .= " AND products.nama_produk LIKE ?";
    $params[] = "%$keyword%";
}

if ($category_id > 0) {
    $sql .= " AND products.category_id = ?";
    $params[] = $category_id;
}

$sql .= " ORDER BY products.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil rekomendasi berdasarkan produk yang paling sering dibeli
$stmt = $conn->query("
    SELECT
        products.*,
        categories.nama_kategori,
        SUM(order_details.jumlah) AS total_terjual
    FROM order_details
    INNER JOIN products
        ON order_details.product_id = products.id
    LEFT JOIN categories
        ON products.category_id = categories.id
    INNER JOIN orders
        ON order_details.order_id = orders.id
    WHERE orders.status != 'Dibatalkan'
    GROUP BY products.id
    ORDER BY total_terjual DESC
    LIMIT 4
");

$recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Jika belum ada riwayat pembelian, tampilkan produk terbaru
if (count($recommendations) === 0) {
    $stmt = $conn->query("
        SELECT products.*, categories.nama_kategori
        FROM products
        LEFT JOIN categories ON products.category_id = categories.id
        ORDER BY products.created_at DESC
        LIMIT 4
    ");

    $recommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Memproses tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cart'])) {

    $product_id = (int) ($_POST['product_id'] ?? 0);

    $stmt = $conn->prepare("
        SELECT id, stok FROM products WHERE id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product && $product['stok'] > 0) {

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $jumlah_sekarang = $_SESSION['cart'][$product_id] ?? 0;

        if ($jumlah_sekarang < $product['stok']) {
            $_SESSION['cart'][$product_id] = $jumlah_sekarang + 1;
            $_SESSION['cart_message'] = "Produk berhasil ditambahkan ke keranjang.";
        } else {
            $_SESSION['cart_message'] = "Jumlah produk melebihi stok tersedia.";
        }

    } else {
        $_SESSION['cart_message'] = "Produk tidak tersedia atau stok habis.";
    }

    header("Location: index.php");
    exit;
}

$cart_message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>UMKM Mart | Belanja Produk Lokal</title>

    <link rel="stylesheet" href="assets/css/style.css">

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
    background: #FFFFFF;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    position: sticky;
    top: 0;
    z-index: 100;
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

.nav-button {
    background: #16A34A;
    color: white !important;
    padding: 11px 18px;
    border-radius: 6px;
}

.nav-button:hover {
    background: #15803D;
}

.cart-link {
    font-weight: bold;
}

/* HERO */
.hero {
    background: #166534;
    color: white;
    padding: 75px 7%;
    text-align: center;
}

.hero h1 {
    font-size: 38px;
    margin-bottom: 15px;
}

.hero p {
    font-size: 16px;
    color: #DCFCE7;
    margin-bottom: 30px;
    line-height: 1.6;
}

.search-form {
    max-width: 600px;
    margin: auto;
    display: flex;
    background: white;
    padding: 6px;
    border-radius: 8px;
}

.search-form input {
    flex: 1;
    min-width: 0;
    border: none;
    outline: none;
    padding: 13px;
    font-size: 14px;
}

.search-form button {
    border: none;
    background: #16A34A;
    color: white;
    padding: 12px 22px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.2s;
}

.search-form button:hover {
    background: #15803D;
}

/* MAIN CONTAINER */
.container {
    padding: 45px 7%;
    max-width: 1600px;
    margin: auto;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 15px;
}

.section-header h2 {
    font-size: 23px;
    color: #166534;
}

.section-header p {
    font-size: 13px;
    color: #64748B;
    margin-top: 7px;
}

/* CATEGORY */
.category-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 30px;
}

.category-list a {
    padding: 10px 18px;
    border: 1px solid #CBD5E1;
    border-radius: 25px;
    color: #475569;
    text-decoration: none;
    font-size: 13px;
    background: white;
    transition: 0.2s;
}

.category-list a:hover,
.category-list a.active {
    background: #16A34A;
    border-color: #16A34A;
    color: white;
}

/* PRODUCT GRID */
.product-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 22px;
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

.product-image {
    width: 100%;
    height: 190px;
    object-fit: cover;
    background: #DCFCE7;
    display: block;
}

.product-info {
    padding: 17px;
}

.product-category {
    color: #16A34A;
    font-size: 12px;
    margin-bottom: 9px;
}

.product-name {
    font-size: 16px;
    margin-bottom: 10px;
    color: #1E293B;
    line-height: 1.4;
}

.product-price {
    font-size: 17px;
    font-weight: bold;
    color: #166534;
    margin-bottom: 8px;
}

.product-stock {
    color: #64748B;
    font-size: 12px;
    margin-bottom: 15px;
}

.product-actions {
    display: flex;
    gap: 8px;
}

.detail-button,
.add-button {
    flex: 1;
    text-align: center;
    padding: 10px 7px;
    border-radius: 6px;
    font-size: 12px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: 0.2s;
}

.detail-button {
    background: #DCFCE7;
    color: #166534;
}

.detail-button:hover {
    background: #BBF7D0;
}

.add-button {
    background: #16A34A;
    color: white;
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
    background: #DCFCE7;
    color: #166534;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 25px;
    font-size: 14px;
    border: 1px solid #BBF7D0;
}

/* EMPTY STATE */
.empty {
    grid-column: 1 / -1;
    background: white;
    padding: 40px;
    text-align: center;
    border-radius: 10px;
    color: #64748B;
    border: 1px solid #E2E8F0;
}

/* FOOTER */
footer {
    background: #14532D;
    color: white;
    padding: 35px 7%;
    text-align: center;
    margin-top: 30px;
}

footer p {
    color: #DCFCE7;
    font-size: 13px;
    margin-top: 10px;
}

/* LARGE SCREEN */
@media (min-width: 1440px) {
    .navbar {
        padding-left: 6%;
        padding-right: 6%;
    }

    .hero {
        padding: 85px 6%;
    }

    .container {
        padding: 50px 6%;
    }

    .product-grid {
        gap: 25px;
    }

    .product-image {
        height: 220px;
    }
}

/* LAPTOP */
@media (max-width: 1200px) {
    .product-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }
}

/* TABLET */
@media (max-width: 768px) {
    .navbar {
        padding: 16px 5%;
        flex-wrap: wrap;
        gap: 15px;
    }

    .nav-links {
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
        gap: 13px;
    }

    .hero {
        padding: 55px 5%;
    }

    .hero h1 {
        font-size: 29px;
    }

    .hero p {
        font-size: 14px;
    }

    .container {
        padding: 35px 5%;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .product-image {
        height: 170px;
    }

    .product-info {
        padding: 14px;
    }
}

/* MOBILE */
@media (max-width: 480px) {
    .navbar {
        justify-content: center;
        padding: 15px 4%;
    }

    .logo {
        width: 100%;
        text-align: center;
        font-size: 21px;
    }

    .nav-links {
        gap: 10px 14px;
    }

    .nav-links a {
        font-size: 12px;
    }

    .nav-button {
        padding: 9px 13px;
    }

    .hero {
        padding: 45px 5%;
    }

    .hero h1 {
        font-size: 25px;
        line-height: 1.35;
    }

    .hero p {
        font-size: 13px;
        margin-bottom: 22px;
    }

    .search-form {
        width: 100%;
        padding: 5px;
    }

    .search-form input {
        padding: 10px 8px;
        font-size: 12px;
    }

    .search-form button {
        padding: 10px 12px;
        font-size: 11px;
    }

    .container {
        padding: 30px 4%;
    }

    .section-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .section-header h2 {
        font-size: 20px;
    }

    .category-list {
        gap: 8px;
    }

    .category-list a {
        padding: 8px 13px;
        font-size: 12px;
    }

    .product-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .product-image {
        height: 230px;
    }

    .product-info {
        padding: 16px;
    }

    .product-actions {
        flex-wrap: nowrap;
    }

    .detail-button,
    .add-button {
        font-size: 13px;
        padding: 11px 8px;
    }

    footer {
        padding: 28px 5%;
    }
}

/* HP SANGAT KECIL */
@media (max-width: 360px) {
    .nav-links {
        gap: 9px;
    }

    .nav-links a {
        font-size: 11px;
    }

    .hero h1 {
        font-size: 22px;
    }

    .search-form button {
        padding: 10px 8px;
    }

    .product-image {
        height: 200px;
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

        <a href="keranjang.php" class="cart-link">
            Keranjang (<?= $total_keranjang ?>)
        </a>

        <?php if ($is_login): ?>

            <a href="riwayat.php">Riwayat Pesanan</a>

            <?php if ($role === 'admin'): ?>
                <a href="admin/dashboard.php">Dashboard Admin</a>
            <?php else: ?>
                <a href="#">Halo, <?= htmlspecialchars($nama) ?></a>
            <?php endif; ?>

            <a href="logout.php" class="nav-button">Logout</a>

        <?php else: ?>

            <a href="login.php">Login</a>
            <a href="register.php" class="nav-button">Daftar</a>

        <?php endif; ?>

    </div>

</nav>

<!-- Hero -->
<section class="hero">

    <h1>Temukan Produk UMKM Favoritmu</h1>

    <p>
        Dukung produk lokal dan temukan berbagai pilihan produk berkualitas.
    </p>

    <form method="GET" class="search-form">

        <input
            type="text"
            name="search"
            placeholder="Cari produk yang kamu inginkan..."
            value="<?= htmlspecialchars($keyword) ?>"
        >

        <?php if ($category_id > 0): ?>
            <input type="hidden" name="category" value="<?= $category_id ?>">
        <?php endif; ?>

        <button type="submit">Cari Produk</button>

    </form>

</section>

<main class="container">

    <?php if ($cart_message): ?>
        <div class="alert">
            <?= htmlspecialchars($cart_message) ?>
        </div>
    <?php endif; ?>

    <!-- Rekomendasi -->
    <section style="margin-bottom: 50px;">

        <div class="section-header">
            <div>
                <h2>Rekomendasi Produk</h2>
                <p>Produk yang banyak diminati pelanggan.</p>
            </div>
        </div>

        <div class="product-grid">

            <?php if (count($recommendations) > 0): ?>

                <?php foreach ($recommendations as $product): ?>

                    <div class="product-card">

                        <?php if (!empty($product['gambar'])): ?>
                            <img
                                src="assets/images/<?= htmlspecialchars($product['gambar']) ?>"
                                class="product-image"
                                alt="<?= htmlspecialchars($product['nama_produk']) ?>"
                            >
                        <?php else: ?>
                            <div class="product-image"></div>
                        <?php endif; ?>

                        <div class="product-info">

                            <p class="product-category">
                                <?= htmlspecialchars($product['nama_kategori'] ?? 'Umum') ?>
                            </p>

                            <h3 class="product-name">
                                <?= htmlspecialchars($product['nama_produk']) ?>
                            </h3>

                            <p class="product-price">
                                Rp <?= number_format($product['harga'], 0, ',', '.') ?>
                            </p>

                            <div class="product-actions">
                                <a
                                    href="detail.php?id=<?= $product['id'] ?>"
                                    class="detail-button"
                                >Detail</a>
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">
                    Belum ada produk rekomendasi.
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Katalog -->
    <section>

        <div class="section-header">
            <div>
                <h2>Katalog Produk</h2>
                <p>Temukan berbagai produk dari UMKM lokal.</p>
            </div>
        </div>

        <!-- Filter kategori -->
        <div class="category-list">

            <a
                href="index.php"
                class="<?= $category_id === 0 ? 'active' : '' ?>"
            >Semua Produk</a>

            <?php foreach ($categories as $category): ?>

                <a
                    href="index.php?category=<?= $category['id'] ?>"
                    class="<?= $category_id === (int) $category['id'] ? 'active' : '' ?>"
                >
                    <?= htmlspecialchars($category['nama_kategori']) ?>
                </a>

            <?php endforeach; ?>

        </div>

        <!-- Daftar produk -->
        <div class="product-grid">

            <?php if (count($products) > 0): ?>

                <?php foreach ($products as $product): ?>

                    <div class="product-card">

                        <?php if (!empty($product['gambar'])): ?>

                            <img
                                src="assets/images/<?= htmlspecialchars($product['gambar']) ?>"
                                class="product-image"
                                alt="<?= htmlspecialchars($product['nama_produk']) ?>"
                            >

                        <?php else: ?>

                            <div class="product-image"></div>

                        <?php endif; ?>

                        <div class="product-info">

                            <p class="product-category">
                                <?= htmlspecialchars($product['nama_kategori'] ?? 'Umum') ?>
                            </p>

                            <h3 class="product-name">
                                <?= htmlspecialchars($product['nama_produk']) ?>
                            </h3>

                            <p class="product-price">
                                Rp <?= number_format($product['harga'], 0, ',', '.') ?>
                            </p>

                            <p class="product-stock">
                                Stok: <?= $product['stok'] ?>
                            </p>

                            <div class="product-actions">

                                <a
                                    href="detail.php?id=<?= $product['id'] ?>"
                                    class="detail-button"
                                >Detail</a>

                                <form method="POST" style="flex: 1;">

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $product['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="add_cart"
                                        class="add-button"
                                        style="width: 100%;"
                                        <?= $product['stok'] <= 0 ? 'disabled' : '' ?>
                                    >
                                        <?= $product['stok'] <= 0 ? 'Habis' : '+ Keranjang' ?>
                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">
                    Produk tidak ditemukan.
                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<!-- Footer -->
<footer>

    <h3>UMKM Mart</h3>

    <p>
        Mendukung UMKM lokal melalui platform belanja online.
    </p>

    <p>
        &copy; <?= date('Y') ?> UMKM Mart. All Rights Reserved.
    </p>

</footer>

<script src="assets/js/script.js"></script>
</body>
</html>