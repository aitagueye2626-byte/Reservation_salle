<?php

declare(strict_types=1);

namespace App\View;

final class SallePresentation
{
    /** @var array<string, array{label: string, image: string, description: string, equipements: string[]}> */
    private const TYPES = [
        'amphitheatre' => [
            'label' => 'Amphithéâtre',
            'image' => '/assets/images/amphitheatre.jpg',
            'description' => 'Grand espace en gradins pensé pour les conférences, cours magistraux et soutenances.',
            'equipements' => ['Vidéoprojecteur HD', 'Sonorisation & micros', 'Wi-Fi haut débit', 'Climatisation'],
        ],
        'cours' => [
            'label' => 'Salle de cours',
            'image' => '/assets/images/cours.jpg',
            'description' => 'Salle lumineuse et modulable adaptée aux travaux dirigés, séminaires et formations.',
            'equipements' => ['Tableau blanc', 'Vidéoprojecteur', 'Wi-Fi Campus', 'Prises secteur'],
        ],
        'informatique' => [
            'label' => 'Salle informatique',
            'image' => '/assets/images/informatique.jpg',
            'description' => 'Espace équipé de postes de travail connectés pour les TP, ateliers code et examens.',
            'equipements' => ['Postes PC équipés', 'Réseau fibre', 'Écran principal', 'Climatisation'],
        ],
        'laboratoire' => [
            'label' => 'Laboratoire',
            'image' => '/assets/images/laboratoire.jpg',
            'description' => 'Laboratoire scientifique sécurisé avec paillasses équipées pour les travaux pratiques.',
            'equipements' => ['Paillasses équipées', 'Hotte & sécurité', 'Point d’eau', 'Éclairage normé'],
        ],
        'reunion' => [
            'label' => 'Salle de réunion',
            'image' => '/assets/images/reunion.jpg',
            'description' => 'Espace collaboratif vitré idéal pour les comités, réunions d’équipe et visioconférences.',
            'equipements' => ['Écran 4K / HDMI', 'Visioconférence', 'Table collaborative', 'Wi-Fi haut débit'],
        ],
    ];

    public static function image(?string $type): string
    {
        return self::TYPES[$type ?? '']['image'] ?? '/assets/images/cours.jpg';
    }

    public static function label(?string $type): string
    {
        return self::TYPES[$type ?? '']['label'] ?? ucfirst((string) ($type ?? 'Espace'));
    }

    public static function description(?string $type): string
    {
        return self::TYPES[$type ?? '']['description']
            ?? 'Espace équipé disponible à la réservation sur le campus.';
    }

    /** @return string[] */
    public static function equipements(?string $type): array
    {
        return self::TYPES[$type ?? '']['equipements']
            ?? ['Wi-Fi Campus', 'Éclairage naturel', 'Mobilier ergonomique'];
    }

    /** @return array<string, array{label: string, image: string, description: string, equipements: string[]}> */
    public static function allTypes(): array
    {
        return self::TYPES;
    }

    public static function formatDuree(\DateTimeInterface $debut, \DateTimeInterface $fin): string
    {
        $diff = $debut->diff($fin);
        $heures = ($diff->days * 24) + $diff->h;
        $minutes = $diff->i;

        if ($heures > 0 && $minutes > 0) {
            return sprintf('%dh %02d', $heures, $minutes);
        }

        if ($heures > 0) {
            return sprintf('%dh', $heures);
        }

        return sprintf('%d min', $minutes);
    }
}
