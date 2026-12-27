<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\View\View;

final class AuthController
{
    public function __construct(
        private AuthService $auth,
        private View $view,
    ) {
    }

    public function showLogin(): string
    {
        if ($this->auth->isAuthenticated()) {
            header('Location: ' . ($this->auth->isAdmin() ? '/admin' : '/reservations'));
            exit;
        }

        return $this->view->render('layout/base', [
            'title' => 'Connexion',
            'content' => $this->view->render('auth/login', [
                'error' => null,
                'old' => [],
                'redirect' => (string) ($_GET['redirect'] ?? ''),
            ]),
        ]);
    }

    public function login(array $data): string
    {
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $redirect = trim((string) ($data['redirect'] ?? ''));

        if ($email === '' || $password === '') {
            return $this->view->render('layout/base', [
                'title' => 'Connexion',
                'content' => $this->view->render('auth/login', [
                    'error' => 'Veuillez saisir votre adresse e-mail et votre mot de passe.',
                    'old' => ['email' => $email],
                    'redirect' => $redirect,
                ]),
            ]);
        }

        $user = $this->auth->login($email, $password);

        if ($user === null) {
            return $this->view->render('layout/base', [
                'title' => 'Connexion',
                'content' => $this->view->render('auth/login', [
                    'error' => 'Identifiants incorrects. Vérifiez votre e-mail ou votre mot de passe.',
                    'old' => ['email' => $email],
                    'redirect' => $redirect,
                ]),
            ]);
        }

        $_SESSION['succes'] = sprintf('Bienvenue, %s !', $user->nom);

        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            header('Location: ' . $redirect);
            exit;
        }

        header('Location: ' . ($user->isAdmin() ? '/admin' : '/reservations'));
        exit;
    }

    public function showRegister(): string
    {
        if ($this->auth->isAuthenticated()) {
            header('Location: /reservations');
            exit;
        }

        return $this->view->render('layout/base', [
            'title' => 'Créer un compte',
            'content' => $this->view->render('auth/register', [
                'error' => null,
                'old' => [],
                'redirect' => (string) ($_GET['redirect'] ?? ''),
            ]),
        ]);
    }

    public function register(array $data): string
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $confirm = (string) ($data['password_confirm'] ?? '');
        $redirect = trim((string) ($data['redirect'] ?? ''));

        if ($password !== $confirm) {
            return $this->view->render('layout/base', [
                'title' => 'Créer un compte',
                'content' => $this->view->render('auth/register', [
                    'error' => 'Les deux mots de passe ne correspondent pas.',
                    'old' => ['nom' => $nom, 'email' => $email],
                    'redirect' => $redirect,
                ]),
            ]);
        }

        $res = $this->auth->register($nom, $email, $password);

        if (!$res['ok']) {
            return $this->view->render('layout/base', [
                'title' => 'Créer un compte',
                'content' => $this->view->render('auth/register', [
                    'error' => $res['error'] ?? 'Impossible de créer le compte.',
                    'old' => ['nom' => $nom, 'email' => $email],
                    'redirect' => $redirect,
                ]),
            ]);
        }

        $_SESSION['succes'] = 'Compte créé avec succès ! Vous pouvez maintenant réserver une salle.';

        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            header('Location: ' . $redirect);
            exit;
        }

        header('Location: /reservations/create');
        exit;
    }

    public function logout(): string
    {
        $this->auth->logout();
        $_SESSION['succes'] = 'Vous avez été déconnecté.';
        header('Location: /');
        exit;
    }
}
