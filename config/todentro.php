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

    // Minutos que um pedido pendente segura o ingresso
    'reserve_minutes' => (int) env('TODENTRO_RESERVE_MINUTES', 30),

    // Desistência pelo cliente: até X dias após a compra e nunca no dia do evento.
    // O produtor pode sacar a qualquer momento o valor de pedidos fora desse prazo.
    'refund_days' => (int) env('TODENTRO_REFUND_DAYS', 3),

    // Prazo prometido ao cliente para o estorno manual (gateway sem estorno por API)
    'manual_refund_business_days' => (int) env('TODENTRO_MANUAL_REFUND_DAYS', 5),

    // Produtor que recebe direto: fatura semanal da taxa (segunda-feira) com X dias para pagar;
    // fatura vencida pausa as vendas dele
    'fee_invoice_due_days' => (int) env('TODENTRO_FEE_INVOICE_DUE_DAYS', 3),

    // Área +18: fecha sozinha após X minutos sem uso
    'adult_idle_minutes' => (int) env('TODENTRO_ADULT_IDLE_MINUTES', 30),

    // Endereço → ponto no mapa (OpenStreetMap/Nominatim, sem chave; máx. 1 consulta/s pela política de uso)
    'geocoding' => [
        'enabled' => (bool) env('GEOCODING_ENABLED', true),
        'url' => env('GEOCODING_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('GEOCODING_USER_AGENT'), // padrão: nome do app + APP_URL
    ],

    // Carteira digital: os botões só aparecem quando as credenciais existem
    'wallet' => [
        'apple' => [
            // conta Apple Developer: Pass Type ID + certificado .p12 + certificado WWDR da Apple
            'pass_type_id' => env('APPLE_WALLET_PASS_TYPE_ID'),
            'team_id' => env('APPLE_WALLET_TEAM_ID'),
            'cert_path' => env('APPLE_WALLET_CERT_PATH'),
            'cert_password' => env('APPLE_WALLET_CERT_PASSWORD', ''),
            'wwdr_path' => env('APPLE_WALLET_WWDR_PATH'),
        ],
        'google' => [
            // Google Wallet API: Issuer ID + JSON da conta de serviço
            'issuer_id' => env('GOOGLE_WALLET_ISSUER_ID'),
            'service_account_path' => env('GOOGLE_WALLET_SERVICE_ACCOUNT_PATH'),
        ],
    ],

    'payments' => [
        // 'simulado' = modo de teste (nenhum dinheiro real). 'infinitepay' ou 'asaas' = produção.
        'gateway' => env('PAYMENT_GATEWAY', 'simulado'),
        'asaas' => [
            // Sandbox: https://api-sandbox.asaas.com/v3 | Produção: https://api.asaas.com/v3
            'base_url' => env('ASAAS_BASE_URL', 'https://api-sandbox.asaas.com/v3'),
            'api_key' => env('ASAAS_API_KEY', ''),
            // Token definido no painel do Asaas ao cadastrar o webhook
            'webhook_token' => env('ASAAS_WEBHOOK_TOKEN', ''),
        ],
        'infinitepay' => [
            'base_url' => env('INFINITEPAY_BASE_URL', 'https://api.checkout.infinitepay.io'),
            // InfiniteTag da conta, sem o "$"
            'handle' => env('INFINITEPAY_HANDLE'),
            // opcional: com ela o link vale só durante a reserva e para um único pagamento
            'api_key' => env('INFINITEPAY_API_KEY'),
            // segredo na URL do webhook (o webhook da InfinitePay não é assinado)
            'webhook_token' => env('INFINITEPAY_WEBHOOK_TOKEN'),
        ],
    ],
];
