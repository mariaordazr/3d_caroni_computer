<?php include_once ROOT_PATH . 'app/views/admin/templates/sidebar.php'; ?>
<script>
(function() {
    const isCrudPage = <?php echo json_encode(($pageType ?? '') === 'crud'); ?>;
    const path = window.location.pathname;
    const isFormRoute = isCrudPage || /\/(create|edit|settings|pages)(\/|$)/i.test(path);

    if (!isFormRoute) return;

    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    // Limpiar posibles estados de scroll guardados en sessionStorage para esta vista
    try {
        Object.keys(sessionStorage).forEach(function(key) {
            if (key.includes(path) || key.toLowerCase().includes('scroll')) {
                sessionStorage.removeItem(key);
            }
        });
    } catch (e) {}

    function resetScrollTop() {
        window.scrollTo(0, 0);
        document.documentElement.scrollTop = 0;
        document.body.scrollTop = 0;
    }

    resetScrollTop();
    document.addEventListener('DOMContentLoaded', resetScrollTop);
    window.addEventListener('load', resetScrollTop);
    window.addEventListener('pageshow', resetScrollTop);
})();
</script>

<?php
$adminUnreadNotifs = 0;
if (isset($this->db) || isset($connection)) {
    require_once ROOT_PATH . 'app/model/OrderSystem.php';
    $headerOrderSys = new OrderSystem($this->db ?? $connection);
    $adminUnreadNotifs = $headerOrderSys->countUnreadNotifications('admin');
}

$showViewToggle = in_array($pageType ?? '', ['full_list', 'filtered_list', 'basic_list'], true);
$addButtonUrl   = ($showViewToggle && !empty($active_menu)) ? '/admin/' . $active_menu . '/create' : '';
$addButtonLabel = 'Agregar';
?>

<header class="main-header-admin lvr-compact-header lvr-keep-header">
    <!-- IZQUIERDA: Título compacto -->
    <div class="lvr-header-left">
        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Abrir menú">
            <i class='bx bx-menu'></i>
        </button>

        <h2 class="lvr-header-title">
            <?php echo htmlspecialchars($pageTitle ?? 'Panel'); ?>
        </h2>
    </div>

    <!-- DERECHA (TODO EN UNA MISMA FILA): Lista/Cuadrícula + Agregar + Notificaciones + Cerrar Sesión -->
    <div class="lvr-header-right">
        <?php if ($showViewToggle): ?>
            <div class="view-toggle lvr-view-toggle-compact" role="group" aria-label="Cambiar vista">
                <button type="button" id="btn-view-list" class="view-toggle__btn is-active" data-view="list" title="Vista Lista">
                    <i class='bx bx-list-ul'></i>
                </button>
                <button type="button" id="btn-view-grid" class="view-toggle__btn" data-view="grid" title="Vista Cuadrícula">
                    <i class='bx bxs-grid-alt'></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($addButtonUrl)): ?>
            <a href="<?php echo htmlspecialchars($addButtonUrl); ?>" class="btn btn-primary lvr-btn-add-compact">
                <i class='bx bx-plus'></i>
                <span><?php echo htmlspecialchars($addButtonLabel); ?></span>
            </a>
        <?php endif; ?>

        <?php if ($showViewToggle || !empty($addButtonUrl)): ?>
            <span class="lvr-header-divider" aria-hidden="true"></span>
        <?php endif; ?>

        <a href="/admin/notifications"
           class="lvr-header-tool-btn"
           id="admin-header-notif-btn"
           title="Notificaciones"
           aria-label="Notificaciones">
            <i class='bx bx-bell'></i>
            <span class="lvr-header-notif-badge js-admin-notif-badge"
                  id="admin-header-notif-badge"
                  style="<?php echo $adminUnreadNotifs > 0 ? '' : 'display:none;'; ?>">
                <?php echo $adminUnreadNotifs > 99 ? '99+' : $adminUnreadNotifs; ?>
            </span>
        </a>

        <a href="/auth/logout"
           class="lvr-header-tool-btn lvr-header-tool-btn--logout"
           title="Cerrar sesión"
           aria-label="Cerrar sesión">
            <i class='bx bx-log-out'></i>
        </a>
    </div>
</header>