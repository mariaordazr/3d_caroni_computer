// public/assets/js/main.js

document.addEventListener('DOMContentLoaded', function() {

    /*=============== CHANGE BACKGROUND HEADER ===============*/
    function scrollHeader() {
        const header = document.getElementById('header');
        if (this.scrollY >= 50) {
            header.classList.add('scroll-header');
        } else {
            header.classList.remove('scroll-header');
        }
    }
    window.addEventListener('scroll', scrollHeader);

    /*=============== SCROLL REVEAL INITIALIZATION ===============*/
    const sr = ScrollReveal({
        origin: 'top',
        distance: '60px',
        duration: 2500,
        delay: 400,
    });

    /*=============== MOBILE MENU TOGGLE ===============*/
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const navMenu = document.getElementById('nav-menu');

    if (mobileMenuButton && navMenu) {
        mobileMenuButton.addEventListener('click', () => {
            navMenu.classList.toggle('is-active');
        });
    }

    /*=============== DROPDOWN MENUS (CATEGORÍAS) ===============*/
    // 1. Seleccionamos todos los botones que activan dropdowns
    const dropdownToggles = document.querySelectorAll('[data-dropdown-toggle]');

    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function(event) {
            event.preventDefault(); // Evita saltos de página
            event.stopPropagation(); // IMPORTANTE: Evita que el clic suba al window inmediatamente

            const dropdownId = this.getAttribute('data-dropdown-toggle');
            const dropdownMenu = document.getElementById(dropdownId);
            
            // Si el menú ya está abierto, lo cerramos
            if (dropdownMenu.classList.contains('is-active')) {
                dropdownMenu.classList.remove('is-active');
                this.classList.remove('is-active'); // Opcional: para rotar flechas CSS
            } else {
                // Si está cerrado:
                // 1. Cerramos cualquier otro dropdown abierto primero (comportamiento acordeón)
                document.querySelectorAll('.dropdown-menu.is-active').forEach(menu => {
                    menu.classList.remove('is-active');
                });
                document.querySelectorAll('[data-dropdown-toggle].is-active').forEach(btn => {
                    btn.classList.remove('is-active');
                });

                // 2. Abrimos el actual
                dropdownMenu.classList.add('is-active');
                this.classList.add('is-active');
            }
        });
    });

    /*=============== CIERRE AL HACER CLIC FUERA ===============*/
    window.addEventListener('click', function(event) {
        // Verifica si el clic NO ocurrió dentro de un dropdown ni en su botón activador
        if (!event.target.closest('.dropdown-menu') && !event.target.closest('[data-dropdown-toggle]')) {
            
            document.querySelectorAll('.dropdown-menu.is-active').forEach(menu => {
                menu.classList.remove('is-active');
            });
            
            document.querySelectorAll('[data-dropdown-toggle].is-active').forEach(btn => {
                btn.classList.remove('is-active');
            });
        }
    });

    // General reveals
    sr.reveal(`.footer__container`);
});

document.addEventListener('DOMContentLoaded', function() {
    const scrollBtn = document.getElementById('scrollTopBtn');

    window.addEventListener('scroll', function() {
        // Mostrar botón si bajamos más de 300px
        if (window.scrollY > 300) {
            scrollBtn.classList.add('show');
        } else {
            scrollBtn.classList.remove('show');
        }
    });

    scrollBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
});

window.toggleWebFavorite = async function(btn, productId) {
    try {
        const res = await fetch('/api/favoritos/toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId })
        });
        const data = await res.json();

        if (data.require_login) {
            openWebAuthModal('login');
            return;
        }
        if (data.success) {
            const icon = btn.querySelector('i');
            const label = btn.querySelector('span');
            if (data.favorited) {
                btn.classList.add('is-favorited');
                if (icon) icon.className = 'bx bxs-star';
                if (label) label.textContent = 'Guardado';
                btn.title = 'Quitar de favoritos';
            } else {
                btn.classList.remove('is-favorited');
                if (icon) icon.className = 'bx bx-star';
                if (label) label.textContent = 'Favorito';
                btn.title = 'Agregar a favoritos';
            }
        }
    } catch (e) {
        console.error('Error en favoritos:', e);
    }
};

