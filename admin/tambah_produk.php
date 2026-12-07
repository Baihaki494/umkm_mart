
<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = "";
$id = (int) ($_GET['id'] ?? 0);

$nama_produk = "";
$category_id = "";
$deskripsi = "";
$harga = "";
$stok = "";
$gambar_lama = "";

// Mengambil kategori
$stmt = $conn->query("SELECT * FROM categories ORDER BY nama_kategori ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil data produk saat edit
if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        die("Produk tidak ditemukan.");
    }

    $nama_produk = $product['nama_produk'];
    $category_id = $product['category_id'];
    $deskripsi = $product['deskripsi'];
    $harga = $product['harga'];
    $stok = $product['stok'];
    $gambar_lama = $product['gambar'];
}

// Memproses formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = $_POST['harga'] ?? '';
    $stok = $_POST['stok'] ?? '';

    $gambar = $gambar_lama;

    if (
        $nama_produk === '' ||
        $category_id <= 0 ||
        $harga === '' ||
        $stok === '' ||
        !is_numeric($harga) ||
        !is_numeric($stok) ||
        (float) $harga < 0 ||
        (int) $stok < 0 ||
        (string) (int) $stok !== (string) $stok
    ) {
        $error = "Periksa kembali semua kolom. Harga dan stok harus valid.";
    } else {
        $check = $conn->prepare("SELECT id FROM categories WHERE id = ?");
        $check->execute([$category_id]);

        if (!$check->fetch()) {
            $error = "Kategori tidak ditemukan.";
        } else {
            // Upload gambar jika ada
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
                    $error = "Upload gambar gagal.";
                } else {
                    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                    $extension = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                    $imageInfo = getimagesize($_FILES['gambar']['tmp_name']);

                    if (
                        !in_array($extension, $allowed, true) ||
                        $imageInfo === false ||
                        $_FILES['gambar']['size'] > 2 * 1024 * 1024
                    ) {
                        $error = "Gambar harus JPG, JPEG, PNG, atau WEBP dan maksimal 2 MB.";
                    } else {
                        $nama_file = bin2hex(random_bytes(16)) . '.' . $extension;
                        $tujuan = '../assets/images/' . $nama_file;

                        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuan)) {
                            $gambar = $nama_file;
                        } else {
                            $error = "Gambar gagal disimpan.";
                        }
                    }
                }
            }

            if ($error === '') {
                try {
                    if ($id > 0) {
                        $stmt = $conn->prepare("
                            UPDATE products
                            SET category_id = ?, nama_produk = ?, deskripsi = ?,
                                harga = ?, stok = ?, gambar = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $category_id,
                            $nama_produk,
                            $deskripsi,
                            $harga,
                            $stok,
                            $gambar,
                            $id
                        ]);

                        $pesan = "Produk berhasil diperbarui.";
                    } else {
                        $stmt = $conn->prepare("
                            INSERT INTO products
                            (category_id, nama_produk, deskripsi, harga, stok, gambar)
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $category_id,
                            $nama_produk,
                            $deskripsi,
                            $harga,
                            $stok,
                            $gambar
                        ]);

                        $pesan = "Produk berhasil ditambahkan.";
                    }

                    header("Location: produk.php?success=1");
                    exit;

                } catch (PDOException $e) {
                    $error = "Data produk gagal disimpan.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id > 0 ? 'Edit' : 'Tambah' ?> Produk | UMKM Mart</title>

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

        /* FORM CARD */
        .form-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 850px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .back {
            display: inline-block;
            color: #16A34A;
            text-decoration: none;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 600;
        }

        .back:hover {
            color: #166534;
        }

        .form-card h2 {
            color: #166534;
            font-size: 21px;
            margin-bottom: 25px;
        }

        /* FORM INPUT */
        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 9px;
            color: #334155;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #CBD5E1;
            border-radius: 7px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            color: #1E293B;
            background: white;
            outline: none;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #16A34A;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
        }

        textarea {
            min-height: 130px;
            resize: vertical;
            line-height: 1.5;
        }

        input[type="file"] {
            background: #F8FAFC;
            cursor: pointer;
        }

        /* IMAGE PREVIEW */
        .preview-container {
            margin-top: 15px;
        }

        .preview-container p {
            font-size: 13px;
            color: #64748B;
            margin-bottom: 8px;
        }

        .preview {
            width: 130px;
            height: 130px;
            object-fit: cover;
            display: block;
            border-radius: 8px;
            border: 1px solid #E2E8F0;
        }

        .file-info {
            display: block;
            margin-top: 9px;
            font-size: 12px;
            color: #64748B;
        }

        /* BUTTON */
        .submit-button {
            background: #16A34A;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            transition: 0.2s;
        }

        .submit-button:hover {
            background: #15803D;
        }

        /* ALERT */
        .alert {
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        /* TABLET */
        @media (max-width: 1024px) {
            .main-content {
                padding: 22px;
            }

            .form-card {
                padding: 25px;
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

            .form-card {
                padding: 22px;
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

            .form-card {
                padding: 17px;
            }

            .form-card h2 {
                font-size: 18px;
            }

            input,
            select,
            textarea {
                padding: 11px;
                font-size: 13px;
            }

            .submit-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>UMKM Mart</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="produk.php">Kelola Produk</a>
    <a href="tambah_produk.php" class="active">Tambah Produk</a>
    <a href="pesanan.php">Kelola Pesanan</a>
</div>

<div class="main-content">

    <div class="navbar">
        <h3><?= $id > 0 ? 'Edit Produk' : 'Tambah Produk' ?></h3>
        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="form-card">

        <a href="produk.php" class="back">← Kembali ke daftar produk</a>

        <h2><?= $id > 0 ? 'Form Edit Produk' : 'Form Tambah Produk' ?></h2>

        <?php if ($error): ?>
            <div class="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nama Produk</label>
                <input
                    type="text"
                    name="nama_produk"
                    value="<?= htmlspecialchars($nama_produk) ?>"
                    placeholder="Masukkan nama produk"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kategori Produk</label>

                <select name="category_id" required>
                    <option value="">Pilih kategori</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?= $category['id'] ?>"
                            <?= $category_id == $category['id'] ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($category['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Deskripsi Produk</label>

                <textarea
                    name="deskripsi"
                    placeholder="Masukkan deskripsi produk"
                    required
                ><?= htmlspecialchars($deskripsi) ?></textarea>
            </div>

            <div class="form-group">
                <label>Harga Produk (Rp)</label>

                <input
                    type="number"
                    name="harga"
                    min="0"
                    step="0.01"
                    value="<?= htmlspecialchars((string) $harga) ?>"
                    placeholder="Contoh: 25000"
                    required
                >
            </div>

            <div class="form-group">
                <label>Stok Produk</label>

                <input
                    type="number"
                    name="stok"
                    min="0"
                    step="1"
                    value="<?= htmlspecialchars((string) $stok) ?>"
                    placeholder="Masukkan jumlah stok"
                    required
                >
            </div>

            <div class="form-group">
                <label>Gambar Produk</label>

                <input
                    type="file"
                    name="gambar"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <?php if ($gambar_lama): ?>
                    <div class="preview-container">
                        <p>Gambar saat ini:</p>

                        <img
                            src="../assets/images/<?= htmlspecialchars($gambar_lama) ?>"
                            class="preview"
                            alt="Gambar produk"
                        >
                    </div>
                <?php endif; ?>

                <small class="file-info">
                    Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                </small>
            </div>

            <button type="submit" class="submit-button">
                <?= $id > 0 ? 'Simpan Perubahan' : 'Tambah Produk' ?>
            </button>

        </form>

    </div>
</div>

</body>
</html>