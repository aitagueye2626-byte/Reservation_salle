<?php
/** @var \App\Model\Salle[] $sallesVedettes */
/** @var \App\Model\Reservation[] $prochainesReservations */
/** @var array{id:int,nom:string,email:string,role:string}|null $user */
/** @var bool $isAdmin */
/** @var array{totalSalles:int,sallesActives:int,capaciteTotale:int,reservationsConfirmees:int} $stats */
use App\View\SallePresentation;
use App\View\View;

$sallesVedettes ??= [];
$prochainesReservations ??= [];
$user ??= null;
$isAdmin ??= false;
$stats ??= ['totalSalles' => 0, 'sallesActives' => 0, 'capaciteTotale' => 0, 'reservationsConfirmees' => 0];
?>

<section class="hero-banner">
    <img class="hero-bg" src="/assets/images/hero-campus.jpg" alt="Espaces modernes du campus">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <span class="hero-pill">CampusSpace · Réservation intelligente</span>
        <h1>Trouvez et réservez la salle idéale en quelques secondes.</h1>
        <p class="hero-subtitle">
            Consultez librement les amphithéâtres, salles de cours, laboratoires et salles de réunion disponibles. Connectez-vous pour réserver un créneau et recevoir votre confirmation par e-mail.
        </p>

        <form class="hero-search" method="get" action="/salles">
            <input type="text" name="q" placeholder="Rechercher une salle ou un bâtiment (ex: Amphithéâtre, Bâtiment B…)" aria-label="Rechercher une salle">
            <select name="type" aria-label="Filtrer par type d’espace">
                <option value="">Tous les espaces</option>
                <?php foreach (SallePresentation::allTypes() as $code => $meta): ?>
                    <option value="<?= View::e($code) ?>"><?= View::e($meta['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Rechercher</button>
        </form>

        <div class="hero-actions">
            <?php if ($user !== null): ?>
                <a href="/reservations/create" class="btn btn-amber">Réserver une salle</a>
                <a href="<?= $isAdmin ? '/admin' : '/reservations' ?>" class="btn btn-glass">
                    <?= $isAdmin ? 'Ouvrir l’Administration' : 'Voir mes réservations' ?>
                </a>
            <?php else: ?>
                <a href="/register" class="btn btn-amber">Créer un compte pour réserver</a>
                <a href="/login" class="btn btn-glass">Se connecter</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="stats-grid" aria-label="Indicateurs clés">
    <div class="stat-card">
        <span class="stat-label">Espaces référencés</span>
        <strong class="stat-value"><?= (int) $stats['totalSalles'] ?></strong>
        <span class="stat-hint"><?= (int) $stats['sallesActives'] ?> disponibles à la réservation</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Capacité totale</span>
        <strong class="stat-value"><?= (int) $stats['capaciteTotale'] ?></strong>
        <span class="stat-hint">places actives sur le campus</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Réservations confirmées</span>
        <strong class="stat-value"><?= (int) $stats['reservationsConfirmees'] ?></strong>
        <span class="stat-hint">vérifiées sans chevauchement</span>
    </div>
    <div class="stat-card stat-card-accent">
        <span class="stat-label">Confirmation</span>
        <strong class="stat-value">E-mail</strong>
        <span class="stat-hint">
            <?php if ($isAdmin): ?>
                <a href="/admin">Accéder au panneau Admin →</a>
            <?php elseif ($user !== null): ?>
                <a href="/reservations">Consulter mes réservations →</a>
            <?php else: ?>
                <a href="/register">Créer un compte →</a>
            <?php endif; ?>
        </span>
    </div>
</section>

<section class="home-section">
    <div class="section-head">
        <div>
            <span class="section-eyebrow">Espaces disponibles</span>
            <h2>Nos salles et équipements</h2>
        </div>
        <a href="/salles" class="link-arrow">Voir toutes les salles →</a>
    </div>

    <?php if (empty($sallesVedettes)): ?>
        <div class="empty-state">
            <h3>Aucune salle disponible pour le moment</h3>
            <p>Les espaces disponibles apparaîtront ici dès leur ajout par un administrateur.</p>
            <?php if ($isAdmin): ?>
                <a href="/salles/create" class="btn btn-primary">+ Ajouter une salle</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="rooms-grid">
            <?php foreach ($sallesVedettes as $salle): ?>
                <article class="room-card">
                    <a href="/salles/<?= (int) $salle->id ?>" class="room-media">
                        <img src="<?= View::e(SallePresentation::image($salle->type)) ?>" alt="<?= View::e($salle->nom) ?>" loading="lazy">
                        <span class="room-type-badge"><?= View::e(SallePresentation::label($salle->type)) ?></span>
                        <span class="status-pill <?= $salle->active ? 'status-active' : 'status-inactive' ?>">
                            <?= $salle->active ? 'Disponible' : 'Indisponible' ?>
                        </span>
                    </a>
                    <div class="room-body">
                        <div class="room-meta-row">
                            <span><?= View::e($salle->batiment) ?></span>
                            <span>•</span>
                            <span><?= (int) $salle->capacite ?> places</span>
                        </div>
                        <h3 class="room-title">
                            <a href="/salles/<?= (int) $salle->id ?>"><?= View::e($salle->nom) ?></a>
                        </h3>
                        <p class="room-desc"><?= View::e(SallePresentation::description($salle->type)) ?></p>
                        <div class="room-tags">
                            <?php foreach (array_slice(SallePresentation::equipements($salle->type), 0, 3) as $eq): ?>
                                <span class="chip"><?= View::e($eq) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="room-footer">
                            <a href="/salles/<?= (int) $salle->id ?>" class="btn btn-outline btn-sm">Détails</a>
                            <?php if ($salle->active): ?>
                                <?php if ($user !== null): ?>
                                    <a href="/reservations/create?salle_id=<?= (int) $salle->id ?>" class="btn btn-primary btn-sm">Réserver</a>
                                <?php else: ?>
                                    <a href="/login?redirect=<?= urlencode('/reservations/create?salle_id=' . (int) $salle->id) ?>" class="btn btn-primary btn-sm">Se connecter</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($user !== null): ?>
    <section class="home-section">
        <div class="section-head">
            <div>
                <span class="section-eyebrow"><?= $isAdmin ? 'Supervision globale' : 'Votre planning personnel' ?></span>
                <h2><?= $isAdmin ? 'Dernières réservations confirmées' : 'Mes réservations confirmées' ?></h2>
            </div>
            <a href="<?= $isAdmin ? '/admin' : '/reservations' ?>" class="link-arrow">Tout voir →</a>
        </div>

        <?php if (empty($prochainesReservations)): ?>
            <div class="empty-state">
                <h3>Aucune réservation confirmée</h3>
                <p>Réservez un créneau sur l’une de nos salles disponibles pour le voir apparaître ici.</p>
                <a href="/reservations/create" class="btn btn-primary">+ Nouvelle réservation</a>
            </div>
        <?php else: ?>
            <div class="booking-list">
                <?php foreach ($prochainesReservations as $reservation): ?>
                    <article class="booking-row">
                        <img class="booking-thumb" src="<?= View::e(SallePresentation::image($reservation->salle->type ?? null)) ?>" alt="<?= View::e($reservation->salle->nom ?? 'Salle') ?>" loading="lazy">
                        <div class="booking-info">
                            <div class="booking-top">
                                <a href="/reservations/<?= (int) $reservation->id ?>" class="booking-title">
                                    <?= View::e($reservation->salle->nom ?? 'Salle') ?>
                                </a>
                                <span class="status-pill status-active">Confirmée</span>
                            </div>
                            <p class="booking-sub">
                                <strong><?= View::e($reservation->responsable) ?></strong> · <?= View::e($reservation->motif) ?>
                            </p>
                        </div>
                        <div class="booking-time">
                            <strong><?= $reservation->date_debut->format('d/m/Y') ?></strong>
                            <span><?= $reservation->date_debut->format('H:i') ?> – <?= $reservation->date_fin->format('H:i') ?> (<?= SallePresentation::formatDuree($reservation->date_debut, $reservation->date_fin) ?>)</span>
                        </div>
                        <a href="/reservations/<?= (int) $reservation->id ?>" class="btn btn-outline btn-sm">Voir</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
