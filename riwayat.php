
<?php
session_start();
require_once 'config/database.php';

// Memeriksa login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Mengambil riwayat pesanan pengguna
$stmt = $conn->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil detail produk
$detail_stmt = $conn->prepare("
    SELECT
        order_details.*,
        products.nama_produk,
        products.gambar
    FROM order_details
    LEFT JOIN products
        ON order_details.product_id = products.id
    WHERE order_details.order_id = ?
");

// Menghitung jumlah seluruh pesanan
$total_pesanan = count($orders);

// Menghitung total transaksi
$total_transaksi = 0;

foreach ($orders as $order) {
    if ($order['status'] !== 'Dibatalkan') {
        $total_transaksi += $order['total_harga'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Pesanan | UMKM Mart</title>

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

.container {
    max-width: 1150px;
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
    line-height: 1.6;
}

.summary {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.summary-card {
    background: #FFFFFF;
    padding: 23px;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 3px 12px rgba(0,0,0,0.03);
}

.summary-card p {
    color: #64748B;
    font-size: 14px;
    margin-bottom: 12px;
    line-height: 1.5;
}

.summary-card h2 {
    color: #166534;
    font-size: 26px;
}

.order-card {
    background: #FFFFFF;
    padding: 25px;
    border-radius: 10px;
    border: 1px solid #E2E8F0;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.03);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 18px;
    border-bottom: 1px solid #E2E8F0;
    margin-bottom: 18px;
    gap: 15px;
}

.order-header h3 {
    font-size: 16px;
    margin-bottom: 7px;
    color: #1E293B;
}

.order-date {
    font-size: 13px;
    color: #64748B;
}

.status {
    padding: 8px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.menunggu {
    background: #FEF3C7;
    color: #92400E;
}

.diproses {
    background: #DBEAFE;
    color: #1E40AF;
}

.dikirim {
    background: #EDE9FE;
    color: #6D28D9;
}

.selesai {
    background: #DCFCE7;
    color: #166534;
}

.dibatalkan {
    background: #FEE2E2;
    color: #991B1B;
}

.order-items {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.item {
    display: flex;
    align-items: center;
    gap: 15px;
}

.item img {
    width: 65px;
    height: 65px;
    object-fit: cover;
    border-radius: 7px;
    background: #E2E8F0;
}

.item-info {
    flex: 1;
    min-width: 0;
}

.item-info h4 {
    font-size: 14px;
    margin-bottom: 7px;
    color: #1E293B;
}

.item-info p {
    color: #64748B;
    font-size: 13px;
}

.item > strong {
    color: #166534;
    font-size: 14px;
    white-space: nowrap;
}

.order-footer {
    border-top: 1px solid #E2E8F0;
    margin-top: 20px;
    padding-top: 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.order-footer p {
    color: #64748B;
    font-size: 13px;
}

.order-footer h3 {
    color: #166534;
    font-size: 20px;
}

.empty {
    background: #FFFFFF;
    padding: 50px 20px;
    border-radius: 10px;
    text-align: center;
    border: 1px solid #E2E8F0;
}

.empty h3 {
    margin-bottom: 10px;
    color: #1E293B;
}

.empty p {
    color: #64748B;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 20px;
}

.shop-button {
    display: inline-block;
    background: #16A34A;
    color: #FFFFFF;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.2s;
}

.shop-button:hover {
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

@media (max-width: 600px) {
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

    .summary {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .summary-card {
        padding: 20px;
    }

    .order-card {
        padding: 18px;
    }

    .order-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .item {
        gap: 10px;
    }

    .item img {
        width: 55px;
        height: 55px;
    }

    .item-info h4 {
        font-size: 13px;
    }

    .item-info p {
        font-size: 12px;
    }

    .item > strong {
        font-size: 12px;
    }

    .order-footer {
        gap: 10px;
        align-items: flex-start;
        flex-direction: column;
    }

    .order-footer h3 {
        font-size: 19px;
    }

    .empty {
        padding: 35px 18px;
    }
}

@media (max-width: 360px) {
    .nav-links {
        gap: 10px;
    }

    .nav-links a {
        font-size: 12px;
    }

    .item {
        flex-wrap: wrap;
    }

    .item > strong {
        margin-left: 65px;
    }

    .summary-card h2 {
        font-size: 22px;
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
        <a href="logout.php">Logout</a>
    </div>

</nav>

<main class="container">

    <div class="page-header">
        <h1>Riwayat Pesanan</h1>
        <p>Halo, <?= htmlspecialchars($_SESSION['nama']) ?>. Berikut daftar transaksi belanja Anda.</p>
    </div>

    <!-- Ringkasan -->
    <div class="summary">

        <div class="summary-card">
            <p>Total Pesanan</p>
            <h2><?= $total_pesanan ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Transaksi (Tidak Termasuk Pesanan Dibatalkan)</p>
            <h2>Rp <?= number_format($total_transaksi, 0, ',', '.') ?></h2>
        </div>

    </div>

    <!-- Daftar pesanan -->
    <?php if (count($orders) > 0): ?>

        <?php foreach ($orders as $order): ?>

            <?php
            $detail_stmt->execute([$order['id']]);
            $details = $detail_stmt->fetchAll(PDO::FETCH_ASSOC);

            $status_class = strtolower($order['status']);
            ?>

            <div class="order-card">

                <div class="order-header">

                    <div>
                        <h3>Pesanan #<?= $order['id'] ?></h3>

                        <p class="order-date">
                            <?= date('d F Y, H:i', strtotime($order['created_at'])) ?>
                        </p>
                    </div>

                    <span class="status <?= htmlspecialchars($status_class) ?>">
                        <?= htmlspecialchars($order['status']) ?>
                    </span>

                </div>

                <div class="order-items">

                    <?php foreach ($details as $detail): ?>

                        <div class="item">

                            <?php if (!empty($detail['gambar'])): ?>

                                <img
                                    src="assets/images/<?= htmlspecialchars($detail['gambar']) ?>"
                                    alt="<?= htmlspecialchars($detail['nama_produk'] ?? 'Produk') ?>"
                                >

                            <?php else: ?>

                                <img src="assets/images/placeholder.png" alt="Produk">

                            <?php endif; ?>

                            <div class="item-info">

                                <h4>
                                    <?= htmlspecialchars($detail['nama_produk'] ?? 'Produk tidak tersedia') ?>
                                </h4>

                                <p>
                                    <?= $detail['jumlah'] ?> x
                                    Rp <?= number_format($detail['harga'], 0, ',', '.') ?>
                                </p>

                            </div>

                            <strong>
                                Rp <?= number_format($detail['jumlah'] * $detail['harga'], 0, ',', '.') ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="order-footer">

                    <p>Total Pembayaran</p>

                    <h3>
                        Rp <?= number_format($order['total_harga'], 0, ',', '.') ?>
                    </h3>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">

            <h3>Belum Ada Pesanan</h3>

            <p>
                Kamu belum memiliki riwayat transaksi.
                Yuk, mulai belanja produk UMKM favoritmu.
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