<?php
require_once __DIR__ . '/config.php';

validarSesion();
if (!esAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cedula = trim($_POST['cedula'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $rol = trim($_POST['rol'] ?? 'usuario');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $robotCheck = isset($_POST['robotCheck']);

    if ($cedula === '' || $nombre === '' || $correo === '' || $password === '' || $confirmPassword === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif (!$robotCheck) {
        $error = 'Por favor confirme que no es un robot.';
    } elseif (!preg_match('/^[0-9]{6,15}$/', $cedula)) {
        $error = 'La cédula debe contener sólo números y tener entre 6 y 15 dígitos.';
    } elseif (mb_strlen($nombre) > 100) {
        $error = 'El nombre no puede exceder 100 caracteres.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no es válido.';
    } elseif ($rol !== 'admin' && $rol !== 'usuario') {
        $error = 'Rol inválido.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (mb_strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    }

    if ($error === '') {
        $stmt = $conexion->prepare('SELECT id FROM usuarios WHERE correo = ? OR cedula = ? LIMIT 1');
        if (!$stmt) {
            $error = 'Error interno de base de datos.';
        } else {
            $stmt->bind_param('ss', $correo, $cedula);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'Ya existe un usuario con ese correo o cédula.';
            }
            $stmt->close();
        }
    }

    if ($error === '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conexion->prepare('INSERT INTO usuarios (cedula, nombre, correo, password, rol, fecha_registro) VALUES (?, ?, ?, ?, ?, NOW())');
        if (!$stmt) {
            $error = 'Error interno de base de datos.';
        } else {
            $stmt->bind_param('sssss', $cedula, $nombre, $correo, $passwordHash, $rol);
            if ($stmt->execute()) {
                flash('Usuario creado correctamente.', 'success');
                header('Location: crear_usuario.php');
                exit;
            }
            $error = 'No se pudo crear el usuario. Intente nuevamente.';
            $stmt->close();
        }
    }
}

$flash = obtenerFlash();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Crear usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-future.css">
</head>
<body class="bg-dark position-relative">
    <div class="scanline"></div>
<header class="bg-surface-soft text-white py-3">
    <div class="container">
        <h1 class="h3 mb-0">Crear nuevo usuario</h1>
        <p class="mb-0">Administrador: <strong><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></strong></p>
    </div>
</header>
<nav class="navbar navbar-expand-lg navbar-light bg-surface shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="index.php">Archivo</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="crear_usuario.php">Crear usuario</a></li>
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

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-surface">
            <h2 class="h5 mb-0">Datos del usuario</h2>
        </div>
        <div class="card-body">
            <form method="post" novalidate>
                <div class="mb-3">
                    <label for="cedula" class="form-label">Cédula</label>
                    <input type="text" class="form-control" id="cedula" name="cedula" value="<?= htmlspecialchars($_POST['cedula'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre completo</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="correo" class="form-label">Correo electrónico</label>
                    <input type="email" class="form-control" id="correo" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="rol" class="form-label">Rol</label>
                    <select class="form-select" id="rol" name="rol" required>
                        <option value="usuario" <?= (($_POST['rol'] ?? '') === 'usuario') ? 'selected' : '' ?>>Usuario</option>
                        <option value="admin" <?= (($_POST['rol'] ?? '') === 'admin') ? 'selected' : '' ?>>Administrador</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                    <div class="form-text text-muted">Debe tener al menos 8 caracteres y contener números o símbolos para mayor seguridad.</div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmar contraseña</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                </div>
                <div class="mb-3 form-check text-muted">
                    <input type="checkbox" class="form-check-input" id="robotCheck" name="robotCheck" required>
                    <label class="form-check-label" for="robotCheck">Verificar que no soy un robot</label>
                </div>
                <button type="submit" class="btn btn-primary">Crear usuario</button>
            </form>
        </div>
    </div>
</main>
<footer class="bg-surface text-center py-3 border-top">
    <div class="container">
        <small>Solo administradores pueden crear nuevos usuarios.</small>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
