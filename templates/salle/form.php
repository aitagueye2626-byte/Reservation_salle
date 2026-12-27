<?php
/** @var \App\Model\Salle|null $salle */
/** @var array<string,string[]> $errors */
/** @var array<string,mixed> $old */
use App\View\SallePresentation;
use App\View\View;

$salle ??= null;
$errors ??= [];
$old ??= [];

$valeur = static function (string $champ, mixed $defaut = '') use ($salle, $old): mixed {
    if (array_key_exists($champ, $old)) {
        return $old[$champ];
    }

    return $salle?->{$champ} ?? $defaut;
};

$currentType = (string) $valeur('type', 'cours');
$typesMeta = SallePresentation::allTypes();
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="/">Accueil</a>
    <span>/</span>
    <a href="/salles">Salles</a>
    <span>/</span>
    <span><?= $salle ? 'Modifier' : 'Nouvelle salle' ?></span>
</nav>

<div class="page-header">
    <div>
        <span class="section-eyebrow"><?= $salle ? 'Édition d’espace' : 'Nouvel espace' ?></span>
        <h1><?= $salle ? 'Modifier « ' . View::e($salle->nom) . ' »' : 'Ajouter une salle' ?></h1>
        <p class="page-subtitle">Renseignez les informations de la salle. La photo et les équipements s’adaptent automatiquement au type d’espace.</p>
    </div>
</div>

<div class="form-layout">
    <form class="app-form card" method="post" action="<?= $salle ? '/salles/' . (int) $salle->id . '/edit' : '/salles' ?>">
        <div class="form-field">
            <label for="salle-nom">Nom de la salle</label>
            <input id="salle-nom" type="text" name="nom" value="<?= View::e((string) $valeur('nom')) ?>" placeholder="Ex : Amphithéâtre Cheikh Anta Diop" required>
            <?php foreach ($errors['nom'] ?? [] as $erreur): ?>
                <p class="field-error"><?= View::e($erreur) ?></p>
            <?php endforeach; ?>
        </div>

        <div class="form-row-2">
            <div class="form-field">
                <label for="salle-batiment">Bâtiment</label>
                <input id="salle-batiment" type="text" name="batiment" value="<?= View::e((string) $valeur('batiment')) ?>" placeholder="Ex : Bâtiment B" required>
                <?php foreach ($errors['batiment'] ?? [] as $erreur): ?>
                    <p class="field-error"><?= View::e($erreur) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="form-field">
                <label for="salle-capacite">Capacité (places)</label>
                <input id="salle-capacite" type="number" min="1" name="capacite" value="<?= View::e((string) $valeur('capacite')) ?>" placeholder="Ex : 40" required>
                <?php foreach ($errors['capacite'] ?? [] as $erreur): ?>
                    <p class="field-error"><?= View::e($erreur) ?></p>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-field">
            <label for="salle-type">Type d’espace</label>
            <select id="salle-type" name="type">
                <?php foreach ($typesMeta as $code => $meta): ?>
                    <option value="<?= View::e($code) ?>" <?= $currentType === $code ? 'selected' : '' ?>>
                        <?= View::e($meta['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php foreach ($errors['type'] ?? [] as $erreur): ?>
                <p class="field-error"><?= View::e($erreur) ?></p>
            <?php endforeach; ?>
        </div>

        <label class="checkbox-card">
            <input type="checkbox" name="active" value="1" <?= $valeur('active', true) ? 'checked' : '' ?>>
            <span>
                <strong>Salle disponible à la réservation</strong>
                <small>Décochez pour désactiver temporairement cette salle (maintenance, travaux…).</small>
            </span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $salle ? 'Enregistrer les modifications' : 'Créer la salle' ?></button>
            <a href="<?= $salle ? '/salles/' . (int) $salle->id : '/salles' ?>" class="btn btn-outline">Annuler</a>
        </div>
    </form>

    <aside class="preview-panel">
        <span class="section-eyebrow">Aperçu en direct</span>
        <article class="room-card">
            <div class="room-media">
                <img id="preview-img" src="<?= View::e($salle ? SallePresentation::imageForSalle($salle) : SallePresentation::image($currentType)) ?>" alt="Aperçu de la salle">
                <span id="preview-type" class="room-type-badge"><?= View::e(SallePresentation::label($currentType)) ?></span>
            </div>
            <div class="room-body">
                <div class="room-meta-row">
                    <span id="preview-bat"><?= View::e((string) ($valeur('batiment') ?: 'Bâtiment')) ?></span>
                    <span>•</span>
                    <span id="preview-cap"><?= (int) ($valeur('capacite') ?: 0) ?> places</span>
                </div>
                <h3 id="preview-nom" class="room-title"><?= View::e((string) ($valeur('nom') ?: 'Nom de la salle')) ?></h3>
                <p id="preview-desc" class="room-desc"><?= View::e(SallePresentation::description($currentType)) ?></p>
            </div>
        </article>
    </aside>
</div>

<script>
(function () {
    const types = <?= json_encode($typesMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const nomInput = document.getElementById('salle-nom');
    const batInput = document.getElementById('salle-batiment');
    const capInput = document.getElementById('salle-capacite');
    const typeSelect = document.getElementById('salle-type');

    function updatePreview() {
        const meta = types[typeSelect.value] || types.cours;
        document.getElementById('preview-img').src = meta.image;
        document.getElementById('preview-type').textContent = meta.label;
        document.getElementById('preview-desc').textContent = meta.description;
        document.getElementById('preview-nom').textContent = nomInput.value.trim() || 'Nom de la salle';
        document.getElementById('preview-bat').textContent = batInput.value.trim() || 'Bâtiment';
        document.getElementById('preview-cap').textContent = (capInput.value || '0') + ' places';
    }

    [nomInput, batInput, capInput, typeSelect].forEach(el => el && el.addEventListener('input', updatePreview));
    typeSelect && typeSelect.addEventListener('change', updatePreview);
})();
</script>
