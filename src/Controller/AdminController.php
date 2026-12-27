<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Reservation;
use App\Service\AuthService;
use App\Service\MailService;
use App\Service\ReservationQueryService;
use App\Service\SalleService;
use App\View\View;

final class AdminController
{
    public function __construct(
        private AuthService $auth,
        private SalleService $salleService,
        private ReservationQueryService $reservationQueryService,
        private MailService $mailService,
        private View $view,
    ) {
    }

    private function requireAdmin(): void
    {
        if (!$this->auth->isAuthenticated()) {
            $_SESSION['alerte'] = 'Veuillez vous connecter avec un compte administrateur.';
            header('Location: /login?redirect=/admin');
            exit;
        }

        if (!$this->auth->isAdmin()) {
            $_SESSION['alerte'] = 'Accès réservé à l’administrateur.';
            header('Location: /');
            exit;
        }
    }

    public function index(): string
    {
        $this->requireAdmin();

        $tab = (string) ($_GET['tab'] ?? 'reservations');
        if (!in_array($tab, ['reservations', 'salles', 'utilisateurs'], true)) {
            $tab = 'reservations';
        }

        $salles = $this->salleService->lister();
        $reservations = $this->reservationQueryService->lister();
        usort($reservations, static fn ($a, $b): int => $b->date_debut <=> $a->date_debut);

        $utilisateurs = $this->auth->listerUtilisateurs();

        $statutFiltre = trim((string) ($_GET['statut'] ?? ''));
        $recherche = trim((string) ($_GET['q'] ?? ''));

        $reservationsFiltrees = array_values(array_filter(
            $reservations,
            static function ($r) use ($statutFiltre, $recherche): bool {
                if ($statutFiltre !== '' && $r->statut !== $statutFiltre) {
                    return false;
                }
                if ($recherche !== '') {
                    $cible = mb_strtolower(($r->responsable ?? '') . ' ' . ($r->email ?? '') . ' ' . ($r->motif ?? '') . ' ' . ($r->salle->nom ?? ''));
                    if (!str_contains($cible, mb_strtolower($recherche))) {
                        return false;
                    }
                }

                return true;
            }
        ));

        $confirmees = count(array_filter($reservations, static fn ($r): bool => $r->statut === 'confirmée'));
        $annulees = count($reservations) - $confirmees;
        $sallesActives = count(array_filter($salles, static fn ($s): bool => (bool) $s->active));

        return $this->view->render('layout/base', [
            'title' => 'Administration',
            'content' => $this->view->render('admin/index', [
                'tab' => $tab,
                'salles' => $salles,
                'reservations' => $reservationsFiltrees,
                'utilisateurs' => $utilisateurs,
                'currentUser' => $this->auth->user(),
                'filtres' => ['statut' => $statutFiltre, 'q' => $recherche],
                'stats' => [
                    'totalSalles' => count($salles),
                    'sallesActives' => $sallesActives,
                    'totalReservations' => count($reservations),
                    'confirmees' => $confirmees,
                    'annulees' => $annulees,
                    'totalUsers' => count($utilisateurs),
                ],
            ]),
        ]);
    }

    public function updateReservationStatus(int $id, array $data): string
    {
        $this->requireAdmin();

        $statut = trim((string) ($data['statut'] ?? ''));
        if (!in_array($statut, ['confirmée', 'annulée'], true)) {
            header('Location: /admin?tab=reservations');
            exit;
        }

        /** @var Reservation|null $reservation */
        $reservation = Reservation::with('salle')->find($id);
        if ($reservation !== null) {
            $ancien = $reservation->statut;
            $reservation->statut = $statut;
            $reservation->save();

            if ($ancien !== $statut) {
                if ($statut === 'annulée') {
                    $this->mailService->envoyerAnnulationReservation($reservation);
                } else {
                    $this->mailService->envoyerConfirmationReservation($reservation);
                }
            }

            $_SESSION['succes'] = sprintf('Réservation #%d mise à jour : %s.', $id, $statut);
        }

        header('Location: /admin?tab=reservations');
        exit;
    }

    public function deleteReservation(int $id): string
    {
        $this->requireAdmin();

        /** @var Reservation|null $reservation */
        $reservation = Reservation::find($id);
        if ($reservation !== null) {
            $reservation->delete();
            $_SESSION['succes'] = sprintf('Réservation #%d supprimée définitivement.', $id);
        }

        header('Location: /admin?tab=reservations');
        exit;
    }

    public function updateUserRole(int $id, array $data): string
    {
        $this->requireAdmin();

        $role = trim((string) ($data['role'] ?? 'user'));
        if ($this->auth->changerRole($id, $role)) {
            $_SESSION['succes'] = sprintf('Rôle de l’utilisateur #%d mis à jour (%s).', $id, $role);
        }

        header('Location: /admin?tab=utilisateurs');
        exit;
    }

    public function deleteUser(int $id): string
    {
        $this->requireAdmin();

        if ($this->auth->supprimerUtilisateur($id)) {
            $_SESSION['succes'] = sprintf('Compte utilisateur #%d supprimé.', $id);
        } else {
            $_SESSION['alerte'] = 'Impossible de supprimer votre propre compte administrateur.';
        }

        header('Location: /admin?tab=utilisateurs');
        exit;
    }
}
