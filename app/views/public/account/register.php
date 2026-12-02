<?php include ROOT_PATH . 'app/views/templates/header.php'; ?>
<main class="main-content" style="padding: 3rem 1rem;">
    <div style="max-width: 440px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 2rem;">
        <h1 style="font-size: 1.4rem; margin-bottom: 0.35rem;">Crear cuenta</h1>
        <p style="color: #64748b; font-size: 0.88rem; margin-bottom: 1.5rem;">Guarda favoritos, arma tu carrito y consulta tus notas de taller.</p>

        <?php if (!empty($error)): ?>
            <div style="background:#fee2e2; color:#b91c1c; padding:10px 12px; border-radius:8px; margin-bottom:1rem; font-size:0.85rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/registro" style="display:flex; flex-direction:column; gap:1rem;">
            <div>
                <label style="font-weight:600; font-size:0.85rem;">Nombre (opcional)</label>
                <input type="text" name="name" placeholder="Tu nombre" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; margin-top:4px;">
            </div>
            <div>
                <label style="font-weight:600; font-size:0.85rem;">Teléfono (WhatsApp) *</label>
                <input type="tel" name="phone" placeholder="Ej. 04141234567" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; margin-top:4px;">
            </div>
            <div>
                <label style="font-weight:600; font-size:0.85rem;">Correo electrónico *</label>
                <input type="email" name="email" placeholder="correo@ejemplo.com" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; margin-top:4px;">
                <small style="color:#64748b; font-size:0.75rem;">* Debes llenar al menos teléfono o correo.</small>
            </div>
            <div>
                <label style="font-weight:600; font-size:0.85rem;">Contraseña</label>
                <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; margin-top:4px;">
            </div>
            <button type="submit" style="background:#2563eb; color:#fff; border:none; padding:12px; border-radius:999px; font-weight:600; cursor:pointer;">Registrarme</button>
        </form>

        <p style="text-align:center; margin-top:1.25rem; font-size:0.85rem; color:#64748b;">
            ¿Ya tienes cuenta? <a href="/ingresar" style="color:#2563eb; font-weight:600;">Inicia sesión</a>
        </p>
    </div>
</main>
<?php include ROOT_PATH . 'app/views/templates/footer.php'; ?>