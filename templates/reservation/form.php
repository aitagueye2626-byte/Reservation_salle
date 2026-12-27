<?php
/** @var \App\Model\Salle[] $salles */
/** @var array<string,string[]> $errors */
/** @var array<string,mixed> $old */
use App\View\SallePresentation;
use App\View\View;

$errors ??= [];
$old ??= [];

$valeur = static fn (string $champ, mixed $defaut = '') => $old[$champ] ?? $defaut;

$formatDateInput = static function (string $val): string {
    if ($val === '') {
        return '';
    }
    $val = str_replace(' ', 'T', $val);

    return substr($val, 0, 16);
};

$selectedSalleId = (string) $valeur('salle_id');
$sallesMap = [];
foreach ($salles as $s) {
    $sallesMap[(string) $s->id] = [
        'nom' => $s->nom,
        'batiment' => $s->batiment,
        'capacite' => (int) $s->capacite,
        'type' => SallePresentation::label($s->type),
        'image' => SallePresentation::imageForSalle($s),
        'description' => SallePresentation::description($s->type),
        'equipements' => SallePresentation::equipements($s->type),
        'active' => (bool) $s->active,
    ];
}
$initialSalle = $sallesMap[$selectedSalleId] ?? null;
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="/">Accueil</a>
    <span>/</span>
    <a href="/reservations">Réservations</a>
    <span>/</span>
    <span>Nouvelle réservation</span>
</nav>

<div class="page-header">
    <div>
        <span class="section-eyebrow">Réserver un créneau</span>
        <h1>Nouvelle réservation</h1>
        <p class="page-subtitle">Choisissez une salle et un créneau horaire (4 heures maximum). Les conflits sont vérifiés automatiquement.</p>
    </div>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert">
        <span class="alert-icon" aria-hidden="true">!</span>
        <div>
            <?php foreach ($errors['general'] as $erreur): ?>
                <p style="margin:0;"><?= View::e($erreur) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="form-layout">
    <form class="app-form card" method="post" action="/reservations">
        <div class="form-field">
            <label for="res-salle">Salle souhaitée</label>
            <select id="res-salle" name="salle_id" required>
                <option value="">— Choisir une salle —</option>
                <?php foreach ($salles as $salle): ?>
                    <option value="<?= (int) $salle->id ?>" <?= $selectedSalleId === (string) $salle->id ? 'selected' : '' ?>>
                        <?= View::e($salle->nom) ?> (<?= View::e($salle->batiment) ?> · <?= (int) $salle->capacite ?> places)<?= !$salle->active ? ' [Désactivée]' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php foreach ($errors['salle_id'] ?? [] as $erreur): ?>
                <p class="field-error"><?= View::e($erreur) ?></p>
            <?php endforeach; ?>
        </div>

        <div class="form-row-2">
            <div class="form-field">
                <label for="res-resp">Responsable</label>
                <input id="res-resp" type="text" name="responsable" value="<?= View::e((string) $valeur('responsable')) ?>" placeholder="Ex : Pr. Fatou Diop" required>
                <?php foreach ($errors['responsable'] ?? [] as $erreur): ?>
                    <p class="field-error"><?= View::e($erreur) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="form-field">
                <label for="res-email">Email de confirmation</label>
                <input id="res-email" type="email" name="email" value="<?= View::e((string) $valeur('email')) ?>" placeholder="nom@gmail.com" <?= empty($isAdmin) ? 'readonly' : '' ?> required>
                <?php if (empty($isAdmin)): ?>
                    <small class="field-hint">Lié à votre compte connecté pour recevoir la confirmation.</small>
                <?php endif; ?>
                <?php foreach ($errors['email'] ?? [] as $erreur): ?>
                    <p class="field-error"><?= View::e($erreur) ?></p>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-field">
            <label for="res-motif">Motif de la réservation</label>
            <textarea id="res-motif" name="motif" placeholder="Ex : Cours magistral, soutenance de mémoire, réunion pédagogique…" required><?= View::e((string) $valeur('motif')) ?></textarea>
            <?php foreach ($errors['motif'] ?? [] as $erreur): ?>
                <p class="field-error"><?= View::e($erreur) ?></p>
            <?php endforeach; ?>
        </div>

        <div class="form-row-2">
            <div class="form-field">
                <label for="res-debut">Date et heure de début</label>
                <input id="res-debut" type="datetime-local" name="date_debut" value="<?= View::e($formatDateInput((string) $valeur('date_debut'))) ?>" required>
                <?php foreach ($errors['date_debut'] ?? [] as $erreur): ?>
                    <p class="field-error"><?= View::e($erreur) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="form-field">
                <label for="res-fin">Date et heure de fin</label>
                <input id="res-fin" type="datetime-local" name="date_fin" value="<?= View::e($formatDateInput((string) $valeur('date_fin'))) ?>" required>
                <?php foreach ($errors['date_fin'] ?? [] as $erreur): ?>
                    <p class="field-error"><?= View::e($erreur) ?></p>
                <?php endforeach; ?>
            </div>
        </div>

        <p id="duration-hint" class="duration-hint" aria-live="polite"></p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Confirmer la réservation</button>
            <a href="/reservations" class="btn btn-outline">Annuler</a>
        </div>
    </form>

    <aside class="preview-panel">
        <span class="section-eyebrow">Espace sélectionné</span>
        <article class="room-card" id="selected-room-card">
            <div class="room-media">
                <img id="res-preview-img" src="<?= View::e($initialSalle ? $initialSalle['image'] : '/assets/images/hero-campus.jpg') ?>" alt="Aperçu de la salle sélectionnée">
                <span id="res-preview-type" class="room-type-badge"><?= View::e($initialSalle ? $initialSalle['type'] : 'Sélectionnez une salle') ?></span>
            </div>
            <div class="room-body">
                <div class="room-meta-row">
                    <span id="res-preview-bat"><?= View::e($initialSalle ? $initialSalle['batiment'] : 'Campus') ?></span>
                    <span>•</span>
                    <span id="res-preview-cap"><?= $initialSalle ? $initialSalle['capacite'] . ' places' : '—' ?></span>
                </div>
                <h3 id="res-preview-nom" class="room-title"><?= View::e($initialSalle ? $initialSalle['nom'] : 'Aucune salle sélectionnée') ?></h3>
                <p id="res-preview-desc" class="room-desc"><?= View::e($initialSalle ? $initialSalle['description'] : 'Choisissez une salle dans la liste pour afficher sa photo, sa capacité et ses équipements.') ?></p>
                <div id="res-preview-eq" class="room-tags">
                    <?php if ($initialSalle): ?>
                        <?php foreach ($initialSalle['equipements'] as $eq): ?>
                            <span class="chip"><?= View::e($eq) ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </article>

        <div class="info-box card">
            <h4>Règles de réservation</h4>
            <ul>
                <li>Créneau dans le futur uniquement.</li>
                <li>Durée maximale de 4 heures par réservation.</li>
                <li>Détection automatique des chevauchements d’horaires.</li>
            </ul>
        </div>
    </aside>
