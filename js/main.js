document.addEventListener('DOMContentLoaded', function () {

    // Menu state is exposed to assistive technology.
    const adminToggle = document.querySelector('[aria-controls="adminNav"]');
    const adminNavigation = document.getElementById('adminNav');
    if (adminToggle && adminNavigation) {
        adminToggle.addEventListener('click', () => { const open=adminNavigation.classList.toggle('active'); adminToggle.setAttribute('aria-expanded', String(open)); });
        adminNavigation.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{adminNavigation.classList.remove('active');adminToggle.setAttribute('aria-expanded','false');}));
        document.addEventListener('keydown',event=>{if(event.key==='Escape'){adminNavigation.classList.remove('active');adminToggle.setAttribute('aria-expanded','false');}});
    }

    // Accessible modal open/close, Escape, backdrop click and keyboard focus loop.
    let modalOrigin = null;
    document.querySelectorAll('[data-modal-open]').forEach(trigger => trigger.addEventListener('click', () => {
        const modal = document.getElementById(trigger.dataset.modalOpen); if (!modal) return;
        modalOrigin = trigger; modal.classList.add('active'); modal.setAttribute('aria-hidden', 'false');
        const first = modal.querySelector('button, a[href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        (first || modal).focus();
    }));
    document.querySelectorAll('[data-modal-close]').forEach(trigger => trigger.addEventListener('click', () => closeAccessibleModal(trigger.closest('.modal'))));
    function closeAccessibleModal(modal) { if (!modal) return; modal.classList.remove('active'); modal.setAttribute('aria-hidden','true'); if (modalOrigin) modalOrigin.focus(); }
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', event => { if (event.target === modal) closeAccessibleModal(modal); });
        modal.addEventListener('keydown', event => {
            if (event.key === 'Escape') { event.preventDefault(); closeAccessibleModal(modal); }
            if (event.key === 'Tab') {
                const items = [...modal.querySelectorAll('button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')];
                if (!items.length) return; const first=items[0], last=items[items.length-1];
                if (event.shiftKey && document.activeElement===first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement===last) { event.preventDefault(); first.focus(); }
            }
        });
    });

    // Persist the inventory gallery/table preference.
    const viewButtons = document.querySelectorAll('[data-costume-view]');
    if (viewButtons.length) {
        const panels = document.querySelectorAll('[data-view-panel]');
        const setView = view => {
            viewButtons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.costumeView===view)));
            panels.forEach(panel => panel.hidden = panel.dataset.viewPanel !== view);
            try { localStorage.setItem('bfc-costume-view', view); } catch (_) {}
        };
        let preferred='table'; try { preferred=localStorage.getItem('bfc-costume-view') || 'table'; } catch (_) {}
        setView(['table','gallery'].includes(preferred) ? preferred : 'table');
        viewButtons.forEach(button => button.addEventListener('click',()=>setView(button.dataset.costumeView)));
    }

    // Lightweight sorting and pagination for tables marked as enhanced.
    document.querySelectorAll('table[data-table-enhanced="true"]').forEach(table => {
        const body=table.tBodies[0]; if (!body) return; const rows=[...body.rows]; let page=0, sortColumn=-1, direction=1; const pageSize=10;
        const controls=document.createElement('div'); controls.className='table-pagination'; controls.setAttribute('aria-live','polite');
        const previous=document.createElement('button'), next=document.createElement('button'), count=document.createElement('span');
        previous.type=next.type='button'; previous.textContent='Anterior'; next.textContent='Siguiente'; controls.append(previous,count,next); table.after(controls);
        const search=document.querySelector(`[data-table-search="#${table.id}"]`); const filters=[...document.querySelectorAll('[data-table-filter]')];
        function render(){
            const query=(search?.value||'').trim().toLocaleLowerCase(); const filtered=rows.filter(row=>row.textContent.toLocaleLowerCase().includes(query) && filters.every(filter=>{const index=Number(filter.dataset.tableFilter);const cell=row.cells[index];return !filter.value || (cell?.textContent||'').toLocaleLowerCase().includes(filter.value.toLocaleLowerCase());}));
            const pages=Math.max(1,Math.ceil(filtered.length/pageSize)); page=Math.min(page,pages-1);
            rows.forEach(row=>row.hidden=true); filtered.slice(page*pageSize,(page+1)*pageSize).forEach(row=>row.hidden=false);
            count.textContent=filtered.length?`${page*pageSize+1}–${Math.min((page+1)*pageSize,filtered.length)} de ${filtered.length}`:'0 resultados';
            previous.disabled=page===0; next.disabled=page>=pages-1;
            const gallery=document.querySelector('[data-view-panel="gallery"]');
            if (gallery) {
                const cards=[...gallery.querySelectorAll('.costume-gallery-card')];
                let pager=gallery.querySelector('[data-gallery-pagination]');
                if (!pager) {
                    pager=document.createElement('div'); pager.dataset.galleryPagination=''; pager.className='table-pagination'; pager.setAttribute('aria-live','polite');
                    pager.innerHTML='<button type="button" data-gallery-prev>Anterior</button><span data-gallery-count></span><button type="button" data-gallery-next>Siguiente</button>'; gallery.append(pager);
                }
                let galleryPage=Number(gallery.dataset.page||0);
                const matching=cards.filter(card=>card.textContent.toLocaleLowerCase().includes(query) && filters.every(filter=>!filter.value || card.textContent.toLocaleLowerCase().includes(filter.value.toLocaleLowerCase())));
                const galleryPages=Math.max(1,Math.ceil(matching.length/pageSize)); galleryPage=Math.min(galleryPage,galleryPages-1); gallery.dataset.page=String(galleryPage);
                cards.forEach(card=>card.hidden=true); matching.slice(galleryPage*pageSize,(galleryPage+1)*pageSize).forEach(card=>card.hidden=false);
                pager.querySelector('[data-gallery-count]').textContent=matching.length?`${galleryPage*pageSize+1}–${Math.min((galleryPage+1)*pageSize,matching.length)} de ${matching.length}`:'0 resultados';
                pager.querySelector('[data-gallery-prev]').disabled=galleryPage===0; pager.querySelector('[data-gallery-next]').disabled=galleryPage>=galleryPages-1;
                pager.querySelector('[data-gallery-prev]').onclick=()=>{gallery.dataset.page=String(Math.max(0,galleryPage-1));render();};
                pager.querySelector('[data-gallery-next]').onclick=()=>{gallery.dataset.page=String(galleryPage+1);render();};
            }
        }
        previous.addEventListener('click',()=>{page=Math.max(0,page-1);render();}); next.addEventListener('click',()=>{page++;render();}); search?.addEventListener('input',()=>{page=0;render();}); filters.forEach(filter=>filter.addEventListener('change',()=>{page=0;render();}));
        table.querySelectorAll('thead th').forEach((th,index)=>{ if(index===th.parentElement.cells.length-1 && th.textContent.trim().toLocaleLowerCase()==='acciones') return; th.tabIndex=0; th.setAttribute('role','button'); th.setAttribute('aria-label',`Ordenar por ${th.textContent.trim()}`); const sort=()=>{ direction=sortColumn===index?-direction:1; sortColumn=index; rows.sort((a,b)=>a.cells[index].textContent.localeCompare(b.cells[index].textContent,undefined,{numeric:true,sensitivity:'base'})*direction); rows.forEach(row=>body.append(row)); page=0;render();}; th.addEventListener('click',sort); th.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();sort();}}); });
        render();
    });

    document.querySelectorAll('[data-view-bailarin]').forEach(button=>button.addEventListener('click',()=>{
        if (typeof window.viewBailarin === 'function') window.viewBailarin(Number(button.dataset.id),button.dataset.nombre,button.dataset.email,button.dataset.telefono,button.dataset.genero,button.dataset.fecha,Number(button.dataset.prestamos));
    }));
    document.querySelectorAll('[data-request-vestuario]').forEach(button=>button.addEventListener('click',()=>{
        if (typeof window.openRequestModal === 'function') window.openRequestModal(Number(button.dataset.id),button.dataset.nombre,Number(button.dataset.stock));
    }));

    // Visibility toggle on login without inline handlers.
    document.querySelectorAll('[data-password-toggle]').forEach(button => button.addEventListener('click',()=>{
        const input=document.getElementById(button.dataset.passwordToggle); if(!input) return;
        const visible=input.type==='password'; input.type=visible?'text':'password'; button.setAttribute('aria-pressed',String(visible)); button.setAttribute('aria-label',visible?'Ocultar contraseña':'Mostrar contraseña');
    }));

    // Shared toast helper for pages that don't declare a legacy one.
    window.bfcToast=(message,type='success')=>{
        let container=document.getElementById('toastContainer'); if(!container){container=document.createElement('div');container.id='toastContainer';container.className='toast-container';container.setAttribute('role','status');container.setAttribute('aria-live','polite');document.body.append(container);}
        const toast=document.createElement('div');toast.className=`toast toast-${type}`;toast.textContent=message;container.append(toast);setTimeout(()=>toast.remove(),3500);
    };
    if (typeof window.showToast !== 'function') window.showToast = window.bfcToast;
    document.querySelectorAll('[data-flash]').forEach(item=>{window.bfcToast(item.textContent.trim(),item.dataset.type==='error'?'error':'success');item.remove();});
    document.querySelectorAll('.modal.active').forEach(modal=>modal.setAttribute('aria-hidden','false'));


    // Destructive actions use a focus-managed native dialog instead of browser confirm().
    let pendingForm = null, pendingSubmitter = null;
    const confirmDialog = document.createElement('dialog');
    confirmDialog.className = 'confirm-dialog';
    confirmDialog.innerHTML = '<form method="dialog"><h2>Confirmar acción</h2><p data-confirm-message></p><div><button value="cancel">Cancelar</button><button value="confirm" class="btn-delete">Continuar</button></div></form>';
    document.body.append(confirmDialog);
    document.querySelectorAll('form').forEach(form => form.addEventListener('submit', event => {
        const message=event.submitter?.dataset.confirm || form.dataset.confirm;
        if (!message) return;
        if (form.dataset.confirmed === 'true') { delete form.dataset.confirmed; return; }
        event.preventDefault(); pendingForm = form; pendingSubmitter = event.submitter || null;
        confirmDialog.querySelector('[data-confirm-message]').textContent = message;
        confirmDialog.showModal(); confirmDialog.querySelector('[value="confirm"]').focus();
    }));
    confirmDialog.addEventListener('close', () => {
        if (confirmDialog.returnValue === 'confirm' && pendingForm) {
            const form = pendingForm, submitter = pendingSubmitter; pendingForm = null; pendingSubmitter = null; form.dataset.confirmed = 'true'; if (submitter) form.requestSubmit(submitter); else form.requestSubmit();
        } else { pendingForm = null; pendingSubmitter = null; }
    });

    // Instant table search for administration lists.
    document.querySelectorAll('[data-table-search]').forEach(input => {
        const table = document.querySelector(input.dataset.tableSearch);
        if (!table || table.dataset.tableEnhanced === 'true') return;
        input.addEventListener('input', () => {
            const query = input.value.trim().toLocaleLowerCase();
            table.querySelectorAll('tbody tr').forEach(row => {
                row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
            const gallery = document.querySelector('[data-view-panel="gallery"]');
            if (gallery) gallery.querySelectorAll('.costume-gallery-card').forEach(card => { card.hidden = !card.textContent.toLocaleLowerCase().includes(query); });
            });
        });
    });

    // Show a local preview for selected image files.
    document.querySelectorAll('input[type="file"][accept*="image"]').forEach(input => {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            const allowed = (input.dataset.allowedTypes || 'image/jpeg,image/png,image/gif,image/webp').split(',');
            const maxSize = Number(input.dataset.maxSize || 5242880);
            if (!allowed.includes(file.type) || file.size > maxSize) { input.value = ''; window.bfcToast && window.bfcToast('Elige una imagen válida de máximo 5 MB.', 'error'); return; }
            let preview = input.form.querySelector('[data-image-preview]');
            if (!preview) { preview = document.createElement('img'); preview.dataset.imagePreview = ''; preview.alt = 'Vista previa'; preview.style.cssText = 'display:block;max-width:180px;max-height:180px;object-fit:cover;margin-top:.75rem;border-radius:.5rem'; input.insertAdjacentElement('afterend', preview); }
            if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
            preview.dataset.objectUrl = URL.createObjectURL(file); preview.src = preview.dataset.objectUrl;
            let clear = input.form.querySelector('[data-clear-preview]');
            if (!clear) { clear = document.createElement('button'); clear.type = 'button'; clear.dataset.clearPreview = ''; clear.textContent = 'Quitar imagen'; input.insertAdjacentElement('afterend', clear); clear.addEventListener('click', () => { input.value = ''; preview.removeAttribute('src'); URL.revokeObjectURL(preview.dataset.objectUrl || ''); clear.remove(); }); }
        });
    });

    // --- Hero Carousel ---
    const slides = document.querySelectorAll('.carousel-slide');
    const nextBtn = document.querySelector('.next');
    const prevBtn = document.querySelector('.prev');
    let currentSlide = 0;
    const slideInterval = 6000; // Slightly longer for "expert" feel

    function showSlide(n) {
        if (!slides || slides.length === 0) return;
        slides[currentSlide].classList.remove('active');
        currentSlide = (n + slides.length) % slides.length;
        slides[currentSlide].classList.add('active');
    }

    function nextSlide() { if (slides.length > 0) showSlide(currentSlide + 1); }
    function prevSlide() { if (slides.length > 0) showSlide(currentSlide - 1); }

    if (nextBtn && prevBtn && slides.length > 0) {
        nextBtn.addEventListener('click', () => {
            nextSlide();
            resetInterval();
        });
        prevBtn.addEventListener('click', () => {
            prevSlide();
            resetInterval();
        });
    }

    let itv;
    if (slides.length > 0) {
        itv = setInterval(nextSlide, slideInterval);
    }

    function resetInterval() {
        if (itv) {
            clearInterval(itv);
            itv = setInterval(nextSlide, slideInterval);
        }
    }

    // --- Hamburger Menu ---
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');

    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isActive = mainNav.classList.toggle('active');
            navToggle.classList.toggle('active');
            navToggle.setAttribute('aria-expanded', String(isActive));
            navToggle.setAttribute('aria-label', isActive ? 'Cerrar menú' : 'Abrir menú');

            if (isActive) {
                document.body.style.overflow = 'hidden';
                document.body.style.height = '100vh';
            } else {
                document.body.style.overflow = '';
                document.body.style.height = '';
            }
        });

        // Close menu when clicking links
        const navLinks = mainNav.querySelectorAll('a');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                navToggle.classList.remove('active');
                mainNav.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.setAttribute('aria-label', 'Abrir menú');
                document.body.style.overflow = '';
                document.body.style.height = '';
            });
        });

        // Close on background click
        document.addEventListener('click', (e) => {
            if (mainNav.classList.contains('active') && !mainNav.contains(e.target) && !navToggle.contains(e.target)) {
                navToggle.classList.remove('active');
                mainNav.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.setAttribute('aria-label', 'Abrir menú');
                document.body.style.overflow = '';
                document.body.style.height = '';
            }
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && mainNav.classList.contains('active')) {
                mainNav.classList.remove('active');
                navToggle.classList.remove('active');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.setAttribute('aria-label', 'Abrir menú');
                document.body.style.overflow = '';
                document.body.style.height = '';
                navToggle.focus();
            }
        });
    }

    // --- Header Scroll Effect ---
    const header = document.querySelector('.main-header');
    function checkScroll() {
        if (!header) return;
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    }
    if (header) {
        window.addEventListener('scroll', checkScroll, { passive: true });
        checkScroll();
    }
});
