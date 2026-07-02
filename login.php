<?php
require_once __DIR__ . '/conexion.php';
session_start();

// Inicio de sesión seguro con verificación de contraseña y almacenamiento de sesión de usuario.
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';
    $robotCheck = isset($_POST['noRobot']);

    if ($correo === '' || $password === '') {
        $error = 'Por favor ingrese correo y contraseña.';
    } elseif (!$robotCheck) {
        $error = 'Por favor confirme que no es un robot.';
    } else {
        $stmt = mysqli_prepare($conexion, 'SELECT id, nombre, correo, password, rol FROM usuarios WHERE correo = ? OR nombre = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $correo, $correo);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $id, $nombre, $correoBD, $hashPassword, $rol);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            $loginCorrecto = false;

            if (!empty($id) && password_verify($password, $hashPassword)) {
                $loginCorrecto = true;

                if (password_needs_rehash($hashPassword, PASSWORD_DEFAULT)) {
                    $nuevoHash = password_hash($password, PASSWORD_DEFAULT);
                    $updateStmt = mysqli_prepare($conexion, 'UPDATE usuarios SET password = ? WHERE id = ?');
                    if ($updateStmt) {
                        mysqli_stmt_bind_param($updateStmt, 'si', $nuevoHash, $id);
                        mysqli_stmt_execute($updateStmt);
                        mysqli_stmt_close($updateStmt);
                    }
                }
            }

            if ($loginCorrecto) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $id;
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['usuario_correo'] = $correoBD;
                $_SESSION['usuario_rol'] = $rol;
                header('Location: index.php');
                exit;
            }
        }

        $error = 'Correo o contraseña incorrectos.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login profesional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-future.css">
</head>
<body class="bg-dark position-relative">
    <div class="scanline"></div>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-surface-soft text-white">
                    <h3 class="h5 mb-0">Acceso al sistema</h3>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label for="correo" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="correo" name="correo" required>
                            <div class="form-text text-muted">Use su correo registrado o nombre de usuario.</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text text-muted">Contraseña segura y cifrada con password_hash.</div>
                        </div>
                        <div class="mb-3 form-check text-muted">
                            <input type="checkbox" class="form-check-input" id="noRobot" name="noRobot" required>
                            <label class="form-check-label" for="noRobot">No soy un robot</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Iniciar sesión</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
