<?php
// === PROSES MENGHAPUS SESI ===
session_start();
session_unset();
session_destroy();

// Arahkan kembali ke index.php
header("Location: index.php");
exit;
?>
