/**
 * Ballet Folclórico de Cochabamba — WhatsApp Lead Modals
 * Maneja los 3 pop-ups: Contratación, Audición/Clases y Consulta Rápida.
 */
(function () {
    'use strict';

    const MODAL_CONFIG = {
        contratacion: {
            kicker: 'Eventos · Bodas · Galas',
            title: 'Contratar al Ballet',
            tipo: 'contratacion',
            submitLabel: 'Enviar por WhatsApp',
            fieldsHtml: `
                <div class="wa-form-grid">
                    <div class="wa-field full">
                        <label for="wa-nombre">Nombre o institución *</label>
                        <input id="wa-nombre" name="nombre" type="text" required minlength="2" maxlength="120" placeholder="Ej. María Pérez / Hotel Cochabamba">
                    </div>
                    <div class="wa-field">
                        <label for="wa-telefono">Teléfono / WhatsApp</label>
                        <input id="wa-telefono" name="telefono" type="tel" maxlength="30" placeholder="Ej. 72706455">
                    </div>
                    <div class="wa-field">
                        <label for="wa-email">Correo electrónico</label>
                        <input id="wa-email" name="email" type="email" maxlength="120" placeholder="correo@ejemplo.com">
                    </div>
                    <div class="wa-field">
                        <label for="wa-tipo-evento">Tipo de evento</label>
                        <select id="wa-tipo-evento" name="tipo_evento">
                            <option value="Boda / Celebración privada">Boda / Celebración privada</option>
                            <option value="Gala institucional / Cultural">Gala institucional / Cultural</option>
                            <option value="Evento corporativo">Evento corporativo</option>
                            <option value="Festival / Feria">Festival / Feria</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="wa-field">
                        <label for="wa-fecha-evento">Fecha tentativa</label>
                        <input id="wa-fecha-evento" name="fecha_evento" type="date">
                    </div>
                    <div class="wa-field">
                        <label for="wa-lugar">Ciudad / Salón</label>
                        <input id="wa-lugar" name="lugar" type="text" maxlength="120" placeholder="Ej. Cochabamba">
                    </div>
                    <div class="wa-field">
                        <label for="wa-invitados">Público aproximado</label>
                        <input id="wa-invitados" name="invitados" type="text" maxlength="40" placeholder="Ej. 150 personas">
                    </div>
                    <div class="wa-field full">
                        <label for="wa-detalle">Cuéntanos sobre tu evento</label>
                        <textarea id="wa-detalle" name="detalle" rows="3" maxlength="1000" placeholder="Danzas de interés, duración estimada, horario..."></textarea>
                    </div>
                </div>
            `
        },
        audicion: {
            kicker: 'Convocatoria & Escuela',
            title: 'Audiciones y Clases',
            tipo: 'audicion',
            submitLabel: 'Postular vía WhatsApp',
            fieldsHtml: `
                <div class="wa-form-grid">
                    <div class="wa-field full">
                        <label for="wa-nombre">Nombre completo *</label>
                        <input id="wa-nombre" name="nombre" type="text" required minlength="2" maxlength="120" placeholder="Tu nombre y apellido">
                    </div>
                    <div class="wa-field">
                        <label for="wa-telefono">Teléfono / WhatsApp</label>
                        <input id="wa-telefono" name="telefono" type="tel" maxlength="30" placeholder="Ej. 72706455">
                    </div>
                    <div class="wa-field">
                        <label for="wa-edad">Edad</label>
                        <input id="wa-edad" name="edad" type="number" min="6" max="85" placeholder="Ej. 20">
                    </div>
                    <div class="wa-field">
                        <label for="wa-interes">¿Qué te interesa?</label>
                        <select id="wa-interes" name="interes">
                            <option value="Audición Elenco Oficial">Audición Elenco Oficial</option>
                            <option value="Escuela de Danza (Principiantes)">Escuela de Danza (Principiantes)</option>
                            <option value="Clases de perfeccionamiento">Clases de perfeccionamiento</option>
                        </select>
                    </div>
                    <div class="wa-field">
                        <label for="wa-experiencia">Experiencia previa</label>
                        <select id="wa-experiencia" name="experiencia">
                            <option value="Ninguna (quiero empezar)">Ninguna (quiero empezar)</option>
                            <option value="Básica (colegio / talleres)">Básica (colegio / talleres)</option>
                            <option value="Intermedia (1 a 3 años)">Intermedia (1 a 3 años)</option>
                            <option value="Avanzada (+3 años)">Avanzada (+3 años)</option>
                        </select>
                    </div>
                    <div class="wa-field full">
                        <label for="wa-detalle">Mensaje o disponibilidad de horarios</label>
                        <textarea id="wa-detalle" name="detalle" rows="3" maxlength="1000" placeholder="Cuéntanos brevemente sobre tu motivación o consultas..."></textarea>
                    </div>
                </div>
            `
        },
        consulta: {
            kicker: 'Atención Directa',
            title: 'Consulta Rápida',
            tipo: 'consulta',
            submitLabel: 'Continuar a WhatsApp',
            fieldsHtml: `
                <div class="wa-form-grid">
                    <div class="wa-field full">
                        <label for="wa-nombre">Tu nombre *</label>
                        <input id="wa-nombre" name="nombre" type="text" required minlength="2" maxlength="120" placeholder="Ej. Carlos Mendoza">
                    </div>
                    <div class="wa-field">
                        <label for="wa-telefono">Teléfono / WhatsApp</label>
                        <input id="wa-telefono" name="telefono" type="tel" maxlength="30" placeholder="Opcional">
                    </div>
                    <div class="wa-field">
                        <label for="wa-email">Correo electrónico</label>
                        <input id="wa-email" name="email" type="email" maxlength="120" placeholder="Opcional">
                    </div>
                    <div class="wa-field full">
                        <label for="wa-asunto">Asunto</label>
                        <input id="wa-asunto" name="asunto" type="text" maxlength="120" placeholder="Ej. Horarios, prensa, funciones...">
                    </div>
                    <div class="wa-field full">
                        <label for="wa-detalle">Tu consulta</label>
                        <textarea id="wa-detalle" name="detalle" rows="3" maxlength="1000" placeholder="Escribe tu mensaje aquí..."></textarea>
                    </div>
                </div>
            `
        }
    };

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = String(value == null ? '' : value);
        return div.innerHTML;
    }

    function ensureOverlay() {
        let overlay = document.getElementById('bfcWaModalOverlay');
        if (overlay) {
            return overlay;
        }
        overlay = document.createElement('div');
        overlay.id = 'bfcWaModalOverlay';
        overlay.className = 'bfc-modal-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML = `
            <div class="bfc-modal" role="document">
                <div class="bfc-modal-header">
                    <div>
                        <span class="bfc-modal-kicker" id="waModalKicker"></span>
                        <h3 class="bfc-modal-title" id="waModalTitle"></h3>
                    </div>
                    <button type="button" class="bfc-modal-close" id="waModalClose" aria-label="Cerrar ventana">&times;</button>
                </div>
                <div class="bfc-modal-body" id="waModalBody"></div>
            </div>
        `;
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                closeModal();
            }
        });

        overlay.querySelector('#waModalClose').addEventListener('click', closeModal);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay.classList.contains('open')) {
                closeModal();
            }
        });

        return overlay;
    }

    function closeModal() {
        const overlay = document.getElementById('bfcWaModalOverlay');
        if (!overlay) return;
        overlay.classList.remove('open');
        document.body.classList.remove('modal-open');
    }

    function openModal(type) {
        const config = MODAL_CONFIG[type] || MODAL_CONFIG.consulta;
        const overlay = ensureOverlay();
        overlay.querySelector('#waModalKicker').textContent = config.kicker;
        overlay.querySelector('#waModalTitle').textContent = config.title;

        const body = overlay.querySelector('#waModalBody');
        body.innerHTML = `
            <div class="wa-feedback" id="waFeedback" role="alert"></div>
            <form id="waLeadForm" novalidate>
                <input type="hidden" name="tipo" value="${escapeHtml(config.tipo)}">
                ${config.fieldsHtml}
                <button type="submit" class="btn btn-primary" style="width:100%;" id="waSubmitBtn">
                    ${escapeHtml(config.submitLabel)}
                </button>
            </form>
        `;

        const form = body.querySelector('#waLeadForm');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            submitLeadForm(form, body, config);
        });

        overlay.classList.add('open');
        document.body.classList.add('modal-open');

        const firstInput = body.querySelector('input[name="nombre"]');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 60);
        }
    }

    async function submitLeadForm(form, body, config) {
        const feedback = body.querySelector('#waFeedback');
        const submitBtn = body.querySelector('#waSubmitBtn');
        feedback.className = 'wa-feedback';
        feedback.textContent = '';

        const formData = new FormData(form);
        const payload = { csrf_token: getCsrfToken() };
        formData.forEach((value, key) => {
            payload[key] = typeof value === 'string' ? value.trim() : value;
        });

        if (!payload.nombre || payload.nombre.length < 2) {
            feedback.className = 'wa-feedback error';
            feedback.textContent = 'Por favor ingresa tu nombre completo.';
            return;
        }

        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Preparando mensaje...';

        try {
            const response = await fetch('api/whatsapp_lead.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': getCsrfToken()
                },
                body: JSON.stringify(payload)
            });

            const json = await response.json();
            if (!response.ok || !json.ok || !json.data || !json.data.whatsapp_url) {
                throw new Error(json.error || 'No se pudo procesar tu solicitud.');
            }

            const waUrl = json.data.whatsapp_url;
            body.innerHTML = `
                <div class="wa-success-box">
                    <div class="wa-success-icon">✓</div>
                    <h4>¡Solicitud registrada!</h4>
                    <p>Tu consulta ya fue guardada en nuestro sistema. Haz clic en el botón si WhatsApp no se abrió automáticamente.</p>
                    <a href="${escapeHtml(waUrl)}" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
                        Abrir conversación en WhatsApp
                    </a>
                    <button type="button" class="btn btn-outline-dark btn-sm" style="margin-top:12px;" id="waDoneClose">
                        Cerrar
                    </button>
                </div>
            `;
            body.querySelector('#waDoneClose').addEventListener('click', closeModal);

            // Intento de apertura automática no bloqueante
            window.open(waUrl, '_blank', 'noopener,noreferrer');
        } catch (err) {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText || config.submitLabel;
            feedback.className = 'wa-feedback error';
            feedback.textContent = err && err.message ? err.message : 'Ocurrió un error al enviar tu consulta.';
        }
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-wa-modal]');
        if (!trigger) return;
        e.preventDefault();
        openModal(trigger.getAttribute('data-wa-modal') || 'consulta');
    });

    window.BFCWaModals = {
        open: openModal,
        close: closeModal
    };
})();
