/**
 * BFC v2.0 - Mapa Interactivo de Asientos (Teatro José María Achá & Multi-Escenario)
 * Vanilla JS sin dependencias externas.
 */
(function () {
    'use strict';

    const MAX_SEATS = 12;

    const state = {
        funcionId: 0,
        mapData: null,
        selectedIds: new Set(),
        selectedGeneralSectorId: null,
        generalQty: 1,
        zoom: 1,
        isLoading: false,
        isSubmitting: false,
    };

    const el = {};

    function cacheElements() {
        el.root = document.getElementById('taquilla-app');
        el.mapTitle = document.getElementById('map-title');
        el.mapSubtitle = document.getElementById('map-subtitle');
        el.sectorStrip = document.getElementById('sector-strip');
        el.mapViewport = document.getElementById('map-viewport');
        el.mapCanvas = document.getElementById('map-canvas');
        el.mapStats = document.getElementById('map-stats');
        el.zoomReadout = document.getElementById('zoom-readout');
        el.btnZoomIn = document.getElementById('btn-zoom-in');
        el.btnZoomOut = document.getElementById('btn-zoom-out');
        el.btnZoomReset = document.getElementById('btn-zoom-reset');
        el.btnRefresh = document.getElementById('btn-refresh-map');

        el.selectedEmpty = document.getElementById('selected-empty');
        el.selectedList = document.getElementById('selected-list');
        el.subtotalAmount = document.getElementById('subtotal-amount');
        el.selectedCount = document.getElementById('selected-count');

        el.mobileBar = document.getElementById('mobile-bar');
        el.mobileBarCount = document.getElementById('mobile-bar-count');
        el.mobileBarTotal = document.getElementById('mobile-bar-total');
        el.mobileBarBtn = document.getElementById('mobile-bar-btn');

        el.sidebar = document.getElementById('reservation-sidebar');
        el.form = document.getElementById('reservation-form');
        el.formAlert = document.getElementById('form-alert');
        el.btnSubmit = document.getElementById('btn-submit-reservation');

        el.tooltip = document.getElementById('seat-tooltip');

        el.modal = document.getElementById('confirmation-modal');
        el.modalClose = document.getElementById('modal-close');
        el.modalDoneBtn = document.getElementById('modal-done-btn');
        el.modalPrintBtn = document.getElementById('modal-print-btn');
        el.modalWaBtn = document.getElementById('modal-wa-btn');
        el.ticketCode = document.getElementById('ticket-code');
        el.ticketFn = document.getElementById('ticket-fn');
        el.ticketDate = document.getElementById('ticket-date');
        el.ticketVenue = document.getElementById('ticket-venue');
        el.ticketCustomer = document.getElementById('ticket-customer');
        el.ticketPhone = document.getElementById('ticket-phone');
        el.ticketSeats = document.getElementById('ticket-seats');
        el.ticketTotal = document.getElementById('ticket-total');
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatBs(value) {
        const num = Number(value) || 0;
        return 'Bs. ' + num.toFixed(2);
    }

    function formatDateEs(dateStr) {
        if (!dateStr) return 'Por confirmar';
        const iso = dateStr.replace(' ', 'T');
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('es-BO', {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        }) + ' · ' + d.toLocaleTimeString('es-BO', {
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function getCsrfToken() {
        const input = el.form ? el.form.querySelector('input[name="csrf_token"]') : null;
        if (input && input.value) return input.value;
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function showAlert(message, type) {
        if (!el.formAlert) return;
        if (!message) {
            el.formAlert.hidden = true;
            el.formAlert.textContent = '';
            return;
        }
        el.formAlert.className = 'tq-alert tq-alert-' + (type || 'error');
        el.formAlert.textContent = message;
        el.formAlert.hidden = false;
    }

    function estadoLabel(estado) {
        switch (estado) {
            case 'disponible': return 'Disponible';
            case 'seleccionada': return 'Seleccionada';
            case 'reservada': return 'Reservada';
            case 'vendida': return 'Vendida';
            case 'bloqueada': return 'No disponible';
            default: return estado;
        }
    }

    /* ----------------------------------------------------------------------
       Carga del mapa en tiempo real
       ---------------------------------------------------------------------- */
    async function loadMap(keepSelection) {
        if (!state.funcionId) return;
        state.isLoading = true;
        showAlert('');

        if (el.mapCanvas && !keepSelection) {
            el.mapCanvas.innerHTML =
                '<div class="tq-loading"><div class="tq-spinner"></div><p>Cargando mapa de butacas en tiempo real…</p></div>';
        }

        try {
            const resp = await fetch(
                'api/taquilla.php?action=map&funcion_id=' + encodeURIComponent(state.funcionId),
                { headers: { Accept: 'application/json' }, cache: 'no-store' }
            );
            const json = await resp.json();
            if (!resp.ok || !json.ok || !json.data) {
                throw new Error(json.error || 'No se pudo cargar el mapa de la función.');
            }

            state.mapData = json.data;

            if (!keepSelection) {
                state.selectedIds.clear();
                state.selectedGeneralSectorId = null;
                state.generalQty = 1;
            } else {
                // Quitar butacas que dejaron de estar disponibles tras refrescar
                const byId = new Map((state.mapData.butacas || []).map((b) => [b.id, b]));
                for (const id of Array.from(state.selectedIds)) {
                    const s = byId.get(id);
                    if (!s || s.estado !== 'disponible') {
                        state.selectedIds.delete(id);
                    }
                }
            }

            renderAll();
        } catch (err) {
            if (el.mapCanvas) {
                el.mapCanvas.innerHTML =
                    '<div class="tq-empty-state"><h2>No se pudo cargar el mapa</h2><p>' +
                    escapeHtml(err.message) +
                    '</p></div>';
            }
        } finally {
            state.isLoading = false;
        }
    }

    /* ----------------------------------------------------------------------
       Renderizado
       ---------------------------------------------------------------------- */
    function renderAll() {
        const data = state.mapData;
        if (!data) return;

        const fn = data.funcion;
        const esc = fn.escenario;

        if (el.mapTitle) el.mapTitle.textContent = esc.nombre;
        if (el.mapSubtitle) {
            el.mapSubtitle.textContent = fn.nombre + ' · ' + formatDateEs(fn.fecha);
        }

        renderSectorStrip(data.sectores || []);

        if (esc.modo === 'general') {
            renderGeneralMode(data);
        } else {
            renderSeatingMap(data);
        }

        renderStats(data.resumen || {});
        renderSummary();
    }

    function renderSectorStrip(sectores) {
        if (!el.sectorStrip) return;
        if (!sectores.length) {
            el.sectorStrip.innerHTML = '';
            return;
        }
        el.sectorStrip.innerHTML = sectores
            .map(
                (s) =>
                    '<span class="tq-sector-chip">' +
                    '<span class="tq-sector-dot" style="background:' + escapeHtml(s.color_hex || '#9B1C2E') + '"></span>' +
                    escapeHtml(s.nombre) + ': <strong>' + formatBs(s.precio) + '</strong>' +
                    '</span>'
            )
            .join('');
    }

    function renderStats(r) {
        if (!el.mapStats) return;
        el.mapStats.innerHTML =
            '<span><strong>' + (r.disponibles ?? 0) + '</strong> disponibles</span>' +
            '<span><strong>' + (r.reservadas ?? 0) + '</strong> reservadas</span>' +
            '<span><strong>' + (r.vendidas ?? 0) + '</strong> vendidas</span>' +
            '<span><strong>' + (r.bloqueadas ?? 0) + '</strong> no disponibles</span>' +
            '<span>Total: <strong>' + (r.total ?? 0) + '</strong> localidades</span>';
    }

    function safeHexColor(hex, fallback) {
        const val = String(hex || '').trim();
        return /^#[0-9A-Fa-f]{3,6}$/.test(val) ? val : (fallback || '#9B1C2E');
    }

    function hexToRgba(hex, alpha) {
        let clean = safeHexColor(hex, '#9B1C2E').slice(1);
        if (clean.length === 3) {
            clean = clean.split('').map((c) => c + c).join('');
        }
        const n = parseInt(clean, 16);
        const r = (n >> 16) & 255;
        const g = (n >> 8) & 255;
        const b = n & 255;
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
    }

    function renderGeneralMode(data) {
        if (!el.mapCanvas) return;
        el.mapCanvas.style.minWidth = '0';
        el.mapCanvas.style.transform = 'none';

        const sectores = data.sectores || [];
        if (!state.selectedGeneralSectorId && sectores.length) {
            state.selectedGeneralSectorId = sectores[0].id;
        }

        const html = sectores
            .map((s) => {
                const isSelected = state.selectedGeneralSectorId === s.id;
                const color = safeHexColor(s.color_hex, '#9B1C2E');
                const avail = s.disponibles ?? 0;
                return (
                    '<div class="tq-general-card ' + (isSelected ? 'selected' : '') + '" data-general-sector="' + s.id + '" style="border-top: 3px solid ' + color + '; cursor:pointer;">' +
                    '<h3 style="display:flex;align-items:center;gap:0.5rem;">' +
                        '<span class="tq-sector-dot" style="background:' + color + ';"></span>' +
                        escapeHtml(s.nombre) +
                    '</h3>' +
                    '<div class="tq-general-price">' + formatBs(s.precio) + '</div>' +
                    '<div class="tq-section-meta">' + avail + ' entradas disponibles</div>' +
                    '<div class="tq-qty-row">' +
                    '<button type="button" class="tq-qty-btn" data-qty-action="dec" data-sector="' + s.id + '" aria-label="Disminuir cantidad">−</button>' +
                    '<span class="tq-qty-val">' + (isSelected ? state.generalQty : 0) + '</span>' +
                    '<button type="button" class="tq-qty-btn" data-qty-action="inc" data-sector="' + s.id + '" aria-label="Aumentar cantidad">+</button>' +
                    '</div>' +
                    '</div>'
                );
            })
            .join('');

        el.mapCanvas.innerHTML = '<div class="tq-general-grid">' + html + '</div>';

        el.mapCanvas.querySelectorAll('.tq-general-card').forEach((card) => {
            card.addEventListener('click', (ev) => {
                if (ev.target.closest('.tq-qty-btn')) return;
                const secId = Number(card.dataset.generalSector);
                if (state.selectedGeneralSectorId !== secId) {
                    state.selectedGeneralSectorId = secId;
                    const disp = data.resumen && data.resumen.disponibles !== undefined
                        ? Number(data.resumen.disponibles)
                        : MAX_SEATS;
                    state.generalQty = disp > 0 ? Math.max(1, state.generalQty) : 0;
                    renderGeneralMode(data);
                    renderSummary();
                }
            });
        });

        el.mapCanvas.querySelectorAll('.tq-qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const secId = Number(btn.dataset.sector);
                const act = btn.dataset.qtyAction;
                if (state.selectedGeneralSectorId !== secId) {
                    state.selectedGeneralSectorId = secId;
                    state.generalQty = act === 'inc' ? 1 : 0;
                } else {
                    state.generalQty += act === 'inc' ? 1 : -1;
                }
                const disp = data.resumen && data.resumen.disponibles !== undefined
                    ? Number(data.resumen.disponibles)
                    : MAX_SEATS;
                const cap = Math.max(0, Math.min(MAX_SEATS, disp));
                if (state.generalQty < 0) state.generalQty = 0;
                if (state.generalQty > cap) state.generalQty = cap;
                renderGeneralMode(data);
                renderSummary();
            });
        });
    }

    function createSeatButton(seat) {
        const isSelected = state.selectedIds.has(seat.id);
        const visualState = isSelected ? 'seleccionada' : seat.estado;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'tq-seat ' + visualState;
        btn.dataset.seatId = String(seat.id);
        btn.textContent = String(seat.numero);
        btn.setAttribute(
            'aria-label',
            seat.sector_nombre + ', fila ' + seat.fila + ', asiento ' + seat.numero +
            ', ' + formatBs(seat.precio) + ', ' + estadoLabel(visualState)
        );
        if (seat.estado !== 'disponible') {
            btn.setAttribute('aria-disabled', 'true');
        }

        btn.addEventListener('click', () => onSeatClick(seat, btn));
        btn.addEventListener('mouseenter', (ev) => showTooltip(seat, ev));
        btn.addEventListener('mousemove', (ev) => moveTooltip(ev));
        btn.addEventListener('mouseleave', hideTooltip);
        btn.addEventListener('focus', () => showTooltipAtElement(seat, btn));
        btn.addEventListener('blur', hideTooltip);

        return btn;
    }

    function renderSeatingMap(data) {
        if (!el.mapCanvas) return;
        el.mapCanvas.style.minWidth = '720px';
        el.mapCanvas.innerHTML = '';

        const butacas = data.butacas || [];
        if (!butacas.length) {
            const empty = document.createElement('div');
            empty.className = 'tq-empty-state';
            empty.innerHTML = '<p>Este escenario aún no tiene butacas configuradas.</p>';
            el.mapCanvas.appendChild(empty);
            return;
        }

        // Detectar si es el plano oficial del Teatro Achá (con PB, PC, PLD, PLI, PA)
        const hasOfficialCodes = butacas.some((s) => (s.sector_codigo || '').toUpperCase() === 'PC')
            && butacas.some((s) => (s.sector_codigo || '').toUpperCase() === 'PLD')
            && butacas.some((s) => (s.sector_codigo || '').toUpperCase() === 'PLI');

        if (hasOfficialCodes) {
            renderOfficialTeatroAcha(data, butacas);
            applyZoom();
            return;
        }

        // Render genérico para otros escenarios creados desde Admin (respeta orden y color de sector)
        const stage = document.createElement('div');
        stage.className = 'tq-stage';
        stage.innerHTML = 'Escenario<small>' + escapeHtml(data.funcion.escenario.nombre) + '</small>';
        el.mapCanvas.appendChild(stage);

        const sectorMetaMap = new Map((data.sectores || []).map((sec) => [sec.id, sec]));
        const seatsBySector = new Map();

        for (const s of butacas) {
            const sid = Number(s.sector_id || 0);
            if (!seatsBySector.has(sid)) {
                seatsBySector.set(sid, {
                    nombre: s.sector_nombre || (sectorMetaMap.get(sid)?.nombre) || 'Sector',
                    color: s.color_hex || (sectorMetaMap.get(sid)?.color_hex) || '#9B1C2E',
                    nivel: (s.sector_nivel || '').toLowerCase(),
                    seats: [],
                });
            }
            seatsBySector.get(sid).seats.push(s);
        }

        const orderedSectorIds = [];
        for (const sec of (data.sectores || [])) {
            if (seatsBySector.has(sec.id)) orderedSectorIds.push(sec.id);
        }
        for (const sid of seatsBySector.keys()) {
            if (!orderedSectorIds.includes(sid)) orderedSectorIds.push(sid);
        }

        for (const sid of orderedSectorIds) {
            const group = seatsBySector.get(sid);
            if (!group || !group.seats.length) continue;
            const isLateralPalco = group.nivel === 'palco' && group.seats.every((s) => s.bloque === 'palco');
            if (isLateralPalco) {
                const palcoSec = buildPalcosSection(group.nombre, group.seats);
                palcoSec.style.borderTop = '3px solid ' + safeHexColor(group.color, '#9B1C2E');
                el.mapCanvas.appendChild(palcoSec);
            } else {
                el.mapCanvas.appendChild(buildRowSection(group.nombre, group.seats, true, group.color));
            }
        }

        applyZoom();
    }

    function renderOfficialTeatroAcha(data, butacas) {
        const plateaAlta = butacas.filter((s) => (s.sector_codigo || '').toUpperCase() === 'PA');
        const palcoCentral = butacas.filter((s) => (s.sector_codigo || '').toUpperCase() === 'PC');
        const palcoDerecho = butacas.filter((s) => (s.sector_codigo || '').toUpperCase() === 'PLD');
        const palcoIzquierdo = butacas.filter((s) => (s.sector_codigo || '').toUpperCase() === 'PLI');
        const plateaBaja = butacas.filter((s) => (s.sector_codigo || '').toUpperCase() === 'PB');

        const board = document.createElement('div');
        board.className = 'tq-acha-board';

        // 1. PLATEA ALTA (arriba: H → A)
        if (plateaAlta.length) {
            board.appendChild(buildOfficialRowSection('Platea Alta', plateaAlta, ['H', 'G', 'F', 'E', 'D', 'C', 'B', 'A']));
        }

        // 2. PALCO CENTRAL (al centro en marco suave: B → A + zona no habilitada tachada con X)
        if (palcoCentral.length) {
            const pcBox = document.createElement('div');
            pcBox.className = 'tq-acha-pc-frame';
            pcBox.appendChild(buildOfficialRowSection('Palco Central', palcoCentral, ['B', 'A'], true));

            // Referencia visual de las sillas no habilitadas/protocolo (marcadas con X en el plano oficial)
            const crossed = document.createElement('div');
            crossed.className = 'tq-acha-crossed-zone';
            crossed.setAttribute('aria-hidden', 'true');
            crossed.title = 'Zona no habilitada (protocolo / palco oficial)';

            const makeXGroup = (rows, sideLabel) => {
                const grp = document.createElement('div');
                grp.className = 'tq-acha-x-group';
                rows.forEach(([label, count]) => {
                    const r = document.createElement('div');
                    r.className = 'tq-acha-x-row';
                    if (sideLabel === 'left') {
                        r.innerHTML = '<span class="tq-acha-x-lbl">' + label + '</span>';
                    }
                    for (let i = 0; i < count; i++) {
                        const cell = document.createElement('span');
                        cell.className = 'tq-acha-x-seat';
                        r.appendChild(cell);
                    }
                    if (sideLabel === 'right') {
                        r.innerHTML += '<span class="tq-acha-x-lbl">' + label + '</span>';
                    }
                    grp.appendChild(r);
                });
                return grp;
            };

            crossed.appendChild(makeXGroup([['B', 4], ['A', 5]], 'left'));
            crossed.appendChild(makeXGroup([['', 4], ['', 3], ['', 3]], 'none'));
            crossed.appendChild(makeXGroup([['B', 4], ['A', 5]], 'right'));

            const pcBadge = pcBox.querySelector('.tq-acha-badge');
            if (pcBadge && pcBadge.parentNode) {
                pcBadge.parentNode.insertBefore(crossed, pcBadge);
            } else {
                pcBox.appendChild(crossed);
            }
            board.appendChild(pcBox);
        }

        // 3. PISO PRINCIPAL: PALCO DERECHO (izq, pisos 3-2-1) | PLATEA BAJA (N → A) | PALCO IZQUIERDO (der, pisos 1-2-3)
        const mainFloor = document.createElement('div');
        mainFloor.className = 'tq-acha-main-floor';

        mainFloor.appendChild(buildOfficialSidePalco('Palco Derecho', palcoDerecho, [3, 2, 1]));
        mainFloor.appendChild(
            buildOfficialRowSection(
                'Platea Baja',
                plateaBaja,
                ['N', 'M', 'LL', 'L', 'K', 'J', 'I', 'H', 'G', 'F', 'E', 'D', 'C', 'B', 'A']
            )
        );
        mainFloor.appendChild(buildOfficialSidePalco('Palco Izquierdo', palcoIzquierdo, [1, 2, 3]));

        board.appendChild(mainFloor);

        // 4. ESCENARIO (abajo, igual al plano oficial)
        const stage = document.createElement('div');
        stage.className = 'tq-stage tq-acha-stage';
        stage.innerHTML = 'ESCENARIO<small>' + escapeHtml(data.funcion.escenario.nombre) + '</small>';
        board.appendChild(stage);

        el.mapCanvas.appendChild(board);
    }

    function buildOfficialRowSection(title, seats, rowOrder, labelAtBottom) {
        const sec = document.createElement('section');
        sec.className = 'tq-acha-section';

        const prices = Array.from(new Set(seats.map((s) => Number(s.precio))));
        const priceText = prices.length ? formatBs(Math.min(...prices)) : '';
        const availCount = seats.filter((s) => s.estado === 'disponible').length;

        const badge = document.createElement('div');
        badge.className = 'tq-acha-badge';
        badge.innerHTML =
            '<span>' + escapeHtml(title.toUpperCase()) + '</span>' +
            '<small>' + availCount + ' disp. · ' + priceText + '</small>';

        const rowsMap = new Map();
        for (const s of seats) {
            if (!rowsMap.has(s.fila)) rowsMap.set(s.fila, []);
            rowsMap.get(s.fila).push(s);
        }

        const wrap = document.createElement('div');
        wrap.className = 'tq-acha-rows';

        for (const fila of rowOrder) {
            const rowSeats = rowsMap.get(fila);
            if (!rowSeats || !rowSeats.length) continue;

            const rowEl = document.createElement('div');
            rowEl.className = 'tq-acha-row';

            const lblL = document.createElement('span');
            lblL.className = 'tq-row-label';
            lblL.textContent = fila;
            rowEl.appendChild(lblL);

            const blocksWrap = document.createElement('div');
            blocksWrap.className = 'tq-acha-row-blocks';

            // Respetar exactamente el orden pos_x del plano oficial (izq pares descendentes, centro, der impares ascendentes)
            const izq = rowSeats.filter((s) => s.bloque === 'izq').sort((a, b) => a.pos_x - b.pos_x);
            const centro = rowSeats.filter((s) => s.bloque === 'centro').sort((a, b) => a.pos_x - b.pos_x);
            const der = rowSeats.filter((s) => s.bloque === 'der').sort((a, b) => a.pos_x - b.pos_x);

            // Alinear siempre el eje central 2 | 1 en línea recta vertical
            const isAlignedPair = centro.length === 0;
            const isPlateaAltaRowA = title.toLowerCase().includes('alta') && fila === 'A' && centro.length === 4;

            if (isPlateaAltaRowA) {
                blocksWrap.classList.add('is-center-locked');
                const leftSide = document.createElement('div');
                leftSide.className = 'tq-acha-block tq-acha-block-left';
                izq.forEach((s) => leftSide.appendChild(createSeatButton(s)));
                const spacerL = document.createElement('span');
                spacerL.className = 'tq-acha-mini-aisle';
                leftSide.appendChild(spacerL);
                centro.slice(0, 2).forEach((s) => leftSide.appendChild(createSeatButton(s)));

                const rightSide = document.createElement('div');
                rightSide.className = 'tq-acha-block tq-acha-block-right';
                centro.slice(2, 4).forEach((s) => rightSide.appendChild(createSeatButton(s)));
                const spacerR = document.createElement('span');
                spacerR.className = 'tq-acha-mini-aisle';
                rightSide.appendChild(spacerR);
                der.forEach((s) => rightSide.appendChild(createSeatButton(s)));

                blocksWrap.appendChild(leftSide);
                blocksWrap.appendChild(rightSide);
            } else if (isAlignedPair) {
                blocksWrap.classList.add('is-center-locked');
                const leftBlk = document.createElement('div');
                leftBlk.className = 'tq-acha-block tq-acha-block-left';
                izq.forEach((s) => leftBlk.appendChild(createSeatButton(s)));

                const rightBlk = document.createElement('div');
                rightBlk.className = 'tq-acha-block tq-acha-block-right';
                der.forEach((s) => rightBlk.appendChild(createSeatButton(s)));

                blocksWrap.appendChild(leftBlk);
                blocksWrap.appendChild(rightBlk);
            } else {
                [izq, centro, der].forEach((grp) => {
                    if (!grp.length) return;
                    const blk = document.createElement('div');
                    blk.className = 'tq-acha-block';
                    grp.forEach((s) => blk.appendChild(createSeatButton(s)));
                    blocksWrap.appendChild(blk);
                });
            }

            rowEl.appendChild(blocksWrap);

            const lblR = document.createElement('span');
            lblR.className = 'tq-row-label';
            lblR.textContent = fila;
            rowEl.appendChild(lblR);

            wrap.appendChild(rowEl);
        }

        if (labelAtBottom) {
            sec.appendChild(wrap);
            sec.appendChild(badge);
        } else {
            sec.appendChild(wrap);
            sec.appendChild(badge);
        }
        return sec;
    }

    function buildOfficialSidePalco(title, seats, pisoOrder) {
        const panel = document.createElement('section');
        panel.className = 'tq-acha-side-palco';

        const prices = Array.from(new Set(seats.map((s) => Number(s.precio))));
        const priceText = prices.length ? formatBs(Math.min(...prices)) : '';
        const availCount = seats.filter((s) => s.estado === 'disponible').length;

        const heading = document.createElement('div');
        heading.className = 'tq-acha-side-head';
        heading.innerHTML =
            '<strong>' + escapeHtml(title.toUpperCase()) + '</strong>' +
            '<small>' + availCount + ' disp. · ' + priceText + '</small>';
        panel.appendChild(heading);

        // Etiquetas laterales E, D, C, B, A en el borde externo/interno igual al plano oficial
        const isRightSide = pisoOrder[0] === 1; // Palco Izquierdo (a la derecha del plano)
        const boxOrder = ['E', 'D', 'C', 'B', 'A'];
        const curveClass = { E: 'curve-e', D: 'curve-d', C: 'curve-c', B: 'curve-b', A: 'curve-a' };

        const gridWrap = document.createElement('div');
        gridWrap.className = 'tq-acha-palco-grid ' + (isRightSide ? 'is-left-palco' : 'is-right-palco');

        for (const fila of boxOrder) {
            const rowWrap = document.createElement('div');
            rowWrap.className = 'tq-acha-palco-band ' + curveClass[fila];

            const labelEl = document.createElement('span');
            labelEl.className = 'tq-acha-band-lbl';
            labelEl.textContent = fila;

            if (isRightSide) rowWrap.appendChild(labelEl);

            for (const piso of pisoOrder) {
                const boxSeats = seats.filter((s) => Number(s.pos_x) === piso && s.fila === fila);
                const byNum = new Map(boxSeats.map((s) => [Number(s.numero), s]));
                const box = document.createElement('div');
                box.className = 'tq-acha-box' + (piso === 2 ? ' is-alt' : '');
                box.title = title + ' · Piso ' + piso + ' · Palco ' + fila;

                const base = ({ A: 1, B: 5, C: 9, D: 13, E: 17 })[fila] || 1;
                [base + 2, base + 3, base, base + 1].forEach((n) => {
                    const seat = byNum.get(n);
                    if (seat) box.appendChild(createSeatButton(seat));
                });
                rowWrap.appendChild(box);
            }

            if (!isRightSide) rowWrap.appendChild(labelEl);
            gridWrap.appendChild(rowWrap);
        }

        const pisoNumsRow = document.createElement('div');
        pisoNumsRow.className = 'tq-acha-piso-nums ' + (isRightSide ? 'is-left-palco' : 'is-right-palco');
        pisoOrder.forEach((piso) => {
            const lbl = document.createElement('span');
            lbl.className = 'tq-acha-piso-lbl';
            lbl.textContent = String(piso);
            pisoNumsRow.appendChild(lbl);
        });

        const pisosTitle = document.createElement('div');
        pisosTitle.className = 'tq-acha-pisos-caption';
        pisosTitle.textContent = 'PISOS';

        panel.appendChild(gridWrap);
        panel.appendChild(pisoNumsRow);
        panel.appendChild(pisosTitle);
        return panel;
    }

    function ensureGenericTintStyle() {
        if (document.getElementById('tq-generic-tint-style')) return;
        const st = document.createElement('style');
        st.id = 'tq-generic-tint-style';
        st.textContent =
            '.tq-seat.disponible.is-sector-tinted { box-shadow: inset 0 2.5px 0 var(--tq-sec-accent); }' +
            '.tq-seat.disponible.is-sector-tinted:hover { box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25); }';
        document.head.appendChild(st);
    }

    function buildRowSection(title, seats, splitBlocks, accentColor) {
        ensureGenericTintStyle();
        const sec = document.createElement('section');
        sec.className = 'tq-theater-section';

        const color = safeHexColor(accentColor || (seats[0] && seats[0].color_hex) || '#9B1C2E');
        sec.style.borderTop = '3px solid ' + color;
        sec.style.background = 'linear-gradient(180deg, ' + hexToRgba(color, 0.045) + ' 0%, #FFFFFF 52px)';

        const prices = Array.from(new Set(seats.map((s) => Number(s.precio))));
        const minP = Math.min(...prices);
        const maxP = Math.max(...prices);
        const priceText = minP === maxP ? formatBs(minP) : formatBs(minP) + ' – ' + formatBs(maxP);
        const availCount = seats.filter((s) => s.estado === 'disponible').length;

        const head = document.createElement('div');
        head.className = 'tq-section-head';
        head.innerHTML =
            '<span class="tq-section-name" style="display:inline-flex;align-items:center;gap:0.5rem;">' +
                '<span class="tq-sector-dot" style="background:' + color + ';width:10px;height:10px;"></span>' +
                escapeHtml(title) +
            '</span>' +
            '<span class="tq-section-meta">' + availCount + ' disp. · ' + priceText + '</span>';
        sec.appendChild(head);

        // Agrupar por fila respetando pos_y cuando exista
        const rowsMap = new Map();
        for (const s of seats) {
            if (!rowsMap.has(s.fila)) rowsMap.set(s.fila, []);
            rowsMap.get(s.fila).push(s);
        }

        const sortedRows = Array.from(rowsMap.keys()).sort((a, b) => {
            const minYA = Math.min(...rowsMap.get(a).map((s) => Number(s.pos_y) || 0));
            const minYB = Math.min(...rowsMap.get(b).map((s) => Number(s.pos_y) || 0));
            if (minYA > 0 && minYB > 0 && minYA !== minYB) {
                return minYA - minYB;
            }
            return a.localeCompare(b, 'es', { numeric: true });
        });

        const sortSeats = (arr) =>
            arr.slice().sort((a, b) => {
                const pxA = Number(a.pos_x) || 0;
                const pxB = Number(b.pos_x) || 0;
                if (pxA > 0 && pxB > 0 && pxA !== pxB) return pxA - pxB;
                return Number(a.numero) - Number(b.numero);
            });

        // Calcular anchos máximos por bloque para alinear eje central entre filas
        let maxIzq = 0;
        let maxCentro = 0;
        let maxDer = 0;
        if (splitBlocks) {
            for (const fila of sortedRows) {
                const rs = rowsMap.get(fila);
                const cIzq = rs.filter((s) => s.bloque === 'izq').length;
                const cDer = rs.filter((s) => s.bloque === 'der').length;
                const cCen = rs.filter((s) => s.bloque !== 'izq' && s.bloque !== 'der').length;
                if (cIzq > maxIzq) maxIzq = cIzq;
                if (cCen > maxCentro) maxCentro = cCen;
                if (cDer > maxDer) maxDer = cDer;
            }
        }

        const blockWidthPx = (count) => (count > 0 ? count * 26 + (count - 1) * 4 : 0);
        const activeBlockCols = [];
        if (splitBlocks) {
            if (maxIzq > 0) activeBlockCols.push({ key: 'izq', w: blockWidthPx(maxIzq), align: 'flex-end' });
            if (maxCentro > 0) activeBlockCols.push({ key: 'centro', w: blockWidthPx(maxCentro), align: 'center' });
            if (maxDer > 0) activeBlockCols.push({ key: 'der', w: blockWidthPx(maxDer), align: 'flex-start' });
        }
        const useAlignedGrid = splitBlocks && activeBlockCols.length >= 2;
        const gridTemplate = useAlignedGrid
            ? activeBlockCols.map((col) => col.w + 'px').join(' ')
            : '';

        const wrap = document.createElement('div');
        wrap.className = 'tq-rows-wrap';

        for (const fila of sortedRows) {
            const rowSeats = sortSeats(rowsMap.get(fila));
            const rowEl = document.createElement('div');
            rowEl.className = 'tq-seat-row';

            const labelL = document.createElement('span');
            labelL.className = 'tq-row-label';
            labelL.textContent = fila;
            rowEl.appendChild(labelL);

            const blocksWrap = document.createElement('div');
            blocksWrap.className = 'tq-row-blocks';

            if (useAlignedGrid) {
                blocksWrap.style.display = 'grid';
                blocksWrap.style.gridTemplateColumns = gridTemplate;
                blocksWrap.style.columnGap = '1.15rem';
                blocksWrap.style.alignItems = 'center';

                const buckets = {
                    izq: sortSeats(rowSeats.filter((s) => s.bloque === 'izq')),
                    centro: sortSeats(rowSeats.filter((s) => s.bloque !== 'izq' && s.bloque !== 'der')),
                    der: sortSeats(rowSeats.filter((s) => s.bloque === 'der')),
                };

                activeBlockCols.forEach((col) => {
                    const blk = document.createElement('div');
                    blk.className = 'tq-block';
                    blk.style.justifyContent = col.align;
                    buckets[col.key].forEach((s) => {
                        const btn = createSeatButton(s);
                        btn.classList.add('is-sector-tinted');
                        btn.style.setProperty('--tq-sec-accent', hexToRgba(color, 0.5));
                        blk.appendChild(btn);
                    });
                    blocksWrap.appendChild(blk);
                });
            } else {
                const blk = document.createElement('div');
                blk.className = 'tq-block';
                rowSeats.forEach((s) => {
                    const btn = createSeatButton(s);
                    btn.classList.add('is-sector-tinted');
                    btn.style.setProperty('--tq-sec-accent', hexToRgba(color, 0.5));
                    blk.appendChild(btn);
                });
                blocksWrap.appendChild(blk);
            }

            rowEl.appendChild(blocksWrap);

            const labelR = document.createElement('span');
            labelR.className = 'tq-row-label';
            labelR.textContent = fila;
            rowEl.appendChild(labelR);

            wrap.appendChild(rowEl);
        }

        sec.appendChild(wrap);
        return sec;
    }

    function buildPalcosSection(title, seats) {
        const sec = document.createElement('section');
        sec.className = 'tq-theater-section';

        const prices = Array.from(new Set(seats.map((s) => Number(s.precio))));
        const minP = Math.min(...prices);
        const maxP = Math.max(...prices);
        const priceText = minP === maxP ? formatBs(minP) : formatBs(minP) + ' – ' + formatBs(maxP);
        const availCount = seats.filter((s) => s.estado === 'disponible').length;

        const head = document.createElement('div');
        head.className = 'tq-section-head';
        head.innerHTML =
            '<span class="tq-section-name">' + escapeHtml(title) + '</span>' +
            '<span class="tq-section-meta">' + availCount + ' disp. · ' + priceText + '</span>';
        sec.appendChild(head);

        const grid = document.createElement('div');
        grid.className = 'tq-palcos-grid';

        const leftSeats = seats.filter((s) => {
            const b = (s.bloque || '').toLowerCase();
            const f = (s.fila || '').toUpperCase();
            return b === 'izq' || f.startsWith('PLI') || f.startsWith('PI') || f.startsWith('L');
        });
        const rightSeats = seats.filter((s) => !leftSeats.includes(s));

        const buildCol = (colTitle, colSeats) => {
            const col = document.createElement('div');
            col.className = 'tq-palcos-col';
            const h = document.createElement('div');
            h.className = 'tq-palcos-col-title';
            h.textContent = colTitle;
            col.appendChild(h);

            const byBox = new Map();
            for (const s of colSeats) {
                const key = s.fila || 'Palco';
                if (!byBox.has(key)) byBox.set(key, []);
                byBox.get(key).push(s);
            }

            Array.from(byBox.keys())
                .sort((a, b) => a.localeCompare(b, 'es', { numeric: true }))
                .forEach((boxName) => {
                    const box = document.createElement('div');
                    box.className = 'tq-palco-box';
                    const lbl = document.createElement('span');
                    lbl.className = 'tq-palco-box-label';
                    lbl.textContent = boxName;
                    box.appendChild(lbl);

                    const seatWrap = document.createElement('div');
                    seatWrap.className = 'tq-palco-seats';
                    byBox
                        .get(boxName)
                        .sort((a, b) => a.numero - b.numero)
                        .forEach((s) => seatWrap.appendChild(createSeatButton(s)));
                    box.appendChild(seatWrap);
                    col.appendChild(box);
                });

            return col;
        };

        if (leftSeats.length) grid.appendChild(buildCol('Lateral Izquierdo', leftSeats));
        if (rightSeats.length) grid.appendChild(buildCol('Lateral Derecho', rightSeats));
        sec.appendChild(grid);
        return sec;
    }

    /* ----------------------------------------------------------------------
       Interacción con butacas & Tooltip
       ---------------------------------------------------------------------- */
    function onSeatClick(seat, btn) {
        showAlert('');
        if (seat.estado !== 'disponible') {
            showAlert('La butaca ' + seat.codigo + ' está ' + estadoLabel(seat.estado).toLowerCase() + '.', 'info');
            return;
        }

        if (state.selectedIds.has(seat.id)) {
            state.selectedIds.delete(seat.id);
            btn.classList.remove('seleccionada');
            btn.classList.add('disponible');
        } else {
            if (state.selectedIds.size >= MAX_SEATS) {
                showAlert('Puedes seleccionar un máximo de ' + MAX_SEATS + ' butacas por reserva.', 'error');
                return;
            }
            state.selectedIds.add(seat.id);
            btn.classList.remove('disponible');
            btn.classList.add('seleccionada');
        }

        renderSummary();
    }

    function showTooltip(seat, ev) {
        if (!el.tooltip) return;
        const visualState = state.selectedIds.has(seat.id) ? 'seleccionada' : seat.estado;
        el.tooltip.innerHTML =
            '<div class="tq-tooltip-title">' + escapeHtml(seat.sector_nombre) + '</div>' +
            '<div>Fila <strong>' + escapeHtml(seat.fila) + '</strong> · Asiento <strong>' + seat.numero + '</strong> (' + escapeHtml(seat.codigo) + ')</div>' +
            '<div>Estado: ' + escapeHtml(estadoLabel(visualState)) + '</div>' +
            '<div class="tq-tooltip-price">' + formatBs(seat.precio) + '</div>';
        el.tooltip.classList.add('visible');
        moveTooltip(ev);
    }

    function showTooltipAtElement(seat, btn) {
        if (!el.tooltip) return;
        const rect = btn.getBoundingClientRect();
        showTooltip(seat, { clientX: rect.left + rect.width / 2, clientY: rect.top });
    }

    function moveTooltip(ev) {
        if (!el.tooltip) return;
        const pad = 14;
        let x = ev.clientX + pad;
        let y = ev.clientY - el.tooltip.offsetHeight - pad;
        if (x + el.tooltip.offsetWidth > window.innerWidth - 10) {
            x = window.innerWidth - el.tooltip.offsetWidth - 10;
        }
        if (y < 10) {
            y = ev.clientY + pad;
        }
        el.tooltip.style.left = x + 'px';
        el.tooltip.style.top = y + 'px';
    }

    function hideTooltip() {
        if (el.tooltip) el.tooltip.classList.remove('visible');
    }

    /* ----------------------------------------------------------------------
       Resumen lateral y barra móvil
       ---------------------------------------------------------------------- */
    function renderSummary() {
        const data = state.mapData;
        if (!data) return;

        const isGeneral = data.funcion.escenario.modo === 'general';
        let count = 0;
        let total = 0;

        if (isGeneral) {
            const sec = (data.sectores || []).find((s) => s.id === state.selectedGeneralSectorId);
            if (sec && state.generalQty > 0) {
                count = state.generalQty;
                total = sec.precio * count;
                el.selectedEmpty.hidden = true;
                el.selectedList.hidden = false;
                el.selectedList.innerHTML =
                    '<li class="tq-selected-item">' +
                    '<div class="tq-selected-item-info"><strong>' + escapeHtml(sec.nombre) + '</strong>' +
                    '<small>' + count + ' entrada(s) general</small></div>' +
                    '<div class="tq-selected-item-right"><strong>' + formatBs(total) + '</strong></div>' +
                    '</li>';
            } else {
                el.selectedEmpty.hidden = false;
                el.selectedList.hidden = true;
                el.selectedList.innerHTML = '';
            }
        } else {
            const byId = new Map((data.butacas || []).map((b) => [b.id, b]));
            const selected = Array.from(state.selectedIds)
                .map((id) => byId.get(id))
                .filter(Boolean)
                .sort((a, b) => a.codigo.localeCompare(b.codigo, 'es', { numeric: true }));

            count = selected.length;
            if (!count) {
                el.selectedEmpty.hidden = false;
                el.selectedList.hidden = true;
                el.selectedList.innerHTML = '';
            } else {
                el.selectedEmpty.hidden = true;
                el.selectedList.hidden = false;
                el.selectedList.innerHTML = selected
                    .map((s) => {
                        total += Number(s.precio);
                        return (
                            '<li class="tq-selected-item">' +
                            '<div class="tq-selected-item-info"><strong>' + escapeHtml(s.codigo) + '</strong>' +
                            '<small>' + escapeHtml(s.sector_nombre) + ' · Fila ' + escapeHtml(s.fila) + ', Asiento ' + s.numero + '</small></div>' +
                            '<div class="tq-selected-item-right"><strong>' + formatBs(s.precio) + '</strong>' +
                            '<button type="button" class="tq-remove-seat" data-remove-id="' + s.id + '" title="Quitar">×</button></div>' +
                            '</li>'
                        );
                    })
                    .join('');

                el.selectedList.querySelectorAll('.tq-remove-seat').forEach((rm) => {
                    rm.addEventListener('click', () => {
                        const id = Number(rm.dataset.removeId);
                        state.selectedIds.delete(id);
                        const seatBtn = el.mapCanvas.querySelector('.tq-seat[data-seat-id="' + id + '"]');
                        if (seatBtn) {
                            seatBtn.classList.remove('seleccionada');
                            seatBtn.classList.add('disponible');
                        }
                        renderSummary();
                    });
                });
            }
        }

        if (el.selectedCount) el.selectedCount.textContent = String(count);
        if (el.subtotalAmount) el.subtotalAmount.textContent = formatBs(total);
        if (el.btnSubmit) el.btnSubmit.disabled = count === 0 || state.isSubmitting;

        if (el.mobileBarCount) {
            el.mobileBarCount.textContent = count === 1 ? '1 localidad seleccionada' : count + ' localidades seleccionadas';
        }
        if (el.mobileBarTotal) el.mobileBarTotal.textContent = formatBs(total);
    }

    /* ----------------------------------------------------------------------
       Zoom controles
       ---------------------------------------------------------------------- */
    function applyZoom() {
        if (!el.mapCanvas) return;
        el.mapCanvas.style.transform = 'scale(' + state.zoom.toFixed(2) + ')';
        if (el.zoomReadout) {
            el.zoomReadout.textContent = Math.round(state.zoom * 100) + '%';
        }
    }

    function bindControls() {
        if (el.btnZoomIn) {
            el.btnZoomIn.addEventListener('click', () => {
                state.zoom = Math.min(1.6, state.zoom + 0.15);
                applyZoom();
            });
        }
        if (el.btnZoomOut) {
            el.btnZoomOut.addEventListener('click', () => {
                state.zoom = Math.max(0.55, state.zoom - 0.15);
                applyZoom();
            });
        }
        if (el.btnZoomReset) {
            el.btnZoomReset.addEventListener('click', () => {
                state.zoom = window.innerWidth < 768 ? 0.65 : 1;
                applyZoom();
            });
        }
        if (el.btnRefresh) {
            el.btnRefresh.addEventListener('click', () => loadMap(true));
        }
        if (el.mobileBarBtn && el.sidebar) {
            el.mobileBarBtn.addEventListener('click', () => {
                el.sidebar.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }
    }

    /* ----------------------------------------------------------------------
       Envío de reserva
       ---------------------------------------------------------------------- */
    async function handleSubmit(ev) {
        ev.preventDefault();
        if (!state.mapData || state.isSubmitting) return;

        const isGeneral = state.mapData.funcion.escenario.modo === 'general';
        if (!isGeneral && state.selectedIds.size === 0) {
            showAlert('Selecciona al menos una butaca en el mapa.', 'error');
            return;
        }
        if (isGeneral && (!state.selectedGeneralSectorId || state.generalQty < 1)) {
            showAlert('Elige un sector y al menos una entrada.', 'error');
            return;
        }

        const nombre = (document.getElementById('cli-nombre')?.value || '').trim();
        const telefono = (document.getElementById('cli-telefono')?.value || '').trim();
        const email = (document.getElementById('cli-email')?.value || '').trim();
        const notas = (document.getElementById('cli-notas')?.value || '').trim();

        if (nombre.length < 2) {
            showAlert('Por favor ingresa tu nombre completo.', 'error');
            return;
        }
        if (telefono.replace(/\D+/g, '').length < 6) {
            showAlert('Por favor ingresa un número de WhatsApp / teléfono válido.', 'error');
            return;
        }

        const payload = {
            action: 'reserve',
            csrf_token: getCsrfToken(),
            funcion_id: state.funcionId,
            modo: isGeneral ? 'general' : 'numerado',
            nombre,
            telefono,
            email,
            notas,
        };

        if (isGeneral) {
            payload.sector_id = state.selectedGeneralSectorId;
            payload.cantidad = state.generalQty;
        } else {
            payload.butaca_ids = Array.from(state.selectedIds);
        }

        state.isSubmitting = true;
        showAlert('');
        const origLabel = el.btnSubmit.textContent;
        el.btnSubmit.disabled = true;
        el.btnSubmit.textContent = 'Procesando reserva…';

        try {
            const resp = await fetch('api/taquilla.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-Token': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const json = await resp.json();

            if (!resp.ok || !json.ok || !json.order) {
                throw new Error(json.error || 'No se pudo completar la reserva.');
            }

            openConfirmationModal(json.order);
            el.form.reset();
            state.selectedIds.clear();
            state.generalQty = 0;
            await loadMap(false);
        } catch (err) {
            showAlert(err.message, 'error');
            // Refrescar el mapa para reflejar posibles conflictos concurrentes
            await loadMap(true);
        } finally {
            state.isSubmitting = false;
            el.btnSubmit.textContent = origLabel;
            renderSummary();
        }
    }

    function openConfirmationModal(order) {
        if (!el.modal) return;
        el.ticketCode.textContent = order.codigo_reserva;
        el.ticketFn.textContent = order.funcion.nombre;
        el.ticketDate.textContent = formatDateEs(order.funcion.fecha);
        el.ticketVenue.textContent = order.funcion.escenario_nombre;
        el.ticketCustomer.textContent = order.cliente.nombre;
        el.ticketPhone.textContent = order.cliente.telefono;
        el.ticketTotal.textContent = formatBs(order.total);

        el.ticketSeats.innerHTML = (order.butacas || [])
            .map(
                (b) =>
                    '<li><span><strong>' + escapeHtml(b.codigo) + '</strong> — ' +
                    escapeHtml(b.sector_nombre) + '</span><span>' + formatBs(b.precio) + '</span></li>'
            )
            .join('');

        if (el.modalWaBtn) {
            el.modalWaBtn.href = order.whatsapp_url || '#';
        }

        el.modal.classList.add('open');
        document.body.classList.add('modal-open');
    }

    function closeConfirmationModal() {
        if (!el.modal) return;
        el.modal.classList.remove('open');
        document.body.classList.remove('modal-open');
    }

    function initMobileDrawer() {
        const btnOpen = document.getElementById('btn-drawer-open');
        const btnClose = document.getElementById('btn-drawer-close');
        const drawer = document.getElementById('mobile-drawer');
        const backdrop = document.getElementById('drawer-backdrop');

        if (!btnOpen || !drawer || !backdrop) return;

        const open = () => {
            drawer.classList.add('open');
            backdrop.classList.add('open');
            drawer.setAttribute('aria-hidden', 'false');
            document.body.classList.add('drawer-open');
        };

        const close = () => {
            drawer.classList.remove('open');
            backdrop.classList.remove('open');
            drawer.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('drawer-open');
        };

        btnOpen.addEventListener('click', open);
        if (btnClose) btnClose.addEventListener('click', close);
        backdrop.addEventListener('click', close);
        drawer.querySelectorAll('a').forEach((a) => a.addEventListener('click', close));
        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') {
                close();
                closeConfirmationModal();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMobileDrawer();
        cacheElements();
        if (!el.root) return;

        state.funcionId = Number(el.root.dataset.funcionId || 0);
        if (window.innerWidth < 768) {
            state.zoom = 0.65;
        }

        bindControls();

        if (el.form) {
            el.form.addEventListener('submit', handleSubmit);
        }
        if (el.modalClose) el.modalClose.addEventListener('click', closeConfirmationModal);
        if (el.modalDoneBtn) el.modalDoneBtn.addEventListener('click', closeConfirmationModal);
        if (el.modal) {
            el.modal.addEventListener('click', (ev) => {
                if (ev.target === el.modal) closeConfirmationModal();
            });
        }
        if (el.modalPrintBtn) {
            el.modalPrintBtn.addEventListener('click', () => window.print());
        }

        if (state.funcionId > 0) {
            loadMap(false);
        }
    });
})();
