<?php
// Requiere: $total, $availableCount, $cartItems, $moneySymbol, $contactPhone, $paymentMethodsList, $bcvRate
$total          = (float)($total ?? 0);
$availableCount = (int)($availableCount ?? 0);
$cartItems      = is_array($cartItems ?? null) ? $cartItems : [];
$moneySymbol    = $moneySymbol ?? '$';
$bcvRate        = (float)($bcvRate ?? 0);
$totalBs        = $bcvRate > 0 ? ($total * $bcvRate) : 0;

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
<div style="margin-top:1.25rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding-top:1rem; border-top:1px solid #e2e8f0; width:100%;">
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
<!-- Panel Desplegable: Métodos de Pago + Reportar Pago -->
<div id="lvr-payment-panel" style="display:none; width:100%; margin-top:1.25rem; padding:1.25rem; background:#f8fafc; border:1px solid #cbd5e1; border-radius:14px;">
    <h3 style="margin:0 0 0.75rem 0; font-size:1.05rem; color:#0f172a;">
        <i class='bx bx-wallet' style="color:#2563eb;"></i> Datos para realizar tu pago
    </h3>

    <?php if (empty($paymentMethodsList)): ?>
        <p style="color:#64748b; font-size:0.88rem;">Aún no hay métodos de pago configurados. Contáctanos por WhatsApp para coordinar.</p>
    <?php else: ?>
        <div style="font-size:0.78rem; font-weight:700; color:#475569; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.04em;">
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
                             style="width:20px; height:20px; object-fit:contain; border-radius:4px; background:#fff; padding:1px;">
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
                                     style="height:26px; max-width:65px; object-fit:contain;">
                            <?php endif; ?>
                            <strong style="color:#0f172a; font-size:0.95rem;"><?php echo htmlspecialchars($pm['title']); ?></strong>
                        </div>
                        <button type="button" onclick="copyPaymentText(this, <?php echo htmlspecialchars(json_encode($pm['details']), ENT_QUOTES, 'UTF-8'); ?>)"
                                style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; border-radius:999px; padding:4px 12px; font-size:0.78rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                            <i class='bx bx-copy'></i> Copiar
                        </button>
                    </div>
                    <?php if (!empty($pm['qr_image'])): ?>
                        <div style="display:flex; justify-content:center; align-items:center; padding:10px; background:#f8fafc; border-radius:10px; border:1px solid #f1f5f9;">
                            <img src="/assets/uploads/payment_qrs/<?php echo rawurlencode($pm['qr_image']); ?>"
                                 alt="QR <?php echo htmlspecialchars($pm['title']); ?>"
                                 style="max-width:165px; max-height:165px; object-fit:contain; border-radius:8px; margin:0 auto; display:block;">
                        </div>
                    <?php endif; ?>
                    <div style="font-size:0.84rem; color:#334155; white-space:pre-line; line-height:1.5; text-align:center;"><?php echo htmlspecialchars($pm['details']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Formulario Unificado (Igual a Imagen 1) -->
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:1.25rem;">
        <h4 style="margin:0 0 0.25rem 0; font-size:1rem; color:#0f172a;">Reportar pago para generar tu orden</h4>
        <p style="margin:0 0 1rem 0; font-size:0.82rem; color:#64748b;">
            Sube la foto o PDF del comprobante de pago.
        </p>

        <form id="lvr-confirm-payment-form" enctype="multipart/form-data" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
            <input type="hidden" name="bcv_rate" id="lvr-bcv-rate-input" value="<?php echo htmlspecialchars((string)$bcvRate); ?>">
            <input type="hidden" name="payment_method_id" id="cart-selected-pm-id" value="<?php echo !empty($paymentMethodsList[0]['id_method']) ? (int)$paymentMethodsList[0]['id_method'] : 0; ?>">

            <?php if (!$isLogged): ?>
                <div style="grid-column:1 / -1; max-width:340px;">
                    <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Tu nombre *</label>
                    <input type="text" name="customer_name" required placeholder="Nombre y apellido"
                           style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
                </div>
            <?php endif; ?>

            <!-- Subida de comprobante (Imagen o PDF) -->
            <div style="grid-column:1 / -1;">
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:6px;">Comprobante de pago (Imagen o PDF)</label>
                <input type="file" name="payment_proof" id="cart-proof-file" accept="image/*,.pdf,application/pdf"
                       style="width:100%; padding:10px; border:1.5px dashed #94a3b8; border-radius:10px; background:#f8fafc; font-size:0.84rem;">
                <img id="cart-proof-preview" src="" alt="Vista previa" style="display:none; max-height:180px; margin-top:8px; border-radius:8px; border:1px solid #cbd5e1;">
                <div id="cart-pdf-preview" style="display:none; margin-top:8px; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; color:#1d4ed8; font-size:0.82rem; font-weight:600; align-items:center; gap:6px;">
                    <i class='bx bxs-file-pdf' style="font-size:1.2rem; color:#dc2626;"></i>
                    <span id="cart-pdf-name"></span>
                </div>
            </div>

            <!-- Alternativa sin comprobante -->
            <div style="grid-column:1 / -1; border-top:1px dashed #e2e8f0; padding-top:10px; font-size:0.82rem; color:#475569; font-weight:600;">
                En caso de no tener el comprobante, indica el número de referencia y el monto:
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Número de referencia</label>
                <input type="text" name="reference_number" id="lvr-ref-input" placeholder="Ej. 12345678"
                       style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <div>
                <label style="display:block; font-size:0.82rem; font-weight:600; margin-bottom:4px;">Monto</label>
                <input type="text" name="manual_amount" id="lvr-manual-amount" placeholder="Ej. 1000.00"
                       style="width:100%; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px;">
            </div>

            <div id="lvr-order-msg" style="grid-column:1 / -1; display:none; padding:10px 12px; border-radius:8px; font-size:0.85rem;"></div>

            <div style="grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:4px;">
                <button type="submit" id="btn-submit-order"
                        style="background:#16a34a; color:#fff; border:none; padding:10px 24px; border-radius:999px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
                    <i class='bx bx-check-circle' style="font-size:1.15rem;"></i> ¡Ya pagué!
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const totalUsd = <?php echo json_encode((float)$total); ?>;
    const bcvInput = document.getElementById('lvr-bcv-rate-input');
    const bsLine   = document.getElementById('lvr-cart-bs-line');

    function syncBcvFromWidget() {
        if (!bcvInput || parseFloat(bcvInput.value) > 0) return;
        const bodyText = document.body.innerText || '';
        const match = bodyText.match(/Bs\.\s*([\d.,]+)/i);
        if (match) {
            const parsed = parseFloat(match[1].replace(/\./g, '').replace(',', '.'));
            if (parsed > 0) {
                bcvInput.value = parsed;
                const bsVal = (totalUsd * parsed).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const rateVal = parsed.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                if (bsLine) {
                    bsLine.innerHTML = `Total en Bs: <span>Bs. ${bsVal}</span> <small style="color:#64748b; font-weight:500;">(Tasa BCV: Bs. ${rateVal})</small>`;
                }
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

    // Vista previa de comprobante (Imagen o PDF)
    const proofFileInput = document.getElementById('cart-proof-file');
    const proofPreview   = document.getElementById('cart-proof-preview');
    const pdfBox         = document.getElementById('cart-pdf-preview');
    const pdfName        = document.getElementById('cart-pdf-name');

    if (proofFileInput) {
        proofFileInput.addEventListener('change', function() {
            const f = this.files && this.files[0];
            if (!f) {
                if (proofPreview) proofPreview.style.display = 'none';
                if (pdfBox) pdfBox.style.display = 'none';
                return;
            }
            const isPdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name);
            if (isPdf) {
                if (proofPreview) proofPreview.style.display = 'none';
                if (pdfName) pdfName.textContent = f.name;
                if (pdfBox) pdfBox.style.display = 'inline-flex';
            } else {
                if (pdfBox) pdfBox.style.display = 'none';
                if (proofPreview) {
                    proofPreview.src = URL.createObjectURL(f);
                    proofPreview.style.display = 'block';
                }
            }
        });
    }

    // Envío del formulario
    const form      = document.getElementById('lvr-confirm-payment-form');
    const msgBox    = document.getElementById('lvr-order-msg');
    const submitBtn = document.getElementById('btn-submit-order');

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const hasFile  = proofFileInput && proofFileInput.files && proofFileInput.files.length > 0;
            const refVal   = document.getElementById('lvr-ref-input')?.value.trim() || '';
            const amtVal   = document.getElementById('lvr-manual-amount')?.value.trim() || '';

            if (!hasFile && (refVal === '' || amtVal === '')) {
                msgBox.style.display = 'block';
                msgBox.style.background = '#fee2e2';
                msgBox.style.color = '#b91c1c';
                msgBox.textContent = 'Adjunta el comprobante (imagen o PDF) o indica el número de referencia y el monto.';
                return;
            }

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
                    submitBtn.innerHTML = "<i class='bx bx-check-circle' style='font-size:1.15rem;'></i> ¡Ya pagué!";
                }
            } catch (err) {
                msgBox.style.display = 'block';
                msgBox.style.background = '#fee2e2';
                msgBox.style.color = '#b91c1c';
                msgBox.textContent = 'Error de conexión. Intenta de nuevo.';
                submitBtn.disabled = false;
                submitBtn.innerHTML = "<i class='bx bx-check-circle' style='font-size:1.15rem;'></i> ¡Ya pagué!";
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
