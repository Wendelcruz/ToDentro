<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Dados iniciais: todos os municípios do IBGE e as regiões de BH. Seguro rodar mais de uma vez. */
    public function run(): void
    {
        $this->call(CitiesSeeder::class);
        $bh = City::where('state', 'MG')->where('name', 'Belo Horizonte')->firstOrFail();

        $regions = [
            'Centro / Centro-Sul (Savassi, Lourdes, Funcionários)',
            'Pampulha',
            'Leste / Nordeste',
            'Oeste / Barreiro',
            'Norte / Venda Nova',
            'Região Metropolitana (Nova Lima, Contagem, Betim, Lagoa Santa)',
        ];
        foreach ($regions as $i => $name) {
            $bh->regions()->firstOrCreate(['name' => $name], ['sort' => $i]);
        }
    }
}
