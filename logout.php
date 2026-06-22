<?php
session_start();
session_destroy();

// Arahkan kembali ke login
header("Location: /notaris/index.php");
exit;
