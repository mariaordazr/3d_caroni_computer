// public/assets/js/notifications.js
(function () {
    const mode = document.body.dataset.notifMode; // 'admin' o 'web'
    if (!mode) return;

    const pollUrl = mode === 'admin' ? '/admin/notifications/poll' : '/api/notificaciones';
    const storageKey = 'lvr_last_notif_id_' + mode;

    window.lvrRequestPushPermission = async function () {
        if (!('Notification' in window)) {
            alert('Este navegador no soporta notificaciones.');
            return;
        }
        const perm = await Notification.requestPermission();
        if (perm === 'granted') {
            showNativeNotification('Notificaciones activadas', 'Recibirás alertas en tiempo real en este dispositivo.', window.location.pathname);
        } else {
            alert('Permiso de notificaciones bloqueado. Puedes habilitarlo desde la configuración del navegador.');
        }
    };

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

            // Actualizar contador visual
            const selector = mode === 'admin' ? '.js-admin-notif-badge' : '.js-web-notif-badge';
            document.querySelectorAll(selector).forEach(el => {
                el.textContent = data.unread;
                el.style.display = data.unread > 0 ? 'inline-flex' : 'none';
            });

            if (Array.isArray(data.items) && data.items.length > 0) {
                const latest = data.items[0];
                const lastId = parseInt(localStorage.getItem(storageKey) || '0', 10);

                if (lastId === 0) {
                    localStorage.setItem(storageKey, String(latest.id_notification));
                } else if (parseInt(latest.id_notification, 10) > lastId) {
                    const unseen = data.items
                        .filter(i => parseInt(i.id_notification, 10) > lastId && Number(i.is_read) === 0)
                        .reverse();
                    unseen.forEach(item => showNativeNotification(item.title, item.message, item.link));
                    localStorage.setItem(storageKey, String(latest.id_notification));
                }
            }
        } catch (e) {}
    }

    poll();
    setInterval(poll, 20000);
})();