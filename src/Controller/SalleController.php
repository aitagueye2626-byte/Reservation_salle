<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ReservationQueryService;
use App\Service\SalleService;
use App\Validation\SalleValidator;
use App\View\View;

final class SalleController
{
    public function __construct(
        private SalleService $salleService,
        private ReservationQueryService $reservationQueryService,
        private SalleValidator $validator,
        private View $view,
    ) {
    }

    public function accueil(): string
    {
        $salles = $this->salleService->lister();
        $reservations = $this->reservationQueryService->lister();

        $sallesActives = array_values(array_filter(
            $salles,
            static fn ($salle): bool => (bool) $salle->active
        ));

        $capaciteTotale = array_reduce(
            $sallesActives,
            static fn (int $carry, $salle): int => $carry + (int) $salle->capacite,
            0
        );

        $reservationsConfirmees = array_values(array_filter(
            $reservations,
            static fn ($reservation): bool => $reservation->statut === 'confirmée'
        ));

        usort(
            $reservationsConfirmees,
            static fn ($a, $b): int => $a->date_debut <=> $b->date_debut
        );

        return $this->view->render('layout/base', [
            'title' => 'Accueil',
            'content' => $this->view->render('accueil', [
                'salles' => $salles,
                'sallesVedettes' => array_slice($sallesActives ?: $salles, 0, 6),
                'prochainesReservations' => array_slice($reservationsConfirmees, 0, 4),
                'stats' => [
                    'totalSalles' => count($salles),
                    'sallesActives' => count($sallesActives),
                    'capaciteTotale' => $capaciteTotale,
                    'reservationsConfirmees' => count($reservationsConfirmees),
                ],
            ]),
        ]);
    }

    public function index(): string
    {
        $toutesLesSalles = $this->salleService->lister();
        $recherche = trim((string) ($_GET['q'] ?? ''));
        $typeFiltre = trim((string) ($_GET['type'] ?? ''));
        $statutFiltre = trim((string) ($_GET['statut'] ?? ''));
        $capaciteMin = isset($_GET['capacite_min']) && $_GET['capacite_min'] !== ''
            ? max(0, (int) $_GET['capacite_min'])
            : null;

        $sallesFiltrees = array_values(array_filter(
            $toutesLesSalles,
            static function ($salle) use ($recherche, $typeFiltre, $statutFiltre, $capaciteMin): bool {
                if ($recherche !== '') {
                    $cible = mb_strtolower($salle->nom . ' ' . $salle->batiment . ' ' . $salle->type);
                    if (!str_contains($cible, mb_strtolower($recherche))) {
                        return false;
                    }
                }

                if ($typeFiltre !== '' && $salle->type !== $typeFiltre) {
                    return false;
                }

                if ($statutFiltre === 'active' && !$salle->active) {
                    return false;
                }

                if ($statutFiltre === 'inactive' && $salle->active) {
                    return false;
                }

                if ($capaciteMin !== null && (int) $salle->capacite < $capaciteMin) {
                    return false;
                }

                return true;
            }
        ));

        return $this->view->render('layout/base', [
            'title' => 'Catalogue des salles',
            'content' => $this->view->render('salle/index', [
                'salles' => $sallesFiltrees,
                'totalSalles' => count($toutesLesSalles),
                'filtres' => [
                    'q' => $recherche,
                    'type' => $typeFiltre,
                    'statut' => $statutFiltre,
                    'capacite_min' => $capaciteMin,
                ],
            ]),
        ]);
    }

    public function show(int $id): string
    {
        $salle = $this->salleService->trouver($id);

        if ($salle === null) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        $reservations = $this->reservationQueryService->lister($id);
        usort($reservations, static fn ($a, $b): int => $b->date_debut <=> $a->date_debut);

        return $this->view->render('layout/base', [
            'title' => $salle->nom,
            'content' => $this->view->render('salle/show', [
                'salle' => $salle,
                'reservations' => $reservations,
            ]),
        ]);
    }

    public function create(): string
    {
        return $this->view->render('layout/base', [
            'title' => 'Ajouter une salle',
            'content' => $this->view->render('salle/form', ['salle' => null, 'errors' => [], 'old' => []]),
        ]);
    }

    public function store(array $data): string
    {
        $resultat = $this->validator->validate($data);

        if (!$resultat->isValid()) {
            return $this->view->render('layout/base', [
                'title' => 'Ajouter une salle',
                'content' => $this->view->render('salle/form', [
                    'salle' => null,
                    'errors' => $resultat->errors(),
                    'old' => $data,
                ]),
            ]);
        }

        $salle = $this->salleService->creer($resultat->data());
        $_SESSION['succes'] = sprintf('La salle « %s » a bien été ajoutée au catalogue.', $salle->nom);

        header('Location: /salles/' . $salle->id);
        exit;
    }

    public function edit(int $id): string
    {
        $salle = $this->salleService->trouver($id);

        if ($salle === null) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        return $this->view->render('layout/base', [
            'title' => 'Modifier ' . $salle->nom,
            'content' => $this->view->render('salle/form', ['salle' => $salle, 'errors' => [], 'old' => []]),
        ]);
    }

    public function update(int $id, array $data): string
    {
        $salle = $this->salleService->trouver($id);

        if ($salle === null) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        $resultat = $this->validator->validate($data);

        if (!$resultat->isValid()) {
            return $this->view->render('layout/base', [
                'title' => 'Modifier ' . $salle->nom,
                'content' => $this->view->render('salle/form', [
                    'salle' => $salle,
                    'errors' => $resultat->errors(),
                    'old' => $data,
                ]),
            ]);
        }

        $this->salleService->modifier($salle, $resultat->data());
        $_SESSION['succes'] = sprintf('Les informations de « %s » ont été mises à jour.', $salle->nom);

        header('Location: /salles/' . $id);
        exit;
    }

    public function apiIndex(): string
    {
        $salles = $this->salleService->lister();

        $donnees = array_map(
            static fn ($salle) => [
                'id' => $salle->id,
                'nom' => $salle->nom,
                'batiment' => $salle->batiment,
                'capacite' => $salle->capacite,
                'type' => $salle->type,
                'active' => $salle->active,
            ],
            $salles
        );

        return $this->view->json($donnees);
    }
}