window.addToWebCart = async function(productId, qty = 1, btn = null) {
    try {
        const res = await fetch('/api/carrito', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'add', product_id: productId, quantity: Math.max(1, qty) })
        });
        const data = await res.json();

        if (data.success) {
            document.querySelectorAll('.js-cart-count').forEach(badge => {
                badge.textContent = data.cart_count;
                badge.style.display = data.cart_count > 0 ? 'inline-flex' : 'none';
            });

            if (btn) {
                const origHtml = btn.innerHTML;
                const isDetail = btn.classList.contains('lvr-btn-add-cart-detail');
                btn.innerHTML = "<i class='bx bx-check'></i>" + (isDetail ? ' Agregado al carrito' : '');
                btn.classList.add('is-added');
                setTimeout(() => {
                    btn.innerHTML = origHtml;
                    btn.classList.remove('is-added');
                }, 1400);
            }
            showWebCartToast('Producto agregado al carrito');
        }
    } catch (e) {
        console.error('Error al agregar al carrito:', e);
    }
};

function showWebCartToast(msg) {
    let toast = document.getElementById('lvr-web-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'lvr-web-toast';
        toast.className = 'lvr-web-toast';
        document.body.appendChild(toast);
    }
    toast.innerHTML = `<i class='bx bx-check-circle'></i> <span>${msg}</span>`;
    toast.classList.add('is-visible');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.remove('is-visible'), 2200);
}

/*=============== MENÚ FLOTANTE DE PERFIL WEB ===============*/
document.addEventListener('DOMContentLoaded', function() {
    const profileBtn  = document.getElementById('web-profile-trigger');
    const profileMenu = document.getElementById('web-profile-dropdown');

    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = profileMenu.classList.toggle('is-open');
            profileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.lvr-web-user-wrap')) {
                profileMenu.classList.remove('is-open');
                profileBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /*=============== ENVÍO AJAX DEL MODAL LOGIN / REGISTRO ===============*/
    function bindAuthForm(formId) {
        const form = document.getElementById(formId);
        const errBox = document.getElementById('web-auth-error');
        if (!form) return;

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }

            const submitBtn = form.querySelector('button[type="submit"]');
            const origText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Procesando...'; }

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form)
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else if (errBox) {
                    errBox.textContent = data.message || 'No se pudo completar la acción.';
                    errBox.style.display = 'block';
                }
            } catch (err) {
                if (errBox) {
                    errBox.textContent = 'Error de conexión. Intenta de nuevo.';
                    errBox.style.display = 'block';
                }
            } finally {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = origText; }
            }
        });
    }

    bindAuthForm('web-login-form');
    bindAuthForm('web-register-form');

    const authOverlay = document.getElementById('web-auth-modal');
    if (authOverlay) {
        authOverlay.addEventListener('click', function(e) {
            if (e.target === authOverlay) closeWebAuthModal();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && authOverlay.style.display === 'flex') closeWebAuthModal();
        });
    }
});

window.openWebAuthModal = function(tab = 'login') {
    const modal = document.getElementById('web-auth-modal');
    if (!modal) { window.location.href = tab === 'register' ? '/registro' : '/ingresar'; return; }
    switchWebAuthTab(tab);
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
};

window.closeWebAuthModal = function() {
    const modal = document.getElementById('web-auth-modal');
    if (!modal) return;
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
};

window.switchWebAuthTab = function(tab) {
    const loginForm = document.getElementById('web-login-form');
    const regForm   = document.getElementById('web-register-form');
    const errBox    = document.getElementById('web-auth-error');
    if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }

    document.querySelectorAll('.lvr-auth-tab').forEach(btn => {
        btn.classList.toggle('is-active', btn.dataset.authTab === tab);
    });
    if (loginForm) loginForm.style.display = (tab === 'login') ? 'flex' : 'none';
    if (regForm)   regForm.style.display   = (tab === 'register') ? 'flex' : 'none';
};