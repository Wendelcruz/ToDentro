<?php

namespace Database\Seeders;

use App\Models\City;
use App\Support\BrTimezones;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Todos os municípios do Brasil (IBGE, database/data/municipios.json: [código, nome, UF]).
 * Idempotente: roda a cada deploy. Não sobrescreve o fuso nem o "ativo" que o admin ajustou.
 */
class CitiesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('data/municipios.json')), true);

        // cidades criadas antes da base do IBGE (ex.: BH) ganham o código pelo nome + UF
        $byKey = [];
        foreach ($rows as [$code, $name, $uf]) {
            $byKey[$uf.'|'.$name] = $code;
        }
        foreach (City::whereNull('ibge_code')->get() as $c) {
            if (isset($byKey[$c->state.'|'.$c->name])) {
                $c->forceFill(['ibge_code' => $byKey[$c->state.'|'.$c->name], 'timezone' => BrTimezones::for($c->state, $c->name)])->save();
            }
        }

        // cidades fora da base do IBGE (cadastradas à mão) também precisam de slug para a página da cidade
        foreach (City::whereNull('slug')->orWhere('slug', '')->get() as $c) {
            $c->forceFill(['slug' => Str::slug($c->name)])->save();
        }

        $now = now();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('cities')->upsert(
                array_map(fn ($r) => [
                    'ibge_code' => $r[0],
                    'name' => $r[1],
                    'slug' => Str::slug($r[1]),
                    'state' => $r[2],
                    'timezone' => BrTimezones::for($r[2], $r[1]),
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk),
                ['ibge_code'],
                ['name', 'slug', 'state', 'updated_at'],
            );
        }
    }
}
