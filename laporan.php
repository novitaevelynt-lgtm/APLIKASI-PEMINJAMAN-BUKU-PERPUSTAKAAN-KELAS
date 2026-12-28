<?php
session_start();
if (empty($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$roleAktif = strtolower(trim($_SESSION['role'] ?? 'mahasiswa'));
$namaAktor = !empty($_SESSION['username']) ? strtoupper(htmlspecialchars($_SESSION['username'])) : 'ADMIN';

$nimAktor     = $_SESSION['nim'] ?? '-';
$kelasAktor   = $_SESSION['kelas'] ?? '-';
$prodiAktor   = $_SESSION['prodi'] ?? '-';
$jurusanAktor = $_SESSION['jurusan'] ?? '-';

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

$isPetugas = in_array($roleAktif, ['petugas', 'admin'], true);

$pesanSukses = '';
$pesanError  = '';

$cekTabel = mysqli_query($koneksi, "SHOW TABLES LIKE 'transaksi_peminjaman'");
$tabelAda = ($cekTabel && mysqli_num_rows($cekTabel) > 0);

// Cek apakah kolom tgl_dikembalikan tersedia pada transaksi_peminjaman
$adaKolomTglDikembalikan = false;
if ($tabelAda) {
    $qKolom = mysqli_query($koneksi, "SHOW COLUMNS FROM transaksi_peminjaman LIKE 'tgl_dikembalikan'");
    if ($qKolom && mysqli_num_rows($qKolom) > 0) {
        $adaKolomTglDikembalikan = true;
    }
}

function hitungHariTerlambat(string $tglTenggat, string $tglAcuan): int
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglTenggat) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglAcuan)) {
        return 0;
    }
    $dtTenggat = DateTime::createFromFormat('Y-m-d', $tglTenggat);
    $dtAcuan   = DateTime::createFromFormat('Y-m-d', $tglAcuan);
    if (!$dtTenggat || !$dtAcuan) {
        return 0;
    }
    $dtTenggat->setTime(0, 0, 0);
    $dtAcuan->setTime(0, 0, 0);
    if ($dtAcuan <= $dtTenggat) {
        return 0;
    }
    return (int) $dtTenggat->diff($dtAcuan)->days;
}

// Aksi edit/ubah status transaksi (khusus petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_laporan']) && $_POST['aksi_laporan'] === 'edit') {
    if (!$isPetugas) {
        $pesanError = 'Akses ditolak: hanya petugas yang dapat mengedit data laporan.';
    } elseif (!$tabelAda) {
        $pesanError = 'Tabel transaksi_peminjaman belum tersedia.';
    } else {
        $idTrx           = (int) ($_POST['id_transaksi'] ?? 0);
        $statusBaru      = ($_POST['status_baru'] ?? 'Dipinjam') === 'Kembali' ? 'Kembali' : 'Dipinjam';
        $tglKembaliBr    = trim($_POST['tgl_kembali_baru'] ?? date('Y-m-d'));
        $tglDikembaliBr  = trim($_POST['tgl_dikembalikan_baru'] ?? date('Y-m-d'));
        $tglKembaliEsc   = mysqli_real_escape_string($koneksi, $tglKembaliBr);
        $tglDikembaliEsc = mysqli_real_escape_string($koneksi, $tglDikembaliBr);

        if ($idTrx > 0) {
            $qLama = mysqli_query($koneksi, "SELECT * FROM transaksi_peminjaman WHERE id = $idTrx LIMIT 1");
            if ($qLama && mysqli_num_rows($qLama) > 0) {
                $lama       = mysqli_fetch_assoc($qLama);
                $statusLama = $lama['status'] ?? 'Dipinjam';
                $kodeBuku   = mysqli_real_escape_string($koneksi, $lama['kode_buku'] ?? '');
                $judulBuku  = mysqli_real_escape_string($koneksi, $lama['judul_buku'] ?? '');

                if ($adaKolomTglDikembalikan) {
                    $tglDikembalikanSql = ($statusBaru === 'Kembali') ? "'$tglDikembaliEsc'" : "NULL";
                    $sqlUpdate = "UPDATE transaksi_peminjaman
                                  SET status = '$statusBaru', tgl_kembali = '$tglKembaliEsc', tgl_dikembalikan = $tglDikembalikanSql
                                  WHERE id = $idTrx";
                } else {
                    $sqlUpdate = "UPDATE transaksi_peminjaman
                                  SET status = '$statusBaru', tgl_kembali = '$tglKembaliEsc'
                                  WHERE id = $idTrx";
                }

                if (mysqli_query($koneksi, $sqlUpdate)) {
                    // Sesuaikan stok buku jika status berubah antara Dipinjam dan Kembali
                    if ($statusLama !== 'Kembali' && $statusBaru === 'Kembali') {
                        if ($kodeBuku !== '') {
                            mysqli_query($koneksi, "UPDATE data_buku SET stok = stok + 1 WHERE kode = '$kodeBuku'");
                        } elseif ($judulBuku !== '') {
                            mysqli_query($koneksi, "UPDATE data_buku SET stok = stok + 1 WHERE judul = '$judulBuku'");
                        }
                    } elseif ($statusLama === 'Kembali' && $statusBaru === 'Dipinjam') {
                        if ($kodeBuku !== '') {
                            mysqli_query($koneksi, "UPDATE data_buku SET stok = GREATEST(stok - 1, 0) WHERE kode = '$kodeBuku'");
                        } elseif ($judulBuku !== '') {
                            mysqli_query($koneksi, "UPDATE data_buku SET stok = GREATEST(stok - 1, 0) WHERE judul = '$judulBuku'");
                        }
                    }
                    $pesanSukses = 'Data transaksi berhasil diperbarui oleh petugas.';
                } else {
                    $pesanError = 'Gagal memperbarui transaksi: ' . mysqli_error($koneksi);
                }
            } else {
                $pesanError = 'Data transaksi tidak ditemukan.';
            }
        }
    }
}

