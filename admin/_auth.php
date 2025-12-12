<?php
session_start();
require_once __DIR__ . '/../config.php';
function requireLogin(){ if (empty($_SESSION['admin_logged'])) { header('Location: login.php'); exit; } }
?>
