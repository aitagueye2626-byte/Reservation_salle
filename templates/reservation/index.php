<?php
/** @var \App\Model\Reservation[] $reservations */
/** @var \App\Model\Salle[] $salles */
/** @var int|null $salleId */
/** @var bool $isAdmin */
/** @var array{id:int,nom:string,email:string,role:string}|null $user */
/** @var array{statut:string,q:string} $filtres */
/** @var array{total:int,confirmees:int,annulees:int} $stats */
use App\View\SallePresentation;
use App\View\View;

$isAdmin ??= false;
$user ??= null;
$filtres ??= ['statut' => '', 'q' => ''];
$stats ??= ['total' => count($reservations), 'confirmees' => 0, 'annulees' => 0];
$hasFilters = $salleId !== null || $filtres['statut'] !== '' || $filtres['q'] !== '';
?>

<div class="page-header">
    <div>
        <span class="section-eyebrow"><?= $isAdmin ? 'Planning global' : 'Mon espace personnel' ?></span>
        <h1><?= $isAdmin ? 'Toutes les réservations' : 'Mes réservations' ?></h1>
        <p class="page-subtitle">
            <?= $isAdmin
                ? 'Consultez l’ensemble des réservations de la plateforme ou accédez au panneau Administration.'
                : 'Retrouvez ici toutes vos réservations liées à ' . View::e($user['email'] ?? '') . '.' ?>
        </p>
    </div>
    <div class="page-header-actions">
        <?php if ($isAdmin): ?>
            <a href="/admin" class="btn btn-outline">Panneau Admin</a>
        <?php endif; ?>
        <a href="/reservations/create<?= $salleId ? '?salle_id=' . (int) $salleId : '' ?>" class="btn btn-primary">+ Nouvelle réservation</a>
    </div>
</div>

<section class="stats-grid stats-grid-3" aria-label="Résumé des réservations">
    <div class="stat-card">
        <span class="stat-label">Total affiché</span>
        <strong class="stat-value"><?= (int) $stats['total'] ?></strong>
        <span class="stat-hint">réservation(s) enregistrée(s)</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Confirmées</span>
        <strong class="stat-value text-success"><?= (int) $stats['confirmees'] ?></strong>
        <span class="stat-hint">créneaux actifs</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Annulées</span>
        <strong class="stat-value text-muted"><?= (int) $stats['annulees'] ?></strong>
        <span class="stat-hint">créneaux libérés</span>
    </div>
</section>

<form class="filter-bar" method="get" action="/reservations">
    <div class="filter-field filter-grow">
        <label for="r-q">Recherche</label>
        <input id="r-q" type="text" name="q" value="<?= View::e($filtres['q']) ?>" placeholder="Responsable, email, motif…">
    </div>
    <div class="filter-field">
        <label for="r-salle">Salle</label>
        <select id="r-salle" name="salle_id">
            <option value="">Toutes les salles</option>
            <?php foreach ($salles as $salle): ?>
                <option value="<?= (int) $salle->id ?>" <?= $salleId === $salle->id ? 'selected' : '' ?>>
                    <?= View::e($salle->nom) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-field">
        <label for="r-statut">Statut</label>
        <select id="r-statut" name="statut">
            <option value="">Tous les statuts</option>
            <option value="confirmée" <?= $filtres['statut'] === 'confirmée' ? 'selected' : '' ?>>Confirmées</option>
            <option value="annulée" <?= $filtres['statut'] === 'annulée' ? 'selected' : '' ?>>Annulées</option>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <?php if ($hasFilters): ?>
            <a href="/reservations" class="btn btn-outline">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($reservations)): ?>
    <div class="empty-state">
        <h3>Aucune réservation trouvée</h3>
        <p><?= $hasFilters ? 'Essayez de modifier vos filtres de recherche.' : 'Aucune réservation n’a encore été enregistrée.' ?></p>
        <div class="empty-actions">
            <?php if ($hasFilters): ?>
                <a href="/reservations" class="btn btn-outline">Afficher tout</a>
            <?php endif; ?>
            <a href="/reservations/create" class="btn btn-primary">+ Nouvelle réservation</a>
        </div>
    </div>
<?php else: ?>
    <div class="booking-list">
        <?php foreach ($reservations as $reservation): ?>
            <article class="booking-row">
                <img class="booking-thumb" src="<?= View::e(SallePresentation::image($reservation->salle->type ?? null)) ?>" alt="<?= View::e($reservation->salle->nom ?? 'Salle') ?>" loading="lazy">
                <div class="booking-info">
                    <div class="booking-top">
                        <a href="/reservations/<?= (int) $reservation->id ?>" class="booking-title">
                            <?= View::e($reservation->salle->nom ?? 'Salle supprimée') ?>
                        </a>
                        <span class="status-pill <?= $reservation->statut === 'confirmée' ? 'status-active' : 'status-cancelled' ?>">
                            <?= View::e($reservation->statut) ?>
                        </span>
                    </div>
                    <p class="booking-sub">
                        <strong><?= View::e($reservation->responsable) ?></strong> · <?= View::e($reservation->motif) ?>
                    </p>
                    <p class="booking-meta-small"><?= View::e($reservation->email) ?> · Réservation #<?= (int) $reservation->id ?></p>
                </div>
                <div class="booking-time">
                    <strong><?= $reservation->date_debut->format('d/m/Y') ?></strong>
                    <span><?= $reservation->date_debut->format('H:i') ?> – <?= $reservation->date_fin->format('H:i') ?> (<?= SallePresentation::formatDuree($reservation->date_debut, $reservation->date_fin) ?>)</span>
                </div>
                <div class="booking-actions">
                    <a href="/reservations/<?= (int) $reservation->id ?>" class="btn btn-outline btn-sm">Détails</a>
                    <?php if ($reservation->statut === 'confirmée'): ?>
                        <form class="inline-form" method="post" action="/reservations/<?= (int) $reservation->id ?>/cancel" onsubmit="return confirm('Annuler cette réservation ?');">
                            <button type="submit" class="btn btn-danger-outline btn-sm">Annuler</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
