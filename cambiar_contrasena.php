<?php
require_once __DIR__ . '/config.php';

validarSesion();

$usuario_id = (int) $_SESSION['usuario_id'];
$rol = $_SESSION['usuario_rol'];
$esAdmin = esAdmin();
$error = '';

$usuarios = [];
if ($esAdmin) {
    $stmt = $conexion->prepare('SELECT id, nombre, correo, rol FROM usuarios ORDER BY nombre ASC');
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result !== false) {
            $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        }
        $stmt->close();
    }
}

$targetUsuarioId = $usuario_id;
if ($esAdmin) {
    if (!empty($_GET['usuario_id'])) {
        $targetUsuarioId = (int) $_GET['usuario_id'];
    }
    if (!empty($_POST['usuario_id'])) {
        $targetUsuarioId = (int) $_POST['usuario_id'];
    }
}

$sql = 'SELECT id, nombre, correo, rol, password FROM usuarios WHERE id = ? LIMIT 1';
$stmt = $conexion->prepare($sql);
if (!$stmt) {
    die('Error al preparar la consulta de usuario.');
}
$stmt->bind_param('i', $targetUsuarioId);
$stmt->execute();
$result = $stmt->get_result();
$usuarioSeleccionado = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$usuarioSeleccionado) {
    die('Usuario no encontrado.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioDestinoId = $usuario_id;
    if ($esAdmin && !empty($_POST['usuario_id'])) {
        $usuarioDestinoId = (int) $_POST['usuario_id'];
    }

    if (!$esAdmin) {
        $usuarioDestinoId = $usuario_id;
    }

    $claveActual = $_POST['actual_password'] ?? '';
    $nuevaClave = $_POST['nuevo_password'] ?? '';
    $confirmarClave = $_POST['confirm_password'] ?? '';
    $robotCheckPassword = isset($_POST['robotCheckPassword']);

    if (trim($nuevaClave) === '' || trim($confirmarClave) === '') {
        $error = 'Ingrese la nueva contraseña y su confirmación.';
    } elseif (!$robotCheckPassword) {
        $error = 'Por favor confirme que no es un robot.';
    } elseif ($nuevaClave !== $confirmarClave) {
        $error = 'La nueva contraseña y su confirmación no coinciden.';
    } elseif (mb_strlen($nuevaClave) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    }

    $cambiandoOtroUsuario = $esAdmin && $usuarioDestinoId !== $usuario_id;
    if ($error === '' && (!$cambiandoOtroUsuario || $usuarioDestinoId === $usuario_id)) {
        if (trim($claveActual) === '') {
            $error = 'Debe ingresar su contraseña actual para cambiar su propia contraseña.';
        }
    }

    if ($error === '') {
        $stmt = $conexion->prepare('SELECT password FROM usuarios WHERE id = ? LIMIT 1');
        if (!$stmt) {
            $error = 'Error al preparar la consulta de verificación.';
        } else {
            $stmt->bind_param('i', $usuarioDestinoId);
            $stmt->execute();
            $stmt->bind_result($hashActual); 
            $stmt->fetch();
            $stmt->close();

            if (!$cambiandoOtroUsuario && !password_verify($claveActual, $hashActual)) {
                $error = 'La contraseña actual es incorrecta.';
            }
        }
    }

    if ($error === '') {
        $nuevoHash = password_hash($nuevaClave, PASSWORD_DEFAULT);
        $stmt = $conexion->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
        if (!$stmt) {
            $error = 'Error al preparar la actualización de contraseña.';
        } else {
            $stmt->bind_param('si', $nuevoHash, $usuarioDestinoId);
            if (!$stmt->execute()) {
                $error = 'No se pudo actualizar la contraseña. Intente nuevamente.';
            }
            $stmt->close();
        }
    }

    if ($error === '') {
        flash('Contraseña actualizada correctamente.', 'success');
        if ($esAdmin && $usuarioDestinoId !== $usuario_id) {
            header('Location: cambiar_contrasena.php?usuario_id=' . $usuarioDestinoId);
        } else {
            header('Location: cambiar_contrasena.php');
        }
        exit;
    }
}

$flash = obtenerFlash();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Cambiar contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-future.css">
</head>
<body class="bg-dark position-relative">
    <div class="scanline"></div>
<header class="bg-surface-soft text-white py-3">
    <div class="container">
        <h1 class="h3 mb-0">Cambiar contraseña</h1>
        <p class="mb-0">Usuario: <strong><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></strong> | Rol: <strong><?= htmlspecialchars($rol) ?></strong></p>
    </div>
</header>
<nav class="navbar navbar-expand-lg navbar-light bg-surface shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">Archivo</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                <li class="nav-item"><a class="nav-link active" aria-current="page" href="cambiar_contrasena.php">Cambiar contraseña</a></li>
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

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-surface">
            <h2 class="h5 mb-0">Actualiza tu contraseña</h2>
        </div>
        <div class="card-body">
                <?php if ($esAdmin): ?>
                    <div class="mb-3">
                        <form method="get" class="mb-3">
                            <label for="usuario_id" class="form-label">Selecciona usuario</label>
                            <div class="d-flex gap-2">
                                <select class="form-select" id="usuario_id" name="usuario_id">
                                    <?php foreach ($usuarios as $usuario): ?>
                                        <option value="<?= (int) $usuario['id'] ?>" <?= (int) $usuario['id'] === $targetUsuarioId ? 'selected' : '' ?> >
                                            <?= htmlspecialchars($usuario['nombre'] . ' (' . $usuario['correo'] . ' - ' . $usuario['rol'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline-primary">Seleccionar</button>
                            </div>
                            <div class="form-text">Como administrador, puedes cambiar tu propia contraseña o la de cualquier usuario.</div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label">Usuario</label>
                        <input class="form-control" type="text" value="<?= htmlspecialchars($usuarioSeleccionado['nombre']) ?>" disabled>
                    </div>
                <?php endif; ?>

            <form method="post" novalidate>
                <?php if ($esAdmin): ?>
                    <input type="hidden" name="usuario_id" value="<?= (int) $targetUsuarioId ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="actual_password" class="form-label">Contraseña actual</label>
                    <input class="form-control" type="password" id="actual_password" name="actual_password" <?= $esAdmin && $targetUsuarioId !== $usuario_id ? '' : 'required' ?>>
                    <?php if ($esAdmin): ?>
                        <div class="form-text">Si cambias la contraseña de otro usuario no es necesario su contraseña actual.</div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="nuevo_password" class="form-label">Nueva contraseña</label>
                    <input class="form-control" type="password" id="nuevo_password" name="nuevo_password" required minlength="8">
                    <div class="form-text text-muted">La contraseña debe tener mínimo 8 caracteres y combinar letras, números o símbolos.</div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmar nueva contraseña</label>
                    <input class="form-control" type="password" id="confirm_password" name="confirm_password" required minlength="8">
                </div>
                <div class="mb-3 form-check text-muted">
                    <input type="checkbox" class="form-check-input" id="robotCheckPassword" name="robotCheckPassword" required>
                    <label class="form-check-label" for="robotCheckPassword">No soy un robot</label>
                </div>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </form>
        </div>
    </div>
</main>
<footer class="bg-surface text-center py-3 border-top">
    <div class="container">
        <small>Administra las contraseñas de forma segura.</small>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
