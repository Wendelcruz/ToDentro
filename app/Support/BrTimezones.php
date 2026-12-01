<?php

namespace App\Support;

/**
 * Fuso horário de cada município brasileiro (sem horário de verão desde 2019).
 * O admin pode corrigir o fuso de qualquer cidade no painel.
 */
final class BrTimezones
{
    /** As 27 UFs. */
    public const STATES = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA',
        'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

    /** Fuso padrão por estado. */
    public const BY_STATE = [
        'AC' => 'America/Rio_Branco',   // UTC-5
        'AM' => 'America/Manaus',       // UTC-4 (oeste do estado: UTC-5, ver WEST_AMAZONAS)
        'RR' => 'America/Boa_Vista',    // UTC-4
        'RO' => 'America/Porto_Velho',  // UTC-4
        'MT' => 'America/Cuiaba',       // UTC-4
        'MS' => 'America/Campo_Grande', // UTC-4
        'PA' => 'America/Belem',
        'AP' => 'America/Belem',
        'TO' => 'America/Araguaina',
        'MA' => 'America/Fortaleza',
        'PI' => 'America/Fortaleza',
        'CE' => 'America/Fortaleza',
        'RN' => 'America/Fortaleza',
        'PB' => 'America/Fortaleza',
        'PE' => 'America/Recife',
        'AL' => 'America/Maceio',
        'SE' => 'America/Maceio',
        'BA' => 'America/Bahia',
    ];

    /**
     * Municípios do oeste do Amazonas em UTC-5 (Lei 12.876/2013; lista de observância
     * conforme Wikipedia "Time in Brazil", nov/2026 — fontes locais divergem em alguns nomes).
     */
    public const WEST_AMAZONAS = [
        'Amaturá', 'Atalaia do Norte', 'Benjamin Constant', 'Eirunepé', 'Envira', 'Guajará',
        'Ipixuna', 'Itamarati', 'Jutaí', 'São Paulo de Olivença', 'Tabatinga',
    ];

    public static function for(string $state, string $city): string
    {
        if ($state === 'PE' && $city === 'Fernando de Noronha') {
            return 'America/Noronha'; // UTC-2
        }
        if ($state === 'AM' && in_array($city, self::WEST_AMAZONAS, true)) {
            return 'America/Eirunepe'; // UTC-5
        }

        return self::BY_STATE[$state] ?? 'America/Sao_Paulo';
    }

    /** Lista para o admin escolher. */
    public const OPTIONS = [
        'America/Noronha' => 'UTC−2 · Fernando de Noronha',
        'America/Sao_Paulo' => 'UTC−3 · Brasília (padrão)',
        'America/Manaus' => 'UTC−4 · Amazonas, MT, MS, RO, RR',
        'America/Rio_Branco' => 'UTC−5 · Acre e oeste do Amazonas',
    ];
}
