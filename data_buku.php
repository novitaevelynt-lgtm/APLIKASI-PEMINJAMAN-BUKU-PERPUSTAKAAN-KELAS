<?php
session_start();
if (empty($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$roleAktif = strtolower(trim($_SESSION['role'] ?? 'mahasiswa'));

if (!empty($_SESSION['username'])) {
    $namaAktor = strtoupper(htmlspecialchars($_SESSION['username']));
} else {
    $namaAktor = "ADMIN";
}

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
        if (!empty($rowProfil['prodi']))   { $prodiAktor   = $rowProfil['prodi']; }
        if (!empty($rowProfil['jurusan'])) { $jurusanAktor = $rowProfil['jurusan']; }
        if (empty($_SESSION['role']) && !empty($rowProfil['role'])) {
            $roleAktif = strtolower(trim((string) $rowProfil['role']));
        }
    }
}

$isPetugas = in_array($roleAktif, ['petugas', 'admin'], true);

$totalKoleksi = 0;
$totalKategori = 0;
$qStat = mysqli_query($koneksi, "SELECT COUNT(*) AS jml_buku, COUNT(DISTINCT kategori) AS jml_kategori FROM data_buku");
if ($qStat) {
    $stat = mysqli_fetch_assoc($qStat);
    $totalKoleksi = (int) ($stat['jml_buku'] ?? 0);
    $totalKategori = (int) ($stat['jml_kategori'] ?? 0);
}

