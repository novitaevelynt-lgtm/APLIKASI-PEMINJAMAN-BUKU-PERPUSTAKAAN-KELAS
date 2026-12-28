<?php
session_start();
if (empty($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$nimAktor        = $_SESSION['nim'] ?? '-';
$kelasAktor      = $_SESSION['kelas'] ?? '-';
$roleAktif       = strtolower(trim($_SESSION['role'] ?? 'mahasiswa'));
$usernameAsli    = trim((string) $_SESSION['username']);
$namaResmiProfil = $usernameAsli;

if (!empty($_SESSION['username'])) {
    $namaAktor = strtoupper(htmlspecialchars($_SESSION['username']));
} else {
    $namaAktor = "ADMIN";
}

$cekAnggota = mysqli_query($koneksi, "SHOW TABLES LIKE 'data_anggota'");
if ($cekAnggota && mysqli_num_rows($cekAnggota) > 0 && !empty($_SESSION['username'])) {
    $userEsc = mysqli_real_escape_string($koneksi, $usernameAsli);
    $qProfil = mysqli_query($koneksi, "SELECT * FROM data_anggota WHERE nama = '$userEsc' OR nim = '$userEsc' LIMIT 1");
    if ($qProfil && mysqli_num_rows($qProfil) > 0) {
        $rowProfil = mysqli_fetch_assoc($qProfil);
        if (!empty($rowProfil['nama']))  { $namaResmiProfil = $rowProfil['nama']; }
        if (!empty($rowProfil['nim']))   { $nimAktor        = $rowProfil['nim']; }
        if (!empty($rowProfil['kelas'])) { $kelasAktor      = $rowProfil['kelas']; }
        if (empty($_SESSION['role']) && !empty($rowProfil['role'])) {
            $roleAktif = strtolower(trim((string) $rowProfil['role']));
        }
    }
}

$namaDefaultPeminjam = $namaResmiProfil !== '' ? $namaResmiProfil : $usernameAsli;
$isPetugas = in_array($roleAktif, ['petugas', 'admin'], true);

function evaluasiKeputusanPeminjaman(bool $A, bool $B, bool $C): array
{
    $notA = !$A;
    $notB = !$B;
    $notC = !$C;

    // Buku hanya bisa dipinjam jika anggota valid/aktif (A), stok buku > 0 (B), dan tidak ada pinjaman aktif (C)
    $bisaPinjam = $A && $B && $C;

    if (!$bisaPinjam) {
        if ($notA) {
            $pesan = 'Tidak Bisa Melakukan Peminjaman (Data Anggota Tidak Valid atau Tidak Aktif)';
        } elseif ($notB) {
            $pesan = 'Tidak Bisa Melakukan Peminjaman (Stok Tidak Tersedia)';
        } else {
            $pesan = 'Tidak Bisa Melakukan Peminjaman (Masih Memiliki Tanggungan Pinjaman Aktif)';
        }
    } else {
        $pesan = 'Bisa Melakukan Peminjaman (Anggota Terdaftar, Stok Tersedia, dan Tidak Ada Tanggungan Aktif)';
    }

    return [
        'bisa_pinjam' => $bisaPinjam,
        'F'           => $bisaPinjam ? 1 : 0,
        'not_a'       => $notA ? 1 : 0,
        'not_b'       => $notB ? 1 : 0,
        'not_c'       => $notC ? 1 : 0,
        'pesan'       => $pesan,
    ];
}

// Kontrol UI murni lewat PHP ($_GET) tanpa JavaScript
$bukaTransaksi = isset($_GET['transaksi']) ? ($_GET['transaksi'] === '1') : true;
$bukaProfil    = isset($_GET['profil']) && $_GET['profil'] === '1';
$sidebarMini   = isset($_GET['mini']) && $_GET['mini'] === '1';

$queryToggleTransaksi = http_build_query([
    'transaksi' => $bukaTransaksi ? '0' : '1',
    'profil'    => $bukaProfil ? '1' : '0',
    'mini'      => $sidebarMini ? '1' : '0',
]);

$queryToggleProfil = http_build_query([
    'transaksi' => $bukaTransaksi ? '1' : '0',
    'profil'    => $bukaProfil ? '0' : '1',
    'mini'      => $sidebarMini ? '1' : '0',
]);

$queryToggleMini = http_build_query([
    'transaksi' => $bukaTransaksi ? '1' : '0',
    'profil'    => $bukaProfil ? '1' : '0',
    'mini'      => $sidebarMini ? '0' : '1',
]);

$keputusan       = null;
$pesanSimpan     = '';
$errorSimpan     = '';
$namaInput       = $namaDefaultPeminjam;
$judulInput      = '';
$tglPinjamInput  = date('Y-m-d');
$tglKembaliInput = date('Y-m-d', strtotime('+7 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nama anggota dikunci mengikuti user yang sedang login
    $namaInput       = $namaDefaultPeminjam;
    $judulInput      = trim($_POST['peminjamBuku'] ?? '');
    $tglPinjamInput  = $_POST['tglPinjam'] ?? date('Y-m-d');
    $tglKembaliInput = $_POST['tglKembali'] ?? date('Y-m-d', strtotime('+7 days', strtotime($tglPinjamInput)));

    $namaEsc  = mysqli_real_escape_string($koneksi, $namaInput);
    $judulEsc = mysqli_real_escape_string($koneksi, $judulInput);

    // Cek anggota di data_anggota (jika tabel tersedia)
    $nimAnggota = '';
    $namaResmi  = $namaInput;
    $adaAnggota = false;
    $cekTabelAnggota = mysqli_query($koneksi, "SHOW TABLES LIKE 'data_anggota'");
    if ($cekTabelAnggota && mysqli_num_rows($cekTabelAnggota) > 0) {
        $qAng = mysqli_query($koneksi, "SELECT * FROM data_anggota WHERE nama = '$namaEsc' OR nim = '$namaEsc' LIMIT 1");
        if ($qAng && mysqli_num_rows($qAng) > 0) {
            $rowAng = mysqli_fetch_assoc($qAng);
            $nimAnggota = $rowAng['nim'] ?? '';
            $namaResmi  = $rowAng['nama'] ?? $namaInput;
            $adaAnggota = true;
        }
    }

    // Cek buku dan stok di data_buku
    $kodeBuku   = '';
    $judulResmi = $judulInput;
    $stokBuku   = 0;
    $adaBuku    = false;
    $cekTabelBuku = mysqli_query($koneksi, "SHOW TABLES LIKE 'data_buku'");
    if ($cekTabelBuku && mysqli_num_rows($cekTabelBuku) > 0) {
        $qBk = mysqli_query($koneksi, "SELECT * FROM data_buku WHERE judul = '$judulEsc' OR kode = '$judulEsc' LIMIT 1");
        if ($qBk && mysqli_num_rows($qBk) > 0) {
            $rowBk = mysqli_fetch_assoc($qBk);
            $kodeBuku   = $rowBk['kode'] ?? '';
            $judulResmi = $rowBk['judul'] ?? $judulInput;
            $stokBuku   = isset($rowBk['stok']) ? (int) $rowBk['stok'] : 0;
            $adaBuku    = true;
        }
    }

    // Nilai kondisi A, B, C
    $A = ($namaInput !== '') && ($adaAnggota || !($cekTabelAnggota && mysqli_num_rows($cekTabelAnggota) > 0));
    $B = ($judulInput !== '') && $adaBuku && ($stokBuku > 0);
    $C = true;

    $qCekAktif = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM transaksi_peminjaman WHERE nama_anggota = '" . mysqli_real_escape_string($koneksi, $namaResmi) . "' AND status = 'Dipinjam'");
    if ($qCekAktif) {
        $jmlAktif = (int) (mysqli_fetch_assoc($qCekAktif)['jml'] ?? 0);
        $C = ($jmlAktif === 0);
    }

    $keputusan = evaluasiKeputusanPeminjaman($A, $B, $C);

    if ($keputusan['bisa_pinjam']) {
        $kodeTransaksi = 'PJM-' . date('YmdHis') . rand(10, 99);
        $nimEsc        = mysqli_real_escape_string($koneksi, $nimAnggota);
        $namaResmiEsc  = mysqli_real_escape_string($koneksi, $namaResmi);
        $kodeBukuEsc   = mysqli_real_escape_string($koneksi, $kodeBuku);
        $judulResmiEsc = mysqli_real_escape_string($koneksi, $judulResmi);
        $tglPinjamEsc  = mysqli_real_escape_string($koneksi, $tglPinjamInput);
        $tglKembaliEsc = mysqli_real_escape_string($koneksi, $tglKembaliInput);

        $insert = mysqli_query(
            $koneksi,
            "INSERT INTO transaksi_peminjaman (kode_transaksi, nim, nama_anggota, kode_buku, judul_buku, tgl_pinjam, tgl_kembali, status)
             VALUES ('$kodeTransaksi', '$nimEsc', '$namaResmiEsc', '$kodeBukuEsc', '$judulResmiEsc', '$tglPinjamEsc', '$tglKembaliEsc', 'Dipinjam')"
        );

        if ($insert) {
            if ($kodeBuku !== '') {
                mysqli_query($koneksi, "UPDATE data_buku SET stok = GREATEST(stok - 1, 0) WHERE kode = '$kodeBukuEsc'");
            }
            $pesanSimpan = "Peminjaman tersimpan ($kodeTransaksi). Data sekarang muncul di halaman Pengembalian dan Laporan.";
            $namaInput   = $namaDefaultPeminjam;
            $judulInput  = '';
        } else {
            $errorSimpan = "Gagal menyimpan peminjaman: " . mysqli_error($koneksi);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman - Perpustakaan Kelas</title>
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

        /* Efek timbul saat kursor mengarah ke menu / tombol / badge */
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
            <a href="transaksi_peminjaman.php?<?php echo htmlspecialchars($queryToggleProfil); ?>" class="flex items-center space-x-2 bg-gold px-3 py-1.5 rounded-lg border border-gold hover:bg-amber-300 hover-timbul text-amber-950">
                <i class="fa-solid fa-user text-gold-dark"></i>
                <span class="text-sm font-semibold text-amber-950"><?php echo $namaAktor; ?></span>
            </a>
        </div>
    </header>

    <div class="flex flex-1 relative">
        <!-- SIDEBAR -->
        <aside class="<?php echo $sidebarMini ? 'w-20' : 'w-64'; ?> bg-white border-r border-amber-200 p-4 space-y-2 transition-all duration-300 relative z-10 min-h-full">

            <a href="dashboard.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-chart-pie w-5 text-gold-accent"></i>
                <?php if (!$sidebarMini): ?><span>DASHBOARD</span><?php endif; ?>
            </a>
            <a href="data_anggota.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-users w-5 text-gold-accent"></i>
                <?php if (!$sidebarMini): ?><span>DATA ANGGOTA</span><?php endif; ?>
            </a>
            <a href="data_buku.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-book w-5 text-gold-accent"></i>
                <?php if (!$sidebarMini): ?><span>DATA BUKU</span><?php endif; ?>
            </a>

            <div>
                <a href="transaksi_peminjaman.php?<?php echo htmlspecialchars($queryToggleTransaksi); ?>" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-bold bg-gold text-amber-950 border border-gold flex items-center justify-between hover-timbul">
                    <span class="flex items-center space-x-3">
                        <i class="fa-solid fa-right-left w-5 text-gold-dark"></i>
                        <?php if (!$sidebarMini): ?><span>TRANSAKSI</span><?php endif; ?>
                    </span>
                    <?php if (!$sidebarMini): ?>
                        <i class="fa-solid fa-chevron-down text-xs text-gold-accent <?php echo $bukaTransaksi ? 'rotate-180' : ''; ?>"></i>
                    <?php endif; ?>
                </a>
                <?php if ($bukaTransaksi && !$sidebarMini): ?>
                    <div class="pl-6 space-y-1 mt-1">
                        <a href="transaksi_peminjaman.php" class="block px-4 py-2 rounded-lg text-sm bg-gold-soft text-amber-950 border border-gold font-semibold hover-timbul"><i class="fa-solid fa-arrow-up-right-from-square mr-2 text-gold-accent"></i>PEMINJAMAN</a>
                        <a href="pengembalian.php" class="block px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gold-soft hover:text-amber-950 hover-timbul"><i class="fa-solid fa-arrow-rotate-left mr-2 text-gold-accent"></i>PENGEMBALIAN</a>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <a href="laporan.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-file-lines w-5 text-gold-accent"></i>
                    <?php if (!$sidebarMini): ?><span>LAPORAN</span><?php endif; ?>
                </a>
            </div>

            <div class="pt-6">
                <a href="logout.php" class="w-full text-left px-4 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-right-from-bracket w-5"></i>
                    <?php if (!$sidebarMini): ?><span>LOGOUT</span><?php endif; ?>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-8 space-y-6">
            <h2 class="text-xl font-bold text-gold-dark">FORMULIR PEMINJAMAN — <span id="actorName"><?php echo $namaAktor; ?></span></h2>
            <div class="bg-white p-6 rounded-xl border border-amber-200 shadow-sm max-w-xl mx-auto">

                <?php if ($keputusan !== null && !$keputusan['bisa_pinjam']): ?>
                    <div class="mb-4 p-3.5 rounded-lg bg-red-50 border border-red-300 text-red-900 text-sm font-semibold flex items-center space-x-2.5">
                        <i class="fa-solid fa-circle-exclamation text-red-600 shrink-0"></i>
                        <span><?php echo htmlspecialchars($keputusan['pesan']); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($pesanSimpan !== ''): ?>
                    <div class="mb-4 p-3.5 rounded-lg bg-gold-soft border border-gold text-gold-dark text-sm font-semibold flex items-center space-x-2.5">
                        <i class="fa-solid fa-circle-check text-gold-accent shrink-0"></i>
                        <span><?php echo htmlspecialchars($pesanSimpan); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($errorSimpan !== ''): ?>
                    <div class="mb-4 p-3.5 rounded-lg bg-red-50 border border-red-300 text-red-900 text-sm font-semibold flex items-center space-x-2.5">
                        <i class="fa-solid fa-circle-exclamation text-red-600 shrink-0"></i>
                        <span><?php echo htmlspecialchars($errorSimpan); ?></span>
                    </div>
                <?php endif; ?>

                <form id="formPeminjaman" method="POST" action="transaksi_peminjaman.php" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">NAMA ANGGOTA</label>
                        <input type="text" id="peminjamNama" name="peminjamNama" readonly required value="<?php echo htmlspecialchars($namaInput); ?>" class="w-full px-4 py-2 border border-gold rounded-lg bg-gold-soft text-amber-950 font-semibold cursor-not-allowed focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">JUDUL BUKU</label>
                        <input type="text" id="peminjamBuku" name="peminjamBuku" required value="<?php echo htmlspecialchars($judulInput); ?>" class="w-full px-4 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Masukkan judul buku...">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">TANGGAL PEMINJAMAN</label>
                        <input type="date" id="tglPinjam" name="tglPinjam" required value="<?php echo htmlspecialchars($tglPinjamInput); ?>" class="w-full px-4 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">TENGGAT PENGEMBALIAN (Otomatis +7 Hari)</label>
                        <input type="date" id="tglKembali" name="tglKembali" required value="<?php echo htmlspecialchars($tglKembaliInput); ?>" class="w-full px-4 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div class="pt-2 text-center">
                        <button type="submit" class="w-full btn-gold text-white py-2.5 rounded-lg font-semibold shadow hover-timbul cursor-pointer">KONFIRMASI</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- MODAL PROFIL (TANPA JS) -->
    <?php if ($bukaProfil): ?>
    <div id="profilModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white p-6 rounded-xl w-full max-w-sm shadow-xl border border-amber-200">
            <h3 class="text-lg font-bold text-gold-dark mb-4">Informasi Profil</h3>
            <div class="space-y-2 text-sm text-gray-700">
                <p>Username: <strong><?php echo $namaAktor; ?></strong></p>
                <p>Role: <strong><?php echo htmlspecialchars(strtoupper($roleAktif)); ?></strong></p>
                <p>NIM: <strong><?php echo htmlspecialchars($nimAktor); ?></strong></p>
                <p>Kelas: <strong><?php echo htmlspecialchars($kelasAktor); ?></strong></p>
            </div>
            <a href="transaksi_peminjaman.php?<?php echo htmlspecialchars($queryToggleProfil); ?>" class="block text-center w-full btn-gold text-white py-2 rounded-lg text-sm font-semibold mt-5 hover-timbul">Tutup</a>
        </div>
    </div>
    <?php endif; ?>
</body>
</html>
