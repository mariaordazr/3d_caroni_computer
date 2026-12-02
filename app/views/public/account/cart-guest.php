<?php include ROOT_PATH . 'app/views/templates/header.php'; ?>
<?php include ROOT_PATH . 'app/views/public/account/partials/cart-checkout.php'; ?>
<?php
$resolveProductImg = function($fileName) {
    if (empty($fileName)) return '/assets/img/no-image.png';
    if (strpos($fileName, 'http') === 0) return $fileName;
    return '/assets/uploads/products/' . rawurlencode($fileName);
};
?>
<main class="main-content" style="padding: 2rem 1rem 4rem;">
    <div class="container" style="max-width: 900px; margin: 0 auto;">
        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:1.25rem;">
                <h1 style="font-size:1.3rem; margin:0;">Tu Carrito de Repuestos</h1>
                <button type="button" onclick="openWebAuthModal('register')" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:6px 14px; border-radius:999px; font-size:0.82rem; font-weight:600; cursor:pointer;">
                    Crear cuenta para guardar tu carrito
                </button>
            </div>

            <?php if (empty($cartItems)): ?>
                <p style="color:#64748b;">Tu carrito está vacío. <a href="/productos" style="color:#2563eb; font-weight:600;">Explorar catálogo</a></p>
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
                                    <button type="button" onclick="guestCartUpdate(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] - 1; ?>)" style="width:28px;height:28px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;cursor:pointer;">-</button>
                                    <strong><?php echo (int)$item['quantity']; ?></strong>
                                    <button type="button" onclick="guestCartUpdate(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] + 1; ?>)" style="width:28px;height:28px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;cursor:pointer;">+</button>
                                    <strong style="min-width:80px; text-align:right;"><?php echo htmlspecialchars($moneySymbol) . ' ' . number_format($sub, 2); ?></strong>
                                <?php endif; ?>
                                <button type="button" onclick="guestCartUpdate(<?php echo $item['product_id']; ?>, 0)" style="color:#dc2626;background:none;border:none;cursor:pointer;font-size:1.1rem;" title="Quitar"><i class='bx bx-trash'></i></button>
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
                        <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" style="background:#25d366; color:#fff; padding:10px 20px; border-radius:999px; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                            <i class='bx bxl-whatsapp' style="font-size:1.2rem;"></i> Consultar carrito por WhatsApp
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<script>
async function guestCartUpdate(productId, qty) {
    const res = await fetch('/api/carrito', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: qty <= 0 ? 'remove' : 'update', product_id: productId, quantity: qty })
    });
    const data = await res.json();
    if (data.success) location.reload();
}
</script>
<?php include ROOT_PATH . 'app/views/templates/footer.php'; ?>