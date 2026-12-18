<?php include ROOT_PATH . 'app/views/admin/templates/header.php'; ?>

<!-- <div class="main-header-admin">
    <div class="header-admin__greeting"><h2>Métodos de Pago</h2></div>
</div> -->

<?php if (!empty($_SESSION['flash_message'])): ?>
    <div style="background:#dcfce7; color:#15803d; padding:10px 14px; border-radius:10px; margin:12px 0;">
        <?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?>
    </div>
<?php endif; ?>

<div class="lvr-step-card" style="margin-bottom:1.25rem;">
    <h3 style="margin:0 0 1rem 0; font-size:1rem;">Agregar nuevo método de pago</h3>
    <form method="POST" action="/admin/payment-methods/store" enctype="multipart/form-data" style="display:grid; gap:12px; max-width:680px;">
        <div>
            <label class="lvr-field-label">Nombre del método *</label>
            <input type="text" name="title" required placeholder="Ej. Pago Móvil Banesco, Zelle, Binance Pay..." class="lvr-input">
        </div>

        <!-- En el formulario de CREAR (debajo de Nombre del método): -->
        <div style="display:grid; grid-template-columns:1fr 120px; gap:10px;">
            <div>
                <label class="lvr-field-label">Logo del método (opcional)</label>
                <input type="file" name="logo_image" accept="image/*">
            </div>
            <div>
                <label class="lvr-field-label">Orden (1 = primero)</label>
                <input type="number" name="display_order" value="1" min="0" class="lvr-input">
            </div>
        </div>
        <div>
            <label class="lvr-field-label">Datos para realizar el pago (varias líneas) *</label>
            <textarea name="details" rows="4" required class="lvr-textarea" placeholder="Banco: Banesco
Teléfono: 0414-1234567
RIF/Cédula: J-12345678-9"></textarea>
        </div>
        <div>
            <label class="lvr-field-label">Imagen QR (opcional)</label>
            <input type="file" name="qr_image" accept="image/*">
        </div>
        <label style="display:inline-flex; align-items:center; gap:8px; font-size:0.86rem; font-weight:600;">
            <input type="checkbox" name="is_active" value="1" checked> Mostrar activo en la tienda
        </label>
        <button type="submit" class="lvr-btn-save-note" style="max-width:240px;">Guardar método</button>
    </form>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:1rem;">
    <?php foreach ($methods as $m): ?>
        <div class="lvr-step-card">
            <form method="POST" action="/admin/payment-methods/update" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:10px;">
                <input type="hidden" name="id_method" value="<?php echo (int)$m['id_method']; ?>">
                <input type="text" name="title" value="<?php echo htmlspecialchars($m['title']); ?>" required class="lvr-input">

                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <?php if (!empty($m['logo_image'])): ?>
                        <img src="/assets/uploads/payment_logos/<?php echo rawurlencode($m['logo_image']); ?>" style="height:34px; max-width:90px; object-fit:contain; border:1px solid #e2e8f0; border-radius:6px; padding:2px; background:#fff;">
                        <label style="font-size:0.75rem; color:#dc2626;">
                            <input type="checkbox" name="delete_logo" value="1"> Quitar logo
                        </label>
                    <?php endif; ?>
                    <div style="margin-left:auto; display:flex; align-items:center; gap:6px;">
                        <label style="font-size:0.78rem; color:#64748b;">Orden:</label>
                        <input type="number" name="display_order" value="<?php echo (int)($m['display_order'] ?? 0); ?>" min="0" class="lvr-input" style="width:72px; padding:4px 8px;">
                    </div>
                </div>
                <input type="file" name="logo_image" accept="image/*" style="font-size:0.8rem;" title="Cambiar logo">
                <textarea name="details" rows="4" required class="lvr-textarea"><?php echo htmlspecialchars($m['details']); ?></textarea>
                <?php if (!empty($m['qr_image'])): ?>
                    <div style="text-align:center;">
                        <img src="/assets/uploads/payment_qrs/<?php echo rawurlencode($m['qr_image']); ?>" style="max-height:130px; border-radius:8px; border:1px solid #e2e8f0;">
                        <label style="display:block; font-size:0.78rem; color:#dc2626; margin-top:4px;">
                            <input type="checkbox" name="delete_qr" value="1"> Eliminar QR actual
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="qr_image" accept="image/*" style="font-size:0.8rem;">
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.84rem;">
                    <input type="checkbox" name="is_active" value="1" <?php echo $m['is_active'] ? 'checked' : ''; ?>> Activo
                </label>
                <div style="display:flex; gap:8px;">
                    <button type="submit" style="flex:1; background:#2563eb; color:#fff; border:none; padding:9px; border-radius:999px; font-weight:600; cursor:pointer;">Actualizar</button>
                    <button type="button" onclick="deletePaymentMethod(<?php echo (int)$m['id_method']; ?>)" style="background:#fee2e2; color:#dc2626; border:none; padding:9px 14px; border-radius:999px; cursor:pointer;"><i class='bx bx-trash'></i></button>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<script>
function deletePaymentMethod(id) {
    Swal.fire({ title: '¿Eliminar método de pago?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Eliminar' })
        .then(r => { if (r.isConfirmed) fetch('/admin/payment-methods/delete/' + id, { method: 'POST' }).then(() => location.reload()); });
}
</script>
<?php include ROOT_PATH . 'app/views/admin/templates/footer.php'; ?>