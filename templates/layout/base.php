<?php
/** @var string $title */
/** @var string $content */
use App\View\View;

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isHome = $uriPath === '/';
$isSalles = str_starts_with($uriPath, '/salles');
$isReservations = str_starts_with($uriPath, '/reservations');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="CampusSpace — Plateforme de gestion et réservation de salles universitaires et d’espaces partagés.">
    <title><?= View::e($title ?? 'Réservation de salles') ?> — CampusSpace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="3"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                        <path d="M9 16l2 2 4-4"></path>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>CampusSpace</strong>
                    <small>Réservation de salles</small>
                </span>
            </a>

            <button class="nav-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" onclick="document.body.classList.toggle('nav-open'); this.setAttribute('aria-expanded', document.body.classList.contains('nav-open'))">
                <span></span><span></span><span></span>
            </button>

            <nav class="site-nav" aria-label="Navigation principale">
                <a href="/" class="nav-link <?= $isHome ? 'active' : '' ?>">Accueil</a>
                <a href="/salles" class="nav-link <?= $isSalles ? 'active' : '' ?>">Salles</a>
                <a href="/reservations" class="nav-link <?= $isReservations ? 'active' : '' ?>">Réservations</a>
                <a href="/reservations/create" class="btn btn-primary btn-sm nav-cta">+ Réserver</a>
            </nav>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            <?php if (!empty($_SESSION['succes'])): ?>
                <div class="alert alert-success" role="status">
                    <span class="alert-icon" aria-hidden="true">✓</span>
                    <span><?= View::e($_SESSION['succes']) ?></span>
                </div>
                <?php unset($_SESSION['succes']); ?>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <strong>CampusSpace</strong> — Gestion &amp; réservation des salles universitaires.
            </div>
            <div class="footer-links">
                <a href="/salles">Catalogue des salles</a>
                <a href="/reservations">Planning des réservations</a>
                <a href="/reservations/create">Nouvelle réservation</a>
            </div>
        </div>
    </footer>
</body>
</html>
