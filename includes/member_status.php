<?php
/**
 * ONE VISION COMMUNITY — CALCUL AUTOMATIQUE DES 7 STATUTS MEMBRES
 *
 * Statuts calculés automatiquement :
 * 1. inscrit           : a créé un compte
 * 2. abonne_actif      : abonnement payé et en cours (expiration > délai réglable)
 * 3. non_abonne        : inscrit, n'a jamais payé
 * 4. a_renouveler      : abonnement actif expirant dans <= N jours (réglable dans Paramètres, défaut 7j)
 * 5. expire            : abonnement terminé, non renouvelé
 * 6. en_desinscription : a demandé l'arrêt (renouvellement_auto = 0), actif jusqu'à date_fin
 * 7. desinscrit        : compte fermé/supprimé ou abonnement résilié définitivement
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';

function member_status_labels(): array {
    return [
        'inscrit'           => ['label' => 'Inscrit',           'bg' => '#f1f5f9', 'color' => '#334155'],
        'abonne_actif'      => ['label' => 'Abonné actif',      'bg' => '#dcfce7', 'color' => '#15803d'],
        'non_abonne'        => ['label' => 'Non abonné',        'bg' => '#f1f5f9', 'color' => '#475569'],
        'a_renouveler'      => ['label' => 'À renouveler',      'bg' => '#fef3c7', 'color' => '#b45309'],
        'expire'            => ['label' => 'Expiré',            'bg' => '#fee2e2', 'color' => '#b91c1c'],
        'en_desinscription' => ['label' => 'En désinscription', 'bg' => '#ffedd5', 'color' => '#c2410c'],
        'desinscrit'        => ['label' => 'Désinscrit',        'bg' => '#e2e8f0', 'color' => '#475569'],
    ];
}

function get_renewal_warning_days(): int {
    return max(1, min(60, (int)get_app_setting('renewal_warning_days', '7')));
}

/**
 * Traite les expirations échues et rétrograde automatiquement tout animateur expiré/résilié en membre.
 */
