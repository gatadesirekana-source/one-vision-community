<?php
/**
 * ONE VISION COMMUNITY — SERVICE DE PAIEMENT UNIFIÉ (ADAPTATEUR SASPAY + ENTIERS)
 *
 * Principes stricts :
 * 1. Montants stockés et calculés en nombres entiers (centimes / unités mineures).
 * 2. Passe par PaymentGatewayInterface (SasPayGateway par défaut) : passerelle isolée et remplaçable.
 * 3. Jamais d'activation sur la seule foi de la page de retour navigateur :
 *    seul un webhook signé ou une vérification serveur auprès de SasPay active/prolonge l'abonnement.
 * 4. Formule unique Membre (Mensuel ou Annuel), prix/devise lus en base (modifiables sans toucher au code).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/payments/PaymentGatewayInterface.php';
require_once __DIR__ . '/payments/SasPayGateway.php';

class PaymentService {

    public static function getGateway(): PaymentGatewayInterface {
        return new SasPayGateway();
    }

    /**
     * Retourne le montant entier (plus petite unité) pour un plan et une périodicité.
     */
    public static function calculerMontantCents(array $plan, string $periodicite): int {
        $periodicite = strtolower(trim($periodicite));
        $currency = strtoupper((string)($plan['devise'] ?? get_app_setting('currency', 'EUR')));
        if ($periodicite === 'annuel') {
            if (isset($plan['prix_annuel_cents']) && (int)$plan['prix_annuel_cents'] > 0) {
                return (int)$plan['prix_annuel_cents'];
            }
            return decimal_to_minor_units($plan['prix_annuel'] ?? 89, $currency);
        }
        if (isset($plan['prix_mensuel_cents']) && (int)$plan['prix_mensuel_cents'] > 0) {
            return (int)$plan['prix_mensuel_cents'];
        }
        return decimal_to_minor_units($plan['prix_mensuel'] ?? 9, $currency);
    }

    /**
     * Rétrocompatibilité : montant décimal dérivé de l'entier.
     */
    public static function calculerMontantFormule(array $plan, string $periodicite, ?array $currentSubscription = null): float {
        $currency = strtoupper((string)($plan['devise'] ?? get_app_setting('currency', 'EUR')));
        $cents = self::calculerMontantCents($plan, $periodicite);
        return (float)cents_to_api_decimal($cents, $currency);
    }

    /**
     * Crée un paiement en attente en base et initialise la session auprès de SasPay (live ou sandbox).
     */
    public static function creerPaiement(array $utilisateur, array $plan, string $periodicite, ?PaymentGatewayInterface $gateway = null): array {
        $periodicite = in_array(strtolower($periodicite), ['annuel', 'mensuel'], true) ? strtolower($periodicite) : 'mensuel';
        $currency = strtoupper(trim((string)($plan['devise'] ?? get_app_setting('currency', 'EUR'))));
        $amountCents = self::calculerMontantCents($plan, $periodicite);
        $amountDecimal = (float)cents_to_api_decimal($amountCents, $currency);
        $userId = (int)$utilisateur['id'];
        $planId = (int)$plan['id'];
        $planCode = (string)($plan['code'] ?? 'membre');
        $planNom = (string)($plan['nom'] ?? 'Formule Membre');

        $mode = strtolower(trim(getenv('PAIEMENT_MODE') ?: (defined('PAIEMENT_MODE') ? PAIEMENT_MODE : 'saspay')));
        $db = get_db();

        // Mode simulation explicite (réservé aux tests unitaires automatisés)
        if ($mode === 'simulation') {
            $reference = 'PAY-SIM-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $db->prepare("
                INSERT INTO payments (
                    user_id, plan_id, periodicite, montant, montant_cents, net_cents, devise,
                    statut, reference_externe, provider, methode, payment_method_detail, is_sandbox, date_paiement, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', ?, 'simulation', 'simulation', 'Sandbox simulation', 1, datetime('now'), datetime('now'))
            ");
            $stmt->execute([$userId, $planId, $periodicite, $amountDecimal, $amountCents, $amountCents, $currency, $reference]);

            return [
                'success'       => true,
                'mode'          => 'simulation',
                'is_sandbox'    => true,
                'payment_id'    => (int)$db->lastInsertId(),
                'reference'     => $reference,
                'montant_cents' => $amountCents,
                'montant'       => $amountDecimal,
                'devise'        => $currency,
                'plan_id'       => $planId,
                'plan_code'     => $planCode,
                'plan_nom'      => $planNom,
                'periodicite'   => $periodicite,
                'user_id'       => $userId
            ];
        }

        // Mode passerelle SasPay (Sandbox ou Production selon SASPAY_BASE_URL / SASPAY_API_KEY)
        $gw = $gateway ?? self::getGateway();
        $isSandbox = $gw->isSandbox();
        $prefix = $isSandbox ? 'PAY-SBX-' : 'PAY-SAS-';
        $reference = $prefix . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));

        try {
            $stmt = $db->prepare("
                INSERT INTO payments (
                    user_id, plan_id, periodicite, montant, montant_cents, net_cents, devise,
                    statut, reference_externe, provider, methode, payment_method_detail, is_sandbox, date_paiement, updated_at
                ) VALUES (?, ?, ?, ?, ?, 0, ?, 'en_attente', ?, ?, 'saspay', 'SasPay (en attente)', ?, datetime('now'), datetime('now'))
            ");
            $stmt->execute([
                $userId, $planId, $periodicite, $amountDecimal, $amountCents, $currency,
                $reference, $gw->getProviderName(), $isSandbox ? 1 : 0
            ]);
            $paymentId = (int)$db->lastInsertId();

            $customerName = trim((string)($utilisateur['full_name'] ?? ''));
            if ($customerName === '') {
                $customerName = (string)($utilisateur['email'] ?? 'Membre One Vision');
            }
            $periodLabel = ($periodicite === 'annuel') ? 'Annuel' : 'Mensuel';
            $returnUrl = rtrim(APP_URL, '/') . '/paiement-retour.php?ref=' . urlencode($reference);

            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['last_payment_ref'] = $reference;
                $_SESSION['last_payment_plan'] = $planCode;
                $_SESSION['last_payment_period'] = $periodicite;
            }

            $checkoutRes = $gw->createCheckout([
                'amount_cents'   => $amountCents,
                'currency'       => $currency,
                'description'    => "One Vision Community — {$planNom} ({$periodLabel})",
                'customer_email' => (string)($utilisateur['email'] ?? ''),
                'customer_name'  => $customerName,
                'customer_phone' => (string)($utilisateur['phone'] ?? $utilisateur['telephone'] ?? ''),
                'return_url'     => $returnUrl,
                'reference'      => $reference,
                'metadata'       => [
                    'payment_id'  => $paymentId,
                    'reference'   => $reference,
                    'user_id'     => $userId,
                    'plan_id'     => $planId,
                    'plan_code'   => $planCode,
                    'periodicite' => $periodicite,
                    'is_sandbox'  => $isSandbox ? 1 : 0
                ]
            ]);

            if (!$checkoutRes['success']) {
                $db->prepare("UPDATE payments SET statut = 'echoue', updated_at = datetime('now') WHERE id = ?")->execute([$paymentId]);
                return [
                    'success' => false,
                    'error'   => "SasPay : " . ($checkoutRes['error'] ?? "Impossible d'initialiser la session de paiement.")
                ];
            }

            $sessionId = $checkoutRes['session_id'] ?? null;
            $checkoutUrl = $checkoutRes['checkout_url'] ?? null;

            $db->prepare("UPDATE payments SET session_id = ?, checkout_url = ?, updated_at = datetime('now') WHERE id = ?")
               ->execute([$sessionId, $checkoutUrl, $paymentId]);

            return [
                'success'       => true,
                'mode'          => $gw->getProviderName(),
                'is_sandbox'    => $isSandbox,
                'payment_id'    => $paymentId,
                'reference'     => $reference,
                'session_id'    => $sessionId,
                'checkout_url'  => $checkoutUrl,
                'montant_cents' => $amountCents,
                'montant'       => $amountDecimal,
                'devise'        => $currency,
                'plan_id'       => $planId,
                'plan_code'     => $planCode,
                'plan_nom'      => $planNom,
                'periodicite'   => $periodicite,
                'user_id'       => $userId
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error'   => "Erreur d'initialisation du paiement : " . $e->getMessage()
            ];
        }
    }

    /**
     * Confirme un paiement et active/prolonge l'abonnement de façon atomique.
     *
     * SÉCURITÉ : Si le paiement est via SasPay et que $verifiedByWebhook === false,
     * la vérification serveur auprès de l'API SasPay est OBLIGATOIRE.
     */
    public static function confirmerPaiement(
        string $reference,
        ?array $webhookTransactionData = null,
        bool $verifiedByWebhook = false,
        ?PaymentGatewayInterface $gateway = null
    ): array {
        $db = get_db();

        $stmtPay = $db->prepare("
            SELECT * FROM payments
            WHERE reference_externe = ? OR session_id = ? OR provider_payment_id = ?
            ORDER BY id DESC LIMIT 1
        ");
        $stmtPay->execute([$reference, $reference, $reference]);
        $payment = $stmtPay->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            return ['success' => false, 'status' => 'not_found', 'error' => "Référence de transaction introuvable."];
        }

        // Idempotence : déjà confirmé
        if ($payment['statut'] === 'reussi' && !empty($payment['subscription_id'])) {
            $stmtSub = $db->prepare("
                SELECT s.*, p.code AS plan_code, p.nom AS plan_nom
                FROM subscriptions s
                JOIN plans p ON s.plan_id = p.id
                WHERE s.id = ?
            ");
            $stmtSub->execute([$payment['subscription_id']]);
            $sub = $stmtSub->fetch(PDO::FETCH_ASSOC);
            return [
                'success'         => true,
                'already_paid'    => true,
                'status'          => 'reussi',
                'subscription_id' => (int)$payment['subscription_id'],
                'plan_code'       => $sub['plan_code'] ?? 'membre',
                'plan_nom'        => $sub['plan_nom'] ?? 'Formule Membre',
                'periodicite'     => $sub['periodicite'] ?? ($payment['periodicite'] ?: 'mensuel'),
                'subscription'    => $sub
            ];
        }

        if ($payment['statut'] === 'rembourse') {
            return ['success' => false, 'status' => 'rembourse', 'error' => "Cette transaction a été remboursée."];
        }

        if ($payment['statut'] === 'echoue' && !$verifiedByWebhook) {
            return [
                'success' => false,
                'failed'  => true,
                'status'  => 'echoue',
                'error'   => "Le règlement a échoué ou a été annulé."
            ];
        }

        $currency = strtoupper((string)($payment['devise'] ?: 'EUR'));
        $methodDetail = (string)($payment['payment_method_detail'] ?? '');
        $providerPaymentId = $payment['provider_payment_id'] ?? null;
        $feeCents = (int)($payment['frais_cents'] ?? 0);
        $netCents = (int)($payment['net_cents'] ?? 0);

        // Vérification obligatoire côté serveur pour SasPay si non issu d'un webhook authentifié
        if (($payment['provider'] === 'saspay' || $payment['methode'] === 'saspay') && !$verifiedByWebhook) {
            $gw = $gateway ?? self::getGateway();
            $check = $gw->verifyPayment((string)($payment['session_id'] ?: $payment['reference_externe']), $providerPaymentId, $currency);

            if (!$check['success']) {
                return [
                    'success' => false,
                    'pending' => true,
                    'status'  => 'en_attente',
                    'error'   => $check['error'] ?? "Vérification SasPay en attente."
                ];
            }

            if ($check['status'] === 'echoue') {
                $db->prepare("UPDATE payments SET statut = 'echoue', updated_at = datetime('now') WHERE id = ?")
                   ->execute([(int)$payment['id']]);
                return [
                    'success' => false,
                    'failed'  => true,
                    'status'  => 'echoue',
                    'error'   => "Le règlement n'a pas abouti auprès de SasPay."
                ];
            }

            if ($check['status'] === 'rembourse') {
                $db->prepare("UPDATE payments SET statut = 'rembourse', refunded_at = datetime('now'), updated_at = datetime('now') WHERE id = ?")
                   ->execute([(int)$payment['id']]);
                return [
                    'success' => false,
                    'status'  => 'rembourse',
                    'error'   => "Ce paiement a été remboursé."
                ];
            }

            if ($check['status'] !== 'reussi') {
                return [
                    'success' => false,
                    'pending' => true,
                    'status'  => 'en_attente',
                    'error'   => "En attente de confirmation définitive par SasPay."
                ];
            }

            $providerPaymentId = $check['provider_payment_id'] ?: $providerPaymentId;
            $methodDetail = $check['payment_method_detail'] ?: $methodDetail;
            $feeCents = $check['frais_cents'] ?: $feeCents;
            $netCents = $check['net_cents'] ?: $netCents;
        } elseif ($verifiedByWebhook && is_array($webhookTransactionData)) {
            $providerPaymentId = $webhookTransactionData['id'] ?? $webhookTransactionData['transaction_id'] ?? $providerPaymentId;
            $rawMethod = (string)($webhookTransactionData['method'] ?? $webhookTransactionData['payment_method'] ?? $webhookTransactionData['network'] ?? '');
            if ($rawMethod !== '') {
                $methodDetail = SasPayGateway::classifyPaymentMethod($rawMethod);
            }
            if (isset($webhookTransactionData['fee'])) {
                $feeCents = decimal_to_minor_units($webhookTransactionData['fee'], $currency);
            }
            if (isset($webhookTransactionData['net_amount'])) {
                $netCents = decimal_to_minor_units($webhookTransactionData['net_amount'], $currency);
            }
        }

        $userId = (int)$payment['user_id'];
        $stmtUser = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmtUser->execute([$userId]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return ['success' => false, 'error' => "Utilisateur associé introuvable."];
        }
        if (in_array(($user['statut'] ?? 'actif'), ['suspendu', 'banni'], true)) {
            return ['success' => false, 'error' => "Ce compte est suspendu ou banni."];
        }

        // Déterminer le plan (Formule unique Membre par défaut) et la périodicité
        $targetPlan = null;
        if (!empty($payment['plan_id'])) {
            $stPl = $db->prepare("SELECT * FROM plans WHERE id = ?");
            $stPl->execute([(int)$payment['plan_id']]);
            $targetPlan = $stPl->fetch(PDO::FETCH_ASSOC);
        }
        if (!$targetPlan) {
            $targetPlan = $db->query("SELECT * FROM plans WHERE code = 'membre' LIMIT 1")->fetch(PDO::FETCH_ASSOC)
                       ?: $db->query("SELECT * FROM plans WHERE actif = 1 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
        if (!$targetPlan) {
            return ['success' => false, 'error' => "Formule d'abonnement introuvable."];
        }

        $targetPeriodicite = in_array(($payment['periodicite'] ?? ''), ['annuel', 'mensuel'], true)
            ? $payment['periodicite']
            : 'mensuel';

        $amountCents = (int)($payment['montant_cents'] ?? 0);
        if ($amountCents <= 0) {
            $amountCents = decimal_to_minor_units($payment['montant'] ?? 0, $currency);
        }
        if ($netCents <= 0) {
            $netCents = max(0, $amountCents - $feeCents);
        }
        if ($methodDetail === '' || $methodDetail === 'SasPay (en attente)') {
            $methodDetail = ($payment['methode'] === 'simulation') ? 'Sandbox simulation' : 'SasPay (Carte / Mobile Money)';
        }

        // TRANSACTION ATOMIQUE : activation ou prolongation de l'abonnement
        $db->beginTransaction();
        try {
            $nowUtc = gmdate('Y-m-d H:i:s');
            $duration = ($targetPeriodicite === 'annuel') ? '+1 year' : '+1 month';

            // Si un abonnement actif existe déjà avec une date_fin future, prolonger à partir de date_fin
            $stmtCurSub = $db->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND statut = 'actif' ORDER BY id DESC LIMIT 1");
            $stmtCurSub->execute([$userId]);
            $existingActive = $stmtCurSub->fetch(PDO::FETCH_ASSOC);

            $baseStart = $nowUtc;
            if ($existingActive && !empty($existingActive['date_fin']) && $existingActive['date_fin'] > $nowUtc) {
                $baseStart = $existingActive['date_fin'];
            }
            $dateFin = gmdate('Y-m-d H:i:s', strtotime($duration, strtotime($baseStart)));

            // Clôturer les anciens abonnements actifs pour maintenir l'unicité
            $db->prepare("
                UPDATE subscriptions
                SET statut = 'annule', date_resiliation = datetime('now'), renouvellement_auto = 0, updated_at = datetime('now')
                WHERE user_id = ? AND statut = 'actif'
            ")->execute([$userId]);

            $amountDecimal = (float)cents_to_api_decimal($amountCents, $currency);

            $stmtNewSub = $db->prepare("
                INSERT INTO subscriptions (
                    user_id, plan_id, periodicite, prix_paye, prix_paye_cents, statut,
                    date_debut, date_fin, renouvellement_auto, reference_paiement, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, 'actif', ?, ?, 1, ?, datetime('now'), datetime('now'))
            ");
            $stmtNewSub->execute([
                $userId,
                (int)$targetPlan['id'],
                $targetPeriodicite,
                $amountDecimal,
                $amountCents,
                $nowUtc,
                $dateFin,
                $payment['reference_externe']
            ]);
            $newSubId = (int)$db->lastInsertId();

            // Mettre à jour le paiement
            $db->prepare("
                UPDATE payments
                SET statut = 'reussi',
                    subscription_id = ?,
                    montant_cents = ?,
                    frais_cents = ?,
                    net_cents = ?,
                    provider_payment_id = ?,
                    payment_method_detail = ?,
                    updated_at = datetime('now')
                WHERE id = ?
            ")->execute([
                $newSubId,
                $amountCents,
                $feeCents,
                $netCents,
                $providerPaymentId,
                $methodDetail,
                (int)$payment['id']
            ]);

            // Mettre à jour l'utilisateur (les rôles admin/modérateur/animateur sont préservés)
            $currentRole = get_user_role($user);
            $newRole = in_array($currentRole, ['proprietaire', 'admin_delegue', 'moderateur', 'animateur'], true)
                ? $currentRole
                : 'membre';

            $db->prepare("
                UPDATE users
                SET role = ?,
                    statut = 'actif',
                    subscription_status = 'active',
                    subscription_plan = ?,
                    subscription_started_at = ?,
                    subscription_expires_at = ?,
                    auto_renew = 1
                WHERE id = ?
            ")->execute([$newRole, $targetPlan['code'], $nowUtc, $dateFin, $userId]);

            if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $userId) {
                $_SESSION['user_role'] = $newRole;
            }

            $db->commit();

            return [
                'success'         => true,
                'status'          => 'reussi',
                'subscription_id' => $newSubId,
                'plan_code'       => $targetPlan['code'],
                'plan_nom'        => $targetPlan['nom'],
                'new_role'        => $newRole,
                'periodicite'     => $targetPeriodicite,
                'date_fin'        => $dateFin,
                'montant_cents'   => $amountCents
            ];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return [
                'success' => false,
                'error'   => "Erreur lors de l'activation atomique de l'abonnement : " . $e->getMessage()
            ];
        }
    }

    /**
     * Tâche de rattrapage / resynchronisation à la demande auprès de SasPay pour les paiements en attente.
     */
    public static function resyncPendingPayments(?int $specificPaymentId = null, ?PaymentGatewayInterface $gateway = null): array {
        $db = get_db();
        $gw = $gateway ?? self::getGateway();

        if ($specificPaymentId !== null) {
            $stmt = $db->prepare("SELECT * FROM payments WHERE id = ?");
            $stmt->execute([$specificPaymentId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rows = $db->query("
                SELECT * FROM payments
                WHERE statut = 'en_attente' AND provider = 'saspay'
                ORDER BY id DESC LIMIT 100
            ")->fetchAll(PDO::FETCH_ASSOC);
        }

        $stats = [
            'checked'   => 0,
            'confirmed' => 0,
            'failed'    => 0,
            'pending'   => 0,
            'errors'    => []
        ];

        foreach ($rows as $pay) {
            $stats['checked']++;
            $ref = (string)($pay['reference_externe'] ?: $pay['session_id']);
            if ($ref === '') {
                continue;
            }
            $res = self::confirmerPaiement($ref, null, false, $gw);
            if (!empty($res['success'])) {
                $stats['confirmed']++;
            } elseif (!empty($res['failed'])) {
                $stats['failed']++;
            } elseif (!empty($res['pending'])) {
                $stats['pending']++;
            } else {
                $stats['errors'][] = "Paiement #{$pay['id']}: " . ($res['error'] ?? 'Erreur inconnue');
            }
        }

        return $stats;
    }
}

function creerPaiement($utilisateur, $plan, string $periodicite): array {
    if (is_string($plan)) {
        $db = get_db();
        $stmt = $db->prepare("SELECT * FROM plans WHERE code = ?");
        $stmt->execute([$plan]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            return ['success' => false, 'error' => "Formule demandée introuvable."];
        }
    }
    return PaymentService::creerPaiement($utilisateur, $plan, $periodicite);
}

function confirmerPaiement(string $reference, ?array $transactionData = null, bool $verifiedByWebhook = false): array {
    return PaymentService::confirmerPaiement($reference, $transactionData, $verifiedByWebhook);
}
