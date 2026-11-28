<?php

return [
    // Pré-lançamento: mostra só a página "em breve" e desliga login/cadastro públicos
    'prelaunch' => (bool) env('TODENTRO_PRELAUNCH', false),
    // Link secreto para ver o site durante o pré-lançamento: /previa/{token} (vazio = desligado)
    'preview_token' => (string) env('TODENTRO_PREVIEW_TOKEN', ''),

    // Taxa da plataforma por ingresso
    'fee' => [
        'percent' => (float) env('TODENTRO_FEE_PERCENT', 10.0),   // % sobre o preço
        'min_cents' => (int) env('TODENTRO_FEE_MIN_CENTS', 250),  // mínimo por ingresso (R$ 2,50)
    ],

    // Dias após o fim do evento para liberar o caixa ao produtor
    'release_days' => (int) env('TODENTRO_RELEASE_DAYS', 2),

    // Minutos que um pedido pendente segura o ingresso
    'reserve_minutes' => (int) env('TODENTRO_RESERVE_MINUTES', 30),

    // Prazo de arrependimento (CDC art. 49)
    'refund_days' => (int) env('TODENTRO_REFUND_DAYS', 7),

    // Área +18: fecha sozinha após X minutos sem uso
    'adult_idle_minutes' => (int) env('TODENTRO_ADULT_IDLE_MINUTES', 30),

    'payments' => [
        // 'simulado' = modo de teste (nenhum dinheiro real). 'asaas' = produção.
        'gateway' => env('PAYMENT_GATEWAY', 'simulado'),
        'asaas' => [
            // Sandbox: https://api-sandbox.asaas.com/v3 | Produção: https://api.asaas.com/v3
            'base_url' => env('ASAAS_BASE_URL', 'https://api-sandbox.asaas.com/v3'),
            'api_key' => env('ASAAS_API_KEY', ''),
            // Token definido no painel do Asaas ao cadastrar o webhook
            'webhook_token' => env('ASAAS_WEBHOOK_TOKEN', ''),
        ],
    ],
];
