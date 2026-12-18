<?php
// Requiere: $total, $availableCount, $cartItems, $moneySymbol, $contactPhone, $paymentMethodsList, $bcvRate
$bcvRate = (float)($bcvRate ?? 0);
$totalBs = $bcvRate > 0 ? ($total * $bcvRate) : 0;

// Construir resumen por SKU para WhatsApp
$waSummaryLines = ["Hola, estoy realizando este pedido:"];
foreach ($cartItems as $ci) {
    $priv = (!empty($ci['product_hidden']) || !empty($ci['category_hidden']) || !empty($ci['brand_hidden']));
    if ($priv) continue;
    $uPrice = ($ci['offer_price'] !== null && $ci['offer_price'] < $ci['original_price'])
        ? (float)$ci['offer_price'] : (float)$ci['original_price'];
    $subRow = $uPrice * (int)$ci['quantity'];
    $waSummaryLines[] = "• [SKU: {$ci['sku']}] ({$ci['quantity']}x) {$ci['name']} - {$moneySymbol}" . number_format($subRow, 2);
}
$waSummaryLines[] = "";
$waSummaryLines[] = "Total de la compra: {$moneySymbol}" . number_format($total, 2)
    . ($totalBs > 0 ? " (Bs. " . number_format($totalBs, 2, ',', '.') . " a tasa BCV " . number_format($bcvRate, 2, ',', '.') . ")" : "");

$waBasePhone = preg_replace('/\D+/', '', $contactPhone ?? '');
$waBaseText  = implode("\n", $waSummaryLines);
$waHref      = "https://wa.me/{$waBasePhone}?text=" . urlencode($waBaseText);
$isLogged    = !empty($_SESSION['web_user_id']);
?>

