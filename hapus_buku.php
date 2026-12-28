<?php
// hapus_buku.php
include 'koneksi.php';

$kode = $_GET['kode'];
mysqli_query($koneksi, "DELETE FROM data_buku WHERE kode='$kode'") or die(mysqli_error($koneksi));
header("Location: data_buku.php");
?>