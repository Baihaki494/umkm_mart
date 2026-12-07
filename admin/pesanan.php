
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$error = "";

$status_valid = [
    'Menunggu',
    'Diproses',
    'Dikirim',
    'Selesai',
    'Dibatalkan'
];

// Memperbarui status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = (int) $_POST['order_id'];
    $status = $_POST['status'] ?? '';

    if (in_array($status, $status_valid, true)) {
        try {
            $stmt = $conn->prepare("
                UPDATE orders SET status = ? WHERE id = ?
            ");
            $stmt->execute([$status, $order_id]);

            $pesan = "Status pesanan berhasil diperbarui.";
        } catch (PDOException $e) {
            $error = "Status pesanan gagal diperbarui.";
        }
    } else {
        $error = "Status pesanan tidak valid.";
    }
}

// Mengambil data pesanan
$stmt = $conn->query("
    SELECT orders.*, users.nama, users.email
    FROM orders
    INNER JOIN users ON orders.user_id = users.id
    ORDER BY orders.created_at DESC
");

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil detail produk setiap pesanan
$detail_stmt = $conn->prepare("
    SELECT order_details.*, products.nama_produk
    FROM order_details
    INNER JOIN products ON order_details.product_id = products.id
    WHERE order_details.order_id = ?
");

// Menentukan class warna status
function statusClass($status) {
    switch ($status) {
        case 'Menunggu':
            return 'status-menunggu';
        case 'Diproses':
            return 'status-diproses';
        case 'Dikirim':
            return 'status-dikirim';
        case 'Selesai':
            return 'status-selesai';
        case 'Dibatalkan':
            return 'status-dibatalkan';
        default:
            return '';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan | UMKM Mart</title>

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

        /* TABLE */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            margin-top: 20px;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px;
            border-bottom: 1px solid #E2E8F0;
            text-align: left;
            font-size: 14px;
            vertical-align: top;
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

        /* CUSTOMER */
        .customer-name {
            font-weight: 600;
            color: #1E293B;
            margin-bottom: 5px;
        }

        .customer-email {
            font-size: 12px;
            color: #64748B;
        }

        /* PRODUCT DETAILS */
        .detail-list {
            padding-left: 18px;
            line-height: 1.8;
            color: #475569;
        }

        /* STATUS BADGE */
        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-menunggu {
            background: #FEF3C7;
            color: #92400E;
        }

        .status-diproses {
            background: #DBEAFE;
            color: #1D4ED8;
        }

        .status-dikirim {
            background: #EDE9FE;
            color: #6D28D9;
        }

        .status-selesai {
            background: #DCFCE7;
            color: #166534;
        }

        .status-dibatalkan {
            background: #FEE2E2;
            color: #991B1B;
        }

        /* UPDATE FORM */
        .status-form {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 145px;
        }

        select {
            width: 100%;
            padding: 9px;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            background: white;
            font-size: 13px;
            outline: none;
        }

        select:focus {
            border-color: #16A34A;
        }

        button {
            padding: 9px 12px;
            background: #16A34A;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        button:hover {
            background: #15803D;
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
            padding: 25px;
            color: #64748B;
        }

        /* TABLET */
        @media (max-width: 1024px) {
            .main-content {
                padding: 22px;
            }

            .content-card {
                padding: 20px;
            }
        }

        /* MOBILE */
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
        }

        /* SMALL MOBILE */
        @media (max-width: 480px) {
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

            .main-content {
                padding: 12px;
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
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>UMKM Mart</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="produk.php">Kelola Produk</a>
    <a href="tambah_produk.php">Tambah Produk</a>
    <a href="pesanan.php" class="active">Kelola Pesanan</a>
</div>

<div class="main-content">

    <div class="navbar">
        <h3>Kelola Pesanan</h3>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="content-card">

        <h2>Daftar Pesanan Pelanggan</h2>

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

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pelanggan</th>
                        <th>Produk Dibeli</th>
                        <th>Total Harga</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $order): ?>

                            <?php
                            $detail_stmt->execute([$order['id']]);
                            $details = $detail_stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>

                            <tr>
                                <td>
                                    #<?= (int) $order['id'] ?>
                                </td>

                                <td>
                                    <div class="customer-name">
                                        <?= htmlspecialchars($order['nama']) ?>
                                    </div>

                                    <div class="customer-email">
                                        <?= htmlspecialchars($order['email']) ?>
                                    </div>
                                </td>

                                <td>
                                    <ul class="detail-list">
                                        <?php foreach ($details as $detail): ?>
                                            <li>
                                                <?= htmlspecialchars($detail['nama_produk']) ?>
                                                (<?= (int) $detail['jumlah'] ?>)
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>

                                <td>
                                    Rp <?= number_format($order['total_harga'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($order['created_at'])) ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= statusClass($order['status']) ?>">
                                        <?= htmlspecialchars($order['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <form method="POST" class="status-form">
                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= (int) $order['id'] ?>"
                                        >

                                        <select name="status">
                                            <?php foreach ($status_valid as $status): ?>
                                                <option
                                                    value="<?= htmlspecialchars($status) ?>"
                                                    <?= $order['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($status) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit">
                                            Simpan Status
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-message">
                                Belum ada pesanan masuk.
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