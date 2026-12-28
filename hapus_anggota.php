<?php
include 'koneksi.php';

$nim = trim($_GET['nim'] ?? '');

if ($nim !== '') {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM data_anggota WHERE nim = ?");
    mysqli_stmt_bind_param($stmt, "s", $nim);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

header("Location: data_anggota.php");
exit;
?>