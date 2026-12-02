<?php include ROOT_PATH . 'app/views/templates/header.php'; ?>
<?php $isPeruSite = (strpos(strtolower($_SERVER['HTTP_HOST'] ?? ''), 'corporaciongruponet.com') !== false); ?>
<?php
$resolveProductImg = function($fileName) {
    if (empty($fileName)) return '/assets/img/no-image.png';
    if (strpos($fileName, 'http') === 0) return $fileName;
    return '/assets/uploads/products/' . rawurlencode($fileName);
};
?>

<main class="main-content" style="padding: 2rem 1rem 4rem;">
    <div class="container" style="max-width: 1000px; margin: 0 auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:nowrap; gap:12px; margin-bottom:1.5rem;">
            <div style="display:flex; align-items:center; gap:12px; min-width:0; flex:1;">
                <img src="<?php echo !empty($webUser['avatar']) ? '/assets/uploads/web_users/' . rawurlencode($webUser['avatar']) : '/assets/uploads/users/default.jpg'; ?>"
                    alt="Avatar" style="width:52px; height:52px; border-radius:50%; object-fit:cover; border:2px solid #2563eb; flex-shrink:0;">
                <div style="min-width:0; flex:1;">
                    <h1 style="font-size:1.3rem; margin:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo htmlspecialchars($webUser['name'] ?: 'Mi Cuenta'); ?>">
                        <?php echo htmlspecialchars($webUser['name'] ?: 'Mi Cuenta'); ?>
                    </h1>
                    <span style="display:block; font-size:0.82rem; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?php echo htmlspecialchars($webUser['email'] ?: $webUser['phone']); ?>
                    </span>
                </div>
            </div>
            <a href="/salir" title="Cerrar sesión" aria-label="Cerrar sesión"
            style="width:40px; height:40px; border-radius:50%; background:#fef2f2; border:1px solid #fecaca; color:#dc2626; display:inline-flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0;">
                <i class='bx bx-log-out'></i>
            </a>
        </div>

        <?php if (!empty($flashMsg)): ?>
            <div style="background:#dcfce7; color:#15803d; padding:10px 14px; border-radius:10px; margin-bottom:1rem;"><?php echo htmlspecialchars($flashMsg); ?></div>
        <?php endif; ?>
        <?php if (!empty($flashErr)): ?>
            <div style="background:#fee2e2; color:#b91c1c; padding:10px 14px; border-radius:10px; margin-bottom:1rem;"><?php echo htmlspecialchars($flashErr); ?></div>
        <?php endif; ?>

        <!-- Navegación de pestañas -->
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1.5rem;">
            <a href="/mi-cuenta?tab=perfil" style="padding:8px 16px; border-radius:999px; font-weight:600; font-size:0.85rem; <?php echo $activeTab==='perfil' ? 'background:#2563eb;color:#fff;' : 'background:#fff;border:1px solid #e2e8f0;'; ?>">Mi Perfil</a>
            <a href="/mi-cuenta?tab=pedidos" style="padding:8px 16px; border-radius:999px; font-weight:600; font-size:0.85rem; <?php echo $activeTab==='pedidos' ? 'background:#2563eb;color:#fff;' : 'background:#fff;border:1px solid #e2e8f0;'; ?>">Mis Pedidos (<?php echo count($orders ?? []); ?>)</a>
            <a href="/mi-cuenta?tab=notificaciones" style="padding:8px 16px; border-radius:999px; font-weight:600; font-size:0.85rem; <?php echo $activeTab==='notificaciones' ? 'background:#2563eb;color:#fff;' : 'background:#fff;border:1px solid #e2e8f0;'; ?>">
                Notificaciones <?php if (!empty($unreadNotifCount)): ?><span style="background:#dc2626;color:#fff;padding:1px 6px;border-radius:999px;font-size:0.72rem;margin-left:4px;"><?php echo $unreadNotifCount; ?></span><?php endif; ?>
            </a>
            <a href="/mi-cuenta?tab=carrito" style="padding:8px 16px; border-radius:999px; font-weight:600; font-size:0.85rem; <?php echo $activeTab==='carrito' ? 'background:#2563eb;color:#fff;' : 'background:#fff;border:1px solid #e2e8f0;'; ?>">Carrito (<?php echo count($cartItems); ?>)</a>
            <a href="/mi-cuenta?tab=favoritos" style="padding:8px 16px; border-radius:999px; font-weight:600; font-size:0.85rem; <?php echo $activeTab==='favoritos' ? 'background:#2563eb;color:#fff;' : 'background:#fff;border:1px solid #e2e8f0;'; ?>">Favoritos (<?php echo count($favorites); ?>)</a>
            
        </div>

        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:1.5rem;">

            <?php if ($activeTab === 'perfil'): ?>
                <h2 style="font-size:1.1rem; margin-bottom:1rem;">Datos de tu perfil</h2>
                <form method="POST" action="/mi-cuenta/perfil" enctype="multipart/form-data" style="display:grid; gap:1rem; max-width:480px;">
                    <div>
                        <label style="font-weight:600; font-size:0.85rem;">Foto de perfil (Avatar)</label>
                        <input type="file" name="avatar" accept="image/*" style="display:block; margin-top:6px;">
                    </div>
                    <div>
                        <label style="font-weight:600; font-size:0.85rem;">Nombre</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($webUser['name'] ?? ''); ?>" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div>
                        <label style="font-weight:600; font-size:0.85rem;">Teléfono</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($webUser['phone'] ?? ''); ?>" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div>
                        <label style="font-weight:600; font-size:0.85rem;">Correo electrónico</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($webUser['email'] ?? ''); ?>" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <button type="submit" style="background:#0f172a; color:#fff; border:none; padding:10px 20px; border-radius:999px; font-weight:600; cursor:pointer; width:fit-content;">Guardar cambios</button>
                </form>

            <?php elseif ($activeTab === 'carrito'): ?>
                <h2 style="font-size:1.1rem; margin-bottom:1rem;">Tu Carrito de Repuestos</h2>
                <?php if (empty($cartItems)): ?>
                    <p style="color:#64748b;">Tu carrito está vacío. <a href="/productos" style="color:#2563eb;">Explorar catálogo</a></p>
                <?php else: ?>
                    <?php
                        $total = 0;
                        $availableCount = 0;
                        $waLines = ["Hola, deseo consultar/comprar los siguientes repuestos de mi carrito:"];
                    ?>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($cartItems as $item): ?>
                            <?php
                                $isPrivate = (!empty($item['product_hidden']) || !empty($item['category_hidden']) || !empty($item['brand_hidden']));
                                $imgSrc    = $resolveProductImg($item['image'] ?? '');
                                $unitPrice = ($item['offer_price'] !== null && $item['offer_price'] < $item['original_price'])
                                    ? (float)$item['offer_price'] : (float)$item['original_price'];
                                $sub = $unitPrice * (int)$item['quantity'];

                                if (!$isPrivate) {
                                    $total += $sub;
                                    $availableCount++;
                                    $waLines[] = "• ({$item['quantity']}x) {$item['name']} (SKU: {$item['sku']}) - {$moneySymbol}" . number_format($sub, 2);
                                }
                            ?>
                            <div class="<?php echo $isPrivate ? 'lvr-item-unavailable' : ''; ?>"
                                 style="display:flex; justify-content:space-between; align-items:center; gap:12px; padding:12px; border:1px solid #e2e8f0; border-radius:12px; flex-wrap:wrap;">
                                
                                <div style="display:flex; align-items:center; gap:12px; flex:1; min-width:220px;">
                                    <?php if ($isPrivate): ?>
                                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="lvr-account-thumb lvr-unavailable-dim">
                                        <div>
                                            <div class="lvr-unavailable-dim" style="font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($item['name']); ?></div>
                                            <span class="lvr-unavailable-badge"><i class='bx bx-block'></i> No disponible</span>
                                            <div class="lvr-unavailable-notice">Le avisaremos cuando esté disponible nuevamente.</div>
                                        </div>
                                    <?php else: ?>
                                        <a href="/producto/<?php echo $item['product_id']; ?>" style="flex-shrink:0;">
                                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="lvr-account-thumb">
                                        </a>
                                        <div>
                                            <a href="/producto/<?php echo $item['product_id']; ?>" style="font-weight:600;"><?php echo htmlspecialchars($item['name']); ?></a>
                                            <div style="font-size:0.8rem; color:#64748b;">SKU: <?php echo htmlspecialchars($item['sku']); ?> · <?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($unitPrice, 2); ?> c/u</div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div style="display:flex; align-items:center; gap:8px;">
                                    <?php if (!$isPrivate): ?>
                                        <button type="button" onclick="webCartUpdate(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] - 1; ?>)" style="width:28px;height:28px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;cursor:pointer;">-</button>
                                        <strong><?php echo (int)$item['quantity']; ?></strong>
                                        <button type="button" onclick="webCartUpdate(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] + 1; ?>)" style="width:28px;height:28px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;cursor:pointer;">+</button>
                                        <strong style="min-width:80px; text-align:right;"><?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($sub, 2); ?></strong>
                                    <?php endif; ?>
                                    <button type="button" onclick="webCartUpdate(<?php echo $item['product_id']; ?>, 0)" style="color:#dc2626;background:none;border:none;cursor:pointer;font-size:1.1rem;" title="Quitar"><i class='bx bx-trash'></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php
                        $waLines[] = "Total estimado: {$moneySymbol}" . number_format($total, 2);
                        $waHref = "https://wa.me/" . preg_replace('/\D+/', '', $contactPhone) . "?text=" . urlencode(implode("\n", $waLines));
                    ?>
                    <div style="margin-top:1.25rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding-top:1rem; border-top:1px solid #e2e8f0;">
                        <div style="font-size:1.15rem;">Total estimado: <strong><?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($total, 2); ?></strong></div>
                        <?php if ($availableCount > 0): ?>                            
                            <?php include ROOT_PATH . 'app/views/public/account/partials/cart-checkout.php'; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab === 'favoritos'): ?>
                <h2 style="font-size:1.1rem; margin-bottom:1rem;">Tus Repuestos Favoritos</h2>
                <?php if (empty($favorites)): ?>
                    <p style="color:#64748b;">Aún no tienes productos en favoritos.</p>
                <?php else: ?>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:1rem;">
                        <?php foreach ($favorites as $fav): ?>
                            <?php
                                $isPrivate = (!empty($fav['product_hidden']) || !empty($fav['category_hidden']) || !empty($fav['brand_hidden']));
                                $imgSrc    = $resolveProductImg($fav['image'] ?? '');
                            ?>
                            <div class="<?php echo $isPrivate ? 'lvr-item-unavailable' : ''; ?>"
                                 style="border:1px solid #e2e8f0; border-radius:12px; padding:12px; display:flex; flex-direction:column; gap:8px;">
                                
                                <?php if ($isPrivate): ?>
                                    <div class="lvr-fav-thumb-wrap lvr-unavailable-dim">
                                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($fav['name']); ?>">
                                    </div>
                                    <div class="lvr-unavailable-dim" style="font-weight:600; font-size:0.9rem; color:#0f172a;">
                                        <?php echo htmlspecialchars($fav['name']); ?>
                                    </div>
                                    <span class="lvr-unavailable-badge"><i class='bx bx-block'></i> No disponible</span>
                                    <div class="lvr-unavailable-notice">Le avisaremos cuando esté disponible nuevamente.</div>
                                <?php else: ?>
                                    <a href="/producto/<?php echo $fav['id_product']; ?>" class="lvr-fav-thumb-wrap">
                                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($fav['name']); ?>">
                                    </a>
                                    <a href="/producto/<?php echo $fav['id_product']; ?>" style="font-weight:600; font-size:0.9rem;">
                                        <?php echo htmlspecialchars($fav['name']); ?>
                                    </a>
                                    <div style="font-size:0.85rem; color:#2563eb; font-weight:700;">
                                        <?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($fav['offer_price'] ?? $fav['original_price'], 2); ?>
                                    </div>
                                <?php endif; ?>

                                <div style="display:flex; gap:6px; margin-top:auto;">
                                    <?php if (!$isPrivate): ?>
                                        <button type="button" onclick="webAddToCart(<?php echo $fav['id_product']; ?>)" style="flex:1; background:#0f172a; color:#fff; border:none; padding:6px; border-radius:8px; font-size:0.78rem; cursor:pointer;">+ Carrito</button>
                                    <?php else: ?>
                                        <button type="button" disabled style="flex:1; background:#e2e8f0; color:#64748b; border:none; padding:6px; border-radius:8px; font-size:0.78rem; cursor:not-allowed;">No disponible</button>
                                    <?php endif; ?>
                                    <button type="button" onclick="webToggleFav(<?php echo $fav['id_product']; ?>, true)" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px; border-radius:8px; cursor:pointer;" title="Quitar de favoritos"><i class='bx bx-trash'></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab === 'pedidos'): ?>
                <h2 style="font-size:1.1rem; margin-bottom:1rem;">Mis Órdenes de Compra</h2>
                <?php if (empty($orders)): ?>
                    <p style="color:#64748b;">Aún no has realizado pedidos.</p>
                <?php else: ?>
                    <?php
                        $statusMap = [
                            'pending'   => ['label' => 'Pendiente de verificación', 'bg' => '#fef3c7', 'color' => '#b45309'],
                            'approved'  => ['label' => 'Pago verificado', 'bg' => '#dbeafe', 'color' => '#1d4ed8'],
                            'completed' => ['label' => 'Completado / Entregado', 'bg' => '#dcfce7', 'color' => '#15803d'],
                            'rejected'  => ['label' => 'Pago rechazado', 'bg' => '#fee2e2', 'color' => '#b91c1c'],
                        ];
                    ?>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($orders as $ord): ?>
                            <?php
                                $st = $statusMap[$ord['status']] ?? $statusMap['pending'];
                                $ordItems = json_decode($ord['items_json'], true) ?: [];
                            ?>
                            <div style="border:1px solid #e2e8f0; border-radius:12px; padding:14px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
                                    <div>
                                        <strong style="font-family:monospace; color:#2563eb;"><?php echo htmlspecialchars($ord['order_code']); ?></strong>
                                        <span style="font-size:0.8rem; color:#64748b; margin-left:8px;"><?php echo date('d/m/Y h:i A', strtotime($ord['created_at'])); ?></span>
                                    </div>
                                    <span style="background:<?php echo $st['bg']; ?>; color:<?php echo $st['color']; ?>; padding:4px 10px; border-radius:999px; font-size:0.78rem; font-weight:700;">
                                        <?php echo $st['label']; ?>
                                    </span>
                                </div>
                                <div style="font-size:0.84rem; color:#334155; margin-bottom:6px;">
                                    <?php foreach ($ordItems as $oi): ?>
                                        <div>• [SKU: <?php echo htmlspecialchars($oi['sku']); ?>] (<?php echo (int)$oi['quantity']; ?>x) <?php echo htmlspecialchars($oi['name']); ?></div>
                                    <?php endforeach; ?>
                                </div>
                                <div style="font-size:0.82rem; color:#64748b; border-top:1px solid #f1f5f9; padding-top:8px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                                    <span>Ref: <strong><?php echo htmlspecialchars($ord['reference_number']); ?></strong> · <?php echo htmlspecialchars($ord['payer_bank']); ?></span>
                                    <strong style="color:#0f172a;">
                                        <?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($ord['total_usd'], 2); ?>
                                        <?php if ((float)$ord['total_bs'] > 0): ?> / Bs. <?php echo number_format($ord['total_bs'], 2, ',', '.'); ?><?php endif; ?>
                                    </strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($activeTab === 'notificaciones'): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:1rem;">
                    <h2 style="font-size:1.1rem; margin:0;">Tus Notificaciones</h2>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" onclick="window.lvrRequestPushPermission()" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:6px 14px; border-radius:999px; font-size:0.8rem; font-weight:600; cursor:pointer;">
                            <i class='bx bx-bell-ring'></i> Activar avisos en este dispositivo
                        </button>
                        <button type="button" onclick="fetch('/api/notificaciones/leer', {method:'POST'}).then(()=>location.reload())" style="background:#f1f5f9; color:#334155; border:none; padding:6px 14px; border-radius:999px; font-size:0.8rem; font-weight:600; cursor:pointer;">
                            Marcar todas leídas
                        </button>
                    </div>
                </div>
                <?php if (empty($notifications)): ?>
                    <p style="color:#64748b;">No tienes notificaciones todavía.</p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ($notifications as $n): ?>
                            <div style="padding:12px 14px; border:1px solid <?php echo $n['is_read'] ? '#e2e8f0' : '#93c5fd'; ?>; background:<?php echo $n['is_read'] ? '#fff' : '#eff6ff'; ?>; border-radius:12px;">
                                <div style="display:flex; justify-content:space-between; gap:8px;">
                                    <strong style="font-size:0.9rem; color:#0f172a;"><?php echo htmlspecialchars($n['title']); ?></strong>
                                    <span style="font-size:0.75rem; color:#64748b;"><?php echo date('d/m/Y h:i A', strtotime($n['created_at'])); ?></span>
                                </div>
                                <p style="margin:4px 0 0; font-size:0.84rem; color:#334155;"><?php echo htmlspecialchars($n['message']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
async function webCartUpdate(productId, qty) {
    const res = await fetch('/api/carrito', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: qty <= 0 ? 'remove' : 'update', product_id: productId, quantity: qty })
    });
    const data = await res.json();
    if (data.success) location.reload();
}
async function webAddToCart(productId) {
    const res = await fetch('/api/carrito', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', product_id: productId, quantity: 1 })
    });
    const data = await res.json();
    if (data.require_login) { window.location.href = '/ingresar'; return; }
    if (data.success) location.href = '/mi-cuenta?tab=carrito';
}
async function webToggleFav(productId, reload = false) {
    const res = await fetch('/api/favoritos/toggle', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId })
    });
    const data = await res.json();
    if (data.require_login) { window.location.href = '/ingresar'; return; }
    if (data.success && reload) location.reload();
}
</script>
<?php include ROOT_PATH . 'app/views/templates/footer.php'; ?>