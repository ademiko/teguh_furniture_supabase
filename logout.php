<?php
// === PROSES MENGHAPUS SESI ===
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit;
?>