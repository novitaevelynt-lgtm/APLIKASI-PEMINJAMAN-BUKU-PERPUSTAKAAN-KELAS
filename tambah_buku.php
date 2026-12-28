<?php
include 'koneksi.php';
$kode = $_POST['kode'];
$judul = $_POST['judul'];
$penulis = $_POST['penulis'];
$kategori = $_POST['kategori'];
$tahun = $_POST['tahun'];
$stok = $_POST['stok'];
$input = mysqli_query($koneksi, "INSERT INTO data_buku (kode, judul, penulis, kategori, tahun, stok) VALUES ('$kode', '$judul', '$penulis', '$kategori', '$tahun', '$stok')") or die(mysqli_error($koneksi));

if ($input) {
echo "<script>
alert('Data Berhasil Disimpan');
window.location.href = 'data_buku.php';
</script>";
} else {
echo "<script>
alert('Gagal Menyimpan Data');
window.location.href = 'data_buku.php';
</script>";
}
?>
