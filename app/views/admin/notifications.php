<?php include ROOT_PATH . 'app/views/admin/templates/header.php'; ?>

<div class="main-header-admin" style="justify-content:space-between;">
    <div class="header-admin__greeting"><h2>Notificaciones del Sistema</h2></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" onclick="window.lvrRequestPushPermission()" class="lvr-btn-soft-blue">
            <i class='bx bx-bell-ring'></i> Activar notificaciones en este dispositivo
        </button>
        <button type="button" onclick="fetch('/admin/notifications/read', {method:'POST'}).then(()=>location.reload())" class="btn-primary" style="border:none; cursor:pointer;">
            Marcar todas como leídas
        </button>
    </div>
</div>

<div style="display:flex; flex-direction:column; gap:10px; margin-top:1rem;">
    <?php if (empty($notifications)): ?>
        <div class="lvr-step-card"><p style="color:#64748b; margin:0;">No hay notificaciones.</p></div>
    <?php else: ?>
        <?php foreach ($notifications as $n): ?>
            <a href="<?php echo htmlspecialchars($n['link'] ?: '#'); ?>"
               onclick="fetch('/admin/notifications/read', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:<?php echo (int)$n['id_notification']; ?>})})"
               style="text-decoration:none; display:block; padding:14px 16px; border-radius:14px; border:1px solid <?php echo $n['is_read'] ? '#e2e8f0' : '#93c5fd'; ?>; background:<?php echo $n['is_read'] ? '#fff' : '#eff6ff'; ?>;">
                <div style="display:flex; justify-content:space-between; gap:8px;">
                    <strong style="color:#0f172a; font-size:0.95rem;"><?php echo htmlspecialchars($n['title']); ?></strong>
                    <span style="font-size:0.78rem; color:#64748b;"><?php echo date('d/m/Y h:i A', strtotime($n['created_at'])); ?></span>
                </div>
                <p style="margin:4px 0 0; color:#334155; font-size:0.86rem;"><?php echo htmlspecialchars($n['message']); ?></p>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include ROOT_PATH . 'app/views/admin/templates/footer.php'; ?>