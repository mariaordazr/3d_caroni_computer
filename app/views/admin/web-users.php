<?php include ROOT_PATH . 'app/views/admin/templates/header.php'; ?>

<div class="main-header-admin">
    <div class="header-admin__greeting"><h2>Usuarios Registrados en la Web</h2></div>
</div>

<form method="GET" class="filter-bar" id="filter-form">
    <input type="text" name="search" class="filter-bar__search" placeholder="Buscar por nombre, correo, teléfono o cédula..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
</form>

<div class="lvr-entity-list">
    <?php if (empty($webUsers)): ?>
        <div class="lvr-step-card"><p style="color:#64748b; margin:0;">No hay usuarios web registrados aún.</p></div>
    <?php else: ?>
        <?php foreach ($webUsers as $u): ?>
            <div class="lvr-entity-row">
                <div style="display:flex; align-items:center; gap:12px;">
                    <img src="<?php echo !empty($u['avatar']) ? '/assets/uploads/web_users/' . rawurlencode($u['avatar']) : '/assets/uploads/users/default.jpg'; ?>"
                         style="width:46px; height:46px; border-radius:50%; object-fit:cover; border:1px solid #e2e8f0;">
                    <div>
                        <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($u['name'] ?: 'Sin nombre'); ?></div>
                        <div style="font-size:0.82rem; color:#64748b;">
                            <?php echo htmlspecialchars($u['email'] ?: 'Sin correo'); ?> · <?php echo htmlspecialchars($u['phone'] ?: 'Sin teléfono'); ?>
                            <?php if (!empty($u['dni'])): ?> · <strong><?php echo htmlspecialchars($u['dni']); ?></strong><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap; font-size:0.8rem;">
                    <span class="badge-blue" style="padding:4px 10px; border-radius:999px; font-weight:600;"><?php echo (int)$u['orders_count']; ?> pedidos</span>
                    <span class="badge-default" style="padding:4px 10px; border-radius:999px; font-weight:600;"><?php echo (int)$u['favs_count']; ?> favoritos</span>
                    <span style="color:#64748b; align-self:center;"><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></span>
                </div>
                <button type="button" onclick="deleteWebUser(<?php echo (int)$u['id_web_user']; ?>)" style="background:#fee2e2; color:#dc2626; border:none; width:34px; height:34px; border-radius:50%; cursor:pointer;"><i class='bx bx-trash'></i></button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function deleteWebUser(id) {
    Swal.fire({ title: '¿Eliminar usuario web?', text: 'Se borrarán también su carrito y favoritos.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Eliminar' })
        .then(r => { if (r.isConfirmed) fetch('/admin/web-users/delete/' + id, { method: 'POST' }).then(() => location.reload()); });
}
</script>
<?php include ROOT_PATH . 'app/views/admin/templates/footer.php'; ?>