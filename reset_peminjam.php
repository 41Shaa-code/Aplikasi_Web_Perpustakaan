<?php
require_once "koneksi.php";

$hashBaru = password_hash("123456", PASSWORD_DEFAULT);
$stmt = mysqli_prepare($koneksi, "UPDATE anggota SET password = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $hashBaru);
    mysqli_stmt_execute($stmt);
    echo "Berhasil update " . mysqli_stmt_affected_rows($stmt) . " baris dengan hash baru untuk password 123456.";
    mysqli_stmt_close($stmt);
}
