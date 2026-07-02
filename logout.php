<?php
// logout.php
// Cierra la sesión actual de forma segura.

require_once __DIR__ . '/conexion.php';
session_start();
session_unset();
session_destroy();

header('Location: login.php');
exit;
