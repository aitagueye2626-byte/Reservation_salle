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

                <div class="form-field">
                    <label for="login-email">Adresse e-mail</label>
                    <input id="login-email" type="email" name="email" value="<?= View::e($old['email'] ?? 'exemple@gmail.com') ?>" placeholder="exemple@gmail.com" required>
                </div>

                <div class="form-field">
                    <label for="login-password">Mot de passe</label>
                    <input id="login-password" type="password" name="password" value="123456" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Se connecter →</button>
            </form>

            <p class="auth-switch">
                Pas encore de compte ?
                <a href="/register<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">Créer un compte gratuitement</a>
            </p>
        </div>
    </div>
</div>
