<?php
// config.php
// Configuración de sesión y funciones auxiliares para el módulo.

session_start();
require_once __DIR__ . '/conexion.php';

/**
 * Busca el archivo de login existente y devuelve la ruta segura.
 */
function obtenerRutaLogin(): ?string
{
    $posibles = [
        // archivo local en el proyecto -> devolver ruta relativa
        __DIR__ . '/login.php',
        // rutas públicas conocidas (devuelven con slash)
        $_SERVER['DOCUMENT_ROOT'] . '/login.php',
        $_SERVER['DOCUMENT_ROOT'] . '/CatalogDinamico_DesarrolloWeb_BN/login.php',
        $_SERVER['DOCUMENT_ROOT'] . '/Portal de Usuarios_Desarrollo WEB/login.php',
    ];

    foreach ($posibles as $ruta) {
        if (file_exists($ruta)) {
            // Si es el archivo local del proyecto, devolver ruta relativa simple
            if ($ruta === __DIR__ . '/login.php') {
                return 'login.php';
            }

            // Para las demás, intentar convertir a ruta web eliminando document_root
            $publica = str_replace(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '', str_replace('\\', '/', $ruta));
            if ($publica === '' || $publica === false) {
                return null;
            }
            // Asegurar que la ruta comience con '/'
            return strpos($publica, '/') === 0 ? $publica : '/' . $publica;
        }
    }

    return null;
}

/**
 * Verifica que exista la sesión del usuario.
 * Si no hay sesión activa, redirige al login.
 */
function validarSesion(): void
{
    if (empty($_SESSION['usuario_id']) || empty($_SESSION['usuario_rol'])) {
        $rutaLogin = obtenerRutaLogin();
        if ($rutaLogin === null) {
            die('Login no encontrado. Copia tu archivo de login existente a este directorio o actualiza config.php para apuntar al login correcto.');
        }
        header('Location: ' . $rutaLogin);
        exit;
    }
}

/**
 * Retorna true si el usuario actual es administrador.
 */
function esAdmin(): bool
{
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin';
}

/**
 * Sanitiza texto simple eliminando espacios y caracteres peligrosos.
 */
function limpiarTexto(string $texto): string
{
    return trim(filter_var($texto, FILTER_SANITIZE_FULL_SPECIAL_CHARS));
}

/**
 * Almacena mensajes flash en la sesión para mostrar al regresar.
 */
function flash(string $mensaje, string $tipo = 'success'): void
{
    $_SESSION['flash'] = ['mensaje' => $mensaje, 'tipo' => $tipo];
}

/**
 * Recupera y borra el mensaje flash de la sesión.
 */
function obtenerFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
