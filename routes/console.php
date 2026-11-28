<?php

use Illuminate\Support\Facades\Schedule;

// Tarefas automáticas (o cron do servidor chama "schedule:run" a cada minuto)

// links de "esqueci minha senha" vencidos
Schedule::command('auth:clear-resets')->daily();

// trabalhos da fila que falharam há mais de 30 dias
Schedule::command('queue:prune-failed --hours=720')->weekly();

// o worker reinicia uma vez por dia para não acumular memória
Schedule::command('queue:restart')->dailyAt('05:00');
