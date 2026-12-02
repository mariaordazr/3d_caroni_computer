<?php include_once ROOT_PATH . 'app/views/admin/templates/header.php'; ?>

<section class="content-panel">
    <form class="edit-form lvr-receipt-page lvr-product-page" action="/admin/settings/update" method="POST" id="site-settings-form">

        <!-- TOPBAR: Breadcrumb + Título + Badge -->
        <div class="lvr-page-topbar">
            <div class="lvr-breadcrumb">
                <a href="/admin/products">Administración</a>
                <i class='bx bx-chevron-right'></i>
                <span class="current">Avanzada</span>
            </div>
            <div class="lvr-title-row">
                <div class="lvr-title-left">
                    <a href="/admin/products" class="lvr-back-btn" title="Volver a Productos">
                        <i class='bx bx-left-arrow-alt'></i>
                    </a>
                    <h1 class="lvr-page-title">Ajustes del Sitio</h1>
                </div>
                <span class="lvr-draft-badge">VISIBILIDAD-CATÁLOGO</span>
            </div>
        </div>

        <!-- LAYOUT DE 2 COLUMNAS -->
        <div class="lvr-form-layout">

            <!-- COLUMNA PRINCIPAL -->
            <div class="lvr-form-main">

                <!-- 1. VISIBILIDAD DE PRECIOS -->
                <div class="lvr-step-card">
                    <div class="lvr-step-header">
                        <div class="lvr-step-header-left">
                            <div class="lvr-step-icon-wrap">
                                <i class='bx bx-dollar-circle'></i>
                                <span class="lvr-step-num">1</span>
                            </div>
                            <div class="lvr-step-titles">
                                <h3>Precio en la tienda</h3>
                                <p>Selecciona si deseas mostrar u ocultar los precios de los productos al público</p>
                            </div>
                        </div>
                    </div>

                    <div class="lvr-field-group">
                        <label class="lvr-field-label"><i class='bx bx-show'></i> Estado de visualización de precios</label>
                        <select name="show_price" id="show_price" style="display:none;">
                            <option value="1" <?php echo ($showPrice == 1) ? 'selected' : ''; ?>>Mostrar</option>
                            <option value="0" <?php echo ($showPrice == 0) ? 'selected' : ''; ?>>Ocultar</option>
                        </select>
                        <div class="lvr-warranty-split" data-sync-select="show_price">
                            <button type="button" class="lvr-pill-option <?php echo ($showPrice == 1) ? 'is-active' : ''; ?>" data-value="1">
                                <i class='bx bx-show' style="margin-right: 6px;"></i> Mostrar
                            </button>
                            <button type="button" class="lvr-pill-option <?php echo ($showPrice == 0) ? 'is-active' : ''; ?>" data-value="0">
                                <i class='bx bx-hide' style="margin-right: 6px;"></i> Ocultar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 2. VISIBILIDAD DE STOCK -->
                <div class="lvr-step-card">
                    <div class="lvr-step-header">
                        <div class="lvr-step-header-left">
                            <div class="lvr-step-icon-wrap">
                                <i class='bx bx-cube'></i>
                                <span class="lvr-step-num">2</span>
                            </div>
                            <div class="lvr-step-titles">
                                <h3>Stock en la tienda</h3>
                                <p>Selecciona si deseas mostrar u ocultar la cantidad de existencias disponibles</p>
                            </div>
                        </div>
                    </div>

                    <div class="lvr-field-group">
                        <label class="lvr-field-label"><i class='bx bx-package'></i> Estado de visualización de stock</label>
                        <select name="show_stock" id="show_stock" style="display:none;">
                            <option value="1" <?php echo ($showStock == 1) ? 'selected' : ''; ?>>Mostrar</option>
                            <option value="0" <?php echo ($showStock == 0) ? 'selected' : ''; ?>>Ocultar</option>
                        </select>
                        <div class="lvr-warranty-split" data-sync-select="show_stock">
                            <button type="button" class="lvr-pill-option <?php echo ($showStock == 1) ? 'is-active' : ''; ?>" data-value="1">
                                <i class='bx bx-show' style="margin-right: 6px;"></i> Mostrar
                            </button>
                            <button type="button" class="lvr-pill-option <?php echo ($showStock == 0) ? 'is-active' : ''; ?>" data-value="0">
                                <i class='bx bx-hide' style="margin-right: 6px;"></i> Ocultar
                            </button>
                        </div>
                    </div>
                </div>

            </div>

            <!-- SIDEBAR DERECHO: RESUMEN -->
            <aside class="lvr-form-sidebar">
                <div class="lvr-summary-card">
                    <h4 class="lvr-summary-title">Resumen</h4>

                    <div class="lvr-summary-thumb-box" style="max-height: 150px; aspect-ratio: auto; height: 120px;">
                        <i class='bx bx-slider-alt' style="font-size: 2.5rem; color: #2563eb;"></i>
                    </div>

                    <div class="lvr-summary-row">
                        <span>Precios en tienda</span>
                        <strong id="summary-show-price"><?php echo ($showPrice == 1) ? 'Visible' : 'Oculto'; ?></strong>
                    </div>
                    <div class="lvr-summary-row">
                        <span>Stock en tienda</span>
                        <strong id="summary-show-stock"><?php echo ($showStock == 1) ? 'Visible' : 'Oculto'; ?></strong>
                    </div>

                    <div class="lvr-summary-pill definitive">
                        <span>Catálogo público</span>
                        <strong style="font-size: 0.9rem;">Online</strong>
                    </div>

                    <div class="lvr-req-progress-box">
                        <div class="lvr-req-progress-top">
                            <span>Campos obligatorios</span>
                            <strong>2/2</strong>
                        </div>
                        <div class="lvr-req-progress-bar">
                            <div class="lvr-req-progress-fill" style="width: 100%; background-color: #16a34a;"></div>
                        </div>
                    </div>

                    <button type="submit" class="lvr-btn-save-note">
                        <i class='bx bx-check'></i> Guardar ajustes
                    </button>

                    <a href="/admin/products" class="lvr-btn-cancel-note">Cancelar</a>
                </div>
            </aside>

        </div>

<?php include_once ROOT_PATH . 'app/views/admin/templates/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const priceSelect = document.getElementById('show_price');
    const stockSelect = document.getElementById('show_stock');

    function updateSiteSettingsSummary() {
        const pVisible = priceSelect && priceSelect.value === '1';
        const sVisible = stockSelect && stockSelect.value === '1';

        const pEl = document.getElementById('summary-show-price');
        const sEl = document.getElementById('summary-show-stock');

        if (pEl) {
            pEl.textContent = pVisible ? 'Visible' : 'Oculto';
            pEl.style.color = pVisible ? '#16a34a' : '#64748b';
        }
        if (sEl) {
            sEl.textContent = sVisible ? 'Visible' : 'Oculto';
            sEl.style.color = sVisible ? '#16a34a' : '#64748b';
        }
    }

    document.querySelectorAll('[data-sync-select]').forEach(group => {
        const selectId = group.getAttribute('data-sync-select');
        const selectEl = document.getElementById(selectId);
        if (!selectEl) return;

        group.querySelectorAll('.lvr-pill-option').forEach(btn => {
            btn.addEventListener('click', function() {
                const val = this.getAttribute('data-value');
                group.querySelectorAll('.lvr-pill-option').forEach(b => b.classList.remove('is-active'));
                this.classList.add('is-active');

                selectEl.value = val;
                updateSiteSettingsSummary();
            });
        });
    });

    updateSiteSettingsSummary();
});
</script>