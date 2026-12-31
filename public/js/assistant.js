/**
 * Ballet Folclórico de Cochabamba — Asistente BFC (Widget Flotante)
 * Conecta con public/api/assistant.php (Nivel 1 local PHP gratuito / Nivel 2 plug & play).
 */
(function () {
    'use strict';

    const QUICK_PROMPTS = [
        '¿Cuándo es la próxima función?',
        '¿Cómo compro entradas?',
        '¿Qué danzas bailan?',
        'Quiero contratar al ballet',
        'Información de audiciones'
    ];

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function initWidget() {
        if (document.getElementById('bfcAssistantLauncher')) {
            return;
        }

        const launcher = document.createElement('button');
        launcher.id = 'bfcAssistantLauncher';
        launcher.type = 'button';
        launcher.className = 'assistant-launcher';
        launcher.setAttribute('aria-expanded', 'false');
        launcher.setAttribute('aria-controls', 'bfcAssistantPanel');
        launcher.innerHTML = `<span class="assistant-dot" aria-hidden="true"></span><span class="assistant-launcher-label">Asistente BFC</span>`;

        const panel = document.createElement('aside');
        panel.id = 'bfcAssistantPanel';
        panel.className = 'assistant-panel';
        panel.setAttribute('aria-label', 'Asistente virtual BFC');
        panel.innerHTML = `
            <div class="assistant-head">
                <div>
                    <div class="assistant-head-title">Asistente BFC</div>
                    <span class="assistant-head-sub">Funciones · Taquilla · Repertorio</span>
                </div>
                <button type="button" class="assistant-close" id="bfcAssistantClose" aria-label="Cerrar asistente">&times;</button>
            </div>
            <div class="assistant-messages" id="bfcAssistantMessages" role="log" aria-live="polite"></div>
            <div class="assistant-quick" id="bfcAssistantQuick"></div>
            <form class="assistant-form" id="bfcAssistantForm">
                <input type="text" class="assistant-input" id="bfcAssistantInput" maxlength="400" placeholder="Escribe tu pregunta..." autocomplete="off" aria-label="Mensaje para el Asistente BFC">
                <button type="submit" class="assistant-send" id="bfcAssistantSend">Enviar</button>
            </form>
        `;

        document.body.appendChild(launcher);
        document.body.appendChild(panel);

        const messagesEl = panel.querySelector('#bfcAssistantMessages');
        const quickEl = panel.querySelector('#bfcAssistantQuick');
        const formEl = panel.querySelector('#bfcAssistantForm');
        const inputEl = panel.querySelector('#bfcAssistantInput');
        const closeBtn = panel.querySelector('#bfcAssistantClose');

        QUICK_PROMPTS.forEach((prompt) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'assistant-chip';
            chip.textContent = prompt;
            chip.addEventListener('click', () => sendMessage(prompt));
            quickEl.appendChild(chip);
        });

        appendMessage(
            'bot',
            '¡Hola! Soy el Asistente BFC. Pregúntame sobre próximas funciones, reservas en el Teatro José María Achá, danzas, contrataciones o audiciones.'
        );

        function toggleOpen(forceState) {
            const shouldOpen = typeof forceState === 'boolean' ? forceState : !panel.classList.contains('open');
            panel.classList.toggle('open', shouldOpen);
            launcher.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            if (shouldOpen) {
                setTimeout(() => inputEl.focus(), 60);
            }
        }

        launcher.addEventListener('click', () => toggleOpen());
        closeBtn.addEventListener('click', () => toggleOpen(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && panel.classList.contains('open')) {
                toggleOpen(false);
            }
        });

        formEl.addEventListener('submit', (e) => {
            e.preventDefault();
            const text = inputEl.value.trim();
            if (!text) return;
            inputEl.value = '';
            sendMessage(text);
        });

        function appendMessage(role, text, actions) {
            const bubble = document.createElement('div');
            bubble.className = 'chat-msg ' + (role === 'user' ? 'chat-msg-user' : 'chat-msg-bot');
            bubble.textContent = text;
            messagesEl.appendChild(bubble);

            if (Array.isArray(actions) && actions.length > 0) {
                const wrap = document.createElement('div');
                wrap.className = 'chat-actions';
                actions.forEach((act) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'chat-action-btn';
                    btn.textContent = act.label || 'Ver más';
                    btn.addEventListener('click', () => {
                        if (act.type === 'modal' && act.modal && window.BFCWaModals) {
                            toggleOpen(false);
                            window.BFCWaModals.open(act.modal);
                        } else if (act.type === 'link' && act.href) {
                            window.location.href = act.href;
                        } else if (act.type === 'anchor' && act.href) {
                            toggleOpen(false);
                            const target = document.querySelector(act.href);
                            if (target) {
                                target.scrollIntoView({ behavior: 'smooth' });
                            }
                        } else if (act.type === 'prompt' && act.prompt) {
                            sendMessage(act.prompt);
                        }
                    });
                    wrap.appendChild(btn);
                });
                messagesEl.appendChild(wrap);
            }

            messagesEl.scrollTop = messagesEl.scrollHeight;
            return bubble;
        }

        async function sendMessage(text) {
            appendMessage('user', text);
            const typing = appendMessage('bot', 'Consultando...');

            try {
                const response = await fetch('api/assistant.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': getCsrfToken()
                    },
                    body: JSON.stringify({
                        message: text,
                        csrf_token: getCsrfToken()
                    })
                });
                const json = await response.json();
                typing.remove();

                if (!response.ok || !json.ok || !json.data) {
                    appendMessage(
                        'bot',
                        (json && json.error) || 'En este momento no puedo responder. Escríbenos por WhatsApp y te atenderemos enseguida.',
                        [{ label: 'Consulta por WhatsApp', type: 'modal', modal: 'consulta' }]
                    );
                    return;
                }

                appendMessage('bot', json.data.reply || '', json.data.actions || []);
            } catch (err) {
                typing.remove();
                appendMessage(
                    'bot',
                    'Ocurrió un problema de conexión. Puedes visitar la Taquilla o abrir una consulta directa por WhatsApp.',
                    [
                        { label: 'Ir a Taquilla', type: 'link', href: 'taquilla.php' },
                        { label: 'WhatsApp', type: 'modal', modal: 'consulta' }
                    ]
                );
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWidget);
    } else {
        initWidget();
    }
})();
