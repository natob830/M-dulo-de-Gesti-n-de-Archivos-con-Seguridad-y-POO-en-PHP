<?php
require_once __DIR__ . '/conexion.php';

if ($conexion) {
    echo "Conexión establecida correctamente\n";
    mysqli_close($conexion);
} else {
    echo "Fallo en la conexión: " . mysqli_connect_error() . "\n";
}
