<?php
session_start();
if (empty($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$nimAktor     = $_SESSION['nim'] ?? '-';
$kelasAktor   = $_SESSION['kelas'] ?? '-';
$prodiAktor   = $_SESSION['prodi'] ?? '-';
$jurusanAktor = $_SESSION['jurusan'] ?? '-';

$roleAktif = strtolower(trim($_SESSION['role'] ?? 'mahasiswa'));

$cekAnggota = mysqli_query($koneksi, "SHOW TABLES LIKE 'data_anggota'");
if ($cekAnggota && mysqli_num_rows($cekAnggota) > 0 && !empty($_SESSION['username'])) {
    $userEsc = mysqli_real_escape_string($koneksi, trim($_SESSION['username']));
    $qProfil = mysqli_query($koneksi, "SELECT * FROM data_anggota WHERE nama = '$userEsc' OR nim = '$userEsc' LIMIT 1");
    if ($qProfil && mysqli_num_rows($qProfil) > 0) {
        $rowProfil = mysqli_fetch_assoc($qProfil);
        if (!empty($rowProfil['nim']))     { $nimAktor     = $rowProfil['nim']; }
        if (!empty($rowProfil['kelas']))   { $kelasAktor   = $rowProfil['kelas']; }
        if (empty($_SESSION['role']) && !empty($rowProfil['role'])) {
            $roleAktif = strtolower(trim((string) $rowProfil['role']));
        }
    }
}

$isPetugas = in_array($roleAktif, ['petugas', 'mahasiswa'], true);

if (!empty($_SESSION['username'])) {
    $namaAktor = strtoupper(htmlspecialchars($_SESSION['username']));
} else {
    $namaAktor = "ADMIN";
}

// Ambil total data buku & kategori unik secara otomatis dari tabel data_buku
$totalKoleksi = 0;
$kategoriUnik = 0;
$qBuku = mysqli_query($koneksi, "SELECT COUNT(*) AS jml_buku, COUNT(DISTINCT kategori) AS jml_kategori FROM data_buku");
if ($qBuku) {
    $dataBuku = mysqli_fetch_assoc($qBuku);
    $totalKoleksi = (int) ($dataBuku['jml_buku'] ?? 0);
    $kategoriUnik = (int) ($dataBuku['jml_kategori'] ?? 0);
}

// Ambil total anggota secara otomatis dari tabel data_anggota
$totalAnggota = 0;
$qAnggota = mysqli_query($koneksi, "SELECT COUNT(*) AS jml_anggota FROM data_anggota");
if ($qAnggota) {
    $dataAnggota = mysqli_fetch_assoc($qAnggota);
    $totalAnggota = (int) ($dataAnggota['jml_anggota'] ?? 0);
}

// Ambil total peminjaman & pengembalian secara otomatis dari tabel transaksi_peminjaman
$totalPinjam = 0;
$totalKembali = 0;
$cekTabelTransaksi = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi_peminjaman'");
if ($cekTabelTransaksi && mysqli_num_rows($cekTabelTransaksi) > 0) {
    $qPinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM transaksi_peminjaman");
    if ($qPinjam) {
        $totalPinjam = (int) (mysqli_fetch_assoc($qPinjam)['jml'] ?? 0);
    }

    $qKembali = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM transaksi_peminjaman WHERE status = 'Kembali'");
    if ($qKembali) {
        $totalKembali = (int) (mysqli_fetch_assoc($qKembali)['jml'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Perpustakaan Kelas</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-cream { background-color: #FDFBF7; }
        .bg-gold-soft { background-color: #FEF3C7; }
        .bg-gold { background-color: #FDE68A; }
        .text-gold-dark { color: #92400E; }
        .text-gold-accent { color: #B45309; }
        .border-gold { border-color: #F59E0B; }
        .btn-gold { background-color: #D97706; }
        .btn-gold:hover { background-color: #B45309; }

        /* Efek timbul saat kursor mengarah ke menu / tombol / kartu */
        .hover-timbul {
            transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .hover-timbul:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(180, 83, 9, 0.16);
        }
    </style>
</head>
<body class="bg-cream text-gray-800 font-sans min-h-screen flex flex-col">

    <!-- TOP HEADER -->
    <header class="bg-white border-b border-amber-200 px-6 py-3 flex items-center justify-between shadow-sm relative z-20">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-gold-soft rounded-lg flex items-center justify-center border border-gold overflow-hidden">
                <img src="logo perpustakaan.jpg" alt="Logo" class="object-cover w-full h-full">
            </div>
            <h1 class="text-md md:text-lg font-bold text-gold-dark tracking-wide">APLIKASI PEMINJAMAN BUKU PERPUSTAKAAN KELAS</h1>
        </div>
        <div class="flex items-center space-x-4">
            <div class="relative hidden sm:block">
                <input type="text" id="inputCariDashboard" onkeyup="filterDashboard()" placeholder="CARI DI DASHBOARD..." class="px-4 py-1.5 pl-9 border border-gold rounded-lg text-sm bg-gold-soft text-amber-950 placeholder-amber-800/70 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gold-accent text-sm"></i>
            </div>
            <div onclick="toggleProfilModal()" class="flex items-center space-x-2 bg-gold px-3 py-1.5 rounded-lg border border-gold cursor-pointer hover:bg-amber-300 hover-timbul text-amber-950">
                <i class="fa-solid fa-user text-gold-dark"></i>
                <span class="text-sm font-semibold text-amber-950"><?php echo $namaAktor; ?></span>
            </div>
        </div>
    </header>

    <div class="flex flex-1 relative">
        <!-- SIDEBAR -->
        <aside id="sidebar" class="w-64 bg-white border-r border-amber-200 p-4 space-y-2 transition-all duration-300 relative z-20 min-h-full shadow-md md:shadow-none">

            <a href="dashboard.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-bold bg-gold text-amber-950 border border-gold flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-chart-pie w-5 text-gold-dark"></i><span>DASHBOARD</span>
            </a>

            <a href="data_anggota.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-users w-5 text-gold-accent"></i><span>DATA ANGGOTA</span>
            </a>

            <a href="data_buku.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-book w-5 text-gold-accent"></i><span>DATA BUKU</span>
            </a>

            <div>
                <button type="button" onclick="toggleDropdownTransaksi()" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center justify-between hover-timbul cursor-pointer">
                    <span class="flex items-center space-x-3"><i class="fa-solid fa-right-left w-5 text-gold-accent"></i><span>TRANSAKSI</span></span>
                    <i id="transaksiArrow" class="fa-solid fa-chevron-down text-xs transition-transform duration-200"></i>
                </button>
                <div id="subTransaksi" class="hidden pl-6 space-y-1 mt-1">
                    <a href="transaksi_peminjaman.php" class="block px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gold-soft hover:text-amber-950 hover-timbul"><i class="fa-solid fa-arrow-up-right-from-square mr-2 text-gold-accent"></i>PEMINJAMAN</a>
                    <a href="pengembalian.php" class="block px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gold-soft hover:text-amber-950 hover-timbul"><i class="fa-solid fa-arrow-rotate-left mr-2 text-gold-accent"></i>PENGEMBALIAN</a>
                </div>
            </div>

            <?php if ($isPetugas): ?>
            <div>
                <a href="laporan.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-file-lines w-5 text-gold-accent"></i><span>LAPORAN</span>
                </a>
            </div>
            <?php endif; ?>

            <div class="pt-6">
                <a href="logout.php" class="w-full text-left px-4 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-right-from-bracket w-5"></i><span>LOGOUT</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-8 space-y-6 relative z-10">
            <h2 class="text-xl font-bold text-gold-dark">SELAMAT DATANG <span><?php echo $namaAktor; ?></span></h2>

            <div class="bg-white p-6 rounded-xl border border-amber-200 shadow-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <a href="data_buku.php" class="card-stat hover-timbul bg-gold-soft p-6 rounded-lg border border-gold text-center shadow-sm block" data-title="total koleksi buku">
                        <h3 class="text-amber-900 font-semibold mb-2">TOTAL KOLEKSI BUKU</h3>
                        <p class="text-3xl font-bold text-gold-dark"><?php echo $totalKoleksi; ?></p>
                    </a>

                    <a href="data_anggota.php" class="card-stat hover-timbul bg-gold-soft p-6 rounded-lg border border-gold text-center shadow-sm block" data-title="total anggota">
                        <h3 class="text-amber-900 font-semibold mb-2">TOTAL ANGGOTA</h3>
                        <p class="text-3xl font-bold text-gold-dark"><?php echo $totalAnggota; ?></p>
                    </a>

                    <a href="transaksi_peminjaman.php" class="card-stat hover-timbul bg-gold-soft p-6 rounded-lg border border-gold text-center shadow-sm block" data-title="total peminjaman">
                        <h3 class="text-amber-900 font-semibold mb-2">TOTAL PEMINJAMAN</h3>
                        <p class="text-3xl font-bold text-gold-dark"><?php echo $totalPinjam; ?></p>
                    </a>

                    <a href="pengembalian.php" class="card-stat hover-timbul bg-gold-soft p-6 rounded-lg border border-gold text-center shadow-sm block" data-title="total pengembalian">
                        <h3 class="text-amber-900 font-semibold mb-2">TOTAL PENGEMBALIAN</h3>
                        <p class="text-3xl font-bold text-gold-dark"><?php echo $totalKembali; ?></p>
                    </a>

                </div>
            </div>
        </main>
    </div>

    <!-- MODAL PROFIL -->
    <div id="profilModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white p-6 rounded-xl w-full max-w-sm shadow-xl border border-amber-200">
            <h3 class="text-lg font-bold text-gold-dark mb-4">Informasi Profil</h3>
            <div class="space-y-2 text-sm text-gray-700">
                <p>Username: <strong><?php echo $namaAktor; ?></strong></p>
                <p>Role: <strong><?php echo htmlspecialchars(strtoupper($roleAktif)); ?></strong></p>
                <p>NIM: <strong><?php echo htmlspecialchars($nimAktor); ?></strong></p>
                <p>Kelas: <strong><?php echo htmlspecialchars($kelasAktor); ?></strong></p>
            </div>
            <button type="button" onclick="toggleProfilModal()" class="w-full btn-gold text-white py-2 rounded-lg text-sm font-semibold mt-5 hover-timbul cursor-pointer">Tutup</button>
        </div>
    </div>


    <script>
        function filterDashboard() {
            const input = document.getElementById('inputCariDashboard');
            const keyword = input ? input.value.toLowerCase() : '';
            const cards = document.querySelectorAll('.card-stat');

            cards.forEach(card => {
                const title = (card.getAttribute('data-title') || '').toLowerCase();
                if (!keyword || title.includes(keyword)) {
                    card.style.display = "block";
                } else {
                    card.style.display = "none";
                }
            });
        }

        function toggleDropdownTransaksi() {
            const sub = document.getElementById('subTransaksi');
            const arrow = document.getElementById('transaksiArrow');
            if (sub) {
                sub.classList.toggle('hidden');
            }
            if (arrow) {
                arrow.classList.toggle('rotate-180');
            }
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('md:w-64');
                sidebar.classList.toggle('w-16');
            }
        }

        function toggleProfilModal() {
            const modal = document.getElementById('profilModal');
            if (modal) {
                modal.classList.toggle('hidden');
            }
        }
    </script>
</body>
</html>
