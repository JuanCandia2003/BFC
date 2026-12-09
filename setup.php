<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/src/Helpers/Auth.php';
Auth::startSession(SESSION_NAME);
require_cli_or_admin();
// setup.php
require 'includes/db.php';

try {
    // Admin
    $pass_admin_raw = bin2hex(random_bytes(12));
    $pass_admin = password_hash($pass_admin_raw, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE usuario = 'admin'");
    $stmt->execute([$pass_admin]);
    echo 'Contraseña temporal de admin (cópiala ahora): <strong>' . e($pass_admin_raw) . "</strong><br>";

    // Bailarines
    $pass_bailarin_raw = bin2hex(random_bytes(12));
    $pass_bailarin = password_hash($pass_bailarin_raw, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE bailarines SET password = ?");
    $stmt->execute([$pass_bailarin]);
    echo 'Contraseña temporal común de bailarines (cópiala ahora): <strong>' . e($pass_bailarin_raw) . "</strong><br>";

    echo "Setup complete. <a href='login.php'>Go to Login</a>";
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'Ocurrió un error al ejecutar la operación.';
}
?>
