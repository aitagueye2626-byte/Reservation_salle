<?php
/** @var string|null $error */
/** @var array<string,string> $old */
/** @var string $redirect */
use App\View\View;

$error ??= null;
$old ??= [];
$redirect ??= '';
?>

<div class="auth-shell">
    <div class="auth-card card">
        <div class="auth-side">
            <img src="/assets/images/hero-campus.jpg" alt="CampusSpace — Réservation de salles">
            <div class="auth-side-overlay">
                <span class="hero-pill">CampusSpace</span>
                <h2>Réservez vos espaces en toute simplicité.</h2>
                <p>Connectez-vous pour réserver une salle, recevoir votre confirmation par e-mail et suivre vos réservations à tout moment.</p>
            </div>
        </div>

        <div class="auth-body">
            <span class="section-eyebrow">Espace membre</span>
            <h1>Connexion</h1>
            <p class="page-subtitle">Accédez à vos réservations ou au panneau d’administration.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon" aria-hidden="true">!</span>
                    <span><?= View::e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="/login" class="auth-form">
                <input type="hidden" name="redirect" value="<?= View::e($redirect) ?>">

                <div style="margin-bottom: 1rem;">
                    <span style="display:block;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#64748b;margin-bottom:0.4rem;">Tester un espace en 1 clic</span>
                    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.4rem;background:#f1f5f9;padding:0.28rem;border-radius:0.65rem;">
                        <button
                            type="button"
                            class="campus-role-btn"
                            onclick="selectCampusDemoRole(this, 'exemple@gmail.com', '123456')"
                            style="border:none;border-radius:0.45rem;padding:0.5rem 0.6rem;font-size:0.8rem;font-weight:600;cursor:pointer;background:#1e293b;color:#ffffff;transition:all .15s;"
                        >
                            Utilisateur
                        </button>
                        <button
                            type="button"
                            class="campus-role-btn"
                            onclick="selectCampusDemoRole(this, 'aitagueye2626@gmail.com', 'Admin123!')"
                            style="border:none;border-radius:0.45rem;padding:0.5rem 0.6rem;font-size:0.8rem;font-weight:600;cursor:pointer;background:transparent;color:#475569;transition:all .15s;"
                        >
                            Admin
                        </button>
                    </div>
                </div>

                <div class="form-field">
                    <label for="login-email">Adresse e-mail</label>
                    <input id="login-email" type="email" name="email" value="<?= View::e($old['email'] ?? 'exemple@gmail.com') ?>" placeholder="exemple@gmail.com" required>
                </div>

                <div class="form-field">
                    <label for="login-password">Mot de passe</label>
                    <input id="login-password" type="password" name="password" value="123456" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-login btn-block">Se connecter →</button>
            </form>

            <script>
                function selectCampusDemoRole(btn, email, pwd) {
                    var emailInput = document.getElementById('login-email');
                    var pwdInput = document.getElementById('login-password');
                    if (emailInput) emailInput.value = email;
                    if (pwdInput) pwdInput.value = pwd;
                    document.querySelectorAll('.campus-role-btn').forEach(function (el) {
                        var active = el === btn;
                        el.style.background = active ? '#1e293b' : 'transparent';
                        el.style.color = active ? '#ffffff' : '#475569';
                    });
                }
            </script>

            <p class="auth-switch">
                Pas encore de compte ?
                <a href="/register<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">Créer un compte gratuitement</a>
            </p>
        </div>
    </div>
</div>
