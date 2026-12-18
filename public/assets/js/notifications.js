// public/assets/js/notifications.js
(function () {
    const mode = document.body.dataset.notifMode; // 'admin' o 'web'
    if (!mode) return;

    const pollUrl      = mode === 'admin' ? '/admin/notifications/poll'      : '/api/notificaciones';
    const vapidKeyUrl  = mode === 'admin' ? '/admin/notifications/vapid-key' : '/api/notificaciones/vapid-key';
    const subscribeUrl = mode === 'admin' ? '/admin/notifications/subscribe' : '/api/notificaciones/subscribe';
    const storageKey   = 'lvr_last_notif_id_' + mode;

    let pushSubscribed = false;

    const notifTrigger  = document.getElementById('web-notif-trigger');
    const notifDropdown = document.getElementById('web-notif-dropdown');
    const notifList     = document.getElementById('web-notif-list');

    if (notifTrigger && notifDropdown) {
        notifTrigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const profileMenu = document.getElementById('web-profile-dropdown');
            if (profileMenu) profileMenu.classList.remove('is-open');

            const isOpen = notifDropdown.classList.toggle('is-open');
            notifTrigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            notifDropdown.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.lvr-web-notif-wrap')) {
                notifDropdown.classList.remove('is-open');
                notifTrigger.setAttribute('aria-expanded', 'false');
                notifDropdown.setAttribute('aria-hidden', 'true');
            }
        });
    }

    function escapeHtml(str) {
        const map = { '&': '&', '<': '<', '>': '>', '"': '"', "'": "'" };
        return String(str || '').replace(/[&<>"']/g, m => map[m]);
    }

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw     = atob(base64);
        return Uint8Array.from([...raw].map(ch => ch.charCodeAt(0)));
    }

    async function ensureServiceWorker() {
        if (!('serviceWorker' in navigator)) return null;
        try {
            const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            await navigator.serviceWorker.ready;
            return reg;
        } catch (e) {
            console.error('Error registrando sw.js:', e);
            return null;
        }
    }

    async function subscribeDeviceToWebPush() {
        if (!('PushManager' in window) || Notification.permission !== 'granted') return false;
        const reg = await ensureServiceWorker();
        if (!reg) return false;

        try {
            const keyRes  = await fetch(vapidKeyUrl, { cache: 'no-store' });
            const keyData = await keyRes.json();
            if (!keyData.success || !keyData.publicKey) return false;

            let sub = await reg.pushManager.getSubscription();
            if (!sub) {
                sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(keyData.publicKey)
                });
            }

            const saveRes = await fetch(subscribeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(sub.toJSON())
            });
            const saveData = await saveRes.json();
            pushSubscribed = Boolean(saveData && saveData.success);
            return pushSubscribed;
        } catch (e) {
            console.error('Error suscribiendo Web Push:', e);
            return false;
        }
    }

    window.lvrRequestPushPermission = async function () {
        if (!('Notification' in window)) {
            alert('Este navegador no soporta notificaciones.');
            return false;
        }
        const perm = await Notification.requestPermission();
        if (perm === 'granted') {
            await subscribeDeviceToWebPush();
            const promptBtn = document.getElementById('lvr-enable-push-pill');
            if (promptBtn) promptBtn.remove();
            showNativeNotification('Notificaciones en vivo activadas', 'Recibirás avisos al instante incluso con la app cerrada.', window.location.pathname);
            return true;
        }
        alert('Permiso de notificaciones bloqueado. Habilítalo en los ajustes del navegador.');
        return false;
    };

    function renderWebDropdown(items) {
        if (!notifList) return;
        if (!Array.isArray(items) || items.length === 0) {
            notifList.innerHTML = '<div class="lvr-notif-empty">No tienes notificaciones recientes.</div>';
            return;
        }
        notifList.innerHTML = items.slice(0, 6).map(item => {
            const unread = Number(item.is_read) === 0;
            const href = item.link ? escapeHtml(item.link) : '/mi-cuenta?tab=notificaciones';
            return `
                <a href="${href}" class="lvr-notif-item ${unread ? 'is-unread' : ''}">
                    <div class="lvr-notif-item__title">
                        ${unread ? '<span class="lvr-notif-item__dot"></span>' : ''}
                        <span>${escapeHtml(item.title)}</span>
                    </div>
                    <div class="lvr-notif-item__msg">${escapeHtml(item.message)}</div>
                    <div class="lvr-notif-item__date">${escapeHtml(item.created_at || '')}</div>
                </a>
            `;
        }).join('');
    }

    async function showNativeNotification(title, body, url) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        const options = {
            body: body,
            icon: '/assets/icon-192x192.png',
            badge: '/assets/icon-192x192.png',
            data: { url: url || '/' }
        };
        try {
            if ('serviceWorker' in navigator) {
                const reg = await navigator.serviceWorker.ready;
                if (reg && reg.showNotification) {
                    reg.showNotification(title, options);
                    return;
                }
            }
            const n = new Notification(title, options);
            n.onclick = () => { window.focus(); if (url) window.location.href = url; };
        } catch (e) {}
    }

    async function poll() {
        try {
            const res = await fetch(pollUrl, { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.success) return;

            const selector = mode === 'admin' ? '.js-admin-notif-badge' : '.js-web-notif-badge';
            document.querySelectorAll(selector).forEach(el => {
                el.textContent = data.unread > 99 ? '99+' : data.unread;
                el.style.display = data.unread > 0 ? 'inline-flex' : 'none';
            });

            if (mode === 'web') renderWebDropdown(data.items || []);

            if (Array.isArray(data.items) && data.items.length > 0) {
                const latest = data.items[0];
                const lastId = parseInt(localStorage.getItem(storageKey) || '0', 10);

                if (lastId === 0) {
                    localStorage.setItem(storageKey, String(latest.id_notification));
                } else if (parseInt(latest.id_notification, 10) > lastId) {
                    // Respaldo solo si este dispositivo no tiene Web Push activo (evita duplicados)
                    if (!pushSubscribed) {
                        const unseen = data.items
                            .filter(i => parseInt(i.id_notification, 10) > lastId && Number(i.is_read) === 0)
                            .reverse();
                        unseen.forEach(item => showNativeNotification(item.title, item.message, item.link));
                    }
                    localStorage.setItem(storageKey, String(latest.id_notification));
                }
            }
        } catch (e) {}
    }

    // Escuchar eventos en vivo enviados por sw.js (actualiza la UI al instante sin recargar)
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (event) => {
            const msg = event.data || {};
            if (msg.type === 'LVR_LIVE_NOTIFICATION') {
                poll();
            } else if (msg.type === 'LVR_BG_UPLOAD_DONE') {
                if (typeof Swal !== 'undefined') {
                    Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500 })
                        .fire({ icon: 'success', title: `${msg.title} guardado correctamente` });
                }
                if (msg.redirectUrl && window.location.pathname === msg.redirectUrl) {
                    window.location.reload();
                }
            }
        });
    }

    // Si en el panel admin aún no se ha concedido permiso, ofrecer botón de activación en 1 toque
    function maybeShowAdminPushButton() {
        if (mode !== 'admin' || !('Notification' in window) || Notification.permission !== 'default') return;
        if (document.getElementById('lvr-enable-push-pill')) return;

        const btn = document.createElement('button');
        btn.id = 'lvr-enable-push-pill';
        btn.type = 'button';
        btn.innerHTML = "<i class='bx bx-bell-ring'></i> Activar avisos en vivo";
        btn.style.cssText = 'position:fixed; bottom:18px; left:18px; z-index:9999; background:#1b4779; color:#fff; border:none; border-radius:999px; padding:10px 16px; font-size:0.82rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 8px 20px rgba(15,23,42,0.22);';
        btn.addEventListener('click', () => window.lvrRequestPushPermission());
        document.body.appendChild(btn);
    }

    // Inicializar
    (async function init() {
        await ensureServiceWorker();
        if ('Notification' in window && Notification.permission === 'granted') {
            await subscribeDeviceToWebPush();
        } else {
            maybeShowAdminPushButton();
        }
        poll();
        setInterval(poll, 20000);
    })();
})();