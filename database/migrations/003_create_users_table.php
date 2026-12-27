<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

return function (Capsule $capsule): void {
    $schema = $capsule->schema();

    if (!$schema->hasTable('users')) {
        $schema->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nom', 120);
            $table->string('email', 160)->unique();
            $table->string('password_hash', 255);
            $table->string('role', 20)->default('user');
            $table->timestamps();
        });
    }

    // Créer les comptes initiaux (Admin + Utilisateur démo) de façon idempotente
    $now = date('Y-m-d H:i:s');
    $comptes = [
        [
            'nom' => 'Aïta Gueye (Admin)',
            'email' => 'aitagueye2626@gmail.com',
            'password_hash' => password_hash('Admin123!', PASSWORD_DEFAULT),
            'role' => 'admin',
        ],
        [
            'nom' => 'Utilisateur Démo',
            'email' => 'exemple@gmail.com',
            'password_hash' => password_hash('123456', PASSWORD_DEFAULT),
            'role' => 'user',
        ],
    ];

    foreach ($comptes as $compte) {
        $existe = $capsule->table('users')->where('email', $compte['email'])->exists();
        if (!$existe) {
            $capsule->table('users')->insert([
                'nom' => $compte['nom'],
                'email' => $compte['email'],
                'password_hash' => $compte['password_hash'],
                'role' => $compte['role'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
