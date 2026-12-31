<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Src\Core\Auth;
use Src\Core\Csrf;
use Src\Core\Database;

if (Auth::check()) {
    if (Auth::isAdmin()) {
        header('Location: admin.php');
        exit;
    }
    if (Auth::isBailarin()) {
        header('Location: bailarin.php');
        exit;
    }
}

$error = '';
$warning = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['csrf_token'] ?? '')) {
        $error = 'Tu sesión de formulario expiró. Recarga la página e intenta nuevamente.';
    } else {
        $identifier = trim((string)($_POST['email_user'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $error = 'Por favor ingresa tu usuario o correo electrónico y tu contraseña.';
        } else {
            try {
                if (Auth::isLockedOut()) {
                    $mins = max(1, (int)ceil(Auth::remainingLockSeconds() / 60));
                    $warning = "Demasiados intentos fallidos. Tu acceso está bloqueado temporalmente; intenta de nuevo en {$mins} minuto(s).";
                } else {
                    $pdo = Database::getInstance()->getConnection();
                    $ok = Auth::login($pdo, $identifier, $password);

                    if ($ok) {
                        header('Location: ' . (Auth::isAdmin() ? 'admin.php' : 'bailarin.php'));
                        exit;
                    }

                    if (Auth::isLockedOut()) {
                        $mins = max(1, (int)ceil(Auth::remainingLockSeconds() / 60));
                        $warning = "Has superado el límite de intentos. Tu acceso fue bloqueado por {$mins} minuto(s).";
                    } else {
                        $left = Auth::remainingAttempts();
                        $error = "Credenciales incorrectas o cuenta inactiva. Te quedan {$left} intento(s) antes del bloqueo temporal.";
                    }
                }
            } catch (Throwable $e) {
                $error = 'No pudimos conectar con el servicio de autenticación. Intenta nuevamente en unos momentos.';
            }
        }
    }
}

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — Ballet Folclórico de Cochabamba</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/tokens.css">
    <link rel="stylesheet" href="css/panel.css">
</head>
<body>
    <main class="login-page">
        <section class="login-editorial" aria-label="Presentación institucional">
            <div class="login-editorial-top">
                <span class="login-eyebrow">Portal Institucional · BFC v2.0</span>
            </div>

            <div class="login-editorial-mid">
                <h1>Ballet Folclórico<br>de Cochabamba</h1>
                <div class="login-divider" aria-hidden="true"></div>
                <p>
                    Gestión integral de vestuario patrimonial, repertorio boliviano,
                    préstamos por función y control de taquilla del elenco oficial.
                </p>
            </div>

            <div class="login-editorial-bot">
                <span>Cochabamba, Bolivia</span>
                <span>Acceso Exclusivo Elenco &amp; Dirección</span>
            </div>
        </section>

        <section class="login-form-side">
            <div class="login-card">
                <div class="login-card-header">
                    <span class="brand-tag">Ballet Folclórico de Cochabamba</span>
                    <h2>Iniciar Sesión</h2>
                    <p>Ingresa con tus credenciales de administrador o bailarín.</p>
                </div>

                <?php if ($warning !== ''): ?>
                    <div class="login-warning" role="alert"><?= $e($warning) ?></div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="login-error" role="alert"><?= $e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="login.php" novalidate>
                    <?= Csrf::field() ?>

                    <div class="form-group">
                        <label for="email_user">Usuario o Correo Electrónico</label>
                        <input
                            type="text"
                            id="email_user"
                            name="email_user"
                            value="<?= $e($identifier) ?>"
                            placeholder="admin o correo@bfc.bo"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Tu contraseña"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePasswordVisibility('password', this)"
                                aria-label="Mostrar u ocultar contraseña"
                            >Mostrar</button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg btn-block mt-2">
                        Ingresar al Panel
                    </button>
                </form>

                <div class="login-footer">
                    <a href="index.php">&larr; Volver al sitio principal</a>
                    <a href="taquilla.php">Ir a Taquilla</a>
                </div>
            </div>
        </section>
    </main>

    <div class="toast-container" id="toastContainer"></div>
    <script src="js/wardrobe.js"></script>
</body>
</html>
