<?php

namespace App\Support;

/** Utilitários brasileiros: CPF, dinheiro, códigos. */
final class Br
{
    public static function digits(?string $v): string
    {
        return preg_replace('/\D+/', '', (string) $v);
    }

    public static function validCpf(?string $cpf): bool
    {
        $cpf = self::digits($cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $d = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $d) {
                return false;
            }
        }

        return true;
    }

    public static function formatCpf(?string $cpf): string
    {
        if (! $cpf || strlen($cpf) !== 11) {
            return (string) $cpf;
        }

        return substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9);
    }

    public static function maskCpf(?string $cpf): string
    {
        if (! $cpf || strlen($cpf) !== 11) {
            return '';
        }

        return '***.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-**';
    }

    /** "31998765432" -> "(31) 99876-5432" */
    public static function maskPhone(?string $v): string
    {
        $d = self::digits($v);
        if (strlen($d) === 11) {
            return '('.substr($d, 0, 2).') '.substr($d, 2, 5).'-'.substr($d, 7);
        }
        if (strlen($d) === 10) {
            return '('.substr($d, 0, 2).') '.substr($d, 2, 4).'-'.substr($d, 6);
        }

        return $d;
    }

    public static function money(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /** "1.234,56" | "1234.56" | "R$ 10" -> centavos */
    public static function parseMoney(string|int|float|null $v): int
    {
        $v = trim(str_replace(['R$', ' '], '', (string) $v));
        if (str_contains($v, ',')) {
            $v = str_replace(',', '.', str_replace('.', '', $v));
        }

        return (int) round(((float) $v) * 100);
    }

    /** Código sem caracteres ambíguos (0/O, 1/I). */
    public static function randomCode(int $len = 10): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $s = '';
        for ($i = 0; $i < $len; $i++) {
            $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $s;
    }

    /** Cor de texto legível sobre um fundo. */
    public static function textOn(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#ffffff';
        }
        [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160 ? '#15121b' : '#ffffff';
    }
}
