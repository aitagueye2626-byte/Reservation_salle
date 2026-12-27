<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreerReservationDTOBuilder;
use App\Exception\ReservationIntrouvableException;
use App\Exception\SalleIndisponibleException;
use App\Service\AnnulerReservationService;
use App\Service\CreerReservationService;
use App\Service\ReservationQueryService;
use App\Service\SalleService;
use App\Validation\ReservationValidator;
use App\View\View;

final class ReservationController
{
    public function __construct(
        private ReservationQueryService $reservationQueryService,
        private SalleService $salleService,
        private ReservationValidator $validator,
        private CreerReservationService $creerReservationService,
        private AnnulerReservationService $annulerReservationService,
        private View $view,
    ) {
    }

    public function index(?int $salleId = null): string
    {
        $reservations = $this->reservationQueryService->lister($salleId);
        $statutFiltre = trim((string) ($_GET['statut'] ?? ''));
        $recherche = trim((string) ($_GET['q'] ?? ''));

        $total = count($reservations);
        $confirmees = count(array_filter(
            $reservations,
            static fn ($r): bool => $r->statut === 'confirmée'
        ));
        $annulees = $total - $confirmees;

        $filtrees = array_values(array_filter(
            $reservations,
            static function ($r) use ($statutFiltre, $recherche): bool {
                if ($statutFiltre !== '' && $r->statut !== $statutFiltre) {
                    return false;
                }

                if ($recherche !== '') {
                    $cible = mb_strtolower(
                        ($r->responsable ?? '') . ' ' . ($r->email ?? '') . ' ' . ($r->motif ?? '') . ' ' . ($r->salle->nom ?? '')
                    );
                    if (!str_contains($cible, mb_strtolower($recherche))) {
                        return false;
                    }
                }

                return true;
            }
        ));

        usort($filtrees, static fn ($a, $b): int => $b->date_debut <=> $a->date_debut);

        return $this->view->render('layout/base', [
            'title' => 'Réservations',
            'content' => $this->view->render('reservation/index', [
                'reservations' => $filtrees,
                'salles' => $this->salleService->lister(),
                'salleId' => $salleId,
                'filtres' => [
                    'statut' => $statutFiltre,
                    'q' => $recherche,
                ],
                'stats' => [
                    'total' => $total,
                    'confirmees' => $confirmees,
                    'annulees' => $annulees,
                ],
            ]),
        ]);
    }

    public function show(int $id): string
    {
        $reservation = $this->reservationQueryService->trouver($id);

        if ($reservation === null) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        return $this->view->render('layout/base', [
            'title' => 'Réservation #' . $id,
            'content' => $this->view->render('reservation/show', ['reservation' => $reservation]),
        ]);
    }

    public function create(): string
    {
        $old = [];
        if (!empty($_GET['salle_id'])) {
            $old['salle_id'] = (int) $_GET['salle_id'];
        }

        return $this->view->render('layout/base', [
            'title' => 'Nouvelle réservation',
            'content' => $this->view->render('reservation/form', [
                'salles' => $this->salleService->lister(),
                'errors' => [],
                'old' => $old,
            ]),
        ]);
    }

    public function store(array $data): string
    {
        $old = $data;

        foreach (['date_debut', 'date_fin'] as $champ) {
            if (!empty($data[$champ])) {
                $data[$champ] = str_replace('T', ' ', (string) $data[$champ]);

                if (strlen($data[$champ]) === 16) {
                    $data[$champ] .= ':00';
                }
            }
        }

        $resultat = $this->validator->validate($data);

        if (!$resultat->isValid()) {
            return $this->view->render('layout/base', [
                'title' => 'Nouvelle réservation',
                'content' => $this->view->render('reservation/form', [
                    'salles' => $this->salleService->lister(),
                    'errors' => $resultat->errors(),
                    'old' => $old,
                ]),
            ]);
        }

        $dto = CreerReservationDTOBuilder::fromArray($resultat->data());

        try {
            $reservation = $this->creerReservationService->executer($dto);
        } catch (SalleIndisponibleException $e) {
            return $this->view->render('layout/base', [
                'title' => 'Nouvelle réservation',
                'content' => $this->view->render('reservation/form', [
                    'salles' => $this->salleService->lister(),
                    'errors' => ['general' => [$e->getMessage()]],
                    'old' => $old,
                ]),
            ]);
        }

        $_SESSION['succes'] = sprintf('Réservation #%d confirmée avec succès.', $reservation->id);

        header('Location: /reservations/' . $reservation->id);
        exit;
    }

    public function cancel(int $id): string
    {
        try {
            $this->annulerReservationService->executer($id);
        } catch (ReservationIntrouvableException) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        $_SESSION['succes'] = sprintf('La réservation #%d a été annulée.', $id);

        header('Location: /reservations');
        exit;
    }
}
