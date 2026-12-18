// public/assets/admin/js/bg-upload-queue.js
(function () {
    const DB_NAME = 'lvr_bg_uploads';
    const STORE   = 'jobs';

    function openDb() {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (!db.objectStoreNames.contains(STORE)) {
                    db.createObjectStore(STORE, { keyPath: 'id' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function saveJob(job) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, 'readwrite');
            tx.objectStore(STORE).put(job);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    // Comprime imágenes grandes del celular (~5-8 MB -> ~180-300 KB) conservando el nombre original
    async function compressImageBlob(file, maxSide = 1600, quality = 0.82) {
        if (!file || !file.type || !file.type.startsWith('image/') || file.size < 350 * 1024) {
            return file;
        }
        try {
            const bitmap = await createImageBitmap(file);
            let { width, height } = bitmap;
            if (width > maxSide || height > maxSide) {
                const scale = maxSide / Math.max(width, height);
                width  = Math.round(width * scale);
                height = Math.round(height * scale);
            }
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(bitmap, 0, 0, width, height);
            bitmap.close();

            const outType = file.type === 'image/png' ? 'image/webp' : 'image/jpeg';
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, outType, quality));
            return (blob && blob.size < file.size) ? blob : file;
        } catch (e) {
            return file;
        }
    }

    async function triggerServiceWorkerQueue() {
        if (!('serviceWorker' in navigator)) return false;
        const reg = await navigator.serviceWorker.ready;

        // 1. Background Sync (Android Chrome/Edge: continúa aunque cambies de app)
        if ('sync' in reg) {
            try {
                await reg.sync.register('lvr-bg-upload');
            } catch (e) {}
        }

        // 2. Arranque inmediato en el Service Worker
        if (reg.active) {
            reg.active.postMessage({ type: 'PROCESS_BG_UPLOADS' });
            return true;
        }
        return false;
    }

    function extractTextFields(form, excludedNames = []) {
        form.querySelectorAll(':disabled').forEach(el => { el.disabled = false; });
        const fd = new FormData(form);
        const fields = [];
        for (const [k, v] of fd.entries()) {
            if (v instanceof File || excludedNames.includes(k)) continue;
            fields.push([k, v]);
        }
        return fields;
    }

    // 1. ENCOLAR NOTA DE RECIBO (Crear / Editar)
    window.lvrEnqueueReceiptUpload = async function (form, filesList) {
        if (!('serviceWorker' in navigator) || !('indexedDB' in window)) return false;

        // Sincronizar editor Quill antes de leer campos
        const quillEditor = document.querySelector('#notes-quill-editor .ql-editor');
        const hiddenNotes = document.getElementById('notes-hidden-input');
        if (quillEditor && hiddenNotes) {
            const html = quillEditor.innerHTML;
            hiddenNotes.value = (html === '<p><br></p>') ? '' : html;
        }

        const clientName    = document.getElementById('input-name')?.value || 'Cliente';
        const receiptCode   = document.getElementById('receipt_code')?.value || 'Nota de Recibo';
        const oldClientName = document.getElementById('old-client-name')?.value || clientName;
        const dniPrefix     = document.getElementById('input-dni-prefix')?.value || '';
        const dniDigits     = document.getElementById('input-dni-digits')?.value || '';
        const fullDni       = dniPrefix + dniDigits;
        const oldDni        = document.getElementById('old-client-id')?.value || fullDni;

        const compressedFiles = [];
        for (const item of filesList) {
            const blob = await compressImageBlob(item.file);
            compressedFiles.push({
                folderType: item.type,
                fileName: item.file.name,
                mimeType: blob.type || item.file.type || 'image/jpeg',
                blob: blob,
                uploadedLink: null
            });
        }

        const job = {
            id: 'rec_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7),
            kind: 'receipt',
            title: `${receiptCode} (${clientName})`,
            actionUrl: form.getAttribute('action'),
            redirectUrl: '/admin/receipts',
            fields: extractTextFields(form, ['receipt_images[]', 'process_images[]']),
            files: compressedFiles,
            meta: { receiptCode, clientName, fullDni, oldClientName, oldDni }
        };

        await saveJob(job);
        const started = await triggerServiceWorkerQueue();
        return started;
    };

    // 2. ENCOLAR PRODUCTO (Crear / Editar con imágenes y sin video)
    window.lvrEnqueueProductUpload = async function (form, imageFiles) {
        if (!('serviceWorker' in navigator) || !('indexedDB' in window)) return false;

        const productName = document.getElementById('name')?.value?.trim() || 'Producto';
        const compressedFiles = [];
        for (const file of imageFiles) {
            const blob = await compressImageBlob(file);
            compressedFiles.push({
                fieldName: 'product_images[]',
                fileName: file.name, // Mantiene nombre original para respetar image_order y cover_reference
                mimeType: blob.type || file.type || 'image/jpeg',
                blob: blob
            });
        }

        const job = {
            id: 'prod_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7),
            kind: 'product',
            title: productName,
            actionUrl: form.getAttribute('action'),
            redirectUrl: '/admin/products',
            fields: extractTextFields(form, ['product_images[]', 'video_file']),
            files: compressedFiles
        };

        await saveJob(job);
        const started = await triggerServiceWorkerQueue();
        return started;
    };
})();