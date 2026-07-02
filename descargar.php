<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/GestorArchivos.php';

validarSesion();

if (empty($_GET['id']) || !ctype_digit($_GET['id'])) {
    flash('Solicitud de descarga inválida.', 'danger');
    header('Location: index.php');
    exit;
}

$id = (int) $_GET['id'];

try {
    $gestor = new GestorArchivos(__DIR__ . '/uploads', $conexion);
    $gestor->descargar($id);
} catch (RuntimeException $e) {
    flash($e->getMessage(), 'danger');
    header('Location: index.php');
    exit;
}