</div>

<script>
(function () {
    const salles = <?= json_encode($sallesMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const select = document.getElementById('res-salle');
    const debutInput = document.getElementById('res-debut');
    const finInput = document.getElementById('res-fin');
    const hint = document.getElementById('duration-hint');

    function updateRoom() {
        const s = salles[select.value];
        if (!s) {
            document.getElementById('res-preview-img').src = '/assets/images/hero-campus.jpg';
            document.getElementById('res-preview-type').textContent = 'Sélectionnez une salle';
            document.getElementById('res-preview-bat').textContent = 'Campus';
            document.getElementById('res-preview-cap').textContent = '—';
            document.getElementById('res-preview-nom').textContent = 'Aucune salle sélectionnée';
            document.getElementById('res-preview-desc').textContent = 'Choisissez une salle dans la liste pour afficher sa photo, sa capacité et ses équipements.';
            document.getElementById('res-preview-eq').innerHTML = '';
            return;
        }
        document.getElementById('res-preview-img').src = s.image;
        document.getElementById('res-preview-type').textContent = s.type;
        document.getElementById('res-preview-bat').textContent = s.batiment;
        document.getElementById('res-preview-cap').textContent = s.capacite + ' places';
        document.getElementById('res-preview-nom').textContent = s.nom;
        document.getElementById('res-preview-desc').textContent = s.description;
        const eqBox = document.getElementById('res-preview-eq');
        eqBox.innerHTML = '';
        s.equipements.forEach(eq => {
            const span = document.createElement('span');
            span.className = 'chip';
            span.textContent = eq;
            eqBox.appendChild(span);
        });
    }

    function updateDuration() {
        if (!debutInput.value || !finInput.value) {
            hint.textContent = '';
            return;
        }
        const d1 = new Date(debutInput.value);
        const d2 = new Date(finInput.value);
        const mins = Math.round((d2 - d1) / 60000);
        if (mins <= 0) {
            hint.textContent = 'Attention : l’heure de fin doit être postérieure à l’heure de début.';
            hint.className = 'duration-hint is-warn';
        } else if (mins > 240) {
            hint.textContent = 'Durée sélectionnée : ' + Math.floor(mins / 60) + 'h' + String(mins % 60).padStart(2, '0') + ' (maximum autorisé : 4h00).';
            hint.className = 'duration-hint is-warn';
        } else {
            const h = Math.floor(mins / 60);
            const m = mins % 60;
            hint.textContent = 'Durée sélectionnée : ' + (h > 0 ? h + 'h' : '') + (m > 0 ? String(m).padStart(2, '0') + ' min' : '') + ' ✓';
            hint.className = 'duration-hint is-ok';
        }
    }

    select && select.addEventListener('change', updateRoom);
    debutInput && debutInput.addEventListener('change', updateDuration);
    finInput && finInput.addEventListener('change', updateDuration);
    updateDuration();
})();
</script>
