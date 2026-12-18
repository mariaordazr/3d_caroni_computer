<?php include ROOT_PATH . 'app/views/admin/templates/header.php'; ?>
<!-- 
<div class="main-header-admin">
    <div class="header-admin__greeting"><h2>Gestión de Órdenes</h2></div>
</div> -->

<form method="GET" class="filter-bar" id="filter-form">
    <input type="text" name="search" class="filter-bar__search" placeholder="Buscar por código, cliente, cédula o referencia..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
    <select name="status" class="filter-bar__select">
        <option value="">Todos los estados</option>
        <option value="pending" <?php echo ($_GET['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pendiente</option>
        <option value="approved" <?php echo ($_GET['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Pago Verificado</option>
        <option value="completed" <?php echo ($_GET['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completado</option>
        <option value="rejected" <?php echo ($_GET['status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rechazado</option>
    </select>
</form>

<div style="display:flex; flex-direction:column; gap:12px;">
    <?php if (empty($orders)): ?>
        <div class="lvr-step-card"><p style="color:#64748b; margin:0;">No hay órdenes registradas.</p></div>
    <?php else: ?>
        <?php foreach ($orders as $o): ?>
            <?php $items = json_decode($o['items_json'], true) ?: []; ?>
            <div class="lvr-step-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:10px;">
                    <div>
                        <strong style="font-family:monospace; color:#2563eb; font-size:1rem;"><?php echo htmlspecialchars($o['order_code']); ?></strong>
                        <span style="font-size:0.82rem; color:#64748b; margin-left:8px;"><?php echo date('d/m/Y h:i A', strtotime($o['created_at'])); ?></span>
                        <div style="font-weight:700; margin-top:4px;"><?php echo htmlspecialchars($o['customer_name']); ?> · <span style="font-weight:500; color:#475569;"><?php echo htmlspecialchars($o['customer_contact']); ?></span></div>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <select onchange="changeOrderStatus(<?php echo (int)$o['id_order']; ?>, this.value)" class="filter-bar__select" style="padding:0 12px;">
                            <option value="pending" <?php echo $o['status']==='pending' ? 'selected' : ''; ?>>⏳ Pendiente</option>
                            <option value="approved" <?php echo $o['status']==='approved' ? 'selected' : ''; ?>>✅ Pago Verificado</option>
                            <option value="completed" <?php echo $o['status']==='completed' ? 'selected' : ''; ?>>📦 Completado</option>
                            <option value="rejected" <?php echo $o['status']==='rejected' ? 'selected' : ''; ?>>❌ Rechazado</option>
                        </select>
                        <button type="button" onclick="deleteOrder(<?php echo (int)$o['id_order']; ?>)" style="background:#fee2e2; color:#dc2626; border:none; width:36px; height:36px; border-radius:50%; cursor:pointer;"><i class='bx bx-trash'></i></button>
                    </div>
                </div>

                <!-- Datos del Pago reportado -->
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; font-size:0.84rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:8px; margin-bottom:10px;">
                    <div><strong>Método:</strong> <?php echo htmlspecialchars($o['payment_method_title']); ?></div>
                    <div><strong>Cédula pagador:</strong> <?php echo htmlspecialchars($o['payer_dni']); ?></div>
                    <div><strong>Banco:</strong> <?php echo htmlspecialchars($o['payer_bank']); ?></div>
                    <div><strong>Teléfono pago:</strong> <?php echo htmlspecialchars($o['payer_phone']); ?></div>
                    <div><strong>Referencia:</strong> <span style="color:#2563eb; font-weight:700;"><?php echo htmlspecialchars($o['reference_number']); ?></span></div>
                    <div>
                        <strong>Total:</strong> <?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($o['total_usd'], 2); ?>
                        <?php if ((float)$o['total_bs'] > 0): ?>
                            <br><span style="color:#1b4779; font-weight:700;">Bs. <?php echo number_format($o['total_bs'], 2, ',', '.'); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($o['payment_proof_url'])): ?>
                        <div style="grid-column: 1 / -1; margin-top:4px;">
                            <strong>Comprobante:</strong>
                            <a href="<?php echo htmlspecialchars($o['payment_proof_url']); ?>" target="_blank" rel="noopener"
                            style="display:inline-flex; align-items:center; gap:5px; background:#eff6ff; color:#2563eb; padding:4px 12px; border-radius:999px; font-weight:600; text-decoration:none; border:1px solid #bfdbfe;">
                                <i class='bx bx-image'></i> Ver foto del comprobante en Drive
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Productos -->
                <div style="font-size:0.84rem; color:#334155;">
                    <?php foreach ($items as $it): ?>
                        <div>• <strong>[SKU: <?php echo htmlspecialchars($it['sku']); ?>]</strong> (<?php echo (int)$it['quantity']; ?>x) <?php echo htmlspecialchars($it['name']); ?> — <?php echo htmlspecialchars($moneySymbol) . number_format($it['subtotal'], 2); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
async function changeOrderStatus(id, status) {
    const res = await fetch('/admin/orders/update-status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_order: id, status })
    });
    const data = await res.json();
    if (data.success) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Estado actualizado y cliente notificado', showConfirmButton: false, timer: 2200 });
    }
}
function deleteOrder(id) {
    Swal.fire({ title: '¿Eliminar orden?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Eliminar' })
        .then(r => { if (r.isConfirmed) fetch('/admin/orders/delete/' + id, { method: 'POST' }).then(() => location.reload()); });
}
</script>
<?php include ROOT_PATH . 'app/views/admin/templates/footer.php'; ?>