function sync_expired_subscriptions_and_roles(): int {
    $db = get_db();
    $nowUtc = gmdate('Y-m-d H:i:s');
    $expiredSubs = $db->prepare("
        SELECT s.id, s.user_id, u.role
        FROM subscriptions s
        JOIN users u ON u.id = s.user_id
        WHERE s.statut = 'actif' AND s.date_fin < ?
    ");
    $expiredSubs->execute([$nowUtc]);
    $rows = $expiredSubs->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;
    foreach ($rows as $row) {
        $db->beginTransaction();
        try {
            $db->prepare("UPDATE subscriptions SET statut = 'expire', updated_at = datetime('now') WHERE id = ?")
               ->execute([(int)$row['id']]);

            // À l'expiration, un animateur redevient membre basique
            $newRole = ($row['role'] === 'animateur') ? 'membre' : $row['role'];
            $db->prepare("UPDATE users SET role = ?, subscription_status = 'expired', auto_renew = 0 WHERE id = ?")
               ->execute([$newRole, (int)$row['user_id']]);

            if ($row['role'] === 'animateur') {
                $db->prepare("UPDATE lives SET status = 'brouillon' WHERE user_id = ? AND status = 'publie'")
                   ->execute([(int)$row['user_id']]);
            }
            $db->commit();
            $count++;
        } catch (Exception $e) {
            $db->rollBack();
        }
    }
    return $count;
}

/**
 * Calcule le statut détaillé d'un utilisateur à partir de son profil et de ses abonnements.
 */
function compute_member_status(array $user, ?array $latestSub, int $totalSubsCount, int $paidPaymentsCount, ?int $warningDays = null): array {
    $warnDays = $warningDays ?? get_renewal_warning_days();
    $nowTs = time();
    $userStatut = strtolower((string)($user['statut'] ?? 'actif'));

    // 7. Désinscrit : compte fermé ou résilié définitivement
    if ($userStatut === 'desinscrit' || !empty($user['deleted_at'])) {
        return [
            'code'      => 'desinscrit',
            'label'     => 'Désinscrit',
            'days_left' => 0,
            'date_fin'  => $latestSub['date_fin'] ?? null
        ];
    }

    if ($latestSub) {
        $subStatut = strtolower((string)($latestSub['statut'] ?? ''));
        $dateFin = $latestSub['date_fin'] ?? null;
        $finTs = $dateFin ? strtotime($dateFin) : 0;
        $autoRenew = (int)($latestSub['renouvellement_auto'] ?? 1);

        if ($subStatut === 'actif' && $finTs >= $nowTs) {
            $daysLeft = max(0, (int)ceil(($finTs - $nowTs) / 86400));

            // 6. En désinscription : arrêt demandé, actif jusqu'à la fin de la période payée
            if ($autoRenew === 0) {
                return [
                    'code'      => 'en_desinscription',
                    'label'     => 'En désinscription',
                    'days_left' => $daysLeft,
                    'date_fin'  => $dateFin
                ];
            }

            // 4. À renouveler : expire dans <= N jours
            if ($daysLeft <= $warnDays) {
                return [
                    'code'      => 'a_renouveler',
                    'label'     => 'À renouveler',
                    'days_left' => $daysLeft,
                    'date_fin'  => $dateFin
                ];
            }

            // 2. Abonné actif
            return [
                'code'      => 'abonne_actif',
                'label'     => 'Abonné actif',
                'days_left' => $daysLeft,
                'date_fin'  => $dateFin
            ];
        }

        if ($subStatut === 'annule') {
            return [
                'code'      => 'desinscrit',
                'label'     => 'Désinscrit',
                'days_left' => 0,
                'date_fin'  => $dateFin
            ];
        }

        // 5. Expiré
        return [
            'code'      => 'expire',
            'label'     => 'Expiré',
            'days_left' => 0,
            'date_fin'  => $dateFin
        ];
    }

    if ($totalSubsCount > 0 || $paidPaymentsCount > 0 || ($user['subscription_status'] ?? '') === 'expired') {
        return [
            'code'      => 'expire',
            'label'     => 'Expiré',
            'days_left' => 0,
            'date_fin'  => $user['subscription_expires_at'] ?? null
        ];
    }

    // 3. Non abonné : inscrit, n'a jamais payé
    return [
        'code'      => 'non_abonne',
        'label'     => 'Non abonné',
        'days_left' => 0,
        'date_fin'  => null
    ];
}

/**
 * Charge tous les comptes membres (hors propriétaire ou incluant selon $includeAdmins) avec leurs statuts calculés.
 */
function fetch_members_with_computed_status(bool $includeAdmins = false): array {
    sync_expired_subscriptions_and_roles();
    $db = get_db();
    $warnDays = get_renewal_warning_days();

    $where = $includeAdmins ? "1=1" : "u.role NOT IN ('proprietaire', 'admin')";
    $users = $db->query("
        SELECT u.*,
               (SELECT COUNT(*) FROM subscriptions s2 WHERE s2.user_id = u.id) AS total_subs,
               (SELECT COUNT(*) FROM payments p2 WHERE p2.user_id = u.id AND p2.statut = 'reussi') AS paid_payments
        FROM users u
        WHERE {$where}
        ORDER BY u.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $subsRows = $db->query("
        SELECT s.*, pl.code AS plan_code, pl.nom AS plan_nom, pl.devise
        FROM subscriptions s
        JOIN plans pl ON pl.id = s.plan_id
        ORDER BY
            CASE WHEN s.statut = 'actif' THEN 0 ELSE 1 END ASC,
            s.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $latestSubByUser = [];
    foreach ($subsRows as $s) {
        $uid = (int)$s['user_id'];
        if (!isset($latestSubByUser[$uid])) {
            $latestSubByUser[$uid] = $s;
        }
    }

    $result = [];
    foreach ($users as $u) {
        $uid = (int)$u['id'];
        $sub = $latestSubByUser[$uid] ?? null;
        $computed = compute_member_status(
            $u,
            $sub,
            (int)$u['total_subs'],
            (int)$u['paid_payments'],
            $warnDays
        );
        $u['latest_subscription'] = $sub;
        $u['computed_status'] = $computed['code'];
        $u['computed_status_label'] = $computed['label'];
        $u['days_left'] = $computed['days_left'];
        $u['date_fin_effective'] = $computed['date_fin'];
        $u['plan_label'] = $sub ? ($sub['plan_nom'] . ' (' . ucfirst($sub['periodicite']) . ')') : 'Aucun plan';
        $u['periodicite'] = $sub['periodicite'] ?? 'aucune';
        $result[] = $u;
    }

    return $result;
}
