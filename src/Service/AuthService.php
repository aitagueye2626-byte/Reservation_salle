<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;

final class AuthService
{
    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function user(): ?array
    {
        if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
            return null;
        }

        return $_SESSION['user'];
    }

    public function isAuthenticated(): bool
    {
        return $this->user() !== null;
    }

    public function isAdmin(): bool
    {
        $u = $this->user();

        return $u !== null && ($u['role'] ?? 'user') === 'admin';
    }

    public function login(string $email, string $password): ?User
    {
        $cleanEmail = mb_strtolower(trim($email));
        /** @var User|null $user */
        $user = User::query()->where('email', $cleanEmail)->first();

        if ($user === null || !password_verify($password, (string) $user->password_hash)) {
            return null;
        }

        $this->storeInSession($user);

        return $user;
    }

    /**
     * @return array{ok:bool,user?:User,error?:string}
     */
    public function register(string $nom, string $email, string $password): array
    {
        $cleanNom = trim($nom);
        $cleanEmail = mb_strtolower(trim($email));

        if (mb_strlen($cleanNom) < 2) {
            return ['ok' => false, 'error' => 'Le nom complet doit contenir au moins 2 caractères.'];
        }

        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Veuillez saisir une adresse e-mail valide.'];
        }

        if (mb_strlen($password) < 6) {
            return ['ok' => false, 'error' => 'Le mot de passe doit contenir au moins 6 caractères.'];
        }

        if (User::query()->where('email', $cleanEmail)->exists()) {
            return ['ok' => false, 'error' => 'Cette adresse e-mail possède déjà un compte.'];
        }

        $user = User::create([
            'nom' => $cleanNom,
            'email' => $cleanEmail,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
        ]);

        $this->storeInSession($user);

        return ['ok' => true, 'user' => $user];
    }

    public function logout(): void
    {
        unset($_SESSION['user']);
    }

    /** @return User[] */
    public function listerUtilisateurs(): array
    {
        return User::query()->orderByDesc('created_at')->get()->all();
    }

    public function changerRole(int $id, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            return false;
        }

        /** @var User|null $user */
        $user = User::find($id);
        if ($user === null) {
            return false;
        }

        $user->role = $role;
        $user->save();

        return true;
    }

    public function supprimerUtilisateur(int $id): bool
    {
        $current = $this->user();
        if ($current !== null && (int) $current['id'] === $id) {
            return false;
        }

        /** @var User|null $user */
        $user = User::find($id);
        if ($user === null) {
            return false;
        }

        return (bool) $user->delete();
    }

    private function storeInSession(User $user): void
    {
        $_SESSION['user'] = [
            'id' => (int) $user->id,
            'nom' => (string) $user->nom,
            'email' => (string) $user->email,
            'role' => (string) $user->role,
        ];
    }
}
