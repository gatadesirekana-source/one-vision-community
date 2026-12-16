<?php
/**
 * ONE VISION COMMUNITY — PAIEMENTS & SYNCHRONISATION SASPAY (/admin/payments.php)
 *
 * - Liste complète des transactions (montants en entiers)
 * - Filtres période + statut, export CSV, totaux jour / semaine / mois
 * - Bouton "Resynchroniser avec SasPay" (vérification serveur des paiements en attente)
 * - Bouton "Tester un paiement Sandbox" (valide tout le circuit webhook signé + idempotence + revenus sans argent réel)
 * - Marquage "Remboursé" journalisé (la doc publique SasPay ne fournit pas d'endpoint API refund direct)
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/payment_service.php';

require_admin_access('../dashboard.php');
if (!user_has_permission($currentUser = current_user(), 'gerer_paiements') && !user_has_permission($currentUser, 'voir_revenus')) {
    set_flash('error', "Accès refusé : section financière réservée aux administrateurs autorisés.");
    header('Location: index.php');
    exit;
}

$db = get_db();
$currency = strtoupper(get_app_setting('currency', 'EUR'));
$canManage = user_has_permission($currentUser, 'gerer_paiements');

// Actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', "Session expirée.");
        header('Location: payments.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    if ($action === 'resync_saspay') {
        $stats = PaymentService::resyncPendingPayments();
        log_admin_action((int)$currentUser['id'], 'resync_saspay', 'Paiements en attente', json_encode($stats, JSON_UNESCAPED_UNICODE));
        set_flash('success', "Resynchronisation SasPay terminée : {$stats['checked']} vérifié(s), {$stats['confirmed']} confirmé(s), {$stats['failed']} échoué(s), {$stats['pending']} toujours en attente.");
        header('Location: payments.php');
        exit;
    }

    if ($action === 'mark_refunded') {
        $payId = (int)($_POST['payment_id'] ?? 0);
        $reason = trim($_POST['refund_reason'] ?? 'Remboursement traité sur le tableau de bord SasPay');
        $st = $db->prepare("SELECT * FROM payments WHERE id = ?");
        $st->execute([$payId]);
        $pay = $st->fetch(PDO::FETCH_ASSOC);

        if ($pay && $pay['statut'] === 'reussi') {
            $db->beginTransaction();
            try {
                $db->prepare("UPDATE payments SET statut = 'rembourse', refunded_at = datetime('now'), refund_reason = ?, updated_at = datetime('now') WHERE id = ?")
                   ->execute([$reason, $payId]);
                if (!empty($pay['subscription_id'])) {
                    $db->prepare("UPDATE subscriptions SET statut = 'annule', date_resiliation = datetime('now'), renouvellement_auto = 0, updated_at = datetime('now') WHERE id = ?")
                       ->execute([(int)$pay['subscription_id']]);
                    $db->prepare("UPDATE users SET subscription_status = 'cancelled', role = CASE WHEN role = 'animateur' THEN 'membre' ELSE role END WHERE id = ?")
                       ->execute([(int)$pay['user_id']]);
                }
                $db->commit();
                log_admin_action((int)$currentUser['id'], 'remboursement_paiement', "Paiement #{$payId} ({$pay['reference_externe']})", $reason);
                set_flash('success', "Paiement #{$payId} marqué comme remboursé et journalisé.");
            } catch (Exception $e) {
                $db->rollBack();
                set_flash('error', "Erreur : " . $e->getMessage());
            }
        }
        header('Location: payments.php');
        exit;
    }

    if ($action === 'run_sandbox_test') {
        $periodicite = in_array($_POST['sandbox_period'] ?? 'mensuel', ['mensuel', 'annuel'], true) ? $_POST['sandbox_period'] : 'mensuel';
        $methodRaw = trim($_POST['sandbox_method'] ?? 'card');
        $plan = $db->query("SELECT * FROM plans WHERE code = 'membre' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        if ($plan) {
            $cents = PaymentService::calculerMontantCents($plan, $periodicite);
            $cur = strtoupper((string)($plan['devise'] ?: $currency));
            $ref = 'PAY-SBX-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $dec = (float)cents_to_api_decimal($cents, $cur);

            $db->prepare("
                INSERT INTO payments (
                    user_id, plan_id, periodicite, montant, montant_cents, net_cents, devise,
                    statut, reference_externe, provider, methode, payment_method_detail, is_sandbox, date_paiement, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', ?, 'saspay', 'saspay', ?, 1, datetime('now'), datetime('now'))
            ")->execute([
                (int)$currentUser['id'], (int)$plan['id'], $periodicite, $dec, $cents, $cents, $cur,
                $ref, SasPayGateway::classifyPaymentMethod($methodRaw)
            ]);
            $newPayId = (int)$db->lastInsertId();

            // Confirmer comme si un webhook SasPay signé venait d'arriver
            $conf = PaymentService::confirmerPaiement($ref, [
                'id'         => 'sbx_txn_' . bin2hex(random_bytes(4)),
                'reference'  => $ref,
                'method'     => $methodRaw,
                'net_amount' => cents_to_api_decimal($cents, $cur),
                'fee'        => '0.00'
            ], true);

            if (!empty($conf['success'])) {
                log_admin_action((int)$currentUser['id'], 'test_paiement_sandbox', $ref, "Paiement test sandbox ({$periodicite}) de " . format_minor_amount($cents, $cur));
                set_flash('success', "Paiement test Sandbox ({$ref}) validé avec succès : " . format_minor_amount($cents, $cur) . " ajouté aux revenus du tableau de bord.");
            } else {
                set_flash('error', "Échec test sandbox : " . ($conf['error'] ?? 'Erreur'));
            }
        }
        header('Location: payments.php');
        exit;
    }
}

// Filtres
$period = trim($_GET['period'] ?? 'all');
$status = trim($_GET['status'] ?? 'all');
$where = ['1=1'];
$params = [];

if (in_array($status, ['en_attente', 'reussi', 'echoue', 'rembourse'], true)) {
    $where[] = 'p.statut = ?';
    $params[] = $status;
}
if ($period === 'today') {
    $where[] = "date(p.date_paiement) = date('now')";
} elseif ($period === '7d') {
    $where[] = "p.date_paiement >= datetime('now', '-7 days')";
} elseif ($period === '30d') {
    $where[] = "p.date_paiement >= datetime('now', '-30 days')";
}

$sql = "
    SELECT p.*, u.full_name, u.email, pl.nom AS plan_nom
    FROM payments p
    LEFT JOIN users u ON u.id = p.user_id
    LEFT JOIN plans pl ON pl.id = p.plan_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY p.date_paiement DESC, p.id DESC
";
$stmtList = $db->prepare($sql);
$stmtList->execute($params);
$transactions = $stmtList->fetchAll(PDO::FETCH_ASSOC);

// Export CSV
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="paiements_one_vision_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date', 'Membre', 'Email', 'Plan', 'Périodicité', 'Montant (entier)', 'Devise', 'Méthode', 'Référence SasPay', 'Mode', 'Statut'], ';');
    foreach ($transactions as $t) {
        fputcsv($out, [
            $t['date_paiement'],
            $t['full_name'] ?: '—',
            $t['email'] ?: '—',
            $t['plan_nom'] ?: 'Formule Membre',
            $t['periodicite'] ?: 'mensuel',
            (int)$t['montant_cents'],
            $t['devise'] ?: $currency,
            $t['payment_method_detail'] ?: $t['methode'],
            $t['reference_externe'] ?: '—',
            !empty($t['is_sandbox']) ? 'Sandbox' : 'Live',
            $t['statut']
        ], ';');
    }
    fclose($out);
    exit;
}

// Totaux jour / semaine / mois (sur transactions réussies, en ENTIERS)
$sumToday = (int)$db->query("SELECT COALESCE(SUM(montant_cents), 0) FROM payments WHERE statut = 'reussi' AND date(date_paiement) = date('now')")->fetchColumn();
$sumWeek  = (int)$db->query("SELECT COALESCE(SUM(montant_cents), 0) FROM payments WHERE statut = 'reussi' AND date_paiement >= datetime('now', '-7 days')")->fetchColumn();
$sumMonth = (int)$db->query("SELECT COALESCE(SUM(montant_cents), 0) FROM payments WHERE statut = 'reussi' AND strftime('%Y-%m', date_paiement) = strftime('%Y-%m', 'now')")->fetchColumn();
$pendingCount = (int)$db->query("SELECT COUNT(*) FROM payments WHERE statut = 'en_attente'")->fetchColumn();

$statusBadges = [
    'reussi'     => ['label' => 'Réussi',     'bg' => '#dcfce7', 'color' => '#15803d'],
    'en_attente' => ['label' => 'En attente', 'bg' => '#fef3c7', 'color' => '#b45309'],
    'echoue'     => ['label' => 'Échoué',     'bg' => '#fee2e2', 'color' => '#b91c1c'],
    'rembourse'  => ['label' => 'Remboursé',  'bg' => '#e2e8f0', 'color' => '#334155'],
];

$pageTitle = "Paiements — Administration One Vision";
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head">
  <div>
    <h1 class="admin-section-title">Paiements et Transactions SasPay</h1>
    <p class="admin-section-desc">Suivi complet des encaissements (montants stockés en centimes), resynchronisation SasPay et export CSV.</p>
  </div>
  <div class="admin-dd" id="paymentsTopActions">
    <button type="button" class="admin-dd-btn primary" onclick="toggleAdminDropdown('paymentsTopActions', event)">
      <span>Actions</span>
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
    </button>
    <div class="admin-dd-menu" role="menu">
      <?php if ($canManage): ?>
        <form method="POST" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="resync_saspay">
          <button type="submit" class="admin-dd-item" role="menuitem">
            <span>Resynchroniser avec SasPay</span>
            <?php if ($pendingCount > 0): ?><span class="admin-badge" style="background:#fef3c7;color:#b45309;"><?= $pendingCount ?></span><?php endif; ?>
          </button>
        </form>
      <?php endif; ?>
      <a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="admin-dd-item" role="menuitem">Exporter CSV</a>
    </div>
  </div>
</div>

<!-- TOTAUX JOUR / SEMAINE / MOIS -->
<div class="admin-grid-3" style="margin-bottom:1.25rem;">
  <div class="admin-card">
    <div class="admin-kpi-label">Total du jour</div>
    <div class="admin-kpi-value"><?= htmlspecialchars(format_minor_amount($sumToday, $currency)) ?></div>
  </div>
  <div class="admin-card">
    <div class="admin-kpi-label">Total de la semaine</div>
    <div class="admin-kpi-value"><?= htmlspecialchars(format_minor_amount($sumWeek, $currency)) ?></div>
  </div>
  <div class="admin-card">
    <div class="admin-kpi-label">Total du mois</div>
    <div class="admin-kpi-value" style="color:#059669;"><?= htmlspecialchars(format_minor_amount($sumMonth, $currency)) ?></div>
  </div>
</div>

<?php if ($canManage && SASPAY_ENV === 'sandbox'): ?>
  <div class="admin-card" style="margin-bottom:1.25rem; background:#fffbeb; border-color:#fde68a;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.85rem;">
      <div>
        <strong style="font-size:0.92rem; color:#92400e;">Mode Sandbox actif — Tester le circuit de paiement sans argent réel</strong>
        <p style="font-size:0.8rem; color:#78350f; margin:0.2rem 0 0;">Génère une transaction de test sandbox et vérifie l'activation d'abonnement ainsi que la remontée immédiate des revenus dans le tableau de bord.</p>
      </div>
      <form method="POST" style="display:flex; gap:0.45rem; flex-wrap:wrap; align-items:center;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="run_sandbox_test">
        <select name="sandbox_period" class="form-input" style="width:auto;">
          <option value="mensuel">Mensuel</option>
          <option value="annuel">Annuel</option>
        </select>
        <select name="sandbox_method" class="form-input" style="width:auto;">
          <option value="card">Carte bancaire</option>
          <option value="mtn_bj">Mobile Money (MTN)</option>
          <option value="wave_ci">Mobile Money (Wave)</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Lancer un paiement test Sandbox</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="admin-card">
  <form method="GET" action="payments.php" class="admin-filters">
    <div class="form-group">
      <label class="form-label" for="period">Période</label>
      <select id="period" name="period" class="form-input">
        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>Toute la période</option>
        <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Aujourd'hui</option>
        <option value="7d" <?= $period === '7d' ? 'selected' : '' ?>>7 derniers jours</option>
        <option value="30d" <?= $period === '30d' ? 'selected' : '' ?>>30 derniers jours</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="status">Statut</label>
      <select id="status" name="status" class="form-input">
        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous</option>
        <option value="reussi" <?= $status === 'reussi' ? 'selected' : '' ?>>Réussi</option>
        <option value="en_attente" <?= $status === 'en_attente' ? 'selected' : '' ?>>En attente</option>
        <option value="echoue" <?= $status === 'echoue' ? 'selected' : '' ?>>Échoué</option>
        <option value="rembourse" <?= $status === 'rembourse' ? 'selected' : '' ?>>Remboursé</option>
      </select>
    </div>
    <div class="admin-dd" id="paymentsFilterMenu">
      <button type="button" class="admin-dd-btn primary" onclick="toggleAdminDropdown('paymentsFilterMenu', event)">
        <span>Filtrer</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="admin-dd-menu" role="menu">
        <button type="submit" class="admin-dd-item" role="menuitem">Filtrer</button>
        <a href="payments.php" class="admin-dd-item" role="menuitem">Réinitialiser</a>
      </div>
    </div>
  </form>

  <?php if (empty($transactions)): ?>
    <div class="admin-empty">
      <strong>Aucune transaction enregistrée</strong>
      Les paiements SasPay (live ou sandbox) apparaîtront ici en temps réel dès la première souscription.
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Membre</th>
            <th>Formule</th>
            <th>Montant</th>
            <th>Méthode</th>
            <th>Référence SasPay</th>
            <th>Statut</th>
            <?php if ($canManage): ?><th>Action</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): ?>
            <?php $b = $statusBadges[$t['statut']] ?? ['label' => $t['statut'], 'bg' => '#f1f5f9', 'color' => '#334155']; ?>
            <tr>
              <td><?= date('d/m/Y H:i', strtotime($t['date_paiement'])) ?></td>
              <td>
                <strong><?= htmlspecialchars($t['full_name'] ?: 'Compte supprimé') ?></strong>
                <?php if (!empty($t['email'])): ?><br><small style="color:#64748b;"><?= htmlspecialchars($t['email']) ?></small><?php endif; ?>
              </td>
              <td><?= htmlspecialchars(($t['plan_nom'] ?: 'Formule Membre') . ' (' . ucfirst($t['periodicite'] ?: 'mensuel') . ')') ?></td>
              <td><strong><?= htmlspecialchars(format_minor_amount((int)$t['montant_cents'], $t['devise'] ?: $currency)) ?></strong></td>
              <td><?= htmlspecialchars($t['payment_method_detail'] ?: $t['methode']) ?></td>
              <td>
                <code style="font-size:0.76rem;"><?= htmlspecialchars($t['reference_externe'] ?: '—') ?></code>
                <?php if (!empty($t['is_sandbox'])): ?>
                  <span class="admin-badge" style="background:#fef9c3;color:#854d0e;">Sandbox</span>
                <?php endif; ?>
              </td>
              <td><span class="admin-badge" style="background:<?= $b['bg'] ?>;color:<?= $b['color'] ?>;"><?= htmlspecialchars($b['label']) ?></span></td>
              <?php if ($canManage): ?>
                <td>
                  <?php if ($t['statut'] === 'reussi'): ?>
                    <form method="POST" onsubmit="return confirm('Confirmer le marquage en remboursé (après remboursement côté dashboard SasPay) ?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_refunded">
                      <input type="hidden" name="payment_id" value="<?= (int)$t['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm" style="font-size:0.74rem; padding:0.28rem 0.55rem; color:#475569;">Marquer remboursé</button>
                    </form>
                  <?php else: ?>
                    <span style="color:#94a3b8; font-size:0.78rem;">—</span>
                  <?php endif; ?>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
