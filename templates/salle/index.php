<?php
/** @var \App\Model\Salle[] $salles */
/** @var int $totalSalles */
/** @var array{q:string,type:string,statut:string,capacite_min:?int} $filtres */
use App\View\SallePresentation;
use App\View\View;

$totalSalles ??= count($salles);
$filtres ??= ['q' => '', 'type' => '', 'statut' => '', 'capacite_min' => null];
$hasFilters = $filtres['q'] !== '' || $filtres['type'] !== '' || $filtres['statut'] !== '' || $filtres['capacite_min'] !== null;
?>

<div class="page-header">
    <div>
        <span class="section-eyebrow">Catalogue</span>
        <h1>Salles &amp; espaces disponibles</h1>
        <p class="page-subtitle"><?= count($salles) ?> espace(s) affiché(s) sur <?= (int) $totalSalles ?> référencés.</p>
    </div>
    <div class="page-header-actions">
        <a href="/salles/create" class="btn btn-primary">+ Ajouter une salle</a>
    </div>
</div>

<form class="filter-bar" method="get" action="/salles">
    <div class="filter-field filter-grow">
        <label for="f-q">Recherche</label>
        <input id="f-q" type="text" name="q" value="<?= View::e($filtres['q']) ?>" placeholder="Nom, bâtiment…">
    </div>
    <div class="filter-field">
        <label for="f-type">Type d’espace</label>
        <select id="f-type" name="type">
            <option value="">Tous les types</option>
            <?php foreach (SallePresentation::allTypes() as $code => $meta): ?>
                <option value="<?= View::e($code) ?>" <?= $filtres['type'] === $code ? 'selected' : '' ?>>
                    <?= View::e($meta['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-field">
        <label for="f-cap">Capacité min.</label>
        <input id="f-cap" type="number" min="1" name="capacite_min" value="<?= $filtres['capacite_min'] !== null ? (int) $filtres['capacite_min'] : '' ?>" placeholder="Ex: 20">
    </div>
    <div class="filter-field">
        <label for="f-statut">Statut</label>
        <select id="f-statut" name="statut">
            <option value="">Tous</option>
            <option value="active" <?= $filtres['statut'] === 'active' ? 'selected' : '' ?>>Disponibles</option>
            <option value="inactive" <?= $filtres['statut'] === 'inactive' ? 'selected' : '' ?>>Désactivées</option>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <?php if ($hasFilters): ?>
            <a href="/salles" class="btn btn-outline">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($salles)): ?>
    <div class="empty-state">
        <h3>Aucune salle ne correspond à vos critères</h3>
        <p>Essayez d’élargir vos filtres ou ajoutez une nouvelle salle au catalogue.</p>
        <div class="empty-actions">
            <?php if ($hasFilters): ?>
                <a href="/salles" class="btn btn-outline">Voir toutes les salles</a>
            <?php endif; ?>
            <a href="/salles/create" class="btn btn-primary">+ Ajouter une salle</a>
        </div>
    </div>
<?php else: ?>
    <div class="rooms-grid">
        <?php foreach ($salles as $salle): ?>
            <article class="room-card">
                <a href="/salles/<?= (int) $salle->id ?>" class="room-media">
                    <img src="<?= View::e(SallePresentation::image($salle->type)) ?>" alt="<?= View::e($salle->nom) ?>" loading="lazy">
                    <span class="room-type-badge"><?= View::e(SallePresentation::label($salle->type)) ?></span>
                    <span class="status-pill <?= $salle->active ? 'status-active' : 'status-inactive' ?>">
                        <?= $salle->active ? 'Disponible' : 'Désactivée' ?>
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
                        <?php foreach (SallePresentation::equipements($salle->type) as $eq): ?>
                            <span class="chip"><?= View::e($eq) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="room-footer">
                        <a href="/salles/<?= (int) $salle->id ?>" class="btn btn-outline btn-sm">Fiche</a>
                        <a href="/salles/<?= (int) $salle->id ?>/edit" class="btn btn-ghost btn-sm">Modifier</a>
                        <?php if ($salle->active): ?>
                            <a href="/reservations/create?salle_id=<?= (int) $salle->id ?>" class="btn btn-primary btn-sm">Réserver</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
