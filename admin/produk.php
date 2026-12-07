
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$error = "";

// Menghapus produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_id'])) {
    $id = (int) $_POST['hapus_id'];

    try {
        // Periksa apakah produk sudah digunakan dalam transaksi
        $check = $conn->prepare("
            SELECT COUNT(*) FROM order_details WHERE product_id = ?
        ");
        $check->execute([$id]);

        if ($check->fetchColumn() > 0) {
            $error = "Produk tidak dapat dihapus karena sudah tercatat dalam pesanan.";
        } else {
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);

            $pesan = "Produk berhasil dihapus.";
        }
    } catch (PDOException $e) {
        $error = "Produk gagal dihapus.";
    }
}

$keyword = trim($_GET['search'] ?? '');

$sql = "
    SELECT products.*, categories.nama_kategori
    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
";

if ($keyword !== '') {
    $sql .= "
        WHERE products.nama_produk LIKE ?
        OR categories.nama_kategori LIKE ?
    ";
}

$sql .= " ORDER BY products.id DESC";

$stmt = $conn->prepare($sql);

if ($keyword !== '') {
    $stmt->execute(["%$keyword%", "%$keyword%"]);
} else {
    $stmt->execute();
}

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk | UMKM Mart</title>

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

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #166534;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
            color: white;
            z-index: 100;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 40px;
            font-size: 23px;
            letter-spacing: 0.5px;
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

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }

        /* NAVBAR */
        .navbar {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .navbar h3 {
            color: #166534;
            font-size: 20px;
        }

        .logout {
            background: #DC2626;
            color: white;
            text-decoration: none;
            padding: 10px 17px;
            border-radius: 6px;
            font-size: 13px;
            transition: 0.2s;
        }

        .logout:hover {
            background: #B91C1C;
        }

        /* CONTENT CARD */
        .content-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .content-card h2 {
            color: #166534;
            font-size: 21px;
        }

        /* TOOLBAR */
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 22px 0;
            flex-wrap: wrap;
        }

        .search-form {
            display: flex;
            gap: 8px;
            flex: 1;
            max-width: 450px;
        }

        input[type="text"] {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
        }

        input[type="text"]:focus {
            border-color: #16A34A;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
        }

        button,
        .add-button,
        .edit-button {
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            white-space: nowrap;
            transition: 0.2s;
        }

        .search-button,
        .add-button {
            background: #16A34A;
            color: white;
        }

        .search-button:hover,
        .add-button:hover {
            background: #15803D;
        }

        .edit-button {
            background: #F59E0B;
            color: white;
            display: inline-block;
        }

        .edit-button:hover {
            background: #D97706;
        }

        .delete-button {
            background: #DC2626;
            color: white;
        }

        .delete-button:hover {
            background: #B91C1C;
        }

        /* TABLE */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px;
            border-bottom: 1px solid #E2E8F0;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #DCFCE7;
            color: #166534;
            font-weight: 600;
        }

        tbody tr:hover {
            background: #F0FDF4;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .product-image {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #E2E8F0;
        }

        .action-form {
            display: inline;
        }

        /* ALERT */
        .alert {
            padding: 13px 15px;
            border-radius: 6px;
            margin: 15px 0;
            font-size: 14px;
        }

        .success {
            background: #DCFCE7;
            color: #166534;
            border: 1px solid #BBF7D0;
        }

        .danger {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        .empty-message {
            text-align: center;
            color: #64748B;
            padding: 25px;
        }

        /* RESPONSIVE TABLET */
        @media (max-width: 1024px) {
            .main-content {
                padding: 22px;
            }

            .content-card {
                padding: 20px;
            }
        }

        /* RESPONSIVE MOBILE */
        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
                padding: 18px;
            }

            .sidebar h2 {
                margin-bottom: 18px;
                font-size: 21px;
            }

            .sidebar a {
                display: inline-block;
                margin: 3px;
                padding: 10px 12px;
                font-size: 13px;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
            }

            .navbar {
                padding: 16px 18px;
                margin-bottom: 20px;
            }

            .navbar h3 {
                font-size: 17px;
            }

            .content-card {
                padding: 18px;
            }

            .toolbar {
                align-items: stretch;
            }

            .search-form {
                max-width: none;
            }

            .add-button {
                text-align: center;
            }
        }

        /* RESPONSIVE SMALL MOBILE */
        @media (max-width: 480px) {
            .main-content {
                padding: 12px;
            }

            .sidebar {
                padding: 15px 10px;
            }

            .sidebar h2 {
                font-size: 19px;
            }

            .sidebar a {
                padding: 9px 10px;
                font-size: 12px;
            }

            .navbar {
                padding: 14px;
                gap: 10px;
            }

            .navbar h3 {
                font-size: 16px;
            }

            .logout {
                padding: 9px 12px;
                font-size: 12px;
            }

            .content-card {
                padding: 15px;
            }

            .content-card h2 {
                font-size: 18px;
            }

            .toolbar {
                flex-direction: column;
            }

            .search-form {
                width: 100%;
            }

            .search-button {
                padding: 10px 12px;
            }

            .add-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>UMKM Mart</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="produk.php" class="active">Kelola Produk</a>
    <a href="tambah_produk.php">Tambah Produk</a>
    <a href="pesanan.php">Kelola Pesanan</a>
</div>

<div class="main-content">

    <div class="navbar">
        <h3>Kelola Produk</h3>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="content-card">

        <h2>Daftar Produk</h2>

        <?php if ($pesan): ?>
            <div class="alert success">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="toolbar">

            <form method="GET" class="search-form">
                <input
                    type="text"
                    name="search"
                    placeholder="Cari nama produk atau kategori..."
                    value="<?= htmlspecialchars($keyword) ?>"
                >

                <button type="submit" class="search-button">
                    Cari
                </button>
            </form>

            <a href="tambah_produk.php" class="add-button">
                + Tambah Produk
            </a>

        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($products) > 0): ?>
                        <?php $no = 1; ?>

                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?php if (!empty($product['gambar'])): ?>
                                        <img
                                            src="../assets/images/<?= htmlspecialchars($product['gambar']) ?>"
                                            class="product-image"
                                            alt="Produk"
                                        >
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['nama_produk']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['nama_kategori'] ?? '-') ?>
                                </td>

                                <td>
                                    Rp <?= number_format($product['harga'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= (int) $product['stok'] ?>
                                </td>

                                <td>
                                    <a
                                        href="tambah_produk.php?id=<?= (int) $product['id'] ?>"
                                        class="edit-button"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        class="action-form"
                                        onsubmit="return confirm('Yakin ingin menghapus produk ini?')"
                                    >
                                        <input
                                            type="hidden"
                                            name="hapus_id"
                                            value="<?= (int) $product['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-button"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-message">
                                Belum ada produk yang tersedia.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</body>
</html>