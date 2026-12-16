<?php
/**
 * ONE VISION COMMUNITY — SCRIPT DE MIGRATION ET CONFIGURATION INITIALE (SITE VIERGE)
 *
 * - Montants stockés en nombres entiers (plus petite unité : centimes / unités mineures)
 * - Formule unique : Membre (9 €/mois = 900 ou 89 €/an = 8900, modifiable en admin)
 * - Rôles : proprietaire (admin), moderateur, admin_delegue, animateur, membre
 * - Permissions fines par rôle et délégation
 * - Tables de sécurité (2FA TOTP, journal d'audit), modération, relances/annonces, webhooks idempotents
 * - Compte administrateur propriétaire créé directement en base (jamais via inscription publique)
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

function run_migrations(?PDO $pdo = null): array {
    if ($pdo === null) {
        $pdo = get_db();
    }

    $log = [];

    // 1. Colonnes complémentaires sur users
    $userCols = [
        "ALTER TABLE users ADD COLUMN statut TEXT DEFAULT 'actif'",
        "ALTER TABLE users ADD COLUMN totp_secret TEXT DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN totp_enabled INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE users ADD COLUMN cgu_moderation_accepted_at DATETIME DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN last_activity_at DATETIME DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN deleted_at DATETIME DEFAULT NULL"
    ];
    foreach ($userCols as $sql) {
        try { $pdo->exec($sql); } catch (Exception $e) {}
    }

    // Normaliser les anciens noms de rôles
    try {
        $pdo->exec("UPDATE users SET role = 'membre' WHERE role = 'member'");
        $pdo->exec("UPDATE users SET role = 'animateur' WHERE role = 'speaker'");
        $pdo->exec("UPDATE users SET role = 'proprietaire' WHERE role = 'admin'");
    } catch (Exception $e) {}

    // 2. Colonnes sur lives et messages (modération des discussions communautaires)
    try { $pdo->exec("ALTER TABLE lives ADD COLUMN status TEXT DEFAULT 'publie'"); } catch (Exception $e) {}

    $msgCols = [
        "ALTER TABLE messages ADD COLUMN is_hidden INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE messages ADD COLUMN is_pinned INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE messages ADD COLUMN is_reported INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE messages ADD COLUMN report_reason TEXT DEFAULT ''",
        "ALTER TABLE messages ADD COLUMN moderated_by INTEGER DEFAULT NULL",
        "ALTER TABLE messages ADD COLUMN moderated_at DATETIME DEFAULT NULL"
    ];
    foreach ($msgCols as $sql) {
        try { $pdo->exec($sql); } catch (Exception $e) {}
    }

    // 3. Table des Formules (plans) — Formule unique Membre avec montants entiers
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT UNIQUE NOT NULL,
            nom TEXT NOT NULL,
            prix_mensuel REAL NOT NULL DEFAULT 9.00,
            prix_annuel REAL NOT NULL DEFAULT 89.00,
            prix_mensuel_cents INTEGER NOT NULL DEFAULT 900,
            prix_annuel_cents INTEGER NOT NULL DEFAULT 8900,
            devise TEXT NOT NULL DEFAULT 'EUR',
            avantages TEXT NOT NULL,
            actif INTEGER DEFAULT 1,
            ordre_affichage INTEGER DEFAULT 1,
            identifiant_offre_externe TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
    try { $pdo->exec("ALTER TABLE plans ADD COLUMN prix_mensuel_cents INTEGER NOT NULL DEFAULT 900"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE plans ADD COLUMN prix_annuel_cents INTEGER NOT NULL DEFAULT 8900"); } catch (Exception $e) {}
    $log[] = "Table 'plans' vérifiée (montants entiers en centimes).";

    // 4. Table des Abonnements (subscriptions)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS subscriptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            plan_id INTEGER NOT NULL,
            periodicite TEXT NOT NULL,
            prix_paye REAL NOT NULL DEFAULT 0,
            prix_paye_cents INTEGER NOT NULL DEFAULT 0,
            statut TEXT NOT NULL,
            date_debut DATETIME NOT NULL,
            date_fin DATETIME NOT NULL,
            renouvellement_auto INTEGER DEFAULT 1,
            reference_paiement TEXT DEFAULT NULL,
            date_resiliation DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (plan_id) REFERENCES plans(id)
        );
    ");
    try { $pdo->exec("ALTER TABLE subscriptions ADD COLUMN prix_paye_cents INTEGER NOT NULL DEFAULT 0"); } catch (Exception $e) {}
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_subs_user_statut ON subscriptions(user_id, statut);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_subs_date_fin ON subscriptions(date_fin);");
    $log[] = "Table 'subscriptions' vérifiée.";

    // 5. Table des Paiements (payments) — montants entiers, méthode, SasPay, sandbox, remboursement
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            subscription_id INTEGER,
            user_id INTEGER NOT NULL,
            plan_id INTEGER DEFAULT NULL,
            periodicite TEXT DEFAULT 'mensuel',
            montant REAL NOT NULL DEFAULT 0,
            montant_cents INTEGER NOT NULL DEFAULT 0,
            frais_cents INTEGER NOT NULL DEFAULT 0,
            net_cents INTEGER NOT NULL DEFAULT 0,
            devise TEXT NOT NULL DEFAULT 'EUR',
            statut TEXT NOT NULL DEFAULT 'en_attente',
            reference_externe TEXT DEFAULT NULL,
            provider TEXT NOT NULL DEFAULT 'saspay',
            provider_payment_id TEXT DEFAULT NULL,
            session_id TEXT DEFAULT NULL,
            checkout_url TEXT DEFAULT NULL,
            methode TEXT DEFAULT 'saspay',
            payment_method_detail TEXT DEFAULT '',
            is_sandbox INTEGER NOT NULL DEFAULT 0,
            refunded_at DATETIME DEFAULT NULL,
            refund_reason TEXT DEFAULT '',
            date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");
    $payCols = [
        "ALTER TABLE payments ADD COLUMN plan_id INTEGER DEFAULT NULL",
        "ALTER TABLE payments ADD COLUMN periodicite TEXT DEFAULT 'mensuel'",
        "ALTER TABLE payments ADD COLUMN montant_cents INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE payments ADD COLUMN frais_cents INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE payments ADD COLUMN net_cents INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE payments ADD COLUMN provider TEXT NOT NULL DEFAULT 'saspay'",
        "ALTER TABLE payments ADD COLUMN provider_payment_id TEXT DEFAULT NULL",
        "ALTER TABLE payments ADD COLUMN session_id TEXT DEFAULT NULL",
        "ALTER TABLE payments ADD COLUMN checkout_url TEXT DEFAULT NULL",
        "ALTER TABLE payments ADD COLUMN payment_method_detail TEXT DEFAULT ''",
        "ALTER TABLE payments ADD COLUMN is_sandbox INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE payments ADD COLUMN refunded_at DATETIME DEFAULT NULL",
        "ALTER TABLE payments ADD COLUMN refund_reason TEXT DEFAULT ''",
        "ALTER TABLE payments ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP"
    ];
    foreach ($payCols as $sql) {
        try { $pdo->exec($sql); } catch (Exception $e) {}
    }
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_payments_user ON payments(user_id);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_payments_statut ON payments(statut);");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_payments_ref ON payments(reference_externe);");
    $log[] = "Table 'payments' vérifiée.";

    // 6. Tables Rôles et Permissions
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS roles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT UNIQUE NOT NULL,
            nom TEXT NOT NULL,
            description TEXT DEFAULT ''
        );
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS permissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT UNIQUE NOT NULL,
            nom TEXT NOT NULL,
            description TEXT DEFAULT '',
            categorie TEXT DEFAULT 'Général'
        );
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS role_permissions (
            role_id INTEGER NOT NULL,
            permission_id INTEGER NOT NULL,
            PRIMARY KEY (role_id, permission_id),
            FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
            FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
        );
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_permissions (
            user_id INTEGER NOT NULL,
            permission_id INTEGER NOT NULL,
            PRIMARY KEY (user_id, permission_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
        );
    ");

    // 7. Journal d'activité admin
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS journal_actions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admin_id INTEGER NOT NULL,
            action TEXT NOT NULL,
            cible TEXT DEFAULT '',
            details TEXT DEFAULT '',
            ip_address TEXT DEFAULT '',
            date DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");
    try { $pdo->exec("ALTER TABLE journal_actions ADD COLUMN ip_address TEXT DEFAULT ''"); } catch (Exception $e) {}
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_journal_date ON journal_actions(date DESC);");

    // 8. Table des Paramètres globaux (app_settings)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS app_settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 9. Table d'idempotence des Webhooks SasPay (webhook_events)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS webhook_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            provider TEXT NOT NULL DEFAULT 'saspay',
            event_key TEXT NOT NULL UNIQUE,
            event_type TEXT NOT NULL,
            payload_hash TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'processed',
            received_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_webhook_events_type ON webhook_events(event_type);");

    // 10. Table des Relances & Annonces + Notifications membres
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS announcements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admin_id INTEGER NOT NULL,
            segment TEXT NOT NULL,
            channel TEXT NOT NULL DEFAULT 'notification',
            subject TEXT NOT NULL,
            body TEXT NOT NULL,
            recipients_count INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            announcement_id INTEGER DEFAULT NULL,
            title TEXT NOT NULL,
            message TEXT NOT NULL,
            type TEXT NOT NULL DEFAULT 'info',
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE SET NULL
        );
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_notifs_user ON user_notifications(user_id, is_read);");

    // 11. Table des Signalements de messages de groupe
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS message_reports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            message_id INTEGER NOT NULL,
            reporter_user_id INTEGER DEFAULT NULL,
            reason TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'open',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            resolved_by INTEGER DEFAULT NULL,
            resolved_at DATETIME DEFAULT NULL,
            FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
            FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE SET NULL
        );
    ");

    // 12. Tables Onboarding (conservées)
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

    // =========================================================================
    // CONFIGURATION DE BASE (AUCUNE DONNÉE FICTIVE)
    // =========================================================================

    // A. Formule UNIQUE : Membre (9 €/mois = 900 centimes, 89 €/an = 8900 centimes)
    // Aucun plan Animateur à 24 € : suppression si ancien reliquat présent
    try {
        $pdo->exec("DELETE FROM plans WHERE code = 'animateur'");
    } catch (Exception $e) {
        // Si référencé dans d'anciennes lignes, le désactiver
        try { $pdo->exec("UPDATE plans SET actif = 0 WHERE code = 'animateur'"); } catch (Exception $e2) {}
    }

    $avantagesMembre = json_encode([
        "Accès complet à la communauté One Vision",
        "Échanges quotidiens dans les salons thématiques",
        "Accès et partage de modèles, PDF et outils pratiques",
        "Bibliothèque de ressources vidéo gratuites partagées",
        "Profil personnel et réseau de membres entrepreneurs"
    ], JSON_UNESCAPED_UNICODE);

    $existingMembre = $pdo->query("SELECT id FROM plans WHERE code = 'membre'")->fetch();
    if (!$existingMembre) {
        $pdo->prepare("
            INSERT INTO plans (code, nom, prix_mensuel, prix_annuel, prix_mensuel_cents, prix_annuel_cents, devise, avantages, actif, ordre_affichage)
            VALUES ('membre', 'Formule Membre', 9.00, 89.00, 900, 8900, 'EUR', ?, 1, 1)
        ")->execute([$avantagesMembre]);
    } else {
        // S'assurer que les colonnes entières sont synchronisées si elles étaient à 0
        $pdo->exec("UPDATE plans SET prix_mensuel_cents = CAST(ROUND(prix_mensuel * 100) AS INTEGER) WHERE prix_mensuel_cents = 0");
        $pdo->exec("UPDATE plans SET prix_annuel_cents = CAST(ROUND(prix_annuel * 100) AS INTEGER) WHERE prix_annuel_cents = 0");
    }
    $log[] = "Formule unique Membre (900 / 8900 centimes) vérifiée.";

    // B. Rôles officiels : admin (proprietaire), moderateur, admin_delegue, animateur, membre
    $rolesData = [
        ['code' => 'proprietaire', 'nom' => 'Admin (Propriétaire)', 'description' => 'Propriétaire du site. Accès complet, finances, paramètres et délégation de rôles.'],
        ['code' => 'moderateur',   'nom' => 'Modérateur',           'description' => 'Modération des échanges du groupe et gestion basique des membres. Aucun accès aux revenus ni aux paramètres financiers.'],
        ['code' => 'admin_delegue','nom' => 'Admin délégué',        'description' => 'Gestion déléguée avec permissions précises choisies par le propriétaire.'],
        ['code' => 'animateur',    'nom' => 'Animateur',            'description' => 'Membre habilité à animer des sessions et masterminds. Redevient membre basique à l\'expiration.'],
        ['code' => 'membre',       'nom' => 'Membre',               'description' => 'Membre standard de la communauté One Vision.']
    ];
    $stmtRole = $pdo->prepare("
        INSERT INTO roles (code, nom, description)
        VALUES (:code, :nom, :description)
        ON CONFLICT(code) DO UPDATE SET nom = excluded.nom, description = excluded.description
    ");
    foreach ($rolesData as $role) {
        $stmtRole->execute($role);
    }

    // C. Permissions fines
    $permsData = [
        ['code' => 'voir_utilisateurs',     'nom' => 'Voir les membres',              'description' => 'Consulter la liste et la fiche des membres.',                        'categorie' => 'Membres'],
        ['code' => 'voir_profils_membres',  'nom' => 'Voir questionnaires membres',   'description' => 'Consulter les réponses aux questionnaires d\'accueil.',             'categorie' => 'Membres'],
        ['code' => 'gerer_abonnements',     'nom' => 'Gérer les abonnements',         'description' => 'Prolonger ou clôturer un abonnement membre.',                       'categorie' => 'Membres'],
        ['code' => 'gerer_roles',           'nom' => 'Changer les rôles membres',     'description' => 'Attribuer le rôle membre ou animateur (hors admins).',              'categorie' => 'Membres'],
        ['code' => 'moderer_contenu',       'nom' => 'Modérer les échanges',          'description' => 'Masquer, supprimer, épingler des messages et bannir un membre.',    'categorie' => 'Modération'],
        ['code' => 'gerer_annonces',        'nom' => 'Relances et annonces',          'description' => 'Envoyer des annonces et relances aux segments de membres.',         'categorie' => 'Communication'],
        ['code' => 'voir_revenus',          'nom' => 'Voir les revenus',              'description' => 'Consulter les indicateurs financiers et courbes de revenus.',       'categorie' => 'Finance'],
        ['code' => 'gerer_paiements',       'nom' => 'Gérer les paiements',           'description' => 'Consulter les transactions, resynchroniser SasPay et rembourser.',  'categorie' => 'Finance'],
        ['code' => 'modifier_tarifs',       'nom' => 'Modifier tarifs et paramètres', 'description' => 'Modifier les prix, devise, délai de renouvellement et textes.',     'categorie' => 'Paramètres'],
        ['code' => 'voir_journal',          'nom' => 'Consulter le journal d\'audit', 'description' => 'Consulter l\'historique des actions administratives.',              'categorie' => 'Sécurité'],
        ['code' => 'gerer_lives',           'nom' => 'Gérer les lives',               'description' => 'Créer, modifier ou supprimer les sessions live.',                   'categorie' => 'Événements'],
        ['code' => 'gerer_administrateurs', 'nom' => 'Gérer les rôles admin',         'description' => 'Attribuer les rôles modérateur/admin délégué (Propriétaire seul).', 'categorie' => 'Sécurité']
    ];
    $stmtPerm = $pdo->prepare("
        INSERT INTO permissions (code, nom, description, categorie)
        VALUES (:code, :nom, :description, :categorie)
        ON CONFLICT(code) DO UPDATE SET nom = excluded.nom, description = excluded.description, categorie = excluded.categorie
    ");
    foreach ($permsData as $perm) {
        $stmtPerm->execute($perm);
    }

    // Associer permissions par défaut aux rôles proprietaire et moderateur
    $roleIds = [];
    foreach ($pdo->query("SELECT id, code FROM roles")->fetchAll() as $r) {
        $roleIds[$r['code']] = (int)$r['id'];
    }
    $permIds = [];
    foreach ($pdo->query("SELECT id, code FROM permissions")->fetchAll() as $p) {
        $permIds[$p['code']] = (int)$p['id'];
    }

    $stmtRP = $pdo->prepare("INSERT OR IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
    if (isset($roleIds['proprietaire'])) {
        foreach ($permIds as $pid) {
            $stmtRP->execute([$roleIds['proprietaire'], $pid]);
        }
    }
    if (isset($roleIds['moderateur'])) {
        // Un modérateur modère les échanges et consulte les membres, mais NE VOIT PAS les revenus/paiements/paramètres
        $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleIds['moderateur']]);
        foreach (['voir_utilisateurs', 'voir_profils_membres', 'moderer_contenu', 'gerer_annonces', 'voir_journal'] as $pCode) {
            if (isset($permIds[$pCode])) {
                $stmtRP->execute([$roleIds['moderateur'], $permIds[$pCode]]);
            }
        }
    }

    // D. Paramètres applicatifs par défaut
    $defaultSettings = [
        'site_name'                  => 'One Vision Community',
        'currency'                   => 'EUR',
        'renewal_warning_days'       => '7',
        'admin_idle_timeout_seconds' => (string)ADMIN_IDLE_TIMEOUT_SECONDS,
        'auto_reminder_enabled'      => '1',
        'welcome_text'               => "Bienvenue dans l'espace communautaire One Vision.",
        'email_reminder_subject'     => "Votre abonnement One Vision arrive bientôt à échéance",
        'email_reminder_body'        => "Bonjour {nom},\n\nVotre abonnement One Vision Community expire le {date_fin}. Pensez à le renouveler pour conserver votre accès sans interruption.\n\nL'équipe One Vision",
        'email_welcome_subject'      => "Bienvenue dans One Vision Community",
        'email_welcome_body'         => "Bonjour {nom},\n\nVotre compte One Vision Community est actif. Bienvenue parmi nous !\n\nL'équipe One Vision"
    ];
    $stmtSet = $pdo->prepare("INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaultSettings as $k => $v) {
        $stmtSet->execute([$k, $v]);
    }

    // E. Compte Propriétaire créé directement en base (jamais via l'inscription publique)
    $ownerEmail = trim(strtolower(getenv('PROPRIETAIRE_EMAIL') ?: 'cyril@onevisioncommunity.fr'));
    $ownerPassword = getenv('PROPRIETAIRE_PASSWORD') ?: 'OneVision#Admin2026!';
    $passwordHash = password_hash($ownerPassword, PASSWORD_DEFAULT);

    $existingOwner = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
    $existingOwner->execute([$ownerEmail]);
    $ownerUser = $existingOwner->fetch();

    if ($ownerUser) {
        $pdo->prepare("
            UPDATE users
            SET role = 'proprietaire', statut = 'actif', subscription_status = 'active'
            WHERE id = ?
        ")->execute([$ownerUser['id']]);
        $ownerId = (int)$ownerUser['id'];
        $log[] = "Compte propriétaire ({$ownerEmail}) vérifié.";
    } else {
        $pdo->prepare("
            INSERT INTO users (full_name, email, password, avatar, role, statut, subscription_status, cgu_moderation_accepted_at)
            VALUES (?, ?, ?, './img/avatar-cyril.jpg', 'proprietaire', 'actif', 'active', datetime('now'))
        ")->execute(['Propriétaire One Vision', $ownerEmail, $passwordHash]);
        $ownerId = (int)$pdo->lastInsertId();
        $log[] = "Compte propriétaire créé directement en base ({$ownerEmail}).";
    }

    // Toutes les permissions pour le propriétaire
    $stmtUP = $pdo->prepare("INSERT OR IGNORE INTO user_permissions (user_id, permission_id) VALUES (?, ?)");
    foreach ($permIds as $pid) {
        $stmtUP->execute([$ownerId, $pid]);
    }

    return $log;
}

if (php_sapi_name() === 'cli' && isset($argv[0]) && basename($argv[0]) === 'migrate.php') {
    echo "========================================================\n";
    echo "  ONE VISION COMMUNITY — MIGRATIONS BASE DE DONNÉES     \n";
    echo "========================================================\n";
    $results = run_migrations();
    foreach ($results as $msg) {
        echo "  [OK] {$msg}\n";
    }
    echo "========================================================\n";
}
