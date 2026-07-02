<?php
// conexion.php
// Conexión a la base de datos existente del sistema.

$conexion = mysqli_connect('localhost', 'root', '', 'sistema_archivos');
if (!$conexion) {
    die('Error de conexión: ' . mysqli_connect_error());
}

mysqli_set_charset($conexion, 'utf8');
