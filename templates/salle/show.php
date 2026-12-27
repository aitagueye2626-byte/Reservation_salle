<?php
/** @var \App\Model\Salle $salle */
/** @var \App\Model\Reservation[] $reservations */
/** @var array{id:int,nom:string,email:string,role:string}|null $user */
/** @var bool $isAdmin */
use App\View\SallePresentation;
use App\View\View;

$reservations ??= [];
$user ??= null;
$isAdmin ??= false;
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
        <img src="<?= View::e(SallePresentation::imageForSalle($salle)) ?>" alt="<?= View::e($salle->nom) ?>">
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
                <span class="spec-label">Créneaux réservés</span>
                <strong><?= count(array_filter($reservations, static fn ($r) => $r->statut === 'confirmée')) ?> actif(s)</strong>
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
                <?php if ($user !== null): ?>
                    <a href="/reservations/create?salle_id=<?= (int) $salle->id ?>" class="btn btn-primary">Réserver cette salle</a>
                <?php else: ?>
                    <a href="/login?redirect=<?= urlencode('/reservations/create?salle_id=' . (int) $salle->id) ?>" class="btn btn-login">Se connecter pour réserver</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a href="/salles/<?= (int) $salle->id ?>/edit" class="btn btn-outline">Modifier</a>
            <?php endif; ?>
            <a href="/salles" class="btn btn-ghost">← Retour</a>
        </div>
    </div>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <span class="section-eyebrow">Disponibilités</span>
            <h2>Créneaux déjà occupés sur <?= View::e($salle->nom) ?></h2>
        </div>
    </div>

    <?php
    $actives = array_values(array_filter($reservations, static fn ($r) => $r->statut === 'confirmée'));
    $listeAffichee = $isAdmin ? $reservations : $actives;
    ?>

    <?php if (empty($listeAffichee)): ?>
        <div class="empty-state">
            <h3>Aucun créneau occupé pour cette salle</h3>
            <p>Cet espace est entièrement disponible. <?= $user === null ? 'Connectez-vous pour réserver un créneau.' : 'Réservez votre créneau dès maintenant.' ?></p>
        </div>
    <?php else: ?>
        <div class="booking-list">
            <?php foreach ($listeAffichee as $reservation): ?>
                <article class="booking-row">
                    <div class="booking-info">
                        <div class="booking-top">
                            <span class="booking-title">
                                <?php if ($isAdmin || ($user !== null && mb_strtolower((string) $reservation->email) === mb_strtolower((string) $user['email']))): ?>
                                    <a href="/reservations/<?= (int) $reservation->id ?>"><?= View::e($reservation->responsable) ?></a>
                                <?php else: ?>
                                    Créneau occupé
                                <?php endif; ?>
                            </span>
                            <span class="status-pill <?= $reservation->statut === 'confirmée' ? 'status-active' : 'status-cancelled' ?>">
                                <?= View::e($reservation->statut) ?>
                            </span>
                        </div>
                        <?php if ($isAdmin || ($user !== null && mb_strtolower((string) $reservation->email) === mb_strtolower((string) $user['email']))): ?>
                            <p class="booking-sub"><?= View::e($reservation->motif) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="booking-time">
                        <strong><?= $reservation->date_debut->format('d/m/Y') ?></strong>
                        <span><?= $reservation->date_debut->format('H:i') ?> – <?= $reservation->date_fin->format('H:i') ?> (<?= SallePresentation::formatDuree($reservation->date_debut, $reservation->date_fin) ?>)</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
