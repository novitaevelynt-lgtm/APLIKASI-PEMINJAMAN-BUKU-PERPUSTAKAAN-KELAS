<?php
session_start();
include 'koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (!empty($_SESSION['username'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$userAktif = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $userAktif = $username;

    if (empty($username) || empty($password)) {
        $error = "Username dan password wajib diisi!";
    } else {
        $userEsc = mysqli_real_escape_string($koneksi, $username);
        $passEsc = mysqli_real_escape_string($koneksi, $password);

        $query = mysqli_query(
            $koneksi,
            "SELECT id, username, role FROM user WHERE username='$userEsc' AND password='$passEsc' LIMIT 1"
        );

        if ($query && mysqli_num_rows($query) > 0) {
            $row = mysqli_fetch_assoc($query);
            session_regenerate_id(true);
            $_SESSION['username'] = $row['username'];
            $_SESSION['role']     = $row['role'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Perpustakaan Kelas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #FDFBF7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 16px;
        }
        .login-container {
            width: 100%;
            max-width: 430px;
            padding: 30px;
            background: #FFFFFF;
            border-radius: 14px;
            box-shadow: 0 6px 20px rgba(180, 83, 9, 0.1);
            border: 1.5px solid #F59E0B;
        }
        .text-gold-dark {
            color: #92400E;
        }
        .text-gold-accent {
            color: #B45309;
        }
        .bg-gold-soft {
            background-color: #FEF3C7;
        }
        .border-gold {
            border-color: #F59E0B !important;
        }
        .btn-gold {
            background-color: #D97706;
            border-color: #D97706;
            color: #FFFFFF;
        }
        .btn-gold:hover {
            background-color: #B45309;
            border-color: #B45309;
            color: #FFFFFF;
        }
        .form-control:focus {
            border-color: #D97706;
            box-shadow: 0 0 0 0.2rem rgba(217, 119, 6, 0.22);
        }
        .login-logo {
            width: 76px;
            height: 76px;
            object-fit: contain;
            border-radius: 10px;
            background-color: #FEF3C7;
            padding: 6px;
            border: 1px solid #F59E0B;
        }
        .hover-timbul {
            transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .hover-timbul:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(180, 83, 9, 0.18);
        }
    </style>
</head>
<body>

    <div class="login-container hover-timbul">
        <div class="text-center mb-2">
            <img src="logo perpustakaan.jpg" alt="Logo Perpustakaan" class="login-logo">
        </div>

        <h2 class="text-center fw-bold mb-1 fs-4 text-gold-dark">LOGIN</h2>
        <p class="text-center text-muted small mb-4">Aplikasi Peminjaman Buku Perpustakaan Kelas</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" onsubmit="return validasiLogin()">
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold text-gold-dark">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-gold-soft text-gold-accent border-gold">
                        <i class="fas fa-user"></i>
                    </span>
                    <input type="text" name="username" class="form-control border-gold" id="username" placeholder="Masukkan username" value="<?php echo htmlspecialchars($userAktif); ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold text-gold-dark">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-gold-soft text-gold-accent border-gold">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input type="password" name="password" class="form-control border-gold" id="password" placeholder="Masukkan password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-gold w-100 py-2 fw-semibold hover-timbul">
                <i class="fas fa-sign-in-alt me-2"></i>Masuk
            </button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function validasiLogin() {
            const user = document.getElementById('username').value.trim();
            const pass = document.getElementById('password').value.trim();
            if (!user || !pass) {
                alert('Username dan password tidak boleh kosong!');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
