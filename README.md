# Módulo de Gestión de Archivos

Este módulo ofrece carga, listado, descarga y eliminación segura de archivos con control de acceso por roles.

## Archivos principales

- `index.php` - Interfaz principal con formulario de subida y listado.
- `subir.php` - Procesa la subida y valida seguridad.
- `eliminar.php` - Elimina archivos con permisos según rol.
- `descargar.php` - Descarga segura de archivos.
- `config.php` - Configura la base de datos y la sesión.
- `GestorArchivos.php` - Clase con POO para la lógica de archivos.
- `logout.php` - Cierra sesión.
- `uploads/` - Carpeta de almacenamiento privada.
- `sql/crear_tabla_archivos.sql` - SQL para crear la tabla `archivos`.

## Pasos para instalar

1. Copia el módulo en tu proyecto web.
2. No crees ni modifiques la base de datos: usa la base de datos existente `sistema_archivos`.
3. Verifica que `conexion.php` contenga:
   - servidor `localhost`
   - usuario `root`
   - contraseña vacía
   - base `sistema_archivos`
4. Asegúrate de que exista la tabla `usuarios` y la tabla `archivos`.
5. Accede a `index.php` con un usuario autenticado.

## Seguridad implementada

- Control de acceso con `$_SESSION`.
- Validación de roles `admin` y `usuario`.
- Validación de extensión y MIME real.
- Límite de tamaño de 2 MB.
- Sanitización de nombres y descripción.
- Uso de `move_uploaded_file()`.
- Carpeta `uploads/` protegida con `.htaccess`.
- Las contraseñas deben almacenarse como hash seguro usando `password_hash()`.
- Eliminación lógica y trazabilidad de quien elimina.

## Recomendaciones

- No modifiques la tabla `usuarios` existente.
- Mantén el sistema de login actual y conecta este módulo al mismo `login.php`.
- Verifica que `$_SESSION['usuario_id']` y `$_SESSION['rol']` existan en el login.

## Para pruebas Docente UTPL

- Se creo un usuario para la docente pueda realizar pruebas 
- correo: datorres@utpl.edu.ec
- Contraseña: 12345678
- Otro usuario de prueba:
- correo: docente@utpl.edu.ec
- Contraseña: 12345678

## Link repositorio GitHub

- https://github.com/natob830/M-dulo-de-Gesti-n-de-Archivos-con-Seguridad-y-POO-en-PHP.git


## Link video

- https://www.youtube.com/watch?v=YrEtVUX9XOk 