$kolomAksi = $isPetugas ? 7 : 6;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Buku - Perpustakaan Kelas</title>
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
            <!-- PENCARIAN BUKU -->
            <div class="relative hidden sm:block">
                <input type="text" id="inputCariBuku" onkeyup="lakukanPencarianBuku()" placeholder="CARI BUKU..." class="px-4 py-1.5 pl-9 border border-gold rounded-lg text-sm bg-gold-soft text-amber-950 placeholder-amber-800/70 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gold-accent text-sm"></i>
            </div>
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
            <a href="data_buku.php" class="w-full text-left px-4 py-2.5 rounded-lg text-sm font-bold bg-gold text-amber-950 border border-gold flex items-center space-x-3 hover-timbul">
                <i class="fa-solid fa-book w-5 text-gold-dark"></i><span>DATA BUKU</span>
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
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-bold text-gold-dark">SELAMAT DATANG <span id="actorName"><?php echo $namaAktor; ?></span></h2>
                <?php if ($isPetugas): ?>
                    <button type="button" onclick="toggleModalTambahBuku()" class="btn-gold text-white px-4 py-2 rounded-lg text-sm font-semibold shadow hover-timbul cursor-pointer">TAMBAH BUKU</button>
                <?php endif; ?>
            </div>
            <div class="bg-white p-6 rounded-xl border border-amber-200 shadow-sm space-y-6">
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-gold-soft p-4 rounded-lg border border-gold text-center hover-timbul">
                        <h4 class="text-sm font-semibold text-amber-900">TOTAL KOLEKSI</h4>
                        <p id="totalKoleksi" class="text-2xl font-bold text-gold-dark"><?php echo $totalKoleksi; ?> Buku</p>
                    </div>
                    <div class="bg-gold-soft p-4 rounded-lg border border-gold text-center hover-timbul">
                        <h4 class="text-sm font-semibold text-amber-900">TOTAL KATEGORI</h4>
                        <p id="totalKategori" class="text-2xl font-bold text-gold-dark"><?php echo $totalKategori; ?> Kategori</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gold-soft text-gold-dark border-b border-gold">
                                <th class="p-3">KODE</th>
                                <th class="p-3">JUDUL</th>
                                <th class="p-3">PENULIS</th>
                                <th class="p-3">KATEGORI</th>
                                <th class="p-3">TAHUN</th>
                                <th class="p-3">STOK</th>
                                <?php if ($isPetugas): ?>
                                    <th class="p-3">AKSI</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="tabelBuku" class="divide-y divide-amber-100 text-sm">
                            <?php
                            $query = mysqli_query($koneksi, "SELECT * FROM data_buku ORDER BY id ASC");
                            $adaBuku = ($query && mysqli_num_rows($query) > 0);
                            if ($adaBuku) {
                                while ($data = mysqli_fetch_assoc($query)) {
                            ?>
                                <tr class="baris-buku hover:bg-amber-50/70 transition">
                                    <td class="p-3"><?php echo htmlspecialchars($data['kode']); ?></td>
                                    <td class="p-3 font-semibold text-gold-dark"><?php echo htmlspecialchars($data['judul']); ?></td>
                                    <td class="p-3"><?php echo htmlspecialchars($data['penulis']); ?></td>
                                    <td class="p-3"><?php echo htmlspecialchars($data['kategori']); ?></td>
                                    <td class="p-3"><?php echo htmlspecialchars($data['tahun']); ?></td>
                                    <td class="p-3 font-semibold text-gold-accent"><?php echo htmlspecialchars($data['stok']); ?></td>
                                    <?php if ($isPetugas): ?>
                                    <td class="p-3 space-x-3 text-lg">
                                        <button type="button"
                                            onclick="bukaModalEditBuku(this)"
                                            data-kode="<?php echo htmlspecialchars($data['kode']); ?>"
                                            data-judul="<?php echo htmlspecialchars($data['judul']); ?>"
                                            data-penulis="<?php echo htmlspecialchars($data['penulis']); ?>"
                                            data-kategori="<?php echo htmlspecialchars($data['kategori']); ?>"
                                            data-tahun="<?php echo htmlspecialchars($data['tahun']); ?>"
                                            data-stok="<?php echo htmlspecialchars($data['stok']); ?>"
                                            class="text-gold-accent hover:text-gold-dark hover-timbul cursor-pointer" title="Edit Stok">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <a href="hapus_buku.php?kode=<?php echo urlencode($data['kode']); ?>"
                                            onclick="return confirm('Yakin ingin menghapus buku ini?')"
                                            class="text-red-600 hover:text-red-800 hover-timbul" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="<?php echo $kolomAksi; ?>" class="p-4 text-center text-gray-500">Belum ada data buku.</td>
                                </tr>
                            <?php
                            }
                            ?>
                            <tr id="barisKosongPencarian" class="hidden">
                                <td colspan="<?php echo $kolomAksi; ?>" class="p-4 text-center text-gray-500">Buku tidak ditemukan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <?php if ($isPetugas): ?>
    <!-- MODAL TAMBAH BUKU -->
    <div id="modalTambahBuku" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
        <div class="bg-white p-6 rounded-2xl w-full max-w-lg shadow-2xl border-2 border-gold max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 border-b border-amber-200 pb-2">
                <h3 class="text-xl font-bold text-gold-dark">TAMBAH BUKU</h3>
                <button type="button" onclick="toggleModalTambahBuku()" class="text-gray-400 hover:text-gray-600 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form id="formTambahBuku" action="tambah_buku.php" method="POST" class="space-y-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">KODE BUKU</label>
                    <input type="text" name="kode" id="inputKode" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Kode buku...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">JUDUL</label>
                    <input type="text" name="judul" id="inputJudul" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Judul buku...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">PENULIS</label>
                    <input type="text" name="penulis" id="inputPenulis" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Nama penulis...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">KATEGORI</label>
                    <input type="text" name="kategori" id="inputKategori" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Kategori buku...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">TAHUN</label>
                    <input type="number" name="tahun" id="inputTahun" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Tahun terbit...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">STOK</label>
                    <input type="number" name="stok" id="inputStok" min="0" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500" placeholder="Jumlah stok...">
                </div>
                <div class="flex space-x-4 pt-2">
                    <button type="reset" class="w-1/2 bg-gray-200 text-gray-700 py-2.5 rounded-lg font-semibold hover:bg-gray-300 transition hover-timbul cursor-pointer">RESET</button>
                    <button type="submit" class="w-1/2 btn-gold text-white py-2.5 rounded-lg font-semibold transition shadow hover-timbul cursor-pointer">SIMPAN</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT STOK BUKU -->
    <div id="modalEditBuku" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
        <div class="bg-white p-6 rounded-2xl w-full max-w-lg shadow-2xl border-2 border-gold max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 border-b border-amber-200 pb-2">
                <h3 class="text-xl font-bold text-gold-dark">EDIT STOK BUKU</h3>
                <button type="button" onclick="toggleModalEditBuku()" class="text-gray-400 hover:text-gray-600 font-bold text-lg cursor-pointer">&times;</button>
            </div>
            <form action="ubah_buku.php" method="POST" class="space-y-3">
                <input type="hidden" name="kode" id="editKode">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">KODE BUKU</label>
                    <input type="text" id="editKodeTampil" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">JUDUL</label>
                    <input type="text" id="editJudul" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">PENULIS</label>
                    <input type="text" id="editPenulis" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">KATEGORI</label>
                    <input type="text" id="editKategori" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">TAHUN</label>
                    <input type="number" id="editTahun" readonly class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gold-dark font-semibold mb-1">STOK</label>
                    <input type="number" name="stok" id="editStok" min="0" required class="w-full px-3 py-2 border border-gold rounded-lg bg-cream focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <div class="flex space-x-4 pt-2">
                    <button type="button" onclick="toggleModalEditBuku()" class="w-1/2 bg-gray-200 text-gray-700 py-2.5 rounded-lg font-semibold hover:bg-gray-300 transition hover-timbul cursor-pointer">BATAL</button>
                    <button type="submit" class="w-1/2 btn-gold text-white py-2.5 rounded-lg font-semibold transition shadow hover-timbul cursor-pointer">UPDATE STOK</button>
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
        function lakukanPencarianBuku() {
            const keyword = document.getElementById('inputCariBuku').value.trim().toLowerCase();
            const rows = document.querySelectorAll('.baris-buku');
            const emptyRow = document.getElementById('barisKosongPencarian');
            let terlihat = 0;

            rows.forEach(row => {
                const teksBaris = row.innerText.toLowerCase();
                if (!keyword || teksBaris.includes(keyword)) {
                    row.style.display = "";
                    terlihat++;
                } else {
                    row.style.display = "none";
                }
            });

            if (emptyRow) {
                emptyRow.classList.toggle('hidden', terlihat > 0 || rows.length === 0);
            }
        }

        function bukaModalEditBuku(tombol) {
            const editKode = document.getElementById('editKode');
            const editStok = document.getElementById('editStok');
            if (editKode && editStok) {
                const kode = tombol.getAttribute('data-kode');
                editKode.value = kode;
                document.getElementById('editKodeTampil').value = kode;
                document.getElementById('editJudul').value = tombol.getAttribute('data-judul');
                document.getElementById('editPenulis').value = tombol.getAttribute('data-penulis');
                document.getElementById('editKategori').value = tombol.getAttribute('data-kategori');
                document.getElementById('editTahun').value = tombol.getAttribute('data-tahun');
                editStok.value = tombol.getAttribute('data-stok');
                toggleModalEditBuku();
            }
        }

        function toggleModalTambahBuku() {
            const modal = document.getElementById('modalTambahBuku');
            if (modal) modal.classList.toggle('hidden');
        }
        function toggleModalEditBuku() {
            const modal = document.getElementById('modalEditBuku');
            if (modal) modal.classList.toggle('hidden');
        }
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
