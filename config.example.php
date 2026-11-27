<?php
/**
 * Tô Dentro — configuração
 * Copie este arquivo para config.php e preencha os valores.
 * NUNCA envie o config.php para repositórios públicos.
 */
return [
    // URL pública do site, sem barra no final. Ex.: https://todentro.com.br
    'app_url' => 'http://localhost:8080',
    'app_name' => 'Tô Dentro',
    'timezone' => 'America/Sao_Paulo',
    // true só em desenvolvimento (mostra erros na tela)
    'debug' => false,

    // Banco de dados. Na Hostinger: hPanel > Bancos de dados > MySQL
    'db' => [
        'driver' => 'mysql',            // 'mysql' na Hostinger, 'sqlite' para teste local
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'u000000000_todentro',
        'user' => 'u000000000_admin',
        'pass' => 'TROQUE_ESTA_SENHA',
        'sqlite_path' => __DIR__ . '/storage/todentro.sqlite',
    ],

    // Taxa da plataforma por ingresso
    'fee' => [
        'percent' => 10.0,     // % sobre o preço do ingresso
        'min_cents' => 250,    // taxa mínima por ingresso (R$ 2,50)
    ],

    // Dias após o fim do evento para liberar o caixa ao produtor
    'release_days' => 2,
    // Minutos que um pedido pendente segura o ingresso
    'reserve_minutes' => 30,
    // Prazo de arrependimento (CDC art. 49)
    'refund_days' => 7,

    // Pagamentos
    'payments' => [
        // 'simulado' = modo de teste (nenhum dinheiro real). 'asaas' = produção.
        'gateway' => 'simulado',
        'asaas' => [
            // Sandbox: https://api-sandbox.asaas.com/v3  | Produção: https://api.asaas.com/v3
            'base_url' => 'https://api-sandbox.asaas.com/v3',
            'api_key' => '',
            // Token que você define no painel do Asaas ao cadastrar o webhook
            'webhook_token' => '',
        ],
    ],

    // E-mail remetente (usa mail() da Hostinger)
    'mail_from' => 'nao-responda@todentro.com.br',
];
