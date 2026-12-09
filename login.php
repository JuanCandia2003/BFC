<?php
require 'includes/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') verify_csrf_or_fail();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_user = trim($_POST['email_user']);
    $password = $_POST['password'];

    // Check Admin Table
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE usuario = ?");
    $stmt->execute([$email_user]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        unset($_SESSION[CSRF_TOKEN_NAME]);
        $_SESSION['login_time'] = time();
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['role'] = 'admin';
        $_SESSION['name'] = $admin['nombre'];
        header("Location: admin.php");
        exit;
    }

    // Check Bailarines Table
    $stmt = $pdo->prepare("SELECT * FROM bailarines WHERE email = ? AND activo = 1");
    $stmt->execute([$email_user]);
    $bailarin = $stmt->fetch();

    if ($bailarin && password_verify($password, $bailarin['password'])) {
        session_regenerate_id(true);
        unset($_SESSION[CSRF_TOKEN_NAME]);
        $_SESSION['login_time'] = time();
        $_SESSION['user_id'] = $bailarin['id'];
        $_SESSION['role'] = 'bailarin';
        $_SESSION['name'] = $bailarin['nombre'];
        header("Location: bailarin.php");
        exit;
    }

    $error = "Credenciales incorrectas o cuenta inactiva.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - BFC</title>
    <link rel="stylesheet" href="css/style.css?v=3">
    <link rel="stylesheet" href="css/login.css?v=3">
</head>
<body class="login-page">
    <main class="login-shell">
      <aside class="login-story" aria-label="Ballet Folclórico de Cochabamba">
        <span class="login-story__eyebrow">Tradición · Cultura · Movimiento</span>
        <h2>Una comunidad que danza nuestras raíces.</h2>
        <p>Portal seguro de autogestión y administración del Ballet Folclórico de Cochabamba.</p>
      </aside>
      <section class="login-card" aria-labelledby="loginTitle">
        <div class="login-logo">
            <h1>Ballet Folclórico<br>de Cochabamba</h1>
            <p>Sistema de Gestión</p>
        </div>

        <h2 class="login-title" id="loginTitle">Iniciar Sesión</h2>

        <?php if ($error): ?>
            <div class="login-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email_user">Usuario o Email</label>
                <input type="text" id="email_user" name="email_user" required placeholder="admin o correo@bfc.com" autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Mostrar contraseña" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
                </div>
            </div>

            <button type="submit" class="btn-submit">Ingresar</button>
        </form>

        <div class="login-footer">
            <a href="index.php">← Volver al inicio</a>
        </div>
      </section>
    </main>
    <script src="js/main.js" defer></script>
</body>
</html>
