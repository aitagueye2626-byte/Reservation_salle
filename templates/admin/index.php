<?php
/** @var string $tab */
/** @var \App\Model\Salle[] $salles */
/** @var \App\Model\Reservation[] $reservations */
/** @var \App\Model\User[] $utilisateurs */
/** @var array{id:int,nom:string,email:string,role:string} $currentUser */
/** @var array{statut:string,q:string} $filtres */
/** @var array{totalSalles:int,sallesActives:int,totalReservations:int,confirmees:int,annulees:int,totalUsers:int} $stats */
use App\View\SallePresentation;
use App\View\View;
?>

<section class="admin-banner">
    <div>
        <span class="hero-pill">Administration globale</span>
        <h1>Tableau de bord Administrateur</h1>
        <p>Connecté en tant que <strong><?= View::e($currentUser['nom']) ?></strong> (<?= View::e($currentUser['email']) ?>) — Gérez toutes les réservations, les salles et les comptes utilisateurs.</p>
    </div>
    <div class="admin-banner-actions">
        <a href="/salles/create" class="btn btn-amber">+ Ajouter une salle</a>
        <a href="/reservations/create" class="btn btn-glass">+ Nouvelle réservation</a>
    </div>
</section>

<section class="stats-grid" aria-label="Statistiques globales">
    <div class="stat-card">
        <span class="stat-label">Réservations totales</span>
        <strong class="stat-value"><?= (int) $stats['totalReservations'] ?></strong>
        <span class="stat-hint"><?= (int) $stats['confirmees'] ?> confirmée(s) · <?= (int) $stats['annulees'] ?> annulée(s)</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Salles du campus</span>
        <strong class="stat-value"><?= (int) $stats['totalSalles'] ?></strong>
        <span class="stat-hint"><?= (int) $stats['sallesActives'] ?> active(s)</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Comptes inscrits</span>
        <strong class="stat-value"><?= (int) $stats['totalUsers'] ?></strong>
        <span class="stat-hint">Utilisateurs &amp; administrateurs</span>
    </div>
    <div class="stat-card stat-card-accent">
        <span class="stat-label">Taux de confirmation</span>
        <strong class="stat-value">
            <?= $stats['totalReservations'] > 0 ? round(($stats['confirmees'] / $stats['totalReservations']) * 100) : 100 ?>%
        </strong>
        <span class="stat-hint">Réservations actives</span>
    </div>
</section>

<nav class="admin-tabs" aria-label="Sections d’administration">
    <a href="/admin?tab=reservations" class="tab-pill <?= $tab === 'reservations' ? 'active' : '' ?>">
        Toutes les réservations (<?= (int) $stats['totalReservations'] ?>)
    </a>
    <a href="/admin?tab=salles" class="tab-pill <?= $tab === 'salles' ? 'active' : '' ?>">
        Gestion des salles (<?= (int) $stats['totalSalles'] ?>)
    </a>
    <a href="/admin?tab=utilisateurs" class="tab-pill <?= $tab === 'utilisateurs' ? 'active' : '' ?>">
        Utilisateurs &amp; rôles (<?= (int) $stats['totalUsers'] ?>)
    </a>
</nav>

