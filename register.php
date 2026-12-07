
<?php
session_start();
require_once 'config/database.php';

$error = "";
$pesan = "";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $email === '' || $password === '' || $konfirmasi === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } else {

        // Memeriksa email yang sudah terdaftar
        $stmt = $conn->prepare("
            SELECT id FROM users WHERE email = ?
        ");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Email sudah terdaftar.";
        } else {

            // Mengenkripsi password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $conn->prepare("
                    INSERT INTO users (nama, email, password, role)
                    VALUES (?, ?, ?, 'pelanggan')
                ");

                $stmt->execute([
                    $nama,
                    $email,
                    $password_hash
                ]);

                header("Location: login.php?registered=1");
                exit;

            } catch (PDOException $e) {
                $error = "Pendaftaran gagal. Silakan coba kembali.";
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
    <title>Daftar Akun | UMKM Mart</title>

    <style>
        
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


body {
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #D1FAE5, #86EFAC) !important;
    color: #1E293B;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.register-container {
    width: 100%;
    max-width: 450px;
    background: #FFFFFF;
    padding: 40px;
    border-radius: 12px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
}

.register-header {
    text-align: center;
    margin-bottom: 30px;
}

.register-header h1 {
    color: #166534;
    font-size: 28px;
    margin-bottom: 10px;
}

.register-header p {
    color: #64748B;
    font-size: 14px;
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

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #CBD5E1;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
    transition: 0.2s;
}

input:focus {
    border-color: #16A34A;
    box-shadow: 0 0 0 3px rgba(22,163,74,0.1);
}

.register-button {
    width: 100%;
    padding: 14px;
    background: #16A34A;
    color: #FFFFFF;
    border: none;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

.register-button:hover {
    background: #15803D;
}

.alert {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 7px;
    font-size: 14px;
    background: #FEE2E2;
    color: #991B1B;
    border: 1px solid #FECACA;
}

.register-footer {
    text-align: center;
    margin-top: 25px;
    font-size: 13px;
    color: #64748B;
}

.register-footer a {
    color: #166534;
    text-decoration: none;
    font-weight: bold;
}

.register-footer a:hover {
    color: #16A34A;
}

@media (max-width: 480px) {
    .register-container {
        padding: 28px 22px;
    }
}
    </style>
</head>

<body>

<div class="register-container">

    <div class="register-header">
        <h1>UMKM Mart</h1>
        <p>Buat akun untuk mulai berbelanja</p>
    </div>

    <?php if ($error): ?>
        <div class="alert">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label for="nama">Nama Lengkap</label>
            <input
                type="text"
                id="nama"
                name="nama"
                placeholder="Masukkan nama lengkap"
                value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="Masukkan email"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimal 8 karakter"
                required
            >
        </div>

        <div class="form-group">
            <label for="konfirmasi">Konfirmasi Password</label>
            <input
                type="password"
                id="konfirmasi"
                name="konfirmasi"
                placeholder="Ulangi password"
                required
            >
        </div>

        <button type="submit" class="register-button">
            Daftar Sekarang
        </button>

    </form>

    <div class="register-footer">
        Sudah punya akun?
        <a href="login.php">Login sekarang</a>
    </div>

</div>

</body>
</html>