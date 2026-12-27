<?php

declare(strict_types=1);

namespace App\View;

use App\Model\Salle;

final class SallePresentation
{
    /** @var array<string, array{label: string, image: string, images: string[], description: string, equipements: string[]}> */
    private const TYPES = [
        'amphitheatre' => [
            'label' => 'Amphithéâtre',
            'image' => '/assets/images/amphitheatre-3.jpg',
            'images' => [
                '/assets/images/amphitheatre-3.jpg',
                '/assets/images/amphitheatre-2.jpg',
                '/assets/images/amphitheatre.jpg',
            ],
            'description' => 'Grand espace en gradins pensé pour les conférences, cours magistraux et soutenances.',
            'equipements' => ['Vidéoprojecteur HD', 'Sonorisation & micros', 'Wi-Fi haut débit', 'Climatisation'],
        ],
        'cours' => [
            'label' => 'Salle de cours',
            'image' => '/assets/images/cours-2.jpg',
            'images' => [
                '/assets/images/cours-2.jpg',
                '/assets/images/cours.jpg',
                '/assets/images/campus-2.jpg',
            ],
            'description' => 'Salle lumineuse et modulable adaptée aux travaux dirigés, séminaires et formations.',
            'equipements' => ['Tableau blanc', 'Vidéoprojecteur', 'Wi-Fi Campus', 'Prises secteur'],
        ],
        'informatique' => [
            'label' => 'Salle informatique',
            'image' => '/assets/images/informatique-3.jpg',
            'images' => [
                '/assets/images/informatique-3.jpg',
                '/assets/images/informatique-2.jpg',
                '/assets/images/informatique.jpg',
            ],
            'description' => 'Espace équipé de postes de travail connectés pour les TP, ateliers code et examens.',
            'equipements' => ['Postes PC équipés', 'Réseau fibre', 'Écran principal', 'Climatisation'],
        ],
        'laboratoire' => [
            'label' => 'Laboratoire',
            'image' => '/assets/images/laboratoire-3.jpg',
            'images' => [
                '/assets/images/laboratoire-3.jpg',
                '/assets/images/laboratoire-2.jpg',
                '/assets/images/laboratoire.jpg',
            ],
            'description' => 'Laboratoire scientifique sécurisé avec paillasses équipées pour les travaux pratiques.',
            'equipements' => ['Paillasses équipées', 'Hotte & sécurité', 'Point d’eau', 'Éclairage normé'],
        ],
        'reunion' => [
            'label' => 'Salle de réunion',
            'image' => '/assets/images/reunion-3.jpg',
            'images' => [
                '/assets/images/reunion-3.jpg',
                '/assets/images/reunion-2.jpg',
                '/assets/images/reunion.jpg',
            ],
            'description' => 'Espace collaboratif vitré idéal pour les comités, réunions d’équipe et visioconférences.',
            'equipements' => ['Écran 4K / HDMI', 'Visioconférence', 'Table collaborative', 'Wi-Fi haut débit'],
        ],
    ];

    public static function imageForSalle(?Salle $salle): string
    {
        if ($salle === null) {
            return '/assets/images/cours-2.jpg';
        }

        return self::image(
            $salle->type,
            $salle->id !== null ? (int) $salle->id : null,
            $salle->nom
        );
    }

    public static function image(?string $type, ?int $salleId = null, ?string $salleNom = null): string
    {
        $resolvedType = self::resolveVisualType($type, $salleNom);
        $gallery = self::TYPES[$resolvedType]['images'] ?? self::TYPES['cours']['images'];

        if ($salleId !== null && $salleId > 0) {
            $index = ($salleId - 1) % count($gallery);

            return $gallery[$index];
        }

        if ($salleNom !== null && trim($salleNom) !== '') {
            $index = abs(crc32(mb_strtolower(trim($salleNom)))) % count($gallery);

            return $gallery[$index];
        }

        return $gallery[0];
    }

    private static function resolveVisualType(?string $type, ?string $salleNom = null): string
    {
        if ($salleNom !== null && trim($salleNom) !== '') {
            $nom = self::normalize($salleNom);

            if (str_contains($nom, 'amphi') || str_contains($nom, 'auditorium') || str_contains($nom, 'conference')) {
                return 'amphitheatre';
            }
            if (str_contains($nom, 'labo') || str_contains($nom, 'chimie') || str_contains($nom, 'physique') || str_contains($nom, 'biolog')) {
                return 'laboratoire';
            }
            if (str_contains($nom, 'info') || str_contains($nom, 'pc') || str_contains($nom, 'ordi') || str_contains($nom, 'cyber') || str_contains($nom, 'reseau')) {
                return 'informatique';
            }
            if (str_contains($nom, 'reunion') || str_contains($nom, 'conseil') || str_contains($nom, 'comite') || str_contains($nom, 'meeting')) {
                return 'reunion';
            }
        }

        $key = self::normalize((string) ($type ?? ''));

        return isset(self::TYPES[$key]) ? $key : 'cours';
    }

    private static function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return strtr($value, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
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

    /** @return array<string, array{label: string, image: string, images: string[], description: string, equipements: string[]}> */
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
