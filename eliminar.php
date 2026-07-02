<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/GestorArchivos.php';

validarSesion();

if (empty($_GET['id']) || !ctype_digit($_GET['id'])) {
    flash('Solicitud de eliminación inválida.', 'danger');
    header('Location: index.php');
    exit;
}

$id = (int) $_GET['id'];
$usuario_id = (int) $_SESSION['usuario_id'];
$rol = $_SESSION['usuario_rol'];

try {
    $gestor = new GestorArchivos(__DIR__ . '/uploads', $conexion);
    $gestor->eliminar($id, $usuario_id, $rol);
    flash('Archivo eliminado exitosamente.', 'success');
} catch (RuntimeException $e) {
    flash($e->getMessage(), 'danger');
}

header('Location: index.php');
exit;