<?php if ($tab === 'reservations'): ?>
    <form class="filter-bar" method="get" action="/admin">
        <input type="hidden" name="tab" value="reservations">
        <div class="filter-field filter-grow">
            <label for="adm-q">Recherche</label>
            <input id="adm-q" type="text" name="q" value="<?= View::e($filtres['q']) ?>" placeholder="Nom, e-mail, salle, motif…">
        </div>
        <div class="filter-field">
            <label for="adm-statut">Statut</label>
            <select id="adm-statut" name="statut">
                <option value="">Tous</option>
                <option value="confirmée" <?= $filtres['statut'] === 'confirmée' ? 'selected' : '' ?>>Confirmées</option>
                <option value="annulée" <?= $filtres['statut'] === 'annulée' ? 'selected' : '' ?>>Annulées</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <?php if ($filtres['q'] !== '' || $filtres['statut'] !== ''): ?>
                <a href="/admin?tab=reservations" class="btn btn-outline">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($reservations)): ?>
        <div class="empty-state">
            <h3>Aucune réservation trouvée</h3>
            <p>Toutes les réservations effectuées par les utilisateurs apparaîtront ici.</p>
        </div>
    <?php else: ?>
        <div class="card table-card">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Salle</th>
                            <th>Responsable &amp; E-mail</th>
                            <th>Créneau</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                            <tr>
                                <td><strong>#<?= (int) $res->id ?></strong></td>
                                <td>
                                    <div class="table-room">
                                        <img src="<?= View::e(SallePresentation::image($res->salle->type ?? null)) ?>" alt="">
                                        <div>
                                            <strong><?= View::e($res->salle->nom ?? '—') ?></strong>
                                            <small><?= View::e($res->motif) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= View::e($res->responsable) ?></strong><br>
                                    <small class="text-muted"><?= View::e($res->email) ?></small>
                                </td>
                                <td>
                                    <strong><?= $res->date_debut->format('d/m/Y') ?></strong><br>
                                    <small class="text-muted"><?= $res->date_debut->format('H:i') ?> – <?= $res->date_fin->format('H:i') ?></small>
                                </td>
                                <td>
                                    <span class="status-pill <?= $res->statut === 'confirmée' ? 'status-active' : 'status-cancelled' ?>">
                                        <?= View::e($res->statut) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="/reservations/<?= (int) $res->id ?>" class="btn btn-outline btn-sm">Voir</a>
                                        <form class="inline-form" method="post" action="/admin/reservations/<?= (int) $res->id ?>/status">
                                            <input type="hidden" name="statut" value="<?= $res->statut === 'confirmée' ? 'annulée' : 'confirmée' ?>">
                                            <button type="submit" class="btn <?= $res->statut === 'confirmée' ? 'btn-danger-outline' : 'btn-primary' ?> btn-sm">
                                                <?= $res->statut === 'confirmée' ? 'Annuler' : 'Réactiver' ?>
                                            </button>
                                        </form>
                                        <form class="inline-form" method="post" action="/admin/reservations/<?= (int) $res->id ?>/delete" onsubmit="return confirm('Supprimer définitivement cette réservation ?');">
                                            <button type="submit" class="btn btn-ghost btn-sm">Suppr.</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

<?php elseif ($tab === 'salles'): ?>
    <div class="card table-card">
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Salle</th>
                        <th>Bâtiment</th>
                        <th>Type</th>
                        <th>Capacité</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salles as $salle): ?>
                        <tr>
                            <td>
                                <div class="table-room">
                                    <img src="<?= View::e(SallePresentation::image($salle->type)) ?>" alt="">
                                    <strong><?= View::e($salle->nom) ?></strong>
                                </div>
                            </td>
                            <td><?= View::e($salle->batiment) ?></td>
                            <td><?= View::e(SallePresentation::label($salle->type)) ?></td>
                            <td><?= (int) $salle->capacite ?> places</td>
                            <td>
                                <span class="status-pill <?= $salle->active ? 'status-active' : 'status-inactive' ?>">
                                    <?= $salle->active ? 'Active' : 'Désactivée' ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="/salles/<?= (int) $salle->id ?>" class="btn btn-outline btn-sm">Fiche</a>
                                    <a href="/salles/<?= (int) $salle->id ?>/edit" class="btn btn-primary btn-sm">Modifier</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'utilisateurs'): ?>
    <div class="card table-card">
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Adresse e-mail</th>
                        <th>Rôle</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u): ?>
                        <tr>
                            <td><strong><?= View::e($u->nom) ?></strong></td>
                            <td><?= View::e($u->email) ?></td>
                            <td>
                                <span class="status-pill <?= $u->role === 'admin' ? 'status-admin' : 'status-active' ?>">
                                    <?= $u->role === 'admin' ? 'Administrateur' : 'Utilisateur' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) $u->id !== (int) $currentUser['id']): ?>
                                    <div class="table-actions">
                                        <form class="inline-form" method="post" action="/admin/users/<?= (int) $u->id ?>/role">
                                            <input type="hidden" name="role" value="<?= $u->role === 'admin' ? 'user' : 'admin' ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?= $u->role === 'admin' ? 'Passer utilisateur' : 'Promouvoir admin' ?>
                                            </button>
                                        </form>
                                        <form class="inline-form" method="post" action="/admin/users/<?= (int) $u->id ?>/delete" onsubmit="return confirm('Supprimer ce compte ?');">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Supprimer</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <small class="text-muted">Votre compte</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
