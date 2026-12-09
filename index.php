<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ballet Folclórico de Cochabamba - BFC</title>
    <meta name="description" content="El Ballet Folclórico de Cochabamba (BFC) preserva y difunde las danzas tradicionales de Bolivia.">
    <link rel="stylesheet" href="css/style.css?v=3">
</head>
<body>
    <!-- Header with Overlay -->
    <header class="header" id="header">
        <div class="header-overlay"></div>
        <div class="header-inner">
            <a href="#" class="logo">Ballet Folclórico de Cochabamba</a>

            <button class="nav-toggle" id="navToggle" type="button" aria-controls="mainNav" aria-expanded="false" aria-label="Abrir menú">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="nav" id="mainNav" aria-label="Navegación principal">
                <a href="#inicio" class="nav-link">Inicio</a>
                <a href="#presentaciones" class="nav-link">Presentaciones</a>
                <a href="#viajes" class="nav-link">Viajes</a>
                <a href="#historia" class="nav-link">Historia</a>
                <a href="#contacto" class="nav-link">Contacto</a>
                <a href="login.php" class="nav-btn">Bailarines</a>
            </nav>
        </div>
    </header>

    <main>
        <!-- Hero / Main Carousel -->
        <section id="inicio" class="hero">
            <div class="carousel" id="carousel">
                <div class="slide active" style="background-image: url('assets/images/hero1.jpg');"></div>
                <div class="slide" style="background-image: url('assets/images/hero2.jpg');"></div>
                <div class="slide" style="background-image: url('assets/images/hero3.jpg');"></div>
            </div>

            <div class="hero-content">
                <h1 class="hero-title">Ballet Folclórico de Cochabamba</h1>
                <p class="hero-subtitle">Preservando y difundiendo las danzas tradicionales de Bolivia</p>
            </div>

            <div class="carousel-nav">
                <button class="carousel-dot active" data-index="0" aria-label="Ver diapositiva 1" aria-pressed="true"></button>
                <button class="carousel-dot" data-index="1" aria-label="Ver diapositiva 2" aria-pressed="false"></button>
                <button class="carousel-dot" data-index="2" aria-label="Ver diapositiva 3" aria-pressed="false"></button>
            </div>
        </section>

        <!-- Presentaciones Carousel -->
        <section id="presentaciones" class="gallery-section">
            <div class="container">
                <div class="gallery-header">
                    <h2 class="gallery-title">Presentaciones</h2>
                    <p class="gallery-subtitle">Nuestros espectáculos y funciones</p>
                </div>

                <div class="gallery-carousel" id="presentacionesCarousel">
                    <div class="gallery-track">
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/presentacion1.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/presentacion2.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/presentacion3.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/presentacion4.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/presentacion5.jpg');"></div>
                        </div>
                    </div>
                    <button class="gallery-nav prev" id="presPrev">‹</button>
                    <button class="gallery-nav next" id="presNext">›</button>
                </div>
            </div>
        </section>

        <!-- Viajes/Tours Carousel -->
        <section id="viajes" class="gallery-section section-alt">
            <div class="container">
                <div class="gallery-header">
                    <h2 class="gallery-title">Viajes y Tours</h2>
                    <p class="gallery-subtitle">Presentaciones internacionales</p>
                </div>

                <div class="gallery-carousel" id="viajesCarousel">
                    <div class="gallery-track">
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/viaje1.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/viaje2.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/viaje3.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/viaje4.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/viaje5.jpg');"></div>
                        </div>
                    </div>
                    <button class="gallery-nav prev" id="viajesPrev">‹</button>
                    <button class="gallery-nav next" id="viajesNext">›</button>
                </div>
            </div>
        </section>

        <!-- Historia Carousel -->
        <section id="historia" class="gallery-section">
            <div class="container">
                <div class="gallery-header">
                    <h2 class="gallery-title">Historia</h2>
                    <p class="gallery-subtitle">Trayectoria y momentos memorables</p>
                </div>

                <div class="gallery-carousel" id="historiaCarousel">
                    <div class="gallery-track">
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/historia1.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/historia2.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/historia3.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/historia4.jpg');"></div>
                        </div>
                        <div class="gallery-item">
                            <div class="gallery-img" style="background-image: url('assets/images/historia5.jpg');"></div>
                        </div>
                    </div>
                    <button class="gallery-nav prev" id="historiaPrev">‹</button>
                    <button class="gallery-nav next" id="historiaNext">›</button>
                </div>

                <!-- Texto de Historia -->
                <div class="history-content">
                    <div class="history-text">
                        <p>El Ballet Folclórico de Cochabamba (BFC) nace con la misión de preservar y difundir las danzas tradicionales de nuestra región y de Bolivia entera.</p>
                        <p>Con años de trayectoria, hemos pisado escenarios nacionales e internacionales, llevando en alto el nombre de nuestra cultura.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Misión y Visión -->
        <section id="mision" class="about-section section-alt">
            <div class="container">
                <div class="about-grid">
                    <div class="about-card">
                        <h3>Misión</h3>
                        <p>Rescatar, revalorizar y promover el patrimonio cultural boliviano a través de la danza, formando artistas integrales comprometidos con su identidad.</p>
                    </div>
                    <div class="about-card">
                        <h3>Visión</h3>
                        <p>Ser el referente artístico más importante de la danza folclórica en Bolivia, reconocidos por nuestra calidad técnica y compromiso cultural.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contacto (solo información) -->
        <section id="contacto" class="contact-section">
            <div class="container">
                <div class="contact-content">
                    <h2 class="contact-title">Contacto</h2>
                    <div class="contact-details">
                        <div class="contact-item">
                            <span class="contact-label">Dirección</span>
                            <span class="contact-value">Pasaje F. #123 entre Santa Cruz y Tomas Frias, Cochabamba</span>
                        </div>
                        <div class="contact-item">
                            <span class="contact-label">Teléfono</span>
                            <a class="contact-value" href="tel:+59172706455">+591 72706455</a>
                        </div>
                        <div class="contact-item">
                            <span class="contact-label">Email</span>
                            <a class="contact-value" href="mailto:contacto@bfc.bo">contacto@bfc.bo</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-inner">
            <div class="footer-brand">
                <span class="footer-logo">BFC</span>
                <p>Ballet Folclórico de Cochabamba</p>
            </div>
            <div class="footer-links">
                <a href="#inicio">Inicio</a>
                <a href="#presentaciones">Presentaciones</a>
                <a href="#viajes">Viajes</a>
                <a href="#historia">Historia</a>
                <a href="#contacto">Contacto</a>
            </div>
            <div class="footer-copy">
                <p>&copy; <?php echo date('Y'); ?> Ballet Folclórico de Cochabamba. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js?v=<?php echo time(); ?>"></script>
    <script>
        // Main Carousel
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.slide');
            const dots = document.querySelectorAll('.carousel-dot');
            let current = 0;
            let timer;
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

            function show(index) {
                slides.forEach(s => s.classList.remove('active'));
                dots.forEach(d => { d.classList.remove('active'); d.setAttribute('aria-pressed', 'false'); });
                slides[index].classList.add('active');
                dots[index].classList.add('active');
                dots[index].setAttribute('aria-pressed', 'true');
                current = index;
            }

            function next() {
                show((current + 1) % slides.length);
            }

            dots.forEach((dot, i) => {
                dot.addEventListener('click', () => {
                    show(i);
                    startHeroTimer();
                });
            });

            function stopHeroTimer() { clearInterval(timer); timer = null; }
            function startHeroTimer() {
                stopHeroTimer();
                if (reducedMotion.matches || document.hidden) return;
                timer = setInterval(next, 7000);
            }
            const hero = document.getElementById('carousel');
            hero.addEventListener('mouseenter', stopHeroTimer);
            hero.addEventListener('mouseleave', startHeroTimer);
            hero.addEventListener('focusin', stopHeroTimer);
            hero.addEventListener('focusout', startHeroTimer);
            document.addEventListener('visibilitychange', () => document.hidden ? stopHeroTimer() : startHeroTimer());
            startHeroTimer();

            // Gallery Carousels
            function setupGallery(carouselId, prevBtnId, nextBtnId) {
                const carousel = document.getElementById(carouselId);
                const track = carousel.querySelector('.gallery-track');
                const items = carousel.querySelectorAll('.gallery-item');
                const prevBtn = document.getElementById(prevBtnId);
                const nextBtn = document.getElementById(nextBtnId);
                let position = 0;
                let interval = null;
                let paused = false;
                const metrics = () => {
                    const carouselStyle = getComputedStyle(carousel);
                    const trackStyle = getComputedStyle(track);
                    const padding = parseFloat(carouselStyle.paddingLeft) + parseFloat(carouselStyle.paddingRight);
                    const visibleWidth = Math.max(0, carousel.clientWidth - padding);
                    const gap = parseFloat(trackStyle.columnGap || trackStyle.gap) || 0;
                    const step = (items[0]?.getBoundingClientRect().width || 0) + gap;
                    const maxOffset = Math.max(0, track.scrollWidth - visibleWidth);
                    return { step, maxOffset };
                };
                function update() {
                    const { maxOffset } = metrics();
                    position = Math.max(-maxOffset, Math.min(0, position));
                    track.style.transform = `translate3d(${position}px, 0, 0)`;
                    prevBtn.disabled = position >= 0;
                    nextBtn.disabled = position <= -maxOffset || maxOffset === 0;
                }
                function move(direction) {
                    const { step, maxOffset } = metrics();
                    if (!step || !maxOffset) return;
                    if (direction > 0) position = position <= -maxOffset + 1 ? 0 : Math.max(-maxOffset, position - step);
                    else position = position >= -1 ? -maxOffset : Math.min(0, position + step);
                    update();
                }
                function stop() { clearInterval(interval); interval = null; }
                function start() {
                    stop();
                    if (reducedMotion.matches || document.hidden || paused || metrics().maxOffset === 0) return;
                    interval = setInterval(() => {
                        const rect = carousel.getBoundingClientRect();
                        if (rect.bottom < 0 || rect.top > window.innerHeight) return;
                        move(1);
                    }, 6500);
                }
                prevBtn.setAttribute('aria-label', 'Ver elementos anteriores');
                nextBtn.setAttribute('aria-label', 'Ver elementos siguientes');
                prevBtn.addEventListener('click', () => { move(-1); start(); });
                nextBtn.addEventListener('click', () => { move(1); start(); });
                carousel.addEventListener('mouseenter', () => { paused = true; stop(); });
                carousel.addEventListener('mouseleave', () => { paused = false; start(); });
                carousel.addEventListener('focusin', () => { paused = true; stop(); });
                carousel.addEventListener('focusout', event => { if (!carousel.contains(event.relatedTarget)) { paused = false; start(); } });
                window.addEventListener('resize', () => { update(); start(); }, { passive: true });
                document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
                update();
                start();
            }

            setupGallery('presentacionesCarousel', 'presPrev', 'presNext');
            setupGallery('viajesCarousel', 'viajesPrev', 'viajesNext');
            setupGallery('historiaCarousel', 'historiaPrev', 'historiaNext');

            // Header always visible (no scroll effect needed)
            document.getElementById('header').classList.add('always-visible');
        });
    </script>
</body>
</html>
