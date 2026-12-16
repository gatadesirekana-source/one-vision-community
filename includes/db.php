<?php
/**
 * ONE VISION COMMUNITY â€” GESTION DE LA BASE DE DONNÃ‰ES (PDO SQLITE)
 * Initialisation automatique des tables et injection de donnÃ©es de dÃ©part (Seeders).
 */

require_once __DIR__ . '/config.php';

function get_db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dbDir = dirname(DB_FILE);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }

        $isNewDb = !file_exists(DB_FILE);

        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Activer les clÃ©s Ã©trangÃ¨res dans SQLite
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT NOT NULL, attempt_time INTEGER NOT NULL);');

        // Tables du Questionnaire d'Accueil (Onboarding)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS profils_onboarding (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE,
                tranche_age TEXT DEFAULT NULL,
                situation TEXT DEFAULT NULL,
                date_debut DATETIME DEFAULT CURRENT_TIMESTAMP,
                date_fin DATETIME DEFAULT NULL,
                statut TEXT NOT NULL DEFAULT 'en_cours',
                consentement_marketing INTEGER DEFAULT 0,
                date_consentement DATETIME DEFAULT NULL,
                canal_rappel_prefere TEXT DEFAULT NULL,
                source_decouverte TEXT DEFAULT NULL,
                current_question_index INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_onboarding_user ON profils_onboarding(user_id);");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_onboarding_statut ON profils_onboarding(statut);");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS reponses_questionnaire (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                question_id TEXT NOT NULL,
                reponse TEXT NOT NULL,
                date DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reponses_user_q ON reponses_questionnaire(user_id, question_id);");

        // Table des Formations VidÃ©o Gratuites (liens YouTube partagÃ©s par les membres)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS formations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER DEFAULT NULL,
                title TEXT NOT NULL,
                youtube_url TEXT NOT NULL,
                youtube_id TEXT NOT NULL,
                thumbnail_url TEXT NOT NULL,
                category TEXT NOT NULL DEFAULT 'Marketing',
                author_name TEXT NOT NULL DEFAULT 'Membre One Vision',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            );
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_formations_created ON formations(created_at DESC);");

        // Table des ModÃ¨les et Outils partagÃ©s par les membres (PDF, modÃ¨les + image reprÃ©sentative)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS community_resources (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER DEFAULT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                file_path TEXT NOT NULL,
                file_name TEXT NOT NULL,
                file_ext TEXT NOT NULL DEFAULT 'pdf',
                file_size INTEGER NOT NULL DEFAULT 0,
                image_path TEXT DEFAULT '',
                is_public INTEGER NOT NULL DEFAULT 1,
                author_name TEXT NOT NULL DEFAULT 'Membre One Vision',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            );
        ");
        try { $pdo->exec("ALTER TABLE community_resources ADD COLUMN is_public INTEGER NOT NULL DEFAULT 1"); } catch (Exception $e) {}
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_community_resources_created ON community_resources(created_at DESC);");

        // Colonnes optionnelles de commandes pour Mobile Money et adhÃ©sions directes
        try { $pdo->exec("ALTER TABLE orders ADD COLUMN payment_id TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE orders ADD COLUMN checkout_url TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE orders ADD COLUMN momo_phone TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE orders ADD COLUMN momo_operator TEXT DEFAULT ''"); } catch (Exception $e) {}

        // Colonnes de gestion de l'abonnement rÃ©current, expiration, rÃ©vocation et carte enregistrÃ©e
        try { $pdo->exec("ALTER TABLE users ADD COLUMN subscription_expires_at DATETIME"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN auto_renew INTEGER DEFAULT 1"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN card_last4 TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN card_brand TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN card_exp TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN card_holder TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN next_billing_date DATE"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN last_billing_date DATE"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN failed_renewals_count INTEGER DEFAULT 0"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN subscription_plan TEXT DEFAULT 'member'"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE orders ADD COLUMN plan TEXT DEFAULT 'member'"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN phone TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN banner TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN location TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN linkedin_url TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN website_url TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN creative_url TEXT DEFAULT ''"); } catch (Exception $e) {}
        try { $pdo->exec("ALTER TABLE users ADD COLUMN other_social_url TEXT DEFAULT ''"); } catch (Exception $e) {}

        // Initialiser l'Ã©chÃ©ance Ã  30 jours pour les membres actifs existants sans date d'expiration
        try {
            $pdo->exec("
                UPDATE users 
                SET subscription_expires_at = datetime(COALESCE(subscription_started_at, 'now'), '+30 days'),
                    next_billing_date = date(COALESCE(subscription_started_at, 'now'), '+30 days'),
                    last_billing_date = date(COALESCE(subscription_started_at, 'now'))
                WHERE subscription_expires_at IS NULL AND subscription_status = 'active'
            ");
        } catch (Exception $e) {}

        if ($isNewDb || filesize(DB_FILE) === 0) {
            init_database($pdo);
        }

        // VÃ©rifier si les tables de formules, rÃ´les et paramÃ¨tres sont migrÃ©es
        try {
            $hasSettings = $pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='app_settings'")->fetch();
            $hasPlans = $pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='plans'")->fetch();
            if (!$hasPlans || !$hasSettings) {
                require_once dirname(__DIR__) . '/database/migrate.php';
                run_migrations($pdo);
            }
        } catch (Exception $e) {}
    }

    return $pdo;
}

function init_database(PDO $pdo): void {
    // 1. Table Utilisateurs / Membres
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            avatar TEXT DEFAULT './img/avatar-maxime.jpg',
            role TEXT DEFAULT 'member', -- member, speaker, admin
            company TEXT DEFAULT '',
            job_title TEXT DEFAULT '',
            bio TEXT DEFAULT '',
            skills TEXT DEFAULT '',
            subscription_status TEXT DEFAULT 'pending', -- pending, active, expired, cancelled
            subscription_started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            subscription_expires_at DATETIME,
            auto_renew INTEGER DEFAULT 1,
            card_last4 TEXT DEFAULT '',
            card_brand TEXT DEFAULT '',
            card_exp TEXT DEFAULT '',
            card_holder TEXT DEFAULT '',
            next_billing_date DATE,
            last_billing_date DATE,
            failed_renewals_count INTEGER DEFAULT 0,
            subscription_plan TEXT DEFAULT 'member', -- member (9â‚¬), creator (29â‚¬)
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 2. Table Lives et Masterminds
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS lives (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            format TEXT NOT NULL DEFAULT 'Live ThÃ©matique', -- Mastermind Q&A, Live ThÃ©matique, Retour d'ExpÃ©rience, Atelier Pratique
            category_tag TEXT NOT NULL DEFAULT 'GÃ©nÃ©ral',
            section TEXT NOT NULL DEFAULT 'current', -- current (cette semaine), next (semaine pro), replay
            scheduled_date DATE NOT NULL,
            scheduled_time TEXT NOT NULL DEFAULT '19h00',
            duration TEXT NOT NULL DEFAULT '1h00',
            author_name TEXT NOT NULL,
            author_role TEXT DEFAULT 'Membre One Vision',
            author_avatar TEXT DEFAULT './img/avatar-maxime.jpg',
            resources TEXT DEFAULT '',
            video_url TEXT DEFAULT '',
            is_live_now INTEGER DEFAULT 0,
            attendees_count INTEGER DEFAULT 140,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );
    ");

    // 3. Table Messages des Salons de discussion (Chat)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            channel_id TEXT NOT NULL DEFAULT 'general', -- general, retours, entraide, victoires, partenariats
            user_id INTEGER,
            user_name TEXT NOT NULL,
            user_role TEXT DEFAULT 'Membre',
            user_avatar TEXT DEFAULT './img/avatar-maxime.jpg',
            content TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );
    ");

    // 4. Table Commandes et Abonnements (Checkout / Facturation)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_number TEXT UNIQUE NOT NULL,
            user_id INTEGER NOT NULL,
            amount REAL NOT NULL DEFAULT 9.00,
            currency TEXT NOT NULL DEFAULT 'EUR',
            status TEXT NOT NULL DEFAULT 'paid', -- paid, pending, failed
            payment_method TEXT NOT NULL DEFAULT 'card', -- card, sepa, paypal
            billing_name TEXT NOT NULL,
            billing_email TEXT NOT NULL,
            billing_address TEXT DEFAULT '',
            billing_country TEXT DEFAULT 'France',
            invoice_number TEXT UNIQUE NOT NULL,
            momo_phone TEXT DEFAULT '',
            momo_operator TEXT DEFAULT '',
            momo_country TEXT DEFAULT '',
            payment_id TEXT DEFAULT '',
            checkout_url TEXT DEFAULT '',
            plan TEXT DEFAULT 'member', -- member (9â‚¬), creator (29â‚¬)
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");

    // 5. Table Support et Tickets Contact
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS support_tickets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'open', -- open, in_progress, resolved
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );
    ");

    // 6. Table Limitation de dÃ©bit des connexions (Rate Limiting)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip TEXT NOT NULL,
            attempt_time INTEGER NOT NULL
        );
    ");

    // Site vierge : aucune donnÃ©e fictive injectÃ©e automatiquement (seul le compte propriÃ©taire est crÃ©Ã© par migrate.php)
}

function seed_database(PDO $pdo): void {
    // DÃ©sactivÃ© volontairement : rÃ¨gle Â« Site vierge Â» â€” aucune donnÃ©e de test injectÃ©e.
    return;
}
