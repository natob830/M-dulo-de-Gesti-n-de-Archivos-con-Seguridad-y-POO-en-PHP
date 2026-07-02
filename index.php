<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/GestorArchivos.php';

validarSesion();

$usuario_id = (int) $_SESSION['usuario_id'];
$rol = $_SESSION['usuario_rol'];
$nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Usuario';

$gestor = new GestorArchivos(__DIR__ . '/uploads', $conexion);
$archivos = $gestor->listar($usuario_id, $rol);

function formatoTamanoArchivo(int $bytes): string
{
    if ($bytes >= 1048576) {
        $valor = $bytes / 1048576;
        return (floor($valor) == $valor ? number_format($valor, 0, '.', '') : number_format($valor, 1, '.', '')) . 'MB';
    }

    if ($bytes >= 1024) {
        $valor = $bytes / 1024;
        return (floor($valor) == $valor ? number_format($valor, 0, '.', '') : number_format($valor, 1, '.', '')) . 'KB';
    }

    return $bytes . 'B';
}

$flash = obtenerFlash();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Gestión de Archivos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-future.css">
</head>
<body class="bg-dark position-relative">
    <div class="scanline"></div>
<header class="bg-surface-soft text-white py-3">
    <div class="container">
        <h1 class="h3">Módulo de Gestión de Archivos</h1>
        <p class="mb-0">Bienvenido, <strong><?= htmlspecialchars($nombreUsuario) ?></strong> | Rol: <strong><?= htmlspecialchars($rol) ?></strong></p>
    </div>
</header>
<nav class="navbar navbar-expand-lg navbar-light bg-surface shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">Archivo</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                <?php if (esAdmin()): ?>
                    <li class="nav-item"><a class="nav-link" href="crear_usuario.php">Crear usuario</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="cambiar_contrasena.php">Cambiar contraseña</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Cerrar sesión</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['tipo'] === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flash['mensaje']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- 4. Explicación de medidas de seguridad -->
    <section class="mb-4">
        <div class="card border border-white-10 shadow-sm bg-surface-soft">
            <div class="card-header bg-surface text-white">
                <h2 class="h6 mb-0">Seguridad del sistema</h2>
            </div>
            <div class="card-body text-white-75">
                <p class="mb-1">Verificación de roles: admin y usuario. Solo el administrador puede crear usuarios y eliminar archivos de cualquier propietario.</p>
                <p class="mb-1">Validación de archivos: solo pdf, jpg, jpeg y png, máximo 2 MB, con comprobación de MIME real.</p>
                <p class="mb-0">Autenticación segura con <strong>password_hash</strong> y sesión regenerada tras inicio de sesión.</p>
            </div>
        </div>
    </section>

    <!-- 1. Subida de archivo -->
    <section class="mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-surface">
                <h2 class="h5 mb-0">Subir nuevo archivo</h2>
            </div>
            <div class="card-body">
                <form action="subir.php" method="post" enctype="multipart/form-data" novalidate>
                    <div class="mb-3">
                        <label for="archivo" class="form-label">Selecciona un archivo</label>
                        <input class="form-control" type="file" id="archivo" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text text-muted">Solo archivos PDF, JPG o PNG. Tamaño máximo 2 MB.</div>
                    </div>
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3" maxlength="500" required></textarea>
                        <div class="form-text text-muted">Describe el contenido para auditoría y control.</div>
                    </div>
                    <div class="mb-3 form-check text-muted">
                        <input type="checkbox" class="form-check-input" id="robotCheckUpload" name="robotCheckUpload" required>
                        <label class="form-check-label" for="robotCheckUpload">No soy un robot</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Subir archivo</button>
                </form>
            </div>
        </div>
    </section>

    <!-- 2. Listado -->
    <section>
        <div class="card shadow-sm">
            <div class="card-header bg-surface">
                <h2 class="h5 mb-0">Listado de archivos</h2>
            </div>
            <div class="card-body table-responsive">
                <?php if (empty($archivos)): ?>
                    <p class="mb-0">No hay archivos registrados.</p>
                <?php else: ?>
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Archivo</th>
                                <th>Tamaño</th>
                                <th>Descripción</th>
                                <th>Subido por</th>
                                <th>Fecha</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($archivos as $archivo): ?>
                                <tr>
                                    <td><?= htmlspecialchars($archivo['nombre_original']) ?></td>
                                    <td><?= htmlspecialchars(formatoTamanoArchivo((int) $archivo['tamano_archivo'])) ?></td>
                                    <td><?= htmlspecialchars($archivo['descripcion']) ?></td>
                                    <td><?= htmlspecialchars($archivo['usuario_nombre'] ?? 'Desconocido') ?></td>
                                    <td><?= htmlspecialchars($archivo['fecha_subida']) ?></td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-success me-1" href="descargar.php?id=<?= (int) $archivo['id'] ?>">Descargar</a>
                                        <?php if ($rol === 'admin' || (int) $archivo['usuario_id'] === $usuario_id): ?>
                                            <a class="btn btn-sm btn-danger" href="eliminar.php?id=<?= (int) $archivo['id'] ?>" onclick="return confirm('¿Confirma eliminar este archivo?');">Eliminar</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<footer class="bg-surface text-center py-3 border-top">
    <div class="container">
        <small>Proyecto de seguridad de archivos: control de acceso por roles, validación de MIME, cifrado de contraseñas y administración centralizada.</small>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
