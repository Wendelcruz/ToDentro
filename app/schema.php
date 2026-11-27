<?php
declare(strict_types=1);

/** Cria as tabelas e os dados iniciais (BH e regiões). */
function schema_install(): void
{
    $mysql = db_driver() === 'mysql';
    $pk = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $tables = [
        "CREATE TABLE IF NOT EXISTS cities (
            id $pk,
            name VARCHAR(120) NOT NULL,
            state CHAR(2) NOT NULL,
            active TINYINT NOT NULL DEFAULT 0
        )$tail",
        "CREATE TABLE IF NOT EXISTS regions (
            id $pk,
            city_id $fk NOT NULL,
            name VARCHAR(120) NOT NULL,
            sort INT NOT NULL DEFAULT 0,
            FOREIGN KEY (city_id) REFERENCES cities(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS users (
            id $pk,
            role VARCHAR(20) NOT NULL DEFAULT 'participant',
            name VARCHAR(160) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            cpf CHAR(11) NULL UNIQUE,
            birth_date DATE NULL,
            phone VARCHAR(20) NULL,
            city_id $fk NULL,
            invited_by $fk NULL,
            producer_id $fk NULL,
            producer_request TINYINT NOT NULL DEFAULT 0,
            pix_key VARCHAR(160) NULL,
            asaas_wallet_id VARCHAR(80) NULL,
            asaas_customer_id VARCHAR(80) NULL,
            adult_access TINYINT NOT NULL DEFAULT 0,
            adult_pin_hash VARCHAR(255) NULL,
            adult_since DATETIME NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            terms_accepted_at DATETIME NULL,
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS invites (
            id $pk,
            code VARCHAR(40) NOT NULL UNIQUE,
            created_by $fk NOT NULL,
            max_uses INT NOT NULL DEFAULT 1,
            uses INT NOT NULL DEFAULT 0,
            expires_at DATETIME NULL,
            note VARCHAR(160) NULL,
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS events (
            id $pk,
            producer_id $fk NOT NULL,
            title VARCHAR(160) NOT NULL,
            slug VARCHAR(180) NOT NULL,
            description TEXT NULL,
            city_id $fk NOT NULL,
            region_id $fk NULL,
            neighborhood VARCHAR(120) NULL,
            address VARCHAR(255) NOT NULL,
            address_hidden TINYINT NOT NULL DEFAULT 1,
            links TEXT NULL,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NOT NULL,
            cover VARCHAR(190) NULL,
            fee_payer VARCHAR(10) NOT NULL DEFAULT 'buyer',
            adult TINYINT NOT NULL DEFAULT 0,
            min_age INT NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL,
            FOREIGN KEY (producer_id) REFERENCES users(id),
            FOREIGN KEY (city_id) REFERENCES cities(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS event_photos (
            id $pk,
            event_id $fk NOT NULL,
            path VARCHAR(190) NOT NULL,
            created_at DATETIME NOT NULL,
            FOREIGN KEY (event_id) REFERENCES events(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS ticket_types (
            id $pk,
            event_id $fk NOT NULL,
            kind VARCHAR(10) NOT NULL,
            name VARCHAR(80) NOT NULL,
            price_cents INT NOT NULL,
            quantity INT NOT NULL,
            color VARCHAR(9) NULL,
            active TINYINT NOT NULL DEFAULT 1,
            sort INT NOT NULL DEFAULT 0,
            FOREIGN KEY (event_id) REFERENCES events(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS orders (
            id $pk,
            user_id $fk NOT NULL,
            event_id $fk NOT NULL,
            ticket_type_id $fk NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            price_cents INT NOT NULL,
            fee_cents INT NOT NULL,
            total_cents INT NOT NULL,
            producer_cents INT NOT NULL,
            partner_name VARCHAR(160) NULL,
            partner_cpf CHAR(11) NULL,
            gateway VARCHAR(20) NOT NULL,
            gateway_ref VARCHAR(80) NULL,
            pay_url VARCHAR(255) NULL,
            split TINYINT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            paid_at DATETIME NULL,
            refunded_at DATETIME NULL,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (event_id) REFERENCES events(id),
            FOREIGN KEY (ticket_type_id) REFERENCES ticket_types(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS tickets (
            id $pk,
            order_id $fk NOT NULL,
            event_id $fk NOT NULL,
            kind VARCHAR(10) NOT NULL,
            label VARCHAR(80) NOT NULL DEFAULT '',
            color VARCHAR(9) NOT NULL DEFAULT '#999999',
            holder_name VARCHAR(160) NOT NULL,
            holder_cpf CHAR(11) NULL,
            code VARCHAR(40) NOT NULL UNIQUE,
            status VARCHAR(20) NOT NULL DEFAULT 'valid',
            checked_in_at DATETIME NULL,
            checked_in_by $fk NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (event_id) REFERENCES events(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS payouts (
            id $pk,
            event_id $fk NOT NULL,
            producer_id $fk NOT NULL,
            amount_cents INT NOT NULL,
            pix_key VARCHAR(160) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'requested',
            note VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            paid_at DATETIME NULL,
            FOREIGN KEY (event_id) REFERENCES events(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS announcements (
            id $pk,
            event_id $fk NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            FOREIGN KEY (event_id) REFERENCES events(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS support_threads (
            id $pk,
            user_id $fk NOT NULL,
            event_id $fk NULL,
            subject VARCHAR(160) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'open',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS support_messages (
            id $pk,
            thread_id $fk NOT NULL,
            user_id $fk NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            FOREIGN KEY (thread_id) REFERENCES support_threads(id)
        )$tail",
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id $pk,
            ip VARCHAR(64) NOT NULL,
            email VARCHAR(190) NOT NULL,
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS password_resets (
            id $pk,
            user_id $fk NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS webhook_log (
            id $pk,
            gateway VARCHAR(20) NOT NULL,
            event VARCHAR(60) NULL,
            payload TEXT NOT NULL,
            created_at DATETIME NOT NULL
        )$tail",
    ];
    foreach ($tables as $sql) {
        db()->exec($sql);
    }

    $indexes = [
        'CREATE INDEX idx_events_city ON events (adult, city_id, status, starts_at)',
        'CREATE INDEX idx_orders_event ON orders (event_id, status)',
        'CREATE INDEX idx_orders_user ON orders (user_id)',
        'CREATE INDEX idx_orders_ref ON orders (gateway_ref)',
        'CREATE INDEX idx_tickets_event ON tickets (event_id)',
        'CREATE INDEX idx_login_ip ON login_attempts (ip, created_at)',
    ];
    foreach ($indexes as $sql) {
        try {
            db()->exec($sql);
        } catch (PDOException $e) {
            // índice já existe
        }
    }

    if (!scalar('SELECT COUNT(*) FROM cities')) {
        $bh = insert('cities', ['name' => 'Belo Horizonte', 'state' => 'MG', 'active' => 1]);
        $regions = [
            'Centro / Centro-Sul (Savassi, Lourdes, Funcionários)',
            'Pampulha',
            'Leste / Nordeste',
            'Oeste / Barreiro',
            'Norte / Venda Nova',
            'Região Metropolitana (Nova Lima, Contagem, Betim, Lagoa Santa)',
        ];
        foreach ($regions as $i => $name) {
            insert('regions', ['city_id' => $bh, 'name' => $name, 'sort' => $i]);
        }
    }
}
