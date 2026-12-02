document.addEventListener('DOMContentLoaded', function() {
    
    // --- LÓGICA DEL ACORDEÓN ---
    
    const accordionItems = document.querySelectorAll('.filter-group.accordion');

    accordionItems.forEach(clickedItem => {
        
        const header = clickedItem.querySelector('.accordion__header');
        
        if (header) { 
            header.addEventListener('click', () => {
                
                // --- 1. COMPORTAMIENTO "PIN" ---
                // Cierra todos los DEMÁS acordeones, excepto los que estén "pineados"
                accordionItems.forEach(otherItem => {
                    if (otherItem !== clickedItem && !otherItem.matches(':has(input[type="radio"]:checked)')) {
                        otherItem.classList.remove('is-open');
                    }
                });
                
                // --- 2. ANULACIÓN MANUAL ---
                // Simplemente abre o cierra el acordeón que SÍ clickeaste,
                // sin importar si estaba "pineado" o no.
                clickedItem.classList.toggle('is-open');
            });
        }
    });

    // --- LÓGICA PARA EL FILTRADO CON RETRASO ---
    const filterForm = document.getElementById('filter-form'); 

    if (filterForm) {
        let filterTimeout;
        
        filterForm.addEventListener('change', (event) => { 
            
            if (event.target.name === 'filter_choice') {
                const hiddenSearchInput = filterForm.querySelector('input[name="search"]');
                if (hiddenSearchInput) {
                    hiddenSearchInput.value = '';
                }
            }

            clearTimeout(filterTimeout);
            
            filterTimeout = setTimeout(() => {
                filterForm.submit();
            }, 500); 
        });
    }
    // --- SCROLL INFINITO (15 EN 15) ---
    const sentinel = document.getElementById('public-infinite-sentinel');
    const loader   = document.getElementById('public-infinite-loader');
    const gridWrap = document.querySelector('.product-grid');

    if (sentinel && gridWrap) {
        let nextOffset = parseInt(sentinel.dataset.nextOffset, 10) || 15;
        let isLoading  = false;
        let hasMore    = true;

        function isNearBottom() {
            return sentinel.getBoundingClientRect().top <= (window.innerHeight + 350);
        }

        async function loadNextBatch() {
            if (isLoading || !hasMore) return;
            isLoading = true;
            if (loader) loader.style.display = 'inline-block';

            try {
                const params = new URLSearchParams(window.location.search);
                params.set('ajax', '1');
                params.set('offset', String(nextOffset));

                const response = await fetch(`${window.location.pathname}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                const html = await response.text();
                const doc  = new DOMParser().parseFromString(html, 'text/html');
                const newCards = doc.querySelectorAll('.product-grid > .product-card');

                if (newCards.length > 0) {
                    const frag = document.createDocumentFragment();
                    newCards.forEach(card => frag.appendChild(card));
                    gridWrap.appendChild(frag);
                }

                const headerHasMore    = response.headers.get('X-Has-More');
                const headerNextOffset = parseInt(response.headers.get('X-Next-Offset'), 10);

                nextOffset = !isNaN(headerNextOffset) ? headerNextOffset : (nextOffset + newCards.length);
                hasMore    = (headerHasMore === '1') && (newCards.length > 0);

                if (!hasMore) {
                    observer.disconnect();
                    window.removeEventListener('scroll', onScrollCheck);
                    sentinel.remove();
                }
            } catch (err) {
                console.error('Error cargando más productos:', err);
            } finally {
                isLoading = false;
                if (loader && hasMore) loader.style.display = 'none';
                if (hasMore && isNearBottom()) loadNextBatch();
            }
        }

        const observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting) loadNextBatch();
        }, { rootMargin: '350px' });

        observer.observe(sentinel);

        function onScrollCheck() {
            if (hasMore && !isLoading && isNearBottom()) loadNextBatch();
        }
        window.addEventListener('scroll', onScrollCheck, { passive: true });
        setTimeout(onScrollCheck, 150);
    }
});

// function submitSidebarFilter() {
//     const form = document.getElementById('filter-form');
    
//     // Deshabilitamos los inputs que NO queremos enviar al filtrar por categoría
//     if (form.search) form.search.disabled = true; // Elimina ?search=...
//     if (form.type) form.type.disabled = true;     // Elimina ?type=...
    
//     // El input 'sort' SE MANTIENE porque no lo deshabilitamos
//     // El input 'filter_choice' (el radio que acabas de clicar) SE MANTIENE
    
//     form.submit();
// }

// // El select de ordenamiento solo necesita enviar el formulario tal cual está
// document.getElementById('sort').addEventListener('change', function() {
//     document.getElementById('filter-form').submit();
// });


function submitMobileFilter(selectedValue) {
    if (!selectedValue) return; // Si no hay valor, no hacemos nada

    const form = document.getElementById('filter-form');
    
    // 1. IMPORTANTE: Deshabilitamos los radio buttons del sidebar (Escritorio)
    // para que no entren en conflicto con la selección móvil.
    const desktopRadios = form.querySelectorAll('input[type="radio"][name="filter_choice"]');
    desktopRadios.forEach(radio => radio.disabled = true);
    
    // 2. Verificamos si ya existe un input hidden para el filtro final
    let hiddenInput = document.getElementById('final_mobile_filter');
    
    if (!hiddenInput) {
        // Si no existe, lo creamos dinámicamente
        hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'filter_choice'; // Este es el nombre que espera PHP
        hiddenInput.id = 'final_mobile_filter';
        form.appendChild(hiddenInput);
    }
    
    // 3. Asignamos el valor seleccionado (ej: "cat-1-brand-5")
    hiddenInput.value = selectedValue;

    // 4. Enviamos el formulario
    form.submit();
}