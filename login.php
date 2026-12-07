
<?php
session_start();
require_once 'config/database.php';

$error = "";

// Jika pengguna sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } else {
        header("Location: index.php");
        exit;
    }
}

// Memproses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi.";
    } else {

        // Mencari akun berdasarkan email
        $stmt = $conn->prepare("
            SELECT * FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Memeriksa password
        if ($user && password_verify($password, $user['password'])) {

            // Membuat session pengguna
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Mengarahkan berdasarkan role
            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
                exit;
            } else {
                header("Location: index.php");
                exit;
            }

        } else {
            $error = "Email atau password salah.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | UMKM Mart</title>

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

.login-container {
    width: 100%;
    max-width: 420px;
    background: #FFFFFF;
    padding: 40px;
    border-radius: 12px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
}

.login-header {
    text-align: center;
    margin-bottom: 30px;
}

.login-header h1 {
    color: #166534;
    font-size: 28px;
    margin-bottom: 10px;
}

.login-header p {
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

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 65px;
}

.show-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #166534;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
}

.show-password:hover {
    color: #16A34A;
}

.login-button {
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

.login-button:hover {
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

.login-footer {
    text-align: center;
    margin-top: 25px;
    font-size: 13px;
    color: #64748B;
}

.login-footer a {
    color: #166534;
    text-decoration: none;
    font-weight: bold;
}

.login-footer a:hover {
    color: #16A34A;
}

@media (max-width: 480px) {
    .login-container {
        padding: 28px 22px;
    }
}
    </style>
</head>

<body>

<div class="login-container">

    <div class="login-header">
        <h1>UMKM Mart</h1>
        <p>Silakan login untuk melanjutkan</p>
    </div>

    <?php if ($error): ?>
        <div class="alert">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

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

            <div class="password-wrapper">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >

                <button
                    type="button"
                    class="show-password"
                    onclick="togglePassword()"
                >
                    Lihat
                </button>
            </div>
        </div>

        <button type="submit" class="login-button">
            Login
        </button>

    </form>

    <div class="login-footer">
        Belum punya akun?
        <a href="register.php">Daftar sekarang</a>
    </div>

</div>

<script>
    function togglePassword() {
        const password = document.getElementById('password');

        if (password.type === 'password') {
            password.type = 'text';
        } else {
            password.type = 'password';
        }
    }
</script>

</body>
</html>