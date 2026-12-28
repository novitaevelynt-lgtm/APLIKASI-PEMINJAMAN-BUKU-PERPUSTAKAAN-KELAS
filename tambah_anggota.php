<?php
include 'koneksi.php';
$nim = $_POST['nim'];
$nama = $_POST['nama'];
$kelas = $_POST['kelas'];
$input = mysqli_query($koneksi, "INSERT INTO data_anggota (nim, nama, kelas, status) VALUES ('$nim', '$nama', '$kelas', 'Aktif')") or die(mysqli_error($koneksi));

if ($input) {
echo "<script>
alert('Data Berhasil Disimpan');
window.location.href = 'data_anggota.php';
</script>";
} else {
echo "<script>
alert('Gagal Menyimpan Data');
window.location.href = 'data_anggota.php';
</script>";
}
?>
