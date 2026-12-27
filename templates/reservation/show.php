<?php
/** @var \App\Model\Reservation $reservation */
use App\View\SallePresentation;
use App\View\View;

$salle = $reservation->salle;
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="/">Accueil</a>
    <span>/</span>
    <a href="/reservations">Réservations</a>
    <span>/</span>
    <span>Réservation #<?= (int) $reservation->id ?></span>
</nav>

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
            <a href="/reservations" class="btn btn-ghost">← Retour au planning</a>
        </div>
    </div>
</section>
