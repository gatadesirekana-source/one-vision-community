<?php
/**
 * ONE VISION COMMUNITY — PAGE DE RETOUR APRÈS PAIEMENT SASPAY
 *
 * RÈGLE DE SÉCURITÉ STRICTE :
 * Ne jamais faire confiance aux paramètres URL du navigateur (?status=success, etc.)
 * pour activer un abonnement. Seul un webhook signé ou une vérification serveur
 * auprès de l'API SasPay fait foi.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/payment_service.php';

$reference = trim($_GET['ref'] ?? $_GET['reference'] ?? $_GET['session_id'] ?? $_GET['checkout_session_id'] ?? '');
if ($reference === '' && !empty($_SESSION['last_payment_ref'])) {
    $reference = (string)$_SESSION['last_payment_ref'];
}

$db = get_db();
$payment = null;
if ($reference !== '') {
    $stmt = $db->prepare("
        SELECT p.*, u.email, u.full_name
        FROM payments p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.reference_externe = ? OR p.session_id = ? OR p.provider_payment_id = ?
        ORDER BY p.id DESC LIMIT 1
    ");
    $stmt->execute([$reference, $reference, $reference]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
}

$status = 'failed'; // 'success' | 'pending' | 'failed'
$message = "Aucune transaction correspondante n'a été trouvée.";
$planNom = 'Formule Membre';
$amountDisplay = '';
$periodicite = 'mensuel';

if ($payment) {
    $currency = strtoupper((string)($payment['devise'] ?: 'EUR'));
    $cents = (int)($payment['montant_cents'] ?: decimal_to_minor_units($payment['montant'], $currency));
    $amountDisplay = format_minor_amount($cents, $currency);
    $periodicite = (string)($payment['periodicite'] ?: 'mensuel');

    // Vérification STRICTEMENT côté serveur (BDD mise à jour par webhook OU appel API SasPay)
    $confirmation = PaymentService::confirmerPaiement($payment['reference_externe'], null, false);

    if (!empty($confirmation['success'])) {
        $status = 'success';
        $planNom = $confirmation['plan_nom'] ?? $planNom;
        $message = "Votre paiement de {$amountDisplay} a été confirmé par SasPay et votre abonnement est actif.";
    } elseif (!empty($confirmation['pending'])) {
        $status = 'pending';
        $message = "Votre paiement est actuellement en cours de confirmation auprès de SasPay. Cette page se mettra à jour automatiquement dès réception.";
    } else {
        $status = 'failed';
        $message = $confirmation['error'] ?? "Le règlement n'a pas été confirmé par SasPay.";
    }
}

$pageTitle = $status === 'success'
    ? "Paiement confirmé — One Vision Community"
    : ($status === 'pending' ? "Paiement en attente — One Vision Community" : "Paiement non confirmé — One Vision Community");
$hideHeaderNav = true;
require_once __DIR__ . '/includes/header.php';
?>
<main class="section" style="min-height:calc(100vh - 180px); display:flex; align-items:center; justify-content:center; padding:2rem 1rem; background:#f8fafc;">
  <div class="payment-status-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:20px; max-width:520px; width:100%; padding:2rem; text-align:center; box-shadow:0 12px 32px rgba(15,23,42,0.06);">
    <?php if ($status === 'success'): ?>
      <div style="width:56px; height:56px; margin:0 auto 1rem; border-radius:50%; background:#dcfce7; color:#15803d; display:flex; align-items:center; justify-content:center;">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"></polyline></svg>
      </div>
      <h1 style="font-size:1.45rem; font-weight:800; color:#0f172a; margin:0 0 0.5rem;">Paiement validé avec succès</h1>
      <p style="font-size:0.92rem; color:#475569; line-height:1.55; margin:0 0 1.25rem;"><?= htmlspecialchars($message) ?></p>
      <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:0.9rem 1rem; text-align:left; font-size:0.84rem; margin-bottom:1.5rem;">
        <div style="display:flex; justify-content:space-between; margin-bottom:0.35rem;"><span style="color:#64748b;">Référence</span><strong><?= htmlspecialchars($payment['reference_externe'] ?? $reference) ?></strong></div>
        <div style="display:flex; justify-content:space-between; margin-bottom:0.35rem;"><span style="color:#64748b;">Formule</span><strong><?= htmlspecialchars($planNom) ?> (<?= htmlspecialchars(ucfirst($periodicite)) ?>)</strong></div>
        <div style="display:flex; justify-content:space-between;"><span style="color:#64748b;">Montant</span><strong><?= htmlspecialchars($amountDisplay) ?></strong></div>
      </div>
      <a href="dashboard.php" class="btn btn-primary" style="width:100%; justify-content:center;">Accéder à mon espace membre →</a>

    <?php elseif ($status === 'pending'): ?>
      <div style="width:56px; height:56px; margin:0 auto 1rem; border-radius:50%; background:#fef3c7; color:#b45309; display:flex; align-items:center; justify-content:center;">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
      </div>
      <h1 style="font-size:1.4rem; font-weight:800; color:#0f172a; margin:0 0 0.5rem;">Paiement en attente de confirmation</h1>
      <p style="font-size:0.92rem; color:#475569; line-height:1.55; margin:0 0 1.35rem;"><?= htmlspecialchars($message) ?></p>
      <div style="display:flex; gap:0.65rem; flex-wrap:wrap; justify-content:center;">
        <a href="paiement-retour.php?ref=<?= urlencode($payment['reference_externe'] ?? $reference) ?>" class="btn btn-primary">Revérifier maintenant</a>
        <a href="choisir-abonnement.php" class="btn btn-secondary">Retour aux formules</a>
      </div>
      <script>
        setTimeout(function() {
          fetch('api/check-payment-status.php?ref=' + encodeURIComponent(<?= json_encode($payment['reference_externe'] ?? $reference) ?>))
            .then(function(r) { return r.json(); })
            .then(function(d) {
              if (d && (d.paid || d.status === 'echoue')) {
                window.location.reload();
              }
            })
            .catch(function() {});
        }, 4500);
      </script>

    <?php else: ?>
      <div style="width:56px; height:56px; margin:0 auto 1rem; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center;">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </div>
      <h1 style="font-size:1.4rem; font-weight:800; color:#0f172a; margin:0 0 0.5rem;">Paiement non validé</h1>
      <p style="font-size:0.92rem; color:#475569; line-height:1.55; margin:0 0 1.4rem;"><?= htmlspecialchars($message) ?></p>
      <a href="choisir-abonnement.php" class="btn btn-primary" style="width:100%; justify-content:center;">Réessayer le paiement</a>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
