<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Dados iniciais: Belo Horizonte e suas regiões. Seguro rodar mais de uma vez. */
    public function run(): void
    {
        $bh = City::firstOrCreate(['name' => 'Belo Horizonte', 'state' => 'MG'], ['active' => true]);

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
