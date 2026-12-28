<?php
// ubah_buku.php (hanya mengubah stok)
include 'koneksi.php';

$kode = $_POST['kode'];
$stok = $_POST['stok'];

mysqli_query($koneksi, "UPDATE data_buku SET stok='$stok' WHERE kode='$kode'") or die(mysqli_error($koneksi));
header("Location: data_buku.php");
?>