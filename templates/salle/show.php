<?php
/** @var \App\Model\Salle $salle */
/** @var \App\Model\Reservation[] $reservations */
use App\View\SallePresentation;
use App\View\View;

$reservations ??= [];
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="/">Accueil</a>
    <span>/</span>
    <a href="/salles">Salles</a>
    <span>/</span>
    <span><?= View::e($salle->nom) ?></span>
</nav>

<section class="detail-hero">
    <div class="detail-media">
        <img src="<?= View::e(SallePresentation::image($salle->type)) ?>" alt="<?= View::e($salle->nom) ?>">
        <span class="room-type-badge"><?= View::e(SallePresentation::label($salle->type)) ?></span>
        <span class="status-pill <?= $salle->active ? 'status-active' : 'status-inactive' ?>">
            <?= $salle->active ? 'Disponible à la réservation' : 'Actuellement désactivée' ?>
        </span>
    </div>

    <div class="detail-summary card">
        <span class="section-eyebrow"><?= View::e($salle->batiment) ?></span>
        <h1><?= View::e($salle->nom) ?></h1>
        <p class="detail-desc"><?= View::e(SallePresentation::description($salle->type)) ?></p>

        <div class="detail-specs">
            <div class="spec-box">
                <span class="spec-label">Capacité</span>
                <strong><?= (int) $salle->capacite ?> places</strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">Type</span>
                <strong><?= View::e(SallePresentation::label($salle->type)) ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">Bâtiment</span>
                <strong><?= View::e($salle->batiment) ?></strong>
            </div>
            <div class="spec-box">
                <span class="spec-label">Réservations</span>
                <strong><?= count($reservations) ?> enregistrée(s)</strong>
            </div>
        </div>

        <div class="detail-equip">
            <h3>Équipements inclus</h3>
            <div class="room-tags">
                <?php foreach (SallePresentation::equipements($salle->type) as $eq): ?>
                    <span class="chip chip-lg"><?= View::e($eq) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="detail-actions">
            <?php if ($salle->active): ?>
                <a href="/reservations/create?salle_id=<?= (int) $salle->id ?>" class="btn btn-primary">Réserver cette salle</a>
            <?php endif; ?>
            <a href="/salles/<?= (int) $salle->id ?>/edit" class="btn btn-outline">Modifier</a>
            <a href="/salles" class="btn btn-ghost">← Retour</a>
        </div>
    </div>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <span class="section-eyebrow">Occupation de l’espace</span>
            <h2>Réservations de <?= View::e($salle->nom) ?></h2>
        </div>
        <?php if ($salle->active): ?>
            <a href="/reservations/create?salle_id=<?= (int) $salle->id ?>" class="btn btn-primary btn-sm">+ Nouveau créneau</a>
        <?php endif; ?>
    </div>

    <?php if (empty($reservations)): ?>
        <div class="empty-state">
            <h3>Aucune réservation enregistrée pour cette salle</h3>
            <p>Cet espace est libre — vous pouvez réserver un créneau dès maintenant.</p>
        </div>
    <?php else: ?>
        <div class="booking-list">
            <?php foreach ($reservations as $reservation): ?>
                <article class="booking-row">
                    <div class="booking-info">
                        <div class="booking-top">
                            <a href="/reservations/<?= (int) $reservation->id ?>" class="booking-title">
                                <?= View::e($reservation->responsable) ?>
                            </a>
                            <span class="status-pill <?= $reservation->statut === 'confirmée' ? 'status-active' : 'status-cancelled' ?>">
                                <?= View::e($reservation->statut) ?>
                            </span>
                        </div>
                        <p class="booking-sub"><?= View::e($reservation->motif) ?> · <?= View::e($reservation->email) ?></p>
                    </div>
                    <div class="booking-time">
                        <strong><?= $reservation->date_debut->format('d/m/Y') ?></strong>
                        <span><?= $reservation->date_debut->format('H:i') ?> – <?= $reservation->date_fin->format('H:i') ?> (<?= SallePresentation::formatDuree($reservation->date_debut, $reservation->date_fin) ?>)</span>
                    </div>
                    <a href="/reservations/<?= (int) $reservation->id ?>" class="btn btn-outline btn-sm">Détails</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
