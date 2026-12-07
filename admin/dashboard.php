
<?php
session_start();
require_once '../config/database.php';

// Memeriksa hak akses admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Menghitung total produk
$stmt = $conn->query("SELECT COUNT(*) FROM products");
$total_produk = $stmt->fetchColumn();

// Menghitung total kategori
$stmt = $conn->query("SELECT COUNT(*) FROM categories");
$total_kategori = $stmt->fetchColumn();

// Menghitung total pesanan
$stmt = $conn->query("SELECT COUNT(*) FROM orders");
$total_pesanan = $stmt->fetchColumn();

// Menghitung pesanan menunggu
$stmt = $conn->query("
    SELECT COUNT(*) FROM orders
    WHERE status = 'Menunggu'
");
$pesanan_menunggu = $stmt->fetchColumn();

// Menghitung total pelanggan
$stmt = $conn->query("
    SELECT COUNT(*) FROM users
    WHERE role = 'pelanggan'
");
$total_pelanggan = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | UMKM Mart</title>

    <style>
        /* =================================
           GLOBAL
        ================================= */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F8FAFC;
            color: #1E293B;
            overflow-x: hidden;
        }

        /* =================================
           SIDEBAR
        ================================= */

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #166534;
            position: fixed;
            left: 0;
            top: 0;
            padding: 25px 18px;
            color: white;
            overflow-y: auto;
            z-index: 100;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 40px;
            font-size: 25px;
            letter-spacing: 0.3px;
        }

        .sidebar a {
            display: block;
            color: #DCFCE7;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 8px;
            border-radius: 7px;
            font-size: 14px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #16A34A;
            color: white;
        }

        /* =================================
           MAIN CONTENT
        ================================= */

        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            min-height: 100vh;
            padding: 30px;
        }

        /* =================================
           NAVBAR
        ================================= */

        .navbar {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .navbar h3 {
            font-size: 20px;
            color: #1E293B;
        }

        .logout {
            background: #DC2626;
            color: white;
            text-decoration: none;
            padding: 10px 17px;
            border-radius: 6px;
            font-size: 13px;
            white-space: nowrap;
            transition: 0.2s;
        }

        .logout:hover {
            background: #B91C1C;
        }

        /* =================================
           WELCOME
        ================================= */

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h2 {
            margin-bottom: 8px;
            font-size: 25px;
            color: #166534;
        }

        .welcome p {
            color: #64748B;
            font-size: 14px;
            line-height: 1.7;
        }

        /* =================================
           STATISTICS
        ================================= */

        .statistics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            min-width: 0;
            transition: 0.2s;
        }

        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(22,163,74,0.08);
        }

        .card p {
            color: #64748B;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .card h2 {
            color: #16A34A;
            font-size: 30px;
        }

        /* =================================
           INFORMASI TOKO
        ================================= */

        .content-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            line-height: 1.8;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }

        .content-card h3 {
            color: #166534;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .content-card p {
            color: #64748B;
            font-size: 14px;
        }

        .content-card strong {
            color: #16A34A;
        }

        /* =================================
           LAPTOP
        ================================= */

        @media (max-width: 1200px) {
            .main-content {
                padding: 25px;
            }

            .statistics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .card {
                padding: 22px;
            }
        }

        /* =================================
           TABLET
        ================================= */

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 18px 15px;
            }

            .sidebar h2 {
                margin-bottom: 15px;
                font-size: 22px;
            }

            .sidebar a {
                display: inline-block;
                margin: 4px;
                padding: 10px 13px;
                font-size: 13px;
            }

            .main-content {
                width: 100%;
                margin-left: 0;
                padding: 22px;
            }

            .navbar {
                margin-bottom: 25px;
            }
        }

        /* =================================
           HP
        ================================= */

        @media (max-width: 480px) {
            .sidebar {
                padding: 15px 10px;
                text-align: center;
            }

            .sidebar h2 {
                font-size: 21px;
                margin-bottom: 12px;
            }

            .sidebar a {
                display: block;
                margin: 5px 0;
                text-align: left;
            }

            .main-content {
                padding: 16px;
            }

            .navbar {
                padding: 15px;
                margin-bottom: 22px;
            }

            .navbar h3 {
                font-size: 16px;
            }

            .logout {
                padding: 9px 12px;
                font-size: 12px;
            }

            .welcome h2 {
                font-size: 21px;
            }

            .welcome p {
                font-size: 13px;
            }

            .statistics {
                grid-template-columns: 1fr;
                gap: 13px;
            }

            .card {
                padding: 20px;
            }

            .card h2 {
                font-size: 26px;
            }

            .content-card {
                padding: 20px;
            }
        }

        /* =================================
           HP KECIL
        ================================= */

        @media (max-width: 360px) {
            .navbar {
                padding: 13px;
            }

            .navbar h3 {
                font-size: 14px;
            }

            .logout {
                padding: 8px 10px;
                font-size: 11px;
            }

            .welcome h2 {
                font-size: 19px;
            }

            .card h2 {
                font-size: 24px;
            }
        }

    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <div class="sidebar">

        <h2>UMKM Mart</h2>

        <a href="dashboard.php" class="active">
            Dashboard
        </a>

        <a href="produk.php">
            Kelola Produk
        </a>

        <a href="tambah_produk.php">
            Tambah Produk
        </a>

        <a href="pesanan.php">
            Kelola Pesanan
        </a>

    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- NAVBAR -->
        <div class="navbar">

            <h3>Dashboard Admin</h3>

            <a href="../logout.php" class="logout">
                Logout
            </a>

        </div>

        <!-- WELCOME -->
        <div class="welcome">

            <h2>Dashboard UMKM Mart</h2>

            <p>
                Selamat datang di halaman pengelolaan toko UMKM Mart.
                Pantau produk, pelanggan, dan transaksi toko Anda.
            </p>

        </div>

        <!-- STATISTICS -->
        <div class="statistics">

            <div class="card">
                <p>Total Produk</p>
                <h2><?= $total_produk ?></h2>
            </div>

            <div class="card">
                <p>Total Kategori</p>
                <h2><?= $total_kategori ?></h2>
            </div>

            <div class="card">
                <p>Total Pesanan</p>
                <h2><?= $total_pesanan ?></h2>
            </div>

            <div class="card">
                <p>Pesanan Menunggu</p>
                <h2><?= $pesanan_menunggu ?></h2>
            </div>

        </div>

        <!-- INFORMASI TOKO -->
        <div class="content-card">

            <h3>Informasi Toko</h3>

            <p>
                Total pelanggan terdaftar:
                <strong><?= $total_pelanggan ?> pelanggan</strong>
            </p>

            <p>
                Gunakan menu Kelola Produk untuk mengatur produk dan stok.
                Gunakan menu Kelola Pesanan untuk memproses transaksi pelanggan.
            </p>

        </div>

    </div>

</body>
</html>