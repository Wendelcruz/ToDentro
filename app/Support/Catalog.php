<?php

namespace App\Support;

/** Constantes de negócio compartilhadas com o front-end. */
final class Catalog
{
    public const ROLES = [
        'admin' => 'Administrador',
        'producer' => 'Produtor',
        'staff' => 'Equipe de portaria',
        'participant' => 'Participante',
    ];

    /** Tipos fixos da área +18 */
    public const ADULT_KINDS = [
        'casal' => ['label' => 'Casal', 'color' => '#8B5CF6', 'people' => 2],
        'solteiro' => ['label' => 'Solteiro', 'color' => '#3B82F6', 'people' => 1],
        'solteira' => ['label' => 'Solteira', 'color' => '#EC4899', 'people' => 1],
    ];

    /** Paleta dos ingressos livres da área geral */
    public const GENERAL_COLORS = [
        '#F5C451' => 'Dourado',
        '#10B981' => 'Verde',
        '#06B6D4' => 'Turquesa',
        '#F97316' => 'Laranja',
        '#EF4444' => 'Vermelho',
        '#A3A3A3' => 'Prata',
    ];

    public const AGE_RATINGS = [0 => 'Livre', 10 => '10+', 12 => '12+', 14 => '14+', 16 => '16+', 18 => '18+'];

    public static function forFrontend(): array
    {
        return [
            'roles' => self::ROLES,
            'adultKinds' => self::ADULT_KINDS,
            'generalColors' => self::GENERAL_COLORS,
            'ageRatings' => self::AGE_RATINGS,
        ];
    }
}
