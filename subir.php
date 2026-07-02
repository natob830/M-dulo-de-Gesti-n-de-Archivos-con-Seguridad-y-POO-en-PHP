<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/GestorArchivos.php';

// 1. Subida de archivo: valida sesión y procesa el POST de index.php.
validarSesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$descripcion = $_POST['descripcion'] ?? '';
$descripcion = limpiarTexto($descripcion);
$usuario_id = (int) $_SESSION['usuario_id'];
$robotCheckUpload = isset($_POST['robotCheckUpload']);

if (!$robotCheckUpload) {
    flash('Por favor confirme que no es un robot antes de subir el archivo.', 'danger');
    header('Location: index.php');
    exit;
}

if (empty($_FILES['archivo']) || $_FILES['archivo']['error'] === UPLOAD_ERR_NO_FILE) {
    flash('Debes seleccionar un archivo para subir.', 'danger');
    header('Location: index.php');
    exit;
}

try {
    // 5. Uso básico de la clase en PHP: crear objeto GestorArchivos y subir archivo.
    $gestor = new GestorArchivos(__DIR__ . '/uploads', $conexion);
    $gestor->subir($_FILES['archivo'], $descripcion, $usuario_id);
    flash('Archivo subido correctamente.', 'success');
} catch (RuntimeException $e) {
    flash($e->getMessage(), 'danger');
}

header('Location: index.php');
exit;
