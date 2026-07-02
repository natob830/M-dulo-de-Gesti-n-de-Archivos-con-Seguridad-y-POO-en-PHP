<?php
// GestorArchivos.php
// Clase para manejar la lógica de subida, listado, eliminación y descarga de archivos.
// Incluye validaciones de seguridad importantes para proteger el servidor y los datos.
// - Verifica extensión permitida
// - Valida MIME real del archivo
// - Limita el tamaño a 2 MB
// - Sanitiza nombres y evita rutas relativas peligrosas

require_once __DIR__ . '/conexion.php';

class GestorArchivos
{
    private mysqli $conexion;
    private string $directorio;
    private const EXTENSIONES_PERMITIDAS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const MIME_PERMITIDOS = ['application/pdf', 'image/jpeg', 'image/png'];
    private const MAX_BYTES = 2097152; // 2 MB

    public function __construct(string $dir, mysqli $conexion)
    {
        $this->directorio = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR;
        $this->conexion = $conexion;

        if (!is_dir($this->directorio)) {
            mkdir($this->directorio, 0755, true);
        }
    }

    /**
     * Sube un archivo al servidor y registra la información en la base de datos.
     */
    public function subir(array $archivo, string $descripcion, int $usuario_id): bool
    {
        // 3. Explicación de medidas de seguridad: validar error, tamaño y MIME real.
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error en la subida del archivo.');
        }

        if ($archivo['size'] > self::MAX_BYTES) {
            throw new RuntimeException('El archivo supera el límite permitido de 2 MB.');
        }

        $nombreOriginal = $this->sanitizarNombreOriginal($archivo['name']);
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

        if (!in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            throw new RuntimeException('Archivo no permitido. Solo se aceptan pdf, jpg y png.');
        }

        $mimeReal = $this->obtenerMimeReal($archivo['tmp_name']);
        if (!in_array($mimeReal, self::MIME_PERMITIDOS, true)) {
            throw new RuntimeException('Archivo no permitido o tipo de archivo peligroso.');
        }

        if (trim($descripcion) === '') {
            throw new RuntimeException('La descripción es obligatoria.');
        }

        if (mb_strlen($descripcion) > 500) {
            throw new RuntimeException('La descripción no puede exceder 500 caracteres.');
        }

        $nombreServidor = uniqid('archivo_', true) . '.' . $extension;
        $rutaDestino = $this->directorio . $nombreServidor;

        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }

        $tamanoArchivo = (int) $archivo['size'];
        $sql = 'INSERT INTO archivos (nombre_original, nombre_servidor, descripcion, usuario_id, tamano_archivo, fecha_subida) VALUES (?, ?, ?, ?, ?, NOW())';
        $stmt = $this->conexion->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error al preparar la consulta de inserción.');
        }
        $descripcionLimpia = trim($descripcion);
        $stmt->bind_param('sssii', $nombreOriginal, $nombreServidor, $descripcionLimpia, $usuario_id, $tamanoArchivo);
        if (!$stmt->execute()) {
            throw new RuntimeException('Error al guardar el registro del archivo.');
        }
        $stmt->close();

        return true;
    }

    /**
     * Lista archivos disponibles según rol y usuario.
     */
    public function listar(int $usuario_id, string $rol): array
    {
        // Todos los usuarios pueden ver el listado completo de archivos, pero solo
        // los administradores o el propietario pueden eliminar cada archivo.
        $sql = 'SELECT a.*, u.nombre AS usuario_nombre FROM archivos a LEFT JOIN usuarios u ON a.usuario_id = u.id WHERE a.fecha_eliminacion IS NULL ORDER BY a.fecha_subida DESC';
        $stmt = $this->conexion->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error al preparar la consulta de listado.');
        }
        $stmt->execute();

        $result = $stmt->get_result();
        if ($result === false) {
            throw new RuntimeException('Error al obtener los archivos.');
        }

        $archivos = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $archivos;
    }

    /**
     * Elimina un archivo físico y registra quién lo eliminó.
     */
    public function eliminar(int $id, int $usuario_id, string $rol): bool
    {
        $sql = 'SELECT * FROM archivos WHERE id = ? AND fecha_eliminacion IS NULL';
        $stmt = $this->conexion->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error al preparar la consulta de eliminación.');
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result === false) {
            throw new RuntimeException('Error al obtener el archivo.');
        }
        $archivo = $result->fetch_assoc();
        $stmt->close();

        if (!$archivo) {
            throw new RuntimeException('Archivo no encontrado o ya eliminado.');
        }

        if ($rol !== 'admin' && (int)$archivo['usuario_id'] !== $usuario_id) {
            throw new RuntimeException('No tienes permiso para eliminar este archivo.');
        }

        $rutaArchivo = $this->directorio . basename($archivo['nombre_servidor']);
        if (is_file($rutaArchivo)) {
            unlink($rutaArchivo);
        }

        $sqlUpdate = 'UPDATE archivos SET eliminado_por = ?, fecha_eliminacion = NOW() WHERE id = ?';
        $stmtUpdate = $this->conexion->prepare($sqlUpdate);
        if (!$stmtUpdate) {
            throw new RuntimeException('Error al preparar la actualización de eliminación.');
        }
        $stmtUpdate->bind_param('ii', $usuario_id, $id);
        if (!$stmtUpdate->execute()) {
            throw new RuntimeException('Error al actualizar el registro de eliminación.');
        }
        $stmtUpdate->close();

        return true;
    }

    /**
     * Genera la descarga segura de un archivo.
     */
    public function descargar(int $id): void
    {
        $sql = 'SELECT * FROM archivos WHERE id = ? AND fecha_eliminacion IS NULL';
        $stmt = $this->conexion->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error al preparar la consulta de descarga.');
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result === false) {
            throw new RuntimeException('Error al obtener el archivo.');
        }
        $archivo = $result->fetch_assoc();
        $stmt->close();

        if (!$archivo) {
            throw new RuntimeException('El archivo no está disponible para descargar.');
        }

        $rutaArchivo = $this->directorio . basename($archivo['nombre_servidor']);
        if (!is_file($rutaArchivo)) {
            throw new RuntimeException('El archivo no existe en el servidor.');
        }

        $mime = mime_content_type($rutaArchivo) ?: 'application/octet-stream';
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . basename($archivo['nombre_original']) . '"');
        header('Content-Length: ' . filesize($rutaArchivo));
        header('Pragma: public');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        readfile($rutaArchivo);
        exit;
    }

    private function sanitizarNombreOriginal(string $nombre): string
    {
        $nombre = basename($nombre);
        $nombre = preg_replace('/[^A-Za-z0-9\-\._ ]/', '_', $nombre);
        $nombre = trim($nombre);
        return $nombre === '' ? 'archivo' : $nombre;
    }

    private function obtenerMimeReal(string $ruta): string
    {
        if (!is_file($ruta)) {
            throw new RuntimeException('No se encontró el archivo temporal para obtener el MIME.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($ruta);

        if ($mime === false) {
            throw new RuntimeException('No se pudo determinar el tipo de archivo.');
        }

        return $mime;
    }
}
