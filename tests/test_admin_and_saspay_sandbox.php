<?php
/**
 * SUITE DE TESTS — ESPACE ADMIN COMPLET & INTÉGRATION SASPAY SANDBOX
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/totp.php';
require_once __DIR__ . '/../includes/member_status.php';
require_once __DIR__ . '/../includes/payment_service.php';
require_once __DIR__ . '/../includes/payments/SasPayGateway.php';

$pass = 0;
$fail = 0;
function check(string $label, bool $cond, string $detail = ''): void {
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "  [PASS] {$label}" . ($detail ? " ({$detail})" : "") . "\n";
    } else {
        $fail++;
        echo "  [FAIL] {$label}" . ($detail ? " ({$detail})" : "") . "\n";
    }
}

$db = get_db();

echo "=== 1. VERIFICATION SITE VIERGE & FORMULE UNIQUE ===\n";
$usersCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$owner = $db->query("SELECT * FROM users WHERE role = 'proprietaire' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$plans = $db->query("SELECT * FROM plans WHERE actif = 1")->fetchAll(PDO::FETCH_ASSOC);
check("Base vierge : exactement 1 utilisateur (propriétaire)", $usersCount === 1 && !empty($owner));
check("Aucun message de test", (int)$db->query("SELECT COUNT(*) FROM messages")->fetchColumn() === 0);
check("Aucun paiement de test", (int)$db->query("SELECT COUNT(*) FROM payments")->fetchColumn() === 0);
check("Formule unique Membre uniquement (aucun plan 24 €)", count($plans) === 1 && $plans[0]['code'] === 'membre');
check("Montants stockés en entiers (900 / 8900)", (int)$plans[0]['prix_mensuel_cents'] === 900 && (int)$plans[0]['prix_annuel_cents'] === 8900);

echo "\n=== 2. SECURITE, ROLES, MOT DE PASSE FORT & 2FA ===\n";
check("Mot de passe faible rejeté", !validate_strong_password('password123')['valid']);
check("Mot de passe fort accepté", validate_strong_password('OneVision#Admin2026!')['valid']);
$totpSecret = TotpAuth::generateSecret(16);
$totpCode = TotpAuth::getCode($totpSecret);
check("2FA TOTP génère et valide un code à 6 chiffres", strlen($totpCode) === 6 && TotpAuth::verifyCode($totpSecret, $totpCode));
check("2FA TOTP rejette un mauvais code", !TotpAuth::verifyCode($totpSecret, '000000') || $totpCode === '000000');

// Création temporaire d'un modérateur et d'un membre pour tester les permissions
$db->prepare("INSERT INTO users (full_name, email, password, role, statut) VALUES ('Mod Test', 'mod.test@example.com', ?, 'moderateur', 'actif')")->execute([password_hash('Mod#Strong2026!', PASSWORD_DEFAULT)]);
$modId = (int)$db->lastInsertId();
$db->prepare("INSERT INTO users (full_name, email, password, role, statut) VALUES ('Membre Test', 'membre.test@example.com', ?, 'membre', 'actif')")->execute([password_hash('Membre#2026!', PASSWORD_DEFAULT)]);
$memId = (int)$db->lastInsertId();

check("Propriétaire voit les revenus", user_has_permission((int)$owner['id'], 'voir_revenus'));
check("Modérateur peut modérer le contenu", user_has_permission($modId, 'moderer_contenu'));
check("Modérateur NE VOIT PAS les revenus", !user_has_permission($modId, 'voir_revenus'));
check("Modérateur NE GÈRE PAS les paiements", !user_has_permission($modId, 'gerer_paiements'));
check("Modérateur NE MODIFIE PAS les tarifs", !user_has_permission($modId, 'modifier_tarifs'));
check("Membre simple bloqué sur /admin", !is_admin_user(['role' => 'membre']));

echo "\n=== 3. ADAPTATEUR SASPAY SANDBOX, WEBHOOK HMAC & IDEMPOTENCE ===\n";
$testSecret = 'whsec_test_sandbox_secret_123456';
$gw = new SasPayGateway('sk_test_dummy_key', $testSecret, 'https://sandbox-api.saspay.me/api/v1');
check("Détection mode sandbox sur SasPayGateway", $gw->isSandbox() === true);

$ref = 'PAY-SBX-TEST-' . strtoupper(bin2hex(random_bytes(3)));
$db->prepare("
    INSERT INTO payments (user_id, plan_id, periodicite, montant, montant_cents, net_cents, devise, statut, reference_externe, provider, methode, is_sandbox)
    VALUES (?, ?, 'mensuel', 9.00, 900, 0, 'EUR', 'en_attente', ?, 'saspay', 'saspay', 1)
")->execute([$memId, (int)$plans[0]['id'], $ref]);

$rawPayload = json_encode([
    'id'    => 'evt_sbx_001',
    'event' => 'transaction.success',
    'data'  => [
        'id'         => 'txn_sbx_001',
        'reference'  => $ref,
        'method'     => 'mtn_bj',
        'net_amount' => '9.00',
        'fee'        => '0.00',
        'metadata'   => ['reference' => $ref]
    ]
]);
$ts = time();
$sig = hash_hmac('sha256', $ts . '.' . $rawPayload, $testSecret);

check("Signature webhook HMAC valide acceptée", $gw->verifyWebhookSignature($rawPayload, ['x-webhook-signature' => $sig, 'x-webhook-timestamp' => (string)$ts])['valid']);
check("Signature webhook falsifiée rejetée", !$gw->verifyWebhookSignature($rawPayload, ['x-webhook-signature' => str_repeat('a', 64), 'x-webhook-timestamp' => (string)$ts])['valid']);
check("Webhook expiré (>300s) rejeté", !$gw->verifyWebhookSignature($rawPayload, ['x-webhook-signature' => $sig, 'x-webhook-timestamp' => (string)($ts - 400)])['valid']);

$conf1 = PaymentService::confirmerPaiement($ref, ['id' => 'txn_sbx_001', 'method' => 'mtn_bj', 'net_amount' => '9.00'], true, $gw);
$conf2 = PaymentService::confirmerPaiement($ref, ['id' => 'txn_sbx_001', 'method' => 'mtn_bj', 'net_amount' => '9.00'], true, $gw);
$subCount = (int)$db->query("SELECT COUNT(*) FROM subscriptions WHERE user_id = {$memId}")->fetchColumn();
check("Activation paiement sandbox OK + 1 seul abonnement créé (idempotence)", !empty($conf1['success']) && !empty($conf2['already_paid']) && $subCount === 1);

$revSandbox = (int)$db->query("SELECT COALESCE(SUM(montant_cents), 0) FROM payments WHERE statut = 'reussi' AND is_sandbox = 1")->fetchColumn();
check("Revenus sandbox remontés en entiers (900 centimes)", $revSandbox === 900);

echo "\n=== 4. STATUTS MEMBRES AUTOMATIQUES & RETROGRADATION ANIMATEUR ===\n";
$memStatus = fetch_members_with_computed_status(false);
$foundMem = null;
foreach ($memStatus as $ms) {
    if ((int)$ms['id'] === $memId) $foundMem = $ms;
}
check("Statut calculé = abonne_actif après paiement", $foundMem && $foundMem['computed_status'] === 'abonne_actif');

// Passer le membre en animateur et faire expirer son abonnement -> doit redevenir membre
$db->prepare("UPDATE users SET role = 'animateur' WHERE id = ?")->execute([$memId]);
$db->prepare("UPDATE subscriptions SET date_fin = datetime('now', '-2 days') WHERE user_id = ?")->execute([$memId]);
sync_expired_subscriptions_and_roles();
$roleAfterExp = $db->query("SELECT role FROM users WHERE id = {$memId}")->fetchColumn();
check("Animateur expiré redevient automatiquement membre", $roleAfterExp === 'membre');

echo "\n=== 5. TRANSPARENCE CGU & INSCRIPTION ===\n";
$cguPhp = file_get_contents(__DIR__ . '/../conditions-generales.php');
$regPhp = file_get_contents(__DIR__ . '/../register.php');
check("Clause modération + confidentialité MP présente dans les CGU", strpos($cguPhp, 'consulter et modérer les échanges') !== false && strpos($cguPhp, 'Aucune messagerie privée') !== false);
check("Case obligatoire d'acceptation présente sur register.php", strpos($regPhp, 'accept_cgu_moderation') !== false);

echo "\nRESULTATS : {$pass} SUCCES / {$fail} ECHECS\n";
exit($fail > 0 ? 1 : 0);