// Aksi hapus transaksi (khusus petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_laporan']) && $_POST['aksi_laporan'] === 'hapus') {
    if (!$isPetugas) {
        $pesanError = 'Akses ditolak: hanya petugas yang dapat menghapus data laporan.';
    } elseif (!$tabelAda) {
        $pesanError = 'Tabel transaksi_peminjaman belum tersedia.';
    } else {
        $idTrx = (int) ($_POST['id_transaksi'] ?? 0);
        if ($idTrx > 0) {
            $qCek = mysqli_query($koneksi, "SELECT * FROM transaksi_peminjaman WHERE id = $idTrx LIMIT 1");
            if ($qCek && mysqli_num_rows($qCek) > 0) {
                $trxHapus = mysqli_fetch_assoc($qCek);
                if (mysqli_query($koneksi, "DELETE FROM transaksi_peminjaman WHERE id = $idTrx")) {
                    if (($trxHapus['status'] ?? '') === 'Dipinjam') {
                        $kodeBuku  = mysqli_real_escape_string($koneksi, $trxHapus['kode_buku'] ?? '');
                        $judulBuku = mysqli_real_escape_string($koneksi, $trxHapus['judul_buku'] ?? '');
                        if ($kodeBuku !== '') {
                            mysqli_query($koneksi, "UPDATE data_buku SET stok = stok + 1 WHERE kode = '$kodeBuku'");
                        } elseif ($judulBuku !== '') {
                            mysqli_query($koneksi, "UPDATE data_buku SET stok = stok + 1 WHERE judul = '$judulBuku'");
                        }
                    }
                    $pesanSukses = 'Data transaksi berhasil dihapus.';
                } else {
                    $pesanError = 'Gagal menghapus transaksi: ' . mysqli_error($koneksi);
                }
            }
        }
    }
}

$cariAwal = trim($_GET['cari'] ?? '');

$totalDipinjam = 0;
$totalKembali  = 0;
$totalMasih    = 0;
$dataRekap     = [];

if ($tabelAda) {
    $qStat = mysqli_query(
        $koneksi,
        "SELECT
            COUNT(*) AS total_semua,
            SUM(CASE WHEN status = 'Kembali' THEN 1 ELSE 0 END) AS total_kembali,
            SUM(CASE WHEN status = 'Dipinjam' THEN 1 ELSE 0 END) AS total_masih
         FROM transaksi_peminjaman"
    );
    if ($qStat) {
        $rowStat       = mysqli_fetch_assoc($qStat);
        $totalDipinjam = (int) ($rowStat['total_semua'] ?? 0);
        $totalKembali  = (int) ($rowStat['total_kembali'] ?? 0);
        $totalMasih    = (int) ($rowStat['total_masih'] ?? 0);
    }

    $qRekap = mysqli_query($koneksi, "SELECT * FROM transaksi_peminjaman ORDER BY id DESC");
    if ($qRekap) {
        while ($row = mysqli_fetch_assoc($qRekap)) {
            $dataRekap[] = $row;
        }
    }
}

