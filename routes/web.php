<?php

declare(strict_types=1);

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\ReservationController;
use App\Controller\SalleController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    // Public (accueil & consultation des salles disponibles)
    $r->addRoute('GET', '/', [SalleController::class, 'accueil']);
    $r->addRoute('GET', '/salles', [SalleController::class, 'index']);
    $r->addRoute('GET', '/salles/{id:\d+}', [SalleController::class, 'show']);
    $r->addRoute('GET', '/api/salles', [SalleController::class, 'apiIndex']);

    // Authentification
    $r->addRoute('GET', '/login', [AuthController::class, 'showLogin']);
    $r->addRoute('POST', '/login', [AuthController::class, 'login']);
    $r->addRoute('GET', '/register', [AuthController::class, 'showRegister']);
    $r->addRoute('POST', '/register', [AuthController::class, 'register']);
    $r->addRoute('POST', '/logout', [AuthController::class, 'logout']);

    // Gestion des salles (Admin uniquement)
    $r->addRoute('GET', '/salles/create', [SalleController::class, 'create']);
    $r->addRoute('POST', '/salles', [SalleController::class, 'store']);
    $r->addRoute('GET', '/salles/{id:\d+}/edit', [SalleController::class, 'edit']);
    $r->addRoute('POST', '/salles/{id:\d+}/edit', [SalleController::class, 'update']);

    // Réservations (Connexion requise)
    $r->addRoute('GET', '/reservations', [ReservationController::class, 'index']);
    $r->addRoute('GET', '/reservations/create', [ReservationController::class, 'create']);
    $r->addRoute('POST', '/reservations', [ReservationController::class, 'store']);
    $r->addRoute('GET', '/reservations/{id:\d+}', [ReservationController::class, 'show']);
    $r->addRoute('POST', '/reservations/{id:\d+}/cancel', [ReservationController::class, 'cancel']);

    // Administration (Admin uniquement)
    $r->addRoute('GET', '/admin', [AdminController::class, 'index']);
    $r->addRoute('POST', '/admin/reservations/{id:\d+}/status', [AdminController::class, 'updateReservationStatus']);
    $r->addRoute('POST', '/admin/reservations/{id:\d+}/delete', [AdminController::class, 'deleteReservation']);
    $r->addRoute('POST', '/admin/users/{id:\d+}/role', [AdminController::class, 'updateUserRole']);
    $r->addRoute('POST', '/admin/users/{id:\d+}/delete', [AdminController::class, 'deleteUser']);
};