<!-- Barra de Total + Botones principales -->
<div style="margin-top:1.25rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding-top:1rem; border-top:1px solid #e2e8f0;">
    <div>
        <div style="font-size:1.15rem;">
            Total estimado: <strong><?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($total, 2); ?></strong>
        </div>
        <div id="lvr-cart-bs-line" style="font-size:0.92rem; color:#1b4779; font-weight:700; margin-top:2px;">
            <?php if ($totalBs > 0): ?>
                Total en Bs: <span>Bs. <?php echo number_format($totalBs, 2, ',', '.'); ?></span>
                <small style="color:#64748b; font-weight:500;">(Tasa BCV: Bs. <?php echo number_format($bcvRate, 2, ',', '.'); ?>)</small>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($availableCount > 0): ?>
        <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
            <button type="button" id="btn-toggle-payment-panel"
                    style="background:#1b4779; color:#fff; border:none; padding:10px 20px; border-radius:999px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                <i class='bx bx-credit-card' style="font-size:1.2rem;"></i> Ver métodos de pago
            </button>
            <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" id="btn-wa-cart-top"
               style="background:#25d366; color:#fff; padding:10px 20px; border-radius:999px; font-weight:600; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                <i class='bx bxl-whatsapp' style="font-size:1.2rem;"></i> Consultar por WhatsApp
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($availableCount > 0): ?>
<!-- Panel Desplegable: Métodos de Pago en Pestañas + Reportar Pago -->
<div id="lvr-payment-panel" style="display:none; margin-top:1.25rem; padding:1.25rem; background:#f8fafc; border:1px solid #cbd5e1; border-radius:14px;">
    <h3 style="margin:0 0 0.75rem 0; font-size:1.05rem; color:#0f172a;">
        <i class='bx bx-wallet' style="color:#2563eb;"></i> Datos para realizar tu pago
    </h3>

    <?php if (empty($paymentMethodsList)): ?>
        <p style="color:#64748b; font-size:0.88rem;">Aún no hay métodos de pago configurados. Contáctanos por WhatsApp para coordinar.</p>
    <?php else: ?>
        <div style="font-size:0.82rem; font-weight:700; color:#475569; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.04em;">
            Opciones:
        </div>

        <!-- Pestañas con Logo + Nombre -->
        <div id="cart-pm-tabs" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            <?php foreach ($paymentMethodsList as $idx => $pm): ?>
                <button type="button"
                        class="cart-pm-tab <?php echo $idx === 0 ? 'is-active' : ''; ?>"
                        data-pm-id="<?php echo (int)$pm['id_method']; ?>"
                        data-pm-index="<?php echo $idx; ?>"
                        style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; border-radius:999px; cursor:pointer; font-size:0.85rem; font-weight:600; transition:all 0.15s; <?php echo $idx === 0 ? 'background:#1b4779; color:#fff; border:1.5px solid #1b4779;' : 'background:#fff; color:#334155; border:1.5px solid #cbd5e1;'; ?>">
                    <?php if (!empty($pm['logo_image'])): ?>
                        <img src="/assets/uploads/payment_logos/<?php echo rawurlencode($pm['logo_image']); ?>"
                             alt="<?php echo htmlspecialchars($pm['title']); ?>"
                             style="width:22px; height:22px; object-fit:contain; border-radius:4px; background:#fff; padding:1px;">
                    <?php endif; ?>
                    <span><?php echo htmlspecialchars($pm['title']); ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Contenido de la pestaña activa -->
        <div id="cart-pm-panels" style="margin-bottom:1.25rem;">
            <?php foreach ($paymentMethodsList as $idx => $pm): ?>
                <div class="cart-pm-panel" data-pm-index="<?php echo $idx; ?>"
                     style="display:<?php echo $idx === 0 ? 'flex' : 'none'; ?>; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px; flex-direction:column; gap:10px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <?php if (!empty($pm['logo_image'])): ?>
                                <img src="/assets/uploads/payment_logos/<?php echo rawurlencode($pm['logo_image']); ?>"
                                     alt="<?php echo htmlspecialchars($pm['title']); ?>"
                                     style="height:28px; max-width:70px; object-fit:contain;">
                            <?php endif; ?>
                            <strong style="color:#0f172a; font-size:0.98rem;"><?php echo htmlspecialchars($pm['title']); ?></strong>
                        </div>
                        <button type="button" onclick="copyPaymentText(this, <?php echo htmlspecialchars(json_encode($pm['details']), ENT_QUOTES, 'UTF-8'); ?>)"
                                style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; border-radius:999px; padding:4px 12px; font-size:0.78rem; font-weight:600; cursor:pointer;">
                            <i class='bx bx-copy'></i> Copiar datos
                        </button>
                    </div>
                    <?php if (!empty($pm['qr_image'])): ?>
                        <div style="text-align:center; padding:8px; background:#f8fafc; border-radius:10px; border:1px solid #f1f5f9;">
                            <img src="/assets/uploads/payment_qrs/<?php echo rawurlencode($pm['qr_image']); ?>"
                                 alt="QR <?php echo htmlspecialchars($pm['title']); ?>"
                                 style="max-width:170px; max-height:170px; object-fit:contain; border-radius:8px;">
                        </div>
                    <?php endif; ?>
                    <div style="font-size:12px; color:#334155; white-space:pre-line; line-height:1.45; text-align:center;"><?php echo htmlspecialchars($pm['details']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Formulario de Reporte de Pago (Datos manuales O Foto del comprobante) -->
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:1.25rem;">
        <h4 style="margin:0 0 0.35rem 0; font-size:1rem; color:#0f172a;">Reportar pago para generar tu orden</h4>
        <p style="margin:0 0 0.85rem 0; font-size:0.82rem; color:#64748b;">
            Elige si prefieres ingresar los datos del pago o subir una captura del comprobante.
        </p>

        <!-- Selector de modo de reporte -->
        <div style="display:flex; gap:8px; margin-bottom:1rem; flex-wrap:wrap;">
            <button type="button" class="cart-report-mode-btn is-active" data-mode="data"
                    style="padding:6px 14px; border-radius:999px; border:1px solid #2563eb; background:#2563eb; color:#fff; font-size:0.82rem; font-weight:600; cursor:pointer;">
                <i class='bx bx-edit'></i> Colocar datos del pago
            </button>
            <button type="button" class="cart-report-mode-btn" data-mode="photo"
                    style="padding:6px 14px; border-radius:999px; border:1px solid #cbd5e1; background:#fff; color:#334155; font-size:0.82rem; font-weight:600; cursor:pointer;">
                <i class='bx bx-image-add'></i> Subir foto del comprobante
            </button>
        </div>

        <form id="lvr-confirm-payment-form" enctype="multipart/form-data" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
            <input type="hidden" name="bcv_rate" id="lvr-bcv-rate-input" value="<?php echo htmlspecialchars((string)$bcvRate); ?>">
            <input type="hidden" name="report_mode" id="cart-report-mode-input" value="data">
            <input type="hidden" name="payment_method_id" id="cart-selected-pm-id" value="<?php echo !empty($paymentMethodsList[0]['id_method']) ? (int)$paymentMethodsList[0]['id_method'] : 0; ?>">

            <?php if (!$isLogged): ?>
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Tu nombre *</label>
                    <input type="text" name="customer_name" required placeholder="Nombre y apellido"
                           style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
                </div>
            <?php endif; ?>

            <!-- Campos de datos manuales -->
            <div class="cart-mode-data-field">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Cédula de quien pagó *</label>
                <input type="text" name="payer_dni" class="js-cart-data-req" required placeholder="Ej. V-25123456"
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>
            <div class="cart-mode-data-field">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Banco *</label>
                <input type="text" name="payer_bank" class="js-cart-data-req" required placeholder="Ej. BDV, Banesco, Mercantil..."
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>
            <div class="cart-mode-data-field">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Número de teléfono *</label>
                <input type="tel" name="payer_phone" class="js-cart-data-req" required placeholder="Ej. 04141234567"
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>
            <div class="cart-mode-data-field">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Número de referencia *</label>
                <input type="text" name="reference_number" id="lvr-ref-input" class="js-cart-data-req" required placeholder="Pega aquí la referencia"
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <!-- Campo de foto del comprobante -->
            <div id="cart-mode-photo-field" style="grid-column:1 / -1; display:none;">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:6px;">Foto o captura del comprobante *</label>
                <input type="file" name="payment_proof" id="cart-proof-file" accept="image/*"
                       style="width:100%; padding:10px; border:1.5px dashed #94a3b8; border-radius:10px; background:#f8fafc;">
                <img id="cart-proof-preview" src="" alt="Vista previa" style="display:none; max-height:180px; margin-top:8px; border-radius:8px; border:1px solid #cbd5e1;">
            </div>

            <div id="lvr-order-msg" style="grid-column:1 / -1; display:none; padding:10px 12px; border-radius:8px; font-size:0.85rem;"></div>

            <div style="grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:4px;">
                <button type="submit" id="btn-submit-order"
                        style="background:#16a34a; color:#fff; border:none; padding:11px 24px; border-radius:999px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class='bx bx-check-circle' style="font-size:1.2rem;"></i> ¡Ya pagué!
                </button>
                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" id="btn-wa-cart-bottom"
                   style="background:#25d366; color:#fff; padding:11px 20px; border-radius:999px; font-weight:600; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                    <i class='bx bxl-whatsapp' style="font-size:1.2rem;"></i> Consultar por WhatsApp
                </a>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const totalUsd = <?php echo json_encode((float)$total); ?>;
    const baseWaPhone = <?php echo json_encode($waBasePhone); ?>;
    const baseWaText  = <?php echo json_encode($waBaseText); ?>;
    const bcvInput = document.getElementById('lvr-bcv-rate-input');
    const bsLine   = document.getElementById('lvr-cart-bs-line');

    // Si PHP no pudo leer la tasa, intenta tomarla del widget BCV flotante en pantalla
    function syncBcvFromWidget() {
        if (parseFloat(bcvInput.value) > 0) return;
        const bodyText = document.body.innerText || '';
        const match = bodyText.match(/Bs\.\s*([\d.,]+)/i);
        if (match) {
            const parsed = parseFloat(match[1].replace(/\./g, '').replace(',', '.'));
            if (parsed > 0) {
                bcvInput.value = parsed;
                const bsVal = (totalUsd * parsed).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const rateVal = parsed.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                bsLine.innerHTML = `Total en Bs: <span>Bs. ${bsVal}</span> <small style="color:#64748b; font-weight:500;">(Tasa BCV: Bs. ${rateVal})</small>`;
            }
        }
    }
    setTimeout(syncBcvFromWidget, 600);

    const toggleBtn = document.getElementById('btn-toggle-payment-panel');
    const panel     = document.getElementById('lvr-payment-panel');
    if (toggleBtn && panel) {
        toggleBtn.addEventListener('click', function() {
            const isOpen = panel.style.display === 'block';
            panel.style.display = isOpen ? 'none' : 'block';
            if (!isOpen) panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    }

    // Si el usuario escribe la referencia, la adjunta automáticamente al botón "Consultar por WhatsApp@" del formulario
    const refInput = document.getElementById('lvr-ref-input');
    const waBottom = document.getElementById('btn-wa-cart-bottom');
    if (refInput && waBottom) {
        refInput.addEventListener('input', function() {
            const ref = this.value.trim();
            const extra = ref ? `\nNúmero de referencia: ${ref}` : '';
            waBottom.href = `https://wa.me/${baseWaPhone}?text=${encodeURIComponent(baseWaText + extra)}`;
        });
    }

    const form = document.getElementById('lvr-confirm-payment-form');
    const msgBox = document.getElementById('lvr-order-msg');
    const submitBtn = document.getElementById('btn-submit-order');

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            msgBox.style.display = 'none';
            submitBtn.disabled = true;
            submitBtn.innerHTML = "<i class='bx bx-loader-alt bx-spin'></i> Registrando orden...";

            try {
                const formData = new FormData(form);
                const res = await fetch('/api/ordenes/crear', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    msgBox.style.display = 'block';
                    msgBox.style.background = '#dcfce7';
                    msgBox.style.color = '#15803d';
                    msgBox.innerHTML = `<strong>¡Orden #${data.order_code} generada con éxito!</strong> Hemos notificado al equipo para verificar tu pago.`;
                    setTimeout(() => { window.location.href = data.redirect_url; }, 1800);
                } else {
                    msgBox.style.display = 'block';
                    msgBox.style.background = '#fee2e2';
                    msgBox.style.color = '#b91c1c';
                    msgBox.textContent = data.message || 'No se pudo generar la orden.';
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = "<i class='bx bx-check-circle' style='font-size:1.2rem;'></i> ¡Ya pagué!";
                }
            } catch (err) {
                msgBox.style.display = 'block';
                msgBox.style.background = '#fee2e2';
                msgBox.style.color = '#b91c1c';
                msgBox.textContent = 'Error de conexión. Intenta de nuevo.';
                submitBtn.disabled = false;
                submitBtn.innerHTML = "<i class='bx bx-check-circle' style='font-size:1.2rem;'></i> ¡Ya pagué!";
            }
        });
    }

    // Pestañas de métodos de pago
    document.querySelectorAll('.cart-pm-tab').forEach(btn => {
        btn.addEventListener('click', function() {
            const idx = this.getAttribute('data-pm-index');
            const pmId = this.getAttribute('data-pm-id');
            const hiddenPm = document.getElementById('cart-selected-pm-id');
            if (hiddenPm) hiddenPm.value = pmId;

            document.querySelectorAll('.cart-pm-tab').forEach(b => {
                const act = b === this;
                b.classList.toggle('is-active', act);
                b.style.background  = act ? '#1b4779' : '#fff';
                b.style.color       = act ? '#fff' : '#334155';
                b.style.borderColor = act ? '#1b4779' : '#cbd5e1';
            });
            document.querySelectorAll('.cart-pm-panel').forEach(p => {
                p.style.display = p.getAttribute('data-pm-index') === idx ? 'flex' : 'none';
            });
        });
    });

    // Alternar modo Datos vs Foto
    const proofFileInput = document.getElementById('cart-proof-file');
    const proofPreview   = document.getElementById('cart-proof-preview');
    document.querySelectorAll('.cart-report-mode-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const mode = this.getAttribute('data-mode');
            document.getElementById('cart-report-mode-input').value = mode;
            document.querySelectorAll('.cart-report-mode-btn').forEach(b => {
                const act = b === this;
                b.style.background  = act ? '#2563eb' : '#fff';
                b.style.color       = act ? '#fff' : '#334155';
                b.style.borderColor = act ? '#2563eb' : '#cbd5e1';
            });
            document.querySelectorAll('.cart-mode-data-field').forEach(el => {
                el.style.display = mode === 'data' ? 'block' : 'none';
            });
            document.querySelectorAll('.js-cart-data-req').forEach(inp => {
                inp.required = (mode === 'data');
            });
            const photoBox = document.getElementById('cart-mode-photo-field');
            if (photoBox) photoBox.style.display = mode === 'photo' ? 'block' : 'none';
            if (proofFileInput) proofFileInput.required = (mode === 'photo');
        });
    });

    if (proofFileInput && proofPreview) {
        proofFileInput.addEventListener('change', function() {
            const f = this.files && this.files[0];
            if (f) {
                proofPreview.src = URL.createObjectURL(f);
                proofPreview.style.display = 'block';
            } else {
                proofPreview.style.display = 'none';
            }
        });
    }

    // Al enviar el formulario, usar FormData directo para soportar la imagen:
    // const formData = new FormData(form);
    // const res = await fetch('/api/ordenes/crear', { method: 'POST', body: formData });
})();

window.copyPaymentText = function(btn, text) {
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.innerHTML;
        btn.innerHTML = "<i class='bx bx-check'></i> Copiado";
        setTimeout(() => btn.innerHTML = orig, 1500);
    });
};


</script>
<?php endif; ?>