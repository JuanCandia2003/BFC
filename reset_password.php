<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/Helpers/Auth.php';
Auth::startSession(SESSION_NAME);
require_cli_or_admin();
require 'includes/db.php';

echo "<h2>Restableciendo Contraseña de Admin...</h2>";

$usuario = 'admin';
$password_raw = bin2hex(random_bytes(12));
$password_hash = password_hash($password_raw, PASSWORD_DEFAULT);
$nombre = 'Administrador Principal';

try {
    // Verificar si el usuario existe
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $exists = $stmt->fetch();

    if ($exists) {
        // Actualizar contraseña
        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE usuario = ?");
        $stmt->execute([$password_hash, $usuario]);
        echo 'Contraseña actualizada para el usuario: <strong>' . e($usuario) . '</strong><br>';
    } else {
        // Crear usuario si no existe
        $stmt = $pdo->prepare("INSERT INTO admin (usuario, password, nombre) VALUES (?, ?, ?)");
        $stmt->execute([$usuario, $password_hash, $nombre]);
        echo 'Usuario creado correctamente: <strong>' . e($usuario) . '</strong><br>';
    }
    
    echo '<br>Contraseña temporal (cópiala ahora): <strong>' . e($password_raw) . '</strong><br>';
    echo "<br><a href='login.php'>Ir al Login</a>";

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'Ocurrió un error al ejecutar la operación.';
}
?>
