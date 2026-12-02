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
                <i class='bx bxl-whatsapp' style="font-size:1.2rem;"></i> Consultar al WSP
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($availableCount > 0): ?>
<!-- Panel Desplegable: Métodos de Pago + Formulario "¡Ya pagué!" -->
<div id="lvr-payment-panel" style="display:none; margin-top:1.25rem; padding:1.25rem; background:#f8fafc; border:1px solid #cbd5e1; border-radius:14px;">
    <h3 style="margin:0 0 0.75rem 0; font-size:1.05rem; color:#0f172a;">
        <i class='bx bx-wallet' style="color:#2563eb;"></i> Datos para realizar tu pago
    </h3>

    <?php if (empty($paymentMethodsList)): ?>
        <p style="color:#64748b; font-size:0.88rem;">Aún no hay métodos de pago configurados. Contáctanos por WhatsApp para coordinar.</p>
    <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:12px; margin-bottom:1.25rem;">
            <?php foreach ($paymentMethodsList as $pm): ?>
                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:12px; display:flex; flex-direction:column; gap:8px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                        <strong style="color:#0f172a; font-size:0.95rem;"><?php echo htmlspecialchars($pm['title']); ?></strong>
                        <button type="button" onclick="copyPaymentText(this, <?php echo htmlspecialchars(json_encode($pm['details']), ENT_QUOTES, 'UTF-8'); ?>)"
                                style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; border-radius:999px; padding:3px 10px; font-size:0.75rem; font-weight:600; cursor:pointer;">
                            <i class='bx bx-copy'></i> Copiar
                        </button>
                    </div>
                    <?php if (!empty($pm['qr_image'])): ?>
                        <div style="text-align:center; padding:8px; background:#f8fafc; border-radius:10px; border:1px solid #f1f5f9;">
                            <img src="/assets/uploads/payment_qrs/<?php echo rawurlencode($pm['qr_image']); ?>"
                                 alt="QR <?php echo htmlspecialchars($pm['title']); ?>"
                                 style="max-width:160px; max-height:160px; object-fit:contain; border-radius:8px;">
                        </div>
                    <?php endif; ?>
                    <div style="font-size:0.84rem; color:#334155; white-space:pre-line; line-height:1.5;"><?php echo htmlspecialchars($pm['details']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Formulario de Reporte de Pago -->
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:1.25rem;">
        <h4 style="margin:0 0 0.35rem 0; font-size:1rem; color:#0f172a;">Reportar pago para generar tu orden</h4>
        <p style="margin:0 0 1rem 0; font-size:0.82rem; color:#64748b;">
            Una vez realizada la transferencia o Pago Móvil, ingresa los datos y presiona <strong>¡Ya pagué!</strong>
        </p>

        <form id="lvr-confirm-payment-form" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
            <input type="hidden" name="bcv_rate" id="lvr-bcv-rate-input" value="<?php echo htmlspecialchars((string)$bcvRate); ?>">

            <?php if (!$isLogged): ?>
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Tu nombre *</label>
                    <input type="text" name="customer_name" required placeholder="Nombre y apellido"
                           style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
                </div>
            <?php endif; ?>

            <?php if (!empty($paymentMethodsList)): ?>
                <div>
                    <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Método utilizado *</label>
                    <select name="payment_method_id" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px; background:#fff;">
                        <?php foreach ($paymentMethodsList as $pm): ?>
                            <option value="<?php echo (int)$pm['id_method']; ?>"><?php echo htmlspecialchars($pm['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Cédula de quien pagó *</label>
                <input type="text" name="payer_dni" required placeholder="Ej. V-25123456"
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Banco *</label>
                <input type="text" name="payer_bank" required placeholder="Ej. Banesco, BDV, Mercantil..."
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Número de teléfono *</label>
                <input type="tel" name="payer_phone" required placeholder="Ej. 04141234567"
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Número de referencia *</label>
                <input type="text" name="reference_number" id="lvr-ref-input" required placeholder="Pega aquí la referencia"
                       style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <div id="lvr-order-msg" style="grid-column:1 / -1; display:none; padding:10px 12px; border-radius:8px; font-size:0.85rem;"></div>

            <div style="grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:4px;">
                <button type="submit" id="btn-submit-order"
                        style="background:#16a34a; color:#fff; border:none; padding:11px 24px; border-radius:999px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class='bx bx-check-circle' style="font-size:1.2rem;"></i> ¡Ya pagué!
                </button>
                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" id="btn-wa-cart-bottom"
                   style="background:#25d366; color:#fff; padding:11px 20px; border-radius:999px; font-weight:600; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                    <i class='bx bxl-whatsapp' style="font-size:1.2rem;"></i> Consultar por WSP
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

    // Si el usuario escribe la referencia, la adjunta automáticamente al botón "Consultar por WSP" del formulario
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
                const payload = Object.fromEntries(formData.entries());
                const res = await fetch('/api/ordenes/crear', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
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