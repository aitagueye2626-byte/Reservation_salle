<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreerReservationDTOBuilder;
use App\Exception\ReservationIntrouvableException;
use App\Exception\SalleIndisponibleException;
use App\Service\AnnulerReservationService;
use App\Service\AuthService;
use App\Service\CreerReservationService;
use App\Service\MailService;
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
        private AuthService $auth,
        private MailService $mailService,
        private View $view,
    ) {
    }

    private function requireAuth(string $redirect = '/reservations'): array
    {
        $user = $this->auth->user();
        if ($user === null) {
            $_SESSION['alerte'] = 'Veuillez vous connecter ou créer un compte pour réserver une salle et consulter vos réservations.';
            header('Location: /login?redirect=' . urlencode($redirect));
            exit;
        }

        return $user;
    }

    public function index(?int $salleId = null): string
    {
        $user = $this->requireAuth('/reservations');
        $isAdmin = $this->auth->isAdmin();

        $reservations = $this->reservationQueryService->lister($salleId);

        // Un utilisateur standard ne voit que ses propres réservations
        if (!$isAdmin) {
            $reservations = array_values(array_filter(
                $reservations,
                static fn ($r): bool => mb_strtolower((string) $r->email) === mb_strtolower((string) $user['email'])
            ));
        }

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
            'title' => $isAdmin ? 'Toutes les réservations' : 'Mes réservations',
            'content' => $this->view->render('reservation/index', [
                'reservations' => $filtrees,
                'salles' => $this->salleService->lister(),
                'salleId' => $salleId,
                'isAdmin' => $isAdmin,
                'user' => $user,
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
        $user = $this->requireAuth('/reservations/' . $id);
        $reservation = $this->reservationQueryService->trouver($id);

        if ($reservation === null) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        if (!$this->auth->isAdmin() && mb_strtolower((string) $reservation->email) !== mb_strtolower((string) $user['email'])) {
            $_SESSION['alerte'] = 'Vous ne pouvez consulter que vos propres réservations.';
            header('Location: /reservations');
            exit;
        }

        $emailStatus = $_SESSION['last_email_status'] ?? null;
        unset($_SESSION['last_email_status']);

        return $this->view->render('layout/base', [
            'title' => 'Réservation #' . $id,
            'content' => $this->view->render('reservation/show', [
                'reservation' => $reservation,
                'emailStatus' => $emailStatus,
                'isAdmin' => $this->auth->isAdmin(),
            ]),
        ]);
    }

    public function create(): string
    {
        $salleParam = !empty($_GET['salle_id']) ? '?salle_id=' . (int) $_GET['salle_id'] : '';
        $user = $this->requireAuth('/reservations/create' . $salleParam);

        $old = [
            'responsable' => $user['nom'],
            'email' => $user['email'],
        ];
        if (!empty($_GET['salle_id'])) {
            $old['salle_id'] = (int) $_GET['salle_id'];
        }

        return $this->view->render('layout/base', [
            'title' => 'Nouvelle réservation',
            'content' => $this->view->render('reservation/form', [
                'salles' => $this->salleService->lister(),
                'errors' => [],
                'old' => $old,
                'user' => $user,
                'isAdmin' => $this->auth->isAdmin(),
            ]),
        ]);
    }

    public function store(array $data): string
    {
        $user = $this->requireAuth('/reservations/create');

        // Un utilisateur standard réserve toujours sous son propre compte (email lié à son espace)
        if (!$this->auth->isAdmin()) {
            $data['email'] = $user['email'];
            if (empty(trim((string) ($data['responsable'] ?? '')))) {
                $data['responsable'] = $user['nom'];
            }
        }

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
                    'user' => $user,
                    'isAdmin' => $this->auth->isAdmin(),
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
                    'user' => $user,
                    'isAdmin' => $this->auth->isAdmin(),
                ]),
            ]);
        }

        // Envoi de l'e-mail de confirmation
        $reservation->load('salle');
        $emailResult = $this->mailService->envoyerConfirmationReservation($reservation);
        $_SESSION['last_email_status'] = $emailResult;

        $_SESSION['succes'] = $emailResult['sent']
            ? sprintf('Réservation #%d confirmée ! Un e-mail de confirmation a été envoyé à %s.', $reservation->id, $reservation->email)
            : sprintf('Réservation #%d confirmée avec succès.', $reservation->id);

        header('Location: /reservations/' . $reservation->id);
        exit;
    }

    public function cancel(int $id): string
    {
        $user = $this->requireAuth('/reservations');
        $reservation = $this->reservationQueryService->trouver($id);

        if ($reservation === null) {
            http_response_code(404);

            return $this->view->render('layout/base', [
                'title' => 'Introuvable',
                'content' => $this->view->render('error/404'),
            ]);
        }

        if (!$this->auth->isAdmin() && mb_strtolower((string) $reservation->email) !== mb_strtolower((string) $user['email'])) {
            $_SESSION['alerte'] = 'Vous ne pouvez annuler que vos propres réservations.';
            header('Location: /reservations');
            exit;
        }

        try {
            $this->annulerReservationService->executer($id);
            $this->mailService->envoyerAnnulationReservation($reservation);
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
