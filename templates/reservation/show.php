<?php
/** @var \App\Model\Reservation $reservation */
/** @var array{sent:bool,mode:string,detail:string,to:string,subject:string,html:string}|null $emailStatus */
/** @var bool $isAdmin */
use App\View\SallePresentation;
use App\View\View;

$salle = $reservation->salle;
$emailStatus ??= null;
$isAdmin ??= false;
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="/">Accueil</a>
    <span>/</span>
    <a href="/reservations"><?= $isAdmin ? 'Réservations' : 'Mes réservations' ?></a>
    <span>/</span>
    <span>Réservation #<?= (int) $reservation->id ?></span>
</nav>

<?php if ($emailStatus !== null): ?>
    <div class="email-status-card card <?= $emailStatus['sent'] ? 'email-sent' : 'email-preview' ?>">
        <div class="email-status-head">
            <strong><?= $emailStatus['sent'] ? '✉️ E-mail de confirmation envoyé' : '✉️ Aperçu de l’e-mail de confirmation' ?></strong>
            <span class="status-pill <?= $emailStatus['sent'] ? 'status-active' : 'status-admin' ?>">
                <?= $emailStatus['sent'] ? 'Envoyé (' . View::e($emailStatus['mode']) . ')' : 'Mode aperçu' ?>
            </span>
        </div>
        <p class="email-status-detail"><?= View::e($emailStatus['detail']) ?></p>
        <?php if (!$emailStatus['sent']): ?>
            <details class="email-preview-details">
                <summary>Afficher l’e-mail généré pour <?= View::e($emailStatus['to']) ?> — « <?= View::e($emailStatus['subject']) ?> »</summary>
                <div class="email-preview-frame"><?= $emailStatus['html'] ?></div>
            </details>
        <?php endif; ?>
    </div>
<?php endif; ?>

<section class="detail-hero">
    <div class="detail-media">
        <img src="<?= View::e(SallePresentation::image($salle->type ?? null)) ?>" alt="<?= View::e($salle->nom ?? 'Salle réservée') ?>">
        <?php if ($salle): ?>
            <span class="room-type-badge"><?= View::e(SallePresentation::label($salle->type)) ?></span>
        <?php endif; ?>
        <span class="status-pill <?= $reservation->statut === 'confirmée' ? 'status-active' : 'status-cancelled' ?>">
            Réservation <?= View::e($reservation->statut) ?>
        </span>
    </div>

    <div class="detail-summary card">
        <span class="section-eyebrow">Réservation #<?= (int) $reservation->id ?></span>
        <h1><?= View::e($salle->nom ?? 'Salle réservée') ?></h1>
        <p class="detail-desc"><?= View::e($reservation->motif) ?></p>

        <div class="detail-specs">
            <div class="spec-box">
                <span class="spec-label">Responsable</span>
                <strong><?= View::e($reservation->responsable) ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">Email</span>
                <strong><?= View::e($reservation->email) ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">Début</span>
                <strong><?= $reservation->date_debut->format('d/m/Y à H:i') ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">Fin (<?= SallePresentation::formatDuree($reservation->date_debut, $reservation->date_fin) ?>)</span>
                <strong><?= $reservation->date_fin->format('d/m/Y à H:i') ?></strong>
            </div>
        </div>

        <div class="detail-actions">
            <?php if ($salle): ?>
                <a href="/salles/<?= (int) $salle->id ?>" class="btn btn-outline">Voir la salle</a>
            <?php endif; ?>
            <?php if ($reservation->statut === 'confirmée'): ?>
                <form class="inline-form" method="post" action="/reservations/<?= (int) $reservation->id ?>/cancel" onsubmit="return confirm('Confirmer l’annulation de cette réservation ?');">
                    <button type="submit" class="btn btn-danger">Annuler la réservation</button>
                </form>
            <?php endif; ?>
            <a href="<?= $isAdmin ? '/admin' : '/reservations' ?>" class="btn btn-ghost">← Retour</a>
        </div>
    </div>
</section>
