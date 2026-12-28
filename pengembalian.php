<?php
session_start();
if (empty($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$nimAktor   = $_SESSION['nim'] ?? '-';
$kelasAktor = $_SESSION['kelas'] ?? '-';
$roleAktif  = strtolower(trim($_SESSION['role'] ?? 'mahasiswa'));

if (!empty($_SESSION['username'])) {
    $namaAktor = strtoupper(htmlspecialchars($_SESSION['username']));
} else {
    $namaAktor = "ADMIN";
}

$cekAnggota = mysqli_query($koneksi, "SHOW TABLES LIKE 'data_anggota'");
if ($cekAnggota && mysqli_num_rows($cekAnggota) > 0 && !empty($_SESSION['username'])) {
    $userEsc = mysqli_real_escape_string($koneksi, trim($_SESSION['username']));
    $qProfil = mysqli_query($koneksi, "SELECT * FROM data_anggota WHERE nama = '$userEsc' OR nim = '$userEsc' LIMIT 1");
    if ($qProfil && mysqli_num_rows($qProfil) > 0) {
        $rowProfil = mysqli_fetch_assoc($qProfil);
        if (!empty($rowProfil['nim']))   { $nimAktor   = $rowProfil['nim']; }
        if (!empty($rowProfil['kelas'])) { $kelasAktor = $rowProfil['kelas']; }
        if (empty($_SESSION['role']) && !empty($rowProfil['role'])) {
            $roleAktif = strtolower(trim((string) $rowProfil['role']));
        }
    }
}

$isPetugas = in_array($roleAktif, ['petugas', 'admin'], true);

$pesanSukses = '';
$pesanError  = '';

// Cek apakah kolom tgl_dikembalikan tersedia pada transaksi_peminjaman
$adaKolomTglDikembalikan = false;
$cekTabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi_peminjaman'");
if ($cekTabel && mysqli_num_rows($cekTabel) > 0) {
    $qKolom = mysqli_query($koneksi, "SHOW COLUMNS FROM transaksi_peminjaman LIKE 'tgl_dikembalikan'");
    if ($qKolom && mysqli_num_rows($qKolom) > 0) {
        $adaKolomTglDikembalikan = true;
    }
}

// Proses pengembalian buku saat tombol PENGEMBALIAN diklik (khusus petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_transaksi'])) {
    if (!$isPetugas) {
        $pesanError = "Akses ditolak: hanya petugas yang dapat memproses pengembalian buku.";
    } else {
        $idTransaksi = (int) $_POST['id_transaksi'];

        if ($idTransaksi > 0) {
            $qAmbil = mysqli_query($koneksi, "SELECT * FROM transaksi_peminjaman WHERE id = $idTransaksi AND status = 'Dipinjam' LIMIT 1");
            if ($qAmbil && mysqli_num_rows($qAmbil) > 0) {
                $trx = mysqli_fetch_assoc($qAmbil);
                $kodeBuku       = mysqli_real_escape_string($koneksi, $trx['kode_buku'] ?? '');
                $judulBuku      = mysqli_real_escape_string($koneksi, $trx['judul_buku'] ?? '');
                $tglKembaliReal = date('Y-m-d');

                if ($adaKolomTglDikembalikan) {
                    $sqlUpdateTrx = "UPDATE transaksi_peminjaman
                                     SET status = 'Kembali', tgl_dikembalikan = '$tglKembaliReal'
                                     WHERE id = $idTransaksi";
                } else {
                    $sqlUpdateTrx = "UPDATE transaksi_peminjaman
                                     SET status = 'Kembali'
                                     WHERE id = $idTransaksi";
                }

                $updateTrx = mysqli_query($koneksi, $sqlUpdateTrx);

                if ($updateTrx) {
                    if ($kodeBuku !== '') {
                        mysqli_query($koneksi, "UPDATE data_buku SET stok = stok + 1 WHERE kode = '$kodeBuku'");
                    } elseif ($judulBuku !== '') {
                        mysqli_query($koneksi, "UPDATE data_buku SET stok = stok + 1 WHERE judul = '$judulBuku'");
                    }
                    $pesanSukses = "Buku \"" . ($trx['judul_buku'] ?? '') . "\" berhasil dikembalikan dan tercatat ke Laporan.";
                } else {
                    $pesanError = "Gagal memperbarui status pengembalian: " . mysqli_error($koneksi);
                }
            } else {
                $pesanError = "Data transaksi tidak ditemukan atau sudah dikembalikan.";
            }
        }
    }
}

// Pencarian & pengambilan data transaksi berstatus 'Dipinjam'
$keyword    = trim($_GET['cari'] ?? '');
$keywordEsc = mysqli_real_escape_string($koneksi, $keyword);

$sqlPinjam = "SELECT * FROM transaksi_peminjaman WHERE status = 'Dipinjam'";
if ($keyword !== '') {
    $sqlPinjam .= " AND (nama_anggota LIKE '%$keywordEsc%' OR judul_buku LIKE '%$keywordEsc%' OR kode_transaksi LIKE '%$keywordEsc%')";
}
$sqlPinjam .= " ORDER BY id DESC";

$daftarPinjamAktif = [];
$qPinjamAktif = mysqli_query($koneksi, $sqlPinjam);
if ($qPinjamAktif) {
    while ($row = mysqli_fetch_assoc($qPinjamAktif)) {
        $daftarPinjamAktif[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian - Perpustakaan Kelas</title>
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
                <img src="" alt="Logo" class="object-cover w-full h-full">
            </div>
            <h1 class="text-md md:text-lg font-bold text-gold-dark tracking-wide">APLIKASI PEMINJAMAN BUKU PERPUSTAKAAN KELAS</h1>
        </div>
        <div class="flex items-center space-x-4">
            <form method="GET" action="pengembalian.php" class="relative hidden sm:block">
                <input type="text" id="inputCariTransaksi" name="cari" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="CARI PEMINJAM / BUKU..." class="px-4 py-1.5 pl-9 border border-gold rounded-lg text-sm bg-gold-soft text-amber-950 placeholder-amber-800/70 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gold-accent text-sm"></i>
            </form>
            <div onclick="toggleProfilModal()" class="flex items-center space-x-2 bg-gold px-3 py-1.5 rounded-lg border border-gold cursor-pointer hover:bg-amber-300 hover-timbul text-amber-950">
                <i class="fa-solid fa-user text-gold-dark"></i>
                <span id="profilName" class="text-sm font-semibold text-amber-950"><?php echo $namaAktor; ?></span>
            </div>
        </div>
    </header>

    <div class="flex flex-1 relative">
        <!-- SIDEBAR -->
        <aside id="sidebar" class="w-64 bg-white border-r border-amber-200 p-4 space-y-2 transition-all duration-300 absolute md:relative z-10 h-full shadow-md md:shadow-none">

            <a href="dashboard.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-chart-pie w-5 text-gold-accent"></i><span>DASHBOARD</span>
            </a>
            <a href="data_anggota.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-users w-5 text-gold-accent"></i><span>DATA ANGGOTA</span>
            </a>
            <a href="data_buku.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-book w-5 text-gold-accent"></i><span>DATA BUKU</span>
            </a>

            <div>
                <button type="button" onclick="toggleDropdownTransaksi()" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-bold bg-gold text-amber-950 border border-gold flex items-center justify-between hover-timbul cursor-pointer">
                    <span class="flex items-center space-x-3"><i class="fa-solid fa-right-left w-5 text-gold-dark"></i><span>TRANSAKSI</span></span>
                    <i id="transaksiArrow" class="fa-solid fa-chevron-down text-xs text-gold-accent rotate-180"></i>
                </button>
                <div id="subTransaksi" class="pl-6 space-y-1 mt-1">
                    <a href="transaksi_peminjaman.php" class="block px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gold-soft hover:text-amber-950 hover-timbul"><i class="fa-solid fa-arrow-up-right-from-square mr-2 text-gold-accent"></i>PEMINJAMAN</a>
                    <a href="pengembalian.php" class="block px-4 py-2 rounded-lg text-sm bg-gold-soft text-amber-950 border border-gold font-semibold hover-timbul"><i class="fa-solid fa-arrow-rotate-left mr-2 text-gold-accent"></i>PENGEMBALIAN</a>
                </div>
            </div>

            <div>
                <a href="laporan.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-file-lines w-5 text-gold-accent"></i><span>LAPORAN</span>
                </a>
            </div>

            <div class="pt-6">
                <a href="logout.php" class="w-full text-left px-4 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-right-from-bracket w-5"></i><span>LOGOUT</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold text-gold-dark">BUKU YANG DIPINJAM — <span id="actorName"><?php echo $namaAktor; ?></span></h2>
                <a href="laporan.php" class="inline-flex items-center space-x-2 bg-gold text-amber-950 border border-gold px-4 py-2 rounded-lg text-sm font-semibold hover:bg-amber-300 hover-timbul">
                    <i class="fa-solid fa-file-lines text-gold-dark"></i><span>LIHAT LAPORAN</span>
                </a>
            </div>

            <div id="containerPengembalian" class="max-w-xl mx-auto space-y-4">
                <?php if ($pesanSukses !== ''): ?>
                    <div class="p-4 rounded-xl bg-green-50 border border-green-300 text-green-900 text-sm font-medium shadow-sm">
                        <?php echo htmlspecialchars($pesanSukses); ?>
                    </div>
                <?php endif; ?>

                <?php if ($pesanError !== ''): ?>
                    <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-900 text-sm font-medium shadow-sm">
                        <?php echo htmlspecialchars($pesanError); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($daftarPinjamAktif)): ?>
                    <div class="bg-white p-6 rounded-xl border border-amber-200 text-center text-gray-500 shadow-sm">
                        Tidak ada buku yang sedang dipinjam atau hasil pencarian tidak ditemukan.
                    </div>
                <?php else: ?>
                    <?php foreach ($daftarPinjamAktif as $item): ?>
                        <div class="bg-white p-6 rounded-xl border border-amber-200 shadow-sm space-y-4 hover-timbul">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">NAMA</label>
                                <input type="text" value="<?php echo htmlspecialchars($item['nama_anggota']); ?>" readonly class="w-full px-4 py-2 border border-gold rounded-lg bg-gold-soft text-amber-950">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">JUDUL BUKU</label>
                                <input type="text" value="<?php echo htmlspecialchars($item['judul_buku']); ?>" readonly class="w-full px-4 py-2 border border-gold rounded-lg bg-gold-soft text-amber-950">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">TANGGAL PEMINJAMAN</label>
                                <input type="text" value="<?php echo htmlspecialchars($item['tgl_pinjam']); ?>" readonly class="w-full px-4 py-2 border border-gold rounded-lg bg-gold-soft text-amber-950">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">TENGGAT PENGEMBALIAN</label>
                                <input type="text" value="<?php echo htmlspecialchars($item['tgl_kembali']); ?>" readonly class="w-full px-4 py-2 border border-gold rounded-lg bg-gold-soft text-amber-950">
                            </div>
                            <?php if ($isPetugas): ?>
                                <form method="POST" action="pengembalian.php" class="pt-2 text-center">
                                    <input type="hidden" name="id_transaksi" value="<?php echo (int) $item['id']; ?>">
                                    <button type="submit" class="w-full btn-gold text-white py-2.5 rounded-lg font-semibold transition shadow hover-timbul cursor-pointer">PENGEMBALIAN</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
        function toggleDropdownTransaksi() {
            document.getElementById('subTransaksi').classList.toggle('hidden');
            document.getElementById('transaksiArrow').classList.toggle('rotate-180');
        }
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('md:w-64');
            sidebar.classList.toggle('w-16');
        }
        function toggleProfilModal() {
            document.getElementById('profilModal').classList.toggle('hidden');
        }
    </script>
</body>
</html>
