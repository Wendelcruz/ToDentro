<?php

namespace App\Console\Commands;

use App\Services\FeeBilling;
use Illuminate\Console\Command;

class BillFees extends Command
{
    protected $signature = 'todentro:faturar-taxas';

    protected $description = 'Gera as faturas da taxa do Tô Dentro para produtores que recebem direto';

    public function handle(FeeBilling $billing): int
    {
        $n = $billing->run();
        $this->info("{$n} fatura(s) gerada(s).");

        return self::SUCCESS;
    }
}
