<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: data_anggota.php");
    exit;
}

$nim   = trim($_POST['nim'] ?? '');
$nama  = trim($_POST['nama'] ?? '');
$kelas = trim($_POST['kelas'] ?? '');

if ($nim === '' || $nama === '' || $kelas === '') {
    echo "<script>
        alert('Data tidak boleh kosong!');
        window.location.href = 'data_anggota.php';
    </script>";
    exit;
}

$stmt = mysqli_prepare($koneksi, "UPDATE data_anggota SET nama = ?, kelas = ? WHERE nim = ?");
mysqli_stmt_bind_param($stmt, "sss", $nama, $kelas, $nim);
$berhasil = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($berhasil) {
    echo "<script>
        alert('Data Berhasil Diubah');
        window.location.href = 'data_anggota.php';
    </script>";
} else {
    echo "<script>
        alert('Gagal Mengubah Data: " . addslashes(mysqli_error($koneksi)) . "');
        window.location.href = 'data_anggota.php';
    </script>";
}
?>