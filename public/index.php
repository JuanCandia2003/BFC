<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use Src\Core\Csrf;
use Src\Core\Database;
use Src\Core\Env;

$csrfToken = Csrf::token();
$waRaw = (string) Env::get('WHATSAPP_NUMBER', '59172706455');
$waDigits = preg_replace('/\D+/', '', $waRaw) ?: '59172706455';
$waDisplay = '+' . $waDigits;

$funciones = [];
$danzas = [];

try {
    $pdo = Database::getInstance()->getConnection();

    $stmtFunc = $pdo->prepare(
        "SELECT id, nombre, fecha, lugar, descripcion, taquilla_activa
         FROM funciones
         WHERE activo = 1 AND fecha >= DATE_SUB(NOW(), INTERVAL 1 DAY)
         ORDER BY fecha ASC
         LIMIT 6"
    );
    $stmtFunc->execute();
    $funciones = $stmtFunc->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Si no hay futuras, mostrar la cartelera activa más reciente para no dejar vacío el hero
    if (empty($funciones)) {
        $stmtFallback = $pdo->query(
            "SELECT id, nombre, fecha, lugar, descripcion, taquilla_activa
             FROM funciones
             WHERE activo = 1
             ORDER BY fecha DESC
             LIMIT 3"
        );
        $funciones = $stmtFallback ? ($stmtFallback->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    $stmtDanzas = $pdo->query(
        "SELECT id, nombre, region, descripcion
         FROM danzas
         WHERE activo = 1
         ORDER BY nombre ASC"
    );
    $danzas = $stmtDanzas ? ($stmtDanzas->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
} catch (Throwable $e) {
    error_log('public/index.php DB error: ' . $e->getMessage());
}

$nextFunction = $funciones[0] ?? null;

$mesesCortos = [
    1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR',
    5 => 'MAY', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO',
    9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC',
];
$mesesLargos = [
    1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
    5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
    9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
];

$parseFecha = static function (?string $datetime) use ($mesesCortos, $mesesLargos): array {
    if (empty($datetime)) {
        return ['day' => '--', 'monthShort' => 'PRÓX', 'monthLong' => 'Próximamente', 'year' => '', 'time' => ''];
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return ['day' => '--', 'monthShort' => 'PRÓX', 'monthLong' => 'Próximamente', 'year' => '', 'time' => ''];
    }
    $m = (int) date('n', $ts);
    return [
        'day' => date('d', $ts),
        'monthShort' => $mesesCortos[$m] ?? '',
        'monthLong' => $mesesLargos[$m] ?? '',
        'year' => date('Y', $ts),
        'time' => date('H:i', $ts) . ' hrs',
    ];
};

$esc = static fn(?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// Repertorio por defecto solo si la BD aún no tiene filas cargadas
if (empty($danzas)) {
    $danzas = [
        ['nombre' => 'Tinku', 'region' => 'Potosí · Altiplano', 'descripcion' => 'Danza ceremonial de encuentro que refleja la fuerza ancestral y el ritmo vibrante del norte potosino.'],
        ['nombre' => 'Pujllay', 'region' => 'Chuquisaca · Valles', 'descripcion' => 'Expresión de alegría y gratitud de la cultura yampara, marcada por sus coloridas monteras y espuelas sonoras.'],
        ['nombre' => 'Caporales', 'region' => 'La Paz · Yungas', 'descripcion' => 'Energía escénica, pasos acrobáticos y presencia imponente que simbolizan el mestizaje del folclore boliviano.'],
        ['nombre' => 'Cueca Cochabambina', 'region' => 'Cochabamba · Valles', 'descripcion' => 'Elegancia, coqueteo y pañuelo en mano celebrando la identidad cálida del valle cochabambino.'],
    ];
}

$giras = [
    ['decade' => '1973-1989', 'year' => '1973', 'title' => 'Fundación del Ballet Folclórico de Cochabamba', 'desc' => 'Creado a iniciativa de su entonces Director Mario Leyes Méndez, bajo los auspicios del Centro Pedagógico y Cultural Simón I. Patiño, consolidando una trayectoria ininterrumpida en el folclore tradicional y elaborado.'],
    ['decade' => '1973-1989', 'year' => '1975 – 1978', 'title' => 'Primeras giras internacionales · Brasil', 'desc' => 'Invitado en tres ocasiones al Festival Internacional de Barretos (São Paulo, Brasil), realizando sus primeras presentaciones en el extranjero.'],
    ['decade' => '1973-1989', 'year' => '1980', 'title' => '“Festiandina” · Arica, Chile', 'desc' => 'Participación destacada en el festival organizado por la Universidad de Chile, recibiendo elogiosos comentarios de la prensa chilena.'],
    ['decade' => '1973-1989', 'year' => '1984', 'title' => 'Primer Premio Medalla de Oro · Dijon, Francia', 'desc' => 'Tras una gira de tres meses por Francia (Romans, Montguyon, Lavandou y Confolens), obtiene la Medalla de Oro al Folclore Tradicional en Dijon: primer país latinoamericano en recibir este galardón entre más de 40 países.'],
    ['decade' => '1973-1989', 'year' => '1986', 'title' => 'Primer Premio Bandeja de Plata · Argentina', 'desc' => 'Galardonado en el Festival Internacional de Salta y con presentaciones en el Gran Teatro de Córdoba, Argentina.'],
    ['decade' => '1973-1989', 'year' => '1988', 'title' => 'Primera gira a España y Gala Iberoamericana', 'desc' => 'Invitado a los festivales de Badajoz, Jaén, Ciudad Real y Cádiz, con funciones en Madrid gracias al apoyo de Teresa Sthalie. En Sucre realiza la Función de Gala de la VI Reunión de Presidentes de Parlamentos Iberoamericanos.'],
    ['decade' => '1990-1999', 'year' => '1990', 'title' => 'Festival Internacional de la Cultura · Sucre', 'desc' => 'Representa oficialmente a Bolivia en uno de los encuentros culturales más importantes del país.'],
    ['decade' => '1990-1999', 'year' => '1992', 'title' => 'Segunda gira a España y Expo Sevilla', 'desc' => 'Presentaciones en Badajoz, Cádiz, Ciudad Real, Dos Hermanas, Huelva, Burgos y Viveiro, además de una presentación especial en la Exposición Universal de Sevilla.'],
    ['decade' => '1990-1999', 'year' => '1995', 'title' => 'Isla Martinica y retorno a Brasil', 'desc' => 'Invitado por el Gobierno de Francia al Festival de Fort de France en Martinica (Caribe). Ese mismo año participa en los festivales de Praia Branca, Santos y São Paulo, Brasil.'],
    ['decade' => '1990-1999', 'year' => '1996', 'title' => 'Cuarta gira europea · Suiza y Francia', 'desc' => 'Presentaciones en Martigny (Suiza) y en los festivales franceses de Gannat, Angers, Alençon y el 50.° aniversario del Festival de Dijon, cerrando la gira en París con auspicio de la Alcaldía.'],
    ['decade' => '1990-1999', 'year' => '1997', 'title' => 'Gira por Estados Unidos e ingreso a CIOFF', 'desc' => 'Festival Internacional de Waynesville y actuaciones en universidades y teatros de Raleigh, Asheville, Miami y Washington D.C. Ese año, Mario Leyes Méndez logra el ingreso de Bolivia como Miembro Activo de C.I.O.F.F.'],
    ['decade' => '1990-1999', 'year' => '1998', 'title' => 'Bodas de Plata (25 años)', 'desc' => 'Condecoraciones de la Prefectura del Departamento, la H. Alcaldía Municipal y amplio reconocimiento de la prensa nacional.'],
    ['decade' => '1990-1999', 'year' => '1999', 'title' => 'Gira por España', 'desc' => 'Festivales de Barcelona, Segovia, Burgos, Mallorca, Islas Canarias, Oviedo, Viveiro, La Coruña y Villa Blanca.'],
    ['decade' => '2000-2012', 'year' => '2001', 'title' => 'Primera gira a Asia · Taiwán', 'desc' => 'Invitado por primera vez a Asia para mostrar el folclore boliviano en el Festival de Miao Lin (Taiwán, China).'],
    ['decade' => '2000-2012', 'year' => '2002', 'title' => 'Cuarta gira por España', 'desc' => 'Participación en los festivales de Jaén, Ciudad Real, Portugalete, Orense, Cieza, Ronda, Zaragoza y Villa Blanca.'],
    ['decade' => '2000-2012', 'year' => '2003', 'title' => 'Nueva Dirección Artística y PRODANZA', 'desc' => 'A fines de 2003 asumen la dirección Karla Rocha y Violeta Costas (más de 25 años de formación clásica y más de 20 años como integrantes del BFC). Desde entonces participa cada año en los festivales de PRODANZA por el Día Internacional de la Danza.'],
    ['decade' => '2000-2012', 'year' => '2008', 'title' => 'Festival del Sol y Villa Tunari · Bolivia', 'desc' => 'Presentaciones en El Alto, Tiwanaku y el Museo Nacional de Arte en La Paz, además del Festival Internacional de Villa Tunari (Cochabamba).'],
    ['decade' => '2000-2012', 'year' => '2010', 'title' => 'III Encuentro “Unidos por la Danza”', 'desc' => 'Participación en el III Encuentro Internacional de Danza Folclórica en la ciudad de La Paz, Bolivia.'],
    ['decade' => '2000-2012', 'year' => '2011', 'title' => 'Doble gira internacional · Perú', 'desc' => 'I Festival Internacional de Danza Folclórica “Tusuyninchis Cusco” (agosto) y V Festival Internacional de Danzas y Gran Corso del Norte en Chepén, La Libertad (noviembre).'],
    ['decade' => '2013-actual', 'year' => '2013', 'title' => 'Ecuador · Ambato y Quito', 'desc' => 'VII Festival Internacional “Hilando Costumbres y Tradiciones” en Ambato y presentaciones en la Universidad Salesiana de Quito.'],
    ['decade' => '2013-actual', 'year' => '2014', 'title' => 'Festival “Tierra del Sol” · México', 'desc' => 'Participación en el Festival Internacional de Folclore realizado en la Ciudad de México.'],
    ['decade' => '2013-actual', 'year' => '2015', 'title' => 'Octava gira europea (Italia) y Argentina', 'desc' => 'Gira por Maiori, Minori, Amalfi, Vietri sul Mare, Cetara, Positano, Agerola, Vicenza y Medesano (Italia). Ese año, junto al elenco juvenil de la Academia de la Danza Encuentros, participa en el 20.° festival de danzas en Coronda, Argentina.'],
    ['decade' => '2013-actual', 'year' => '2017', 'title' => 'Miembro oficial de CIOFF (UNESCO)', 'desc' => 'El ballet es reconocido oficialmente como miembro del Congreso Internacional de Organización de Festivales Folclóricos y Artes Tradicionales (CIOFF), en relación oficial con la UNESCO.'],
    ['decade' => '2013-actual', 'year' => '2018', 'title' => 'I Festival Nacional CIOFF y Passo Fundo', 'desc' => 'Participa del I Festival Nacional CIOFF Bolivia y realiza su tercera gira por Brasil en el XIV Festival Internacional de Folclore en Passo Fundo, uno de los más prestigiosos del mundo.'],
    ['decade' => '2013-actual', 'year' => '2019', 'title' => 'Ganadores de “Intervenciones Urbanas”', 'desc' => 'Gana la convocatoria del Ministerio de Planificación y lleva la obra “Por Ellas” a Santa Cruz de la Sierra.'],
    ['decade' => '2013-actual', 'year' => '2019 – 2020', 'title' => 'Festivales Nacionales CIOFF Bolivia', 'desc' => 'Presencia destacada en los encuentros nacionales de CIOFF Bolivia celebrando la diversidad cultural del país.'],
    ['decade' => '2013-actual', 'year' => 'Temporada Actual', 'title' => 'Investigación de raíces y repertorios originales', 'desc' => 'La propuesta actual nace de un intenso trabajo de investigación de sus directoras, rescatando las verdaderas raíces de las danzas bolivianas con repertorios diferentes y originales.'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $esc($csrfToken) ?>">
    <title>Ballet Folclórico de Cochabamba — BFC</title>
    <meta name="description" content="Ballet Folclórico de Cochabamba (BFC): fundado en 1973, más de 50 años preservando las danzas tradicionales de Bolivia. Premios internacionales, miembro oficial CIOFF/UNESCO, taquilla Teatro José María Achá, contrataciones y audiciones.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/tokens.css?v=2.1">
    <link rel="stylesheet" href="css/public.css?v=2.1">
</head>
<body>
    <!-- Fixed Editorial Navbar -->
    <header class="site-header" id="siteHeader">
        <div class="header-inner">
            <a href="#inicio" class="brand-link" aria-label="Ballet Folclórico de Cochabamba - Inicio">
                <span class="brand-monogram" aria-hidden="true">BFC</span>
                <span class="brand-text">
                    <span class="brand-title">Ballet Folclórico de Cochabamba</span>
                    <span class="brand-sub">Cochabamba · Bolivia</span>
                </span>
            </a>

            <nav class="desktop-nav" aria-label="Navegación principal">
                <a href="#inicio" class="nav-link">Inicio</a>
                <a href="#cartelera" class="nav-link">Cartelera</a>
                <a href="#trayectoria" class="nav-link">Trayectoria</a>
                <a href="#historia" class="nav-link">Historia</a>
                <a href="#servicios" class="nav-link">Servicios</a>
                <a href="#contacto" class="nav-link">Contacto</a>
                <a href="taquilla.php" class="nav-cta-taquilla">Taquilla</a>
                <a href="login.php" class="nav-cta-dancers">Bailarines</a>
            </nav>

            <button class="nav-toggle" id="navToggle" type="button" aria-label="Abrir menú" aria-controls="mobileDrawer" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </header>

    <!-- Mobile Drawer (High Contrast Dark + Inside Close Button) -->
    <div class="drawer-backdrop" id="drawerBackdrop" aria-hidden="true"></div>
    <aside class="mobile-drawer" id="mobileDrawer" aria-label="Menú móvil" aria-hidden="true">
        <div>
            <div class="drawer-header">
                <span class="drawer-brand">BFC · Menú</span>
                <button type="button" class="drawer-close" id="drawerClose" aria-label="Cerrar menú">&times;</button>
            </div>
            <nav class="drawer-links" aria-label="Navegación móvil">
                <a href="#inicio">Inicio <span>›</span></a>
                <a href="#cartelera">Cartelera <span>›</span></a>
                <a href="#trayectoria">Trayectoria <span>›</span></a>
                <a href="#historia">Historia <span>›</span></a>
                <a href="#servicios">Servicios <span>›</span></a>
                <a href="#contacto">Contacto <span>›</span></a>
            </nav>
        </div>
        <div class="drawer-actions">
            <a href="taquilla.php" class="btn btn-primary">Taquilla · Reservar Entradas</a>
            <button type="button" class="btn btn-gold" data-wa-modal="contratacion">Contratar al Ballet</button>
            <a href="login.php" class="btn btn-outline-light">Portal de Bailarines</a>
        </div>
    </aside>

    <main>
        <!-- Editorial Typographic Hero (NO images) -->
        <section id="inicio" class="hero-editorial">
            <svg class="hero-motif-bg" viewBox="0 0 200 200" fill="none" aria-hidden="true">
                <path d="M80 10h40v30h30v40h30v40h-30v40h-30v30H80v-30H50v-40H20V80h30V40h30V10z" stroke="currentColor" stroke-width="2"/>
                <path d="M88 42h24v22h22v24h22v24h-22v24h-22v22H88v-22H66v-24H44V88h22V64h22V42z" stroke="currentColor" stroke-width="1.5"/>
                <circle cx="100" cy="100" r="14" stroke="currentColor" stroke-width="2"/>
            </svg>

            <div class="container">
                <div class="hero-grid">
                    <div>
                        <span class="eyebrow">Desde 1973 · Patrimonio · Escena · Tradición</span>
                        <h1 class="hero-title">Ballet Folclórico <em>de Cochabamba</em></h1>
                        <p class="hero-lead">
                            Más de cinco décadas de actividad ininterrumpida en el folclore tradicional y elaborado de Bolivia.
                            Embajadores de nuestra cultura en América, Europa y Asia, galardonados con la Medalla de Oro en Dijon
                            y miembros oficiales de CIOFF · UNESCO.
                        </p>
                        <div class="hero-ctas">
                            <a href="taquilla.php" class="btn btn-primary">Reservar Entradas</a>
                            <a href="#trayectoria" class="btn btn-outline-light">Conoce Nuestra Trayectoria</a>
                        </div>
                        <div class="hero-stats">
                            <div>
                                <span class="hero-stat-num">50+</span>
                                <span class="hero-stat-label">Años de trayectoria · desde 1973</span>
                            </div>
                            <div>
                                <span class="hero-stat-num">13+</span>
                                <span class="hero-stat-label">Países en 3 continentes</span>
                            </div>
                            <div>
                                <span class="hero-stat-num">CIOFF</span>
                                <span class="hero-stat-label">Miembro oficial UNESCO</span>
                            </div>
                        </div>
                    </div>

                    <div class="hero-feature-card">
                        <span class="feature-kicker">Próxima Función Destacada</span>
                        <?php if ($nextFunction !== null): ?>
                            <?php $fDate = $parseFecha((string) ($nextFunction['fecha'] ?? '')); ?>
                            <div class="feature-date-box">
                                <span class="feature-day"><?= $esc($fDate['day']) ?></span>
                                <span class="feature-month-year"><?= $esc($fDate['monthLong']) ?> <?= $esc($fDate['year']) ?><br><?= $esc($fDate['time']) ?></span>
                            </div>
                            <h2 class="feature-title"><?= $esc($nextFunction['nombre']) ?></h2>
                            <div class="feature-meta">
                                <span><?= $esc($nextFunction['lugar'] ?: 'Teatro José María Achá') ?></span>
                            </div>
                            <?php if (!empty($nextFunction['descripcion'])): ?>
                                <p class="feature-desc"><?= $esc(mb_strimwidth((string) $nextFunction['descripcion'], 0, 150, '...')) ?></p>
                            <?php endif; ?>
                            <div class="feature-actions">
                                <?php if ((int) ($nextFunction['taquilla_activa'] ?? 0) === 1): ?>
                                    <a href="taquilla.php?funcion=<?= (int) $nextFunction['id'] ?>" class="btn btn-gold">Elegir Butacas en Taquilla</a>
                                <?php else: ?>
                                    <a href="taquilla.php" class="btn btn-gold">Ver Taquilla</a>
                                <?php endif; ?>
                                <a href="#cartelera" class="btn btn-outline-light btn-sm">Ver toda la cartelera</a>
                            </div>
                        <?php else: ?>
                            <h2 class="feature-title">Nueva Temporada Próximamente</h2>
                            <p class="feature-desc">
                                Estamos preparando nuestras próximas galas oficiales en el Teatro José María Achá.
                                Escríbenos para enterarte antes que nadie.
                            </p>
                            <div class="feature-actions">
                                <button type="button" class="btn btn-gold" data-wa-modal="consulta">Recibir Información</button>
                                <a href="taquilla.php" class="btn btn-outline-light btn-sm">Ir a Taquilla</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Andean Geometric Divider -->
        <div class="andean-divider" aria-hidden="true">
            <span class="andean-divider-line"></span>
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                <path d="M9 2h6v3h3v3h3v6h-3v3h-3v3H9v-3H6v-3H3V8h3V5h3V2z" stroke="currentColor" stroke-width="1.4"/>
                <circle cx="12" cy="11" r="2" fill="currentColor"/>
            </svg>
            <span class="andean-divider-line"></span>
        </div>

        <!-- Cartelera de Próximas Funciones -->
        <section id="cartelera" class="editorial-section section-ivory">
            <div class="container">
                <div class="section-header">
                    <span class="section-kicker">Temporada Oficial</span>
                    <h2 class="section-title">Cartelera de Próximas Funciones</h2>
                    <p class="section-subtitle">Nuestros espectáculos y funciones confirmadas en Cochabamba y escenarios invitados.</p>
                </div>

                <div class="cartelera-grid">
                    <?php if (!empty($funciones)): ?>
                        <?php foreach ($funciones as $func): ?>
                            <?php
                            $fd = $parseFecha((string) ($func['fecha'] ?? ''));
                            $taquillaOpen = ((int) ($func['taquilla_activa'] ?? 0) === 1);
                            ?>
                            <article class="show-card">
                                <div>
                                    <div class="show-card-top">
                                        <div class="show-date-block">
                                            <span class="show-date-day"><?= $esc($fd['day']) ?></span>
                                            <span class="show-date-month"><?= $esc($fd['monthShort']) ?> <?= $esc($fd['year']) ?></span>
                                        </div>
                                        <?php if ($taquillaOpen): ?>
                                            <span class="show-badge show-badge-open">Taquilla Abierta</span>
                                        <?php else: ?>
                                            <span class="show-badge show-badge-soon">Próximamente</span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="show-title"><?= $esc($func['nombre']) ?></h3>
                                    <div class="show-meta">
                                        <span><?= $esc($fd['time']) ?></span>
                                        <span><?= $esc($func['lugar'] ?: 'Teatro José María Achá') ?></span>
                                    </div>
                                    <?php if (!empty($func['descripcion'])): ?>
                                        <p class="show-desc"><?= $esc(mb_strimwidth((string) $func['descripcion'], 0, 160, '...')) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="show-card-footer">
                                    <?php if ($taquillaOpen): ?>
                                        <a href="taquilla.php?funcion=<?= (int) $func['id'] ?>" class="btn btn-primary btn-sm">Reservar Entradas</a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-dark btn-sm" data-wa-modal="consulta">Consultar por WhatsApp</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-editorial">
                            <h3>Calendario en actualización</h3>
                            <p>Muy pronto publicaremos las fechas de nuestra próxima gala oficial. Contáctanos directamente por WhatsApp para información anticipada.</p>
                            <button type="button" class="btn btn-primary" data-wa-modal="consulta">Consulta Rápida</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Trayectoria, Premios y Proyección Internacional (CV Oficial 1973–Actualidad) -->
        <section id="trayectoria" class="editorial-section section-obsidian">
            <div class="container">
                <div class="section-header">
                    <span class="section-kicker">Más de 50 Años de Historia · 1973 – <?= date('Y') ?></span>
                    <h2 class="section-title">Premios, Distinciones y Proyección Mundial</h2>
                    <p class="section-subtitle">
                        Medio siglo representando a Bolivia en los principales festivales de América, Europa y Asia,
                        avalado por reconocimientos históricos y membresías internacionales.
                    </p>
                </div>

                <!-- 4 Galardones y Membresías Oficiales -->
                <div class="repertorio-grid honors-grid">
                    <article class="dance-card honor-card">
                        <svg class="dance-motif" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <path d="M50 8L92 50L50 92L8 50L50 8Z" stroke="currentColor" stroke-width="2"/>
                            <circle cx="50" cy="50" r="10" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span class="dance-index">1984 · Primer Premio</span>
                        <h3 class="dance-name">Medalla de Oro en Dijon</h3>
                        <span class="dance-region">Francia · Folclore Tradicional</span>
                        <p class="dance-desc">
                            Tras una gira de tres meses por Francia (Romans, Montguyon, Lavandou y Confolens),
                            Bolivia se convirtió en el primer país latinoamericano en conquistar este galardón entre más de 40 naciones.
                        </p>
                    </article>

                    <article class="dance-card honor-card">
                        <svg class="dance-motif" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <path d="M50 8L92 50L50 92L8 50L50 8Z" stroke="currentColor" stroke-width="2"/>
                            <circle cx="50" cy="50" r="10" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span class="dance-index">1986 · Primer Premio</span>
                        <h3 class="dance-name">Bandeja de Plata en Salta</h3>
                        <span class="dance-region">Argentina · Gran Teatro de Córdoba</span>
                        <p class="dance-desc">
                            Primer Premio Bandeja de Plata en el Festival Internacional de Salta,
                            acompañado de destacadas presentaciones en el Gran Teatro de Córdoba, Argentina.
                        </p>
                    </article>

                    <article class="dance-card honor-card">
                        <svg class="dance-motif" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <path d="M50 8L92 50L50 92L8 50L50 8Z" stroke="currentColor" stroke-width="2"/>
                            <circle cx="50" cy="50" r="10" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span class="dance-index">1997 / 2017 · Membresía</span>
                        <h3 class="dance-name">Miembro Oficial CIOFF · UNESCO</h3>
                        <span class="dance-region">Reconocimiento Internacional</span>
                        <p class="dance-desc">
                            En 1997, el Director Mario Leyes Méndez logró el ingreso de Bolivia como Miembro Activo de C.I.O.F.F.;
                            en 2017, el grupo fue acreditado oficialmente como miembro vinculado a la UNESCO.
                        </p>
                    </article>

                    <article class="dance-card honor-card">
                        <svg class="dance-motif" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <path d="M50 8L92 50L50 92L8 50L50 8Z" stroke="currentColor" stroke-width="2"/>
                            <circle cx="50" cy="50" r="10" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span class="dance-index">1998 – 2019 · Condecoraciones</span>
                        <h3 class="dance-name">Distinciones Nacionales</h3>
                        <span class="dance-region">Bolivia · Trayectoria Institucional</span>
                        <p class="dance-desc">
                            Bodas de Plata (Prefectura y H. Alcaldía), Sociedad Filarmónica de Cochabamba,
                            Sociedad Pro-Arte de La Paz y ganadores de “Intervenciones Urbanas” con la obra “Por Ellas” (Santa Cruz, 2019).
                        </p>
                    </article>
                </div>

                <!-- Presencia en 3 Continentes -->
                <div class="continents-wrap">
                    <div class="continents-head">
                        <span class="section-kicker">Mapa de Escenarios · Sin Fronteras</span>
                        <h3 class="continents-title">Presencia en América, Europa y Asia</h3>
                    </div>
                    <div class="continents-grid">
                        <div class="continent-card">
                            <span class="continent-name">América</span>
                            <ul class="continent-list">
                                <li><strong>Bolivia:</strong> principales ciudades y provincias (Cochabamba, Sucre, La Paz, El Alto, Tiwanaku, Villa Tunari, Santa Cruz)</li>
                                <li><strong>Brasil:</strong> Barretos (3 veces), Praia Branca, Santos, São Paulo y Passo Fundo</li>
                                <li><strong>Argentina:</strong> Salta, Córdoba y Coronda</li>
                                <li><strong>Chile:</strong> Arica (“Festiandina”)</li>
                                <li><strong>Estados Unidos:</strong> Waynesville, Raleigh, Asheville, Miami y Washington D.C.</li>
                                <li><strong>Martinica (Caribe):</strong> Fort de France</li>
                                <li><strong>Perú:</strong> Cusco y Chepén</li>
                                <li><strong>Ecuador:</strong> Ambato y Quito</li>
                                <li><strong>México:</strong> Ciudad de México (“Tierra del Sol”)</li>
                            </ul>
                        </div>
                        <div class="continent-card">
                            <span class="continent-name">Europa</span>
                            <ul class="continent-list">
                                <li><strong>Francia:</strong> Dijon (Medalla de Oro y 50.° aniversario), Romans, Montguyon, Lavandou, Confolens, Gannat, Angers, Alençon y París</li>
                                <li><strong>España (4 giras):</strong> Madrid, Barcelona, Segovia, Burgos, Mallorca, Islas Canarias, Oviedo, Viveiro, La Coruña, Badajoz, Jaén, Ciudad Real, Cádiz, Dos Hermanas, Huelva, Portugalete, Orense, Cieza, Ronda, Zaragoza, Villa Blanca y Expo Sevilla</li>
                                <li><strong>Italia:</strong> Maiori, Minori, Amalfi, Vietri sul Mare, Cetara, Positano, Agerola, Vicenza y Medesano</li>
                                <li><strong>Suiza:</strong> Festival de Martigny</li>
                            </ul>
                        </div>
                        <div class="continent-card">
                            <span class="continent-name">Asia &amp; Ciclos Clave</span>
                            <ul class="continent-list">
                                <li><strong>Taiwán / China:</strong> Festival de Miao Lin (primera gira asiática, 2001)</li>
                                <li><strong>PRODANZA:</strong> participación anual ininterrumpida desde 2003 por el Día Internacional de la Danza</li>
                                <li><strong>CIOFF Bolivia:</strong> I Festival Nacional (2018) y Festivales Nacionales 2019 y 2020</li>
                                <li><strong>Eventos de Estado:</strong> Gala de la VI Reunión de Presidentes de Parlamentos Iberoamericanos (Sucre, 1988)</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Historia, Misión y Visión + Timeline de Giras -->
        <section id="historia" class="editorial-section section-ivory">
            <div class="container">
                <div class="section-header">
                    <span class="section-kicker">Desde 1973 · Trayectoria y Legado</span>
                    <h2 class="section-title">Historia, Dirección y Giras</h2>
                    <p class="section-subtitle">Más de cinco décadas dedicadas a la investigación, preservación y proyección internacional del folclore boliviano.</p>
                </div>

                <!-- Highlights: Dirección, Medalla de Oro Dijon & CIOFF -->
                <div class="highlights-strip">
                    <div class="highlight-card">
                        <span class="highlight-kicker">Dirección Artística</span>
                        <div class="highlight-title">Karla Rocha · Violeta Costas · Susana Rocha</div>
                        <p class="highlight-desc">Continuidad y rigor escénico en la investigación de las raíces de la danza boliviana.</p>
                    </div>
                    <div class="highlight-card highlight-card-gold">
                        <span class="highlight-kicker">Galardón Histórico · 1984</span>
                        <div class="highlight-title">Medalla de Oro en Dijon, Francia</div>
                        <p class="highlight-desc">Primer país latinoamericano en obtener este premio frente a más de 40 naciones.</p>
                    </div>
                    <div class="highlight-card">
                        <span class="highlight-kicker">Membresía Internacional</span>
                        <div class="highlight-title">Miembro Activo CIOFF · UNESCO</div>
                        <p class="highlight-desc">Bolivia ingresó en 1997 y el grupo es miembro oficial desde 2017.</p>
                    </div>
                </div>

                <div class="history-layout">
                    <div class="history-prose">
                        <blockquote class="lead-quote">
                            “Creado en 1973, una vida dedicada al Folclore Tradicional y Elaborado de Bolivia.”
                        </blockquote>
                        <p>
                            El <strong>Ballet Folclórico de Cochabamba (BFC)</strong> fue fundado en <strong>1973</strong> a iniciativa de su entonces Director <strong>Mario Leyes Méndez</strong>, bajo los auspicios del <strong>Centro Pedagógico y Cultural Simón I. Patiño</strong>.
                        </p>
                        <p>
                            Se ha presentado en las principales ciudades y provincias de Bolivia y fue representante oficial del país al formar parte de la <strong>Secretaría Nacional de Cultura</strong> y del <strong>Viceministerio de Educación</strong>. Ha recibido numerosos trofeos, distinciones y condecoraciones de autoridades, la <strong>Sociedad Filarmónica de Cochabamba</strong> y la <strong>Sociedad Pro-Arte de La Paz</strong>.
                        </p>
                        <p>
                            A fines de 2003 asumieron la dirección <strong>Karla Rocha y Violeta Costas</strong> —profesoras y bailarinas con más de 25 años de formación clásica y más de 20 años como miembros del BFC—, y hoy junto a <strong>Susana Rocha</strong> impulsan repertorios originales fruto de un intenso trabajo de investigación en las verdaderas raíces de nuestras danzas.
                        </p>

                        <div class="mv-grid">
                            <div class="mv-card">
                                <h3>Misión</h3>
                                <p>Rescatar, revalorizar y promover el patrimonio cultural boliviano a través de la danza, formando artistas integrales comprometidos con su identidad.</p>
                            </div>
                            <div class="mv-card">
                                <h3>Visión</h3>
                                <p>Ser el referente artístico más importante de la danza folclórica en Bolivia, reconocidos por nuestra calidad técnica, curaduría escénica y compromiso cultural.</p>
                            </div>
                        </div>
                    </div>

                    <div class="timeline-panel">
                        <h3 class="timeline-heading">Giras, Premios e Hitos (1973 – Actualidad)</h3>
                        <p class="timeline-sub">Filtra por década para recorrer nuestra presencia en América, Europa y Asia.</p>

                        <div class="timeline-filters" role="tablist" aria-label="Filtrar historia por década">
                            <button type="button" class="timeline-filter-btn active" data-decade="1973-1989" role="tab" aria-selected="true">1973–1989</button>
                            <button type="button" class="timeline-filter-btn" data-decade="1990-1999" role="tab" aria-selected="false">1990–1999</button>
                            <button type="button" class="timeline-filter-btn" data-decade="2000-2012" role="tab" aria-selected="false">2000–2012</button>
                            <button type="button" class="timeline-filter-btn" data-decade="2013-actual" role="tab" aria-selected="false">2013–Hoy</button>
                            <button type="button" class="timeline-filter-btn" data-decade="all" role="tab" aria-selected="false">Todos</button>
                        </div>

                        <ol class="timeline" id="bfcTimeline">
                            <?php foreach ($giras as $gira): ?>
                                <li class="timeline-item<?= $gira['decade'] === '1973-1989' ? '' : ' is-hidden' ?>" data-decade="<?= $esc($gira['decade']) ?>">
                                    <span class="timeline-year"><?= $esc($gira['year']) ?></span>
                                    <div class="timeline-title"><?= $esc($gira['title']) ?></div>
                                    <p class="timeline-desc"><?= $esc($gira['desc']) ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Servicios & Convocatoria (WhatsApp Conversion Cards) -->
        <section id="servicios" class="editorial-section section-surface">
            <div class="container">
                <div class="section-header">
                    <span class="section-kicker">Servicios &amp; Convocatoria</span>
                    <h2 class="section-title">Lleva el BFC a tu Escenario o Únete al Elenco</h2>
                    <p class="section-subtitle">Atendemos solicitudes de contratación y postulaciones directamente vía WhatsApp oficial.</p>
                </div>

                <div class="services-grid">
                    <article class="service-card service-card-dark">
                        <div>
                            <span class="service-kicker">Contrataciones Privadas</span>
                            <h3 class="service-title">Eventos Privados, Bodas y Galas</h3>
                            <p class="service-desc">
                                Espectáculos adaptados a la medida de tu celebración, empresa o institución con repertorio curado y vestuario de gala.
                            </p>
                            <ul class="service-list">
                                <li>Bodas, recepciones y celebraciones familiares</li>
                                <li>Galas culturales, congresos y eventos corporativos</li>
                                <li>Presentaciones con elenco flexible según escenario</li>
                            </ul>
                        </div>
                        <button type="button" class="btn btn-gold" data-wa-modal="contratacion">Solicitar Cotización</button>
                    </article>

                    <article class="service-card service-card-light">
                        <div>
                            <span class="service-kicker">Convocatoria Abierta</span>
                            <h3 class="service-title">Audiciones y Escuela</h3>
                            <p class="service-desc">
                                Forma parte de nuestra familia artística. Ofrecemos formación desde nivel inicial hasta integración al elenco oficial.
                            </p>
                            <ul class="service-list">
                                <li>Escuela de danza folclórica boliviana</li>
                                <li>Ensayos dirigidos por coreógrafos del BFC</li>
                                <li>Oportunidad de participar en galas y giras</li>
                            </ul>
                        </div>
                        <button type="button" class="btn btn-primary" data-wa-modal="audicion">Postular a Audiciones</button>
                    </article>
                </div>
            </div>
        </section>

        <!-- Contacto -->
        <section id="contacto" class="editorial-section section-ivory">
            <div class="container">
                <div class="section-header">
                    <span class="section-kicker">Canales Oficiales</span>
                    <h2 class="section-title">Contacto</h2>
                    <p class="section-subtitle">Estamos listos para responder tus consultas sobre funciones, entradas, prensa o contrataciones.</p>
                </div>

                <div class="contact-grid">
                    <div class="contact-card">
                        <span class="contact-label">Dirección</span>
                        <span class="contact-value">Pasaje F. #123 entre Santa Cruz y Tomás Frías</span>
                        <span class="contact-sub">Cochabamba – Bolivia</span>
                    </div>
                    <div class="contact-card">
                        <span class="contact-label">Teléfonos &amp; Celulares</span>
                        <div class="contact-links-stack">
                            <a href="tel:4798184" class="contact-value">4798184 – 4286641</a>
                            <a href="https://api.whatsapp.com/send?phone=59172258777" target="_blank" rel="noopener noreferrer" class="contact-sub-link">Cel. 72258777 · 70756634</a>
                        </div>
                    </div>
                    <div class="contact-card">
                        <span class="contact-label">Correos Electrónicos</span>
                        <div class="contact-links-stack">
                            <a href="mailto:bfc_bolivia@yahoo.es" class="contact-value contact-value-sm">bfc_bolivia@yahoo.es</a>
                            <a href="mailto:violetacj@gmail.com" class="contact-sub-link">violetacj@gmail.com</a>
                        </div>
                    </div>
                </div>

                <div class="contact-cta-wrap">
                    <button type="button" class="btn btn-outline-dark" data-wa-modal="consulta">Enviar Consulta Rápida por WhatsApp</button>
                </div>
            </div>
        </section>
    </main>

    <!-- Perfectly Centered Footer -->
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-monogram" aria-hidden="true">BFC</div>
            <div class="footer-brand-name">Ballet Folclórico de Cochabamba</div>
            <nav class="footer-links" aria-label="Enlaces del pie de página">
                <a href="#inicio">Inicio</a>
                <a href="#cartelera">Cartelera</a>
                <a href="#trayectoria">Trayectoria</a>
                <a href="#historia">Historia</a>
                <a href="#servicios">Servicios</a>
                <a href="taquilla.php">Taquilla</a>
                <a href="login.php">Bailarines</a>
                <a href="#contacto">Contacto</a>
            </nav>
            <div class="footer-copy">
                &copy; <?= date('Y') ?> Ballet Folclórico de Cochabamba. Todos los derechos reservados.
            </div>
        </div>
    </footer>

    <script>
        (function () {
            'use strict';
            const header = document.getElementById('siteHeader');
            const toggle = document.getElementById('navToggle');
            const drawer = document.getElementById('mobileDrawer');
            const backdrop = document.getElementById('drawerBackdrop');
            const closeBtn = document.getElementById('drawerClose');

            function onScroll() {
                header.classList.toggle('scrolled', window.scrollY > 20);
            }
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();

            function openDrawer() {
                drawer.classList.add('open');
                backdrop.classList.add('open');
                document.body.classList.add('drawer-open');
                drawer.setAttribute('aria-hidden', 'false');
                backdrop.setAttribute('aria-hidden', 'false');
                toggle.setAttribute('aria-expanded', 'true');
                if (closeBtn) closeBtn.focus();
            }

            function closeDrawer() {
                drawer.classList.remove('open');
                backdrop.classList.remove('open');
                document.body.classList.remove('drawer-open');
                drawer.setAttribute('aria-hidden', 'true');
                backdrop.setAttribute('aria-hidden', 'true');
                toggle.setAttribute('aria-expanded', 'false');
            }

            if (toggle && drawer && backdrop && closeBtn) {
                toggle.addEventListener('click', openDrawer);
                closeBtn.addEventListener('click', closeDrawer);
                backdrop.addEventListener('click', closeDrawer);
                drawer.querySelectorAll('a, button[data-wa-modal]').forEach(function (el) {
                    el.addEventListener('click', closeDrawer);
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && drawer.classList.contains('open')) {
                        closeDrawer();
                    }
                });
            }

            // Timeline decade filter
            const filterBtns = document.querySelectorAll('.timeline-filter-btn');
            const timelineItems = document.querySelectorAll('#bfcTimeline .timeline-item');
            filterBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const selected = btn.getAttribute('data-decade');
                    filterBtns.forEach(function (b) {
                        const isActive = b === btn;
                        b.classList.toggle('active', isActive);
                        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    });
                    timelineItems.forEach(function (item) {
                        const show = selected === 'all' || item.getAttribute('data-decade') === selected;
                        item.classList.toggle('is-hidden', !show);
                    });
                });
            });
        })();
    </script>
    <script src="js/wa-modals.js"></script>
    <script src="js/assistant.js"></script>
</body>
</html>
