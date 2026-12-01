<?php

use Illuminate\Support\Facades\Schedule;

// Tarefas automáticas (o cron do servidor chama "schedule:run" a cada minuto)

// links de "esqueci minha senha" vencidos
Schedule::command('auth:clear-resets')->daily();

// trabalhos da fila que falharam há mais de 30 dias
Schedule::command('queue:prune-failed --hours=720')->weekly();

// faturas da taxa para produtores que recebem direto na InfinitePay
Schedule::command('todentro:faturar-taxas')->weeklyOn(1, '08:00');

// ponto no mapa dos eventos que ainda não têm (endereço que o mapa não achou na hora de salvar)
Schedule::command('todentro:localizar-eventos')->dailyAt('04:30');

// o worker reinicia uma vez por dia para não acumular memória
Schedule::command('queue:restart')->dailyAt('05:00');