$jumlahKolom = $isPetugas ? 8 : 7;
$hariIni     = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Perpustakaan Kelas</title>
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
            <!-- PENCARIAN LAPORAN (KHUSUS TANGGAL / HARI) -->
            <form method="GET" action="laporan.php" class="relative hidden sm:block">
                <input type="text" id="inputCariLaporan" name="cari" value="<?php echo htmlspecialchars($cariAwal); ?>" onkeyup="lakukanPencarianLaporan()" placeholder="CARI TANGGAL..." class="px-4 py-1.5 pl-9 border border-gold rounded-lg text-sm bg-gold-soft text-amber-950 placeholder-amber-800/70 focus:outline-none focus:ring-2 focus:ring-amber-500">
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
                <button type="button" onclick="toggleDropdownTransaksi()" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-gold-soft text-gray-700 hover:text-amber-950 flex items-center justify-between hover-timbul cursor-pointer">
                    <span class="flex items-center space-x-3"><i class="fa-solid fa-right-left w-5 text-gold-accent"></i><span>TRANSAKSI</span></span>
                    <i id="transaksiArrow" class="fa-solid fa-chevron-down text-xs text-gold-accent transition-transform duration-200"></i>
                </button>
                <div id="subTransaksi" class="hidden pl-6 space-y-1 mt-1">
                    <a href="transaksi_peminjaman.php" class="block px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gold-soft hover:text-amber-950 hover-timbul"><i class="fa-solid fa-arrow-up-right-from-square mr-2 text-gold-accent"></i>PEMINJAMAN</a>
                    <a href="pengembalian.php" class="block px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gold-soft hover:text-amber-950 hover-timbul"><i class="fa-solid fa-arrow-rotate-left mr-2 text-gold-accent"></i>PENGEMBALIAN</a>
                </div>
            </div>

            <div>
                <a href="laporan.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-bold bg-gold text-amber-950 border border-gold flex items-center space-x-3 hover-timbul">
                    <i class="fa-solid fa-file-lines w-5 text-gold-dark"></i><span>LAPORAN</span>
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
                <h2 class="text-xl font-bold text-gold-dark">TABEL REKAP</h2>
            </div>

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

            <div class="bg-white p-6 rounded-xl border border-amber-200 shadow-sm space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-gold-soft p-4 rounded-lg border border-gold text-center hover-timbul">
                        <h4 class="text-xs font-semibold text-amber-900">TOTAL BUKU DIPINJAM</h4>
                        <p id="statDipinjam" class="text-2xl font-bold text-gold-dark"><?php echo $totalDipinjam; ?></p>
                    </div>
                    <div class="bg-gold-soft p-4 rounded-lg border border-gold text-center hover-timbul">
                        <h4 class="text-xs font-semibold text-amber-900">TOTAL BUKU KEMBALI</h4>
                        <p id="statKembali" class="text-2xl font-bold text-gold-dark"><?php echo $totalKembali; ?></p>
                    </div>
                    <div class="bg-gold-soft p-4 rounded-lg border border-gold text-center hover-timbul">
                        <h4 class="text-xs font-semibold text-amber-900">MASIH DIPINJAM</h4>
                        <p id="statMasih" class="text-2xl font-bold text-red-600"><?php echo $totalMasih; ?></p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gold-soft text-gold-dark border-b border-gold">
                                <th class="p-3">NO</th>
                                <th class="p-3">NIM</th>
                                <th class="p-3">NAMA</th>
                                <th class="p-3">JUDUL</th>
                                <th class="p-3">TGL PINJAM</th>
                                <th class="p-3">TGL KEMBALI</th>
                                <th class="p-3">STATUS</th>
                                <?php if ($isPetugas): ?>
                                    <th class="p-3">AKSI</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="tabelRekap" class="divide-y divide-amber-100 text-sm">
                            <?php if (empty($dataRekap)): ?>
                                <tr>
                                    <td colspan="<?php echo $jumlahKolom; ?>" class="p-4 text-center text-gray-500">Belum ada data transaksi.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dataRekap as $idx => $item): ?>
                                    <?php
                                    $statusVal       = $item['status'] ?? 'Dipinjam';
                                    $tglPinjamRaw    = $item['tgl_pinjam'] ?? '';
                                    $tglTenggatRaw   = $item['tgl_kembali'] ?? '';
                                    $tglDikembaliRaw = $item['tgl_dikembalikan'] ?? '';

                                    if ($statusVal === 'Kembali') {
                                        $tglKembaliTampil = $tglDikembaliRaw !== '' ? $tglDikembaliRaw : ($tglTenggatRaw !== '' ? $tglTenggatRaw : '-');
                                        $tglAcuanTelat    = $tglDikembaliRaw !== '' ? $tglDikembaliRaw : $hariIni;
                                        $hariTerlambat    = hitungHariTerlambat($tglTenggatRaw, $tglAcuanTelat);

                                        if ($hariTerlambat > 0) {
                                            $statusTampil = "Kembali (Terlambat {$hariTerlambat} Hari)";
                                            $badgeColor   = 'bg-red-100 text-red-800';
                                        } else {
                                            $statusTampil = 'Kembali';
                                            $badgeColor   = 'bg-green-100 text-green-800';
                                        }
                                    } else {
                                        $tglKembaliTampil = '-';
                                        $hariTerlambat    = hitungHariTerlambat($tglTenggatRaw, $hariIni);

                                        if ($hariTerlambat > 0) {
                                            $statusTampil = "Dipinjam (Terlambat {$hariTerlambat} Hari)";
                                            $badgeColor   = 'bg-red-100 text-red-800';
                                        } else {
                                            $statusTampil = 'Dipinjam';
                                            $badgeColor   = 'bg-yellow-100 text-yellow-800';
                                        }
                                    }

                                    $daftarTanggal = implode(',', array_filter([
                                        $tglPinjamRaw,
                                        $statusVal === 'Kembali' ? $tglDikembaliRaw : '',
                                    ]));
                                    ?>
                                    <tr class="baris-rekap hover:bg-amber-50/70 transition" data-tgl="<?php echo htmlspecialchars($daftarTanggal); ?>">
                                        <td class="p-3"><?php echo $idx + 1; ?></td>
                                        <td class="p-3"><?php echo htmlspecialchars($item['nim'] ?? '-'); ?></td>
                                        <td class="p-3"><?php echo htmlspecialchars($item['nama_anggota'] ?? '-'); ?></td>
                                        <td class="p-3 font-semibold text-gold-dark"><?php echo htmlspecialchars($item['judul_buku'] ?? '-'); ?></td>
                                        <td class="p-3"><?php echo htmlspecialchars($tglPinjamRaw !== '' ? $tglPinjamRaw : '-'); ?></td>
                                        <td class="p-3"><?php echo htmlspecialchars($tglKembaliTampil); ?></td>
                                        <td class="p-3">
                                            <span class="<?php echo $badgeColor; ?> px-2 py-1 rounded text-xs font-semibold">
                                                <?php echo htmlspecialchars($statusTampil); ?>
                                            </span>
                                        </td>
                                        <?php if ($isPetugas): ?>
                                            <td class="p-3 whitespace-nowrap space-x-2">
                                                <button type="button"
                                                    onclick="bukaModalEditLaporan(this)"
                                                    data-id="<?php echo (int) ($item['id'] ?? 0); ?>"
                                                    data-nama="<?php echo htmlspecialchars($item['nama_anggota'] ?? '-'); ?>"
                                                    data-judul="<?php echo htmlspecialchars($item['judul_buku'] ?? '-'); ?>"
                                                    data-tgl-kembali="<?php echo htmlspecialchars($tglTenggatRaw !== '' ? $tglTenggatRaw : date('Y-m-d')); ?>"
                                                    data-tgl-dikembalikan="<?php echo htmlspecialchars($tglDikembaliRaw !== '' ? $tglDikembaliRaw : date('Y-m-d')); ?>"
                                                    data-status="<?php echo htmlspecialchars($statusVal); ?>"
                                                    class="text-gold-accent hover:text-gold-dark font-semibold cursor-pointer" title="Edit Laporan">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                                <form method="POST" action="laporan.php" class="inline" onsubmit="return confirm('Yakin ingin menghapus data transaksi ini?')">
                                                    <input type="hidden" name="aksi_laporan" value="hapus">
                                                    <input type="hidden" name="id_transaksi" value="<?php echo (int) ($item['id'] ?? 0); ?>">
                                                    <button type="submit" class="text-red-600 hover:text-red-800 cursor-pointer" title="Hapus Laporan">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr id="barisKosongPencarian" class="hidden">
                                <td colspan="<?php echo $jumlahKolom; ?>" class="p-4 text-center text-gray-500">Tidak ada rekap peminjaman atau pengembalian pada tanggal tersebut.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <?php if ($isPetugas): ?>
    <!-- MODAL EDIT LAPORAN (KHUSUS PETUGAS) -->
    <div id="modalEditLaporan" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
        <div class="bg-white p-6 rounded-2xl w-full max-w-md shadow-2xl border-2 border-gold">
            <div class="flex justify-between items-center mb-4 border-b border-amber-200 pb-2">
                <h3 class="text-lg font-bold text-gold-dark">EDIT DATA LAPORAN</h3>
                <button type="button" onclick="toggleModalEditLaporan()" class="text-gray-400 hover:text-gray-600 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="laporan.php" class="space-y-4">
                <input type="hidden" name="aksi_laporan" value="edit">
                <input type="hidden" name="id_transaksi" id="editLaporanId">

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">NAMA ANGGOTA</label>
                    <input type="text" id="editLaporanNama" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">JUDUL BUKU</label>
                    <input type="text" id="editLaporanJudul" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gold-dark mb-1">TENGGAT PENGEMBALIAN</label>
                    <input type="date" name="tgl_kembali_baru" id="editLaporanTglKembali" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gold-dark mb-1">TANGGAL DIKEMBALIKAN</label>
                    <input type="date" name="tgl_dikembalikan_baru" id="editLaporanTglDikembalikan" class="w-full px-3 py-2 border border-gold rounded-lg bg-cream text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gold-dark mb-1">STATUS TRANSAKSI</label>
                    <select name="status_baru" id="editLaporanStatus" class="w-full px-3 py-2 border border-gold rounded-lg bg-cream text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="Dipinjam">Dipinjam</option>
                        <option value="Kembali">Kembali</option>
                    </select>
                </div>

                <div class="flex space-x-3 pt-2">
                    <button type="button" onclick="toggleModalEditLaporan()" class="w-1/2 bg-gray-200 text-gray-700 py-2 rounded-lg text-sm font-semibold hover:bg-gray-300 cursor-pointer">BATAL</button>
                    <button type="submit" class="w-1/2 btn-gold text-white py-2 rounded-lg text-sm font-semibold shadow hover-timbul cursor-pointer">SIMPAN</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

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
        function cocokTanggalHari(daftarTanggal, keyword) {
            const tanggalList = (daftarTanggal || '')
                .split(',')
                .map(t => t.trim())
                .filter(Boolean);

            if (tanggalList.length === 0) return false;

            // Jika mengetik tanggal lengkap YYYY-MM-DD
            if (/^\d{4}-\d{1,2}-\d{1,2}$/.test(keyword)) {
                const parts = keyword.split('-');
                const normal = `${parts[0]}-${parts[1].padStart(2, '0')}-${parts[2].padStart(2, '0')}`;
                return tanggalList.includes(normal);
            }

            // Jika mengetik angka hari (1-31 atau 01-31): abaikan tahun dan bulan
            if (/^\d{1,2}$/.test(keyword)) {
                const hariDicari = String(parseInt(keyword, 10));
                return tanggalList.some(tgl => {
                    const match = tgl.match(/^\d{4}-\d{2}-(\d{2})$/);
                    if (!match) return false;
                    return String(parseInt(match[1], 10)) === hariDicari;
                });
            }

            return false;
        }

        function lakukanPencarianLaporan() {
            const input = document.getElementById('inputCariLaporan');
            const keyword = input ? input.value.trim() : '';
            const rows = document.querySelectorAll('.baris-rekap');
            const emptyRow = document.getElementById('barisKosongPencarian');
            let terlihat = 0;

            rows.forEach(row => {
                const daftarTanggal = row.getAttribute('data-tgl') || '';
                if (!keyword || cocokTanggalHari(daftarTanggal, keyword)) {
                    row.style.display = '';
                    terlihat++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (emptyRow) {
                emptyRow.classList.toggle('hidden', terlihat > 0 || rows.length === 0);
            }
        }

        document.addEventListener('DOMContentLoaded', lakukanPencarianLaporan);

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
        function toggleModalEditLaporan() {
            const modal = document.getElementById('modalEditLaporan');
            if (modal) modal.classList.toggle('hidden');
        }
        function bukaModalEditLaporan(tombol) {
            const idEl = document.getElementById('editLaporanId');
            if (!idEl) return;
            idEl.value = tombol.getAttribute('data-id');
            document.getElementById('editLaporanNama').value = tombol.getAttribute('data-nama');
            document.getElementById('editLaporanJudul').value = tombol.getAttribute('data-judul');
            document.getElementById('editLaporanTglKembali').value = tombol.getAttribute('data-tgl-kembali');
            document.getElementById('editLaporanTglDikembalikan').value = tombol.getAttribute('data-tgl-dikembalikan');
            document.getElementById('editLaporanStatus').value = tombol.getAttribute('data-status');
            toggleModalEditLaporan();
        }
    </script>
</body>
</html>
