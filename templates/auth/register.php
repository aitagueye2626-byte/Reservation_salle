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
            <img src="/assets/images/amphitheatre.jpg" alt="Amphithéâtre CampusSpace">
            <div class="auth-side-overlay">
                <span class="hero-pill">Inscription rapide</span>
                <h2>Créez votre compte CampusSpace.</h2>
                <p>Une fois inscrit, vous pourrez réserver n’importe quelle salle disponible, recevoir une confirmation par e-mail et consulter votre planning personnel.</p>
            </div>
        </div>

        <div class="auth-body">
            <span class="section-eyebrow">Nouveau compte</span>
            <h1>Inscription</h1>
            <p class="page-subtitle">Tous les nouveaux comptes sont créés en tant qu’utilisateur.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon" aria-hidden="true">!</span>
                    <span><?= View::e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="/register" class="auth-form">
                <input type="hidden" name="redirect" value="<?= View::e($redirect) ?>">

                <div class="form-field">
                    <label for="reg-nom">Nom complet</label>
                    <input id="reg-nom" type="text" name="nom" value="<?= View::e($old['nom'] ?? '') ?>" placeholder="Ex : Fatou Diop" required>
                </div>

                <div class="form-field">
                    <label for="reg-email">Adresse e-mail</label>
                    <input id="reg-email" type="email" name="email" value="<?= View::e($old['email'] ?? '') ?>" placeholder="exemple@gmail.com" required>
                </div>

                <div class="form-row-2">
                    <div class="form-field">
                        <label for="reg-pwd">Mot de passe</label>
                        <input id="reg-pwd" type="password" name="password" placeholder="6 caractères min." required>
                    </div>
                    <div class="form-field">
                        <label for="reg-confirm">Confirmer</label>
                        <input id="reg-confirm" type="password" name="password_confirm" placeholder="Confirmer" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Créer mon compte →</button>
            </form>

            <p class="auth-switch">
                Vous avez déjà un compte ?
                <a href="/login<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">Se connecter</a>
            </p>
        </div>
    </div>
</div>
