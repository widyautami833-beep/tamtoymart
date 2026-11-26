<?php
session_start();

$_SESSION = [];

session_destroy();

header("Location: /sistem-penjualan/login.php");
exit;