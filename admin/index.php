<?php
/**
 * ONE VISION COMMUNITY — TABLEAU DE BORD ADMINISTRATEUR (/admin/index.php)
 *
 * Aucune donnée fictive : tous les compteurs, revenus, courbes et listes proviennent
 * strictement de la base SQLite avec des états vides explicites.
 */

$pageTitle = "Tableau de bord — Administration One Vision";
require_once __DIR__ . '/header.php';

$db = get_db();
$canSeeRevenue = user_has_permission($currentUser, 'voir_revenus');
$currency = strtoupper(get_app_setting('currency', 'EUR'));
$warnDays = get_renewal_warning_days();

$members = fetch_members_with_computed_status(false);

// 1. KPIs Membres (calculés sur les vrais comptes)
$totalInscrits = count($members);
$nbAbonnesActifs = 0;
$nbNonAbonnes = 0;
$nbDesinscrits = 0;
$toRenewList = [];

foreach ($members as $m) {
    $st = $m['computed_status'];
    if ($st === 'abonne_actif') {
        $nbAbonnesActifs++;
    } elseif ($st === 'a_renouveler') {
        $nbAbonnesActifs++;
        $toRenewList[] = $m;
    } elseif ($st === 'en_desinscription') {
        $nbAbonnesActifs++;
    } elseif ($st === 'non_abonne') {
        $nbNonAbonnes++;
    } elseif ($st === 'desinscrit') {
        $nbDesinscrits++;
    }
}

// 2. Revenus (uniquement si permission voir_revenus) — stockés et additionnés en ENTIERS (centimes)
$revSemaineCents = 0;
$revMoisCents = 0;
$revAnneeCents = 0;
$paidRows = [];
$failedPayments = [];

if ($canSeeRevenue) {
    $weekCutoff = gmdate('Y-m-d', strtotime('-6 days'));
    $monthPrefix = gmdate('Y-m');
    $yearPrefix = gmdate('Y');

    $paidRows = $db->query("
        SELECT p.montant_cents, p.devise, p.periodicite, p.is_sandbox, p.date_paiement
        FROM payments p
        WHERE p.statut = 'reussi'
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($paidRows as $pr) {
        $c = (int)$pr['montant_cents'];
        $d = substr((string)$pr['date_paiement'], 0, 10);
        if ($d >= $weekCutoff) $revSemaineCents += $c;
        if (strpos($d, $monthPrefix) === 0) $revMoisCents += $c;
        if (strpos($d, $yearPrefix) === 0) $revAnneeCents += $c;
    }

    $failedPayments = $db->query("
        SELECT p.*, u.full_name, u.email
        FROM payments p
        LEFT JOIN users u ON u.id = p.user_id
        WHERE p.statut = 'echoue'
        ORDER BY p.date_paiement DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
}

// 3. Helper de construction des périodes personnalisées pour les courbes
function resolve_chart_range(string $preset, string $fromIn, string $toIn): array {
    $allowedPresets = ['7d', '14d', '30d', '90d', 'custom'];
    if (!in_array($preset, $allowedPresets, true)) {
        $preset = '14d';
    }
    $today = gmdate('Y-m-d');
    if ($preset === 'custom' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromIn) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toIn)) {
        $startTs = strtotime($fromIn . ' 00:00:00 UTC');
        $endTs   = strtotime($toIn . ' 00:00:00 UTC');
        if ($startTs && $endTs) {
            if ($startTs > $endTs) {
                [$startTs, $endTs] = [$endTs, $startTs];
            }
            // Limite raisonnable à 365 jours
            if (($endTs - $startTs) > 365 * 86400) {
                $startTs = $endTs - 365 * 86400;
            }
            return [
                'preset' => 'custom',
                'from'   => gmdate('Y-m-d', $startTs),
                'to'     => gmdate('Y-m-d', $endTs),
                'label'  => date('d/m/Y', $startTs) . ' – ' . date('d/m/Y', $endTs),
            ];
        }
    }

    $daysMap = ['7d' => 7, '14d' => 14, '30d' => 30, '90d' => 90];
    $days = $daysMap[$preset] ?? 14;
    $fromDate = gmdate('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
    return [
        'preset' => isset($daysMap[$preset]) ? $preset : '14d',
        'from'   => $fromDate,
        'to'     => $today,
        'label'  => $days . ' derniers jours',
    ];
}

function build_chart_series(array $range, array $dateValuePairs): array {
    $startTs = strtotime($range['from'] . ' 00:00:00 UTC');
    $endTs   = strtotime($range['to'] . ' 00:00:00 UTC');
    $totalDays = (int)floor(($endTs - $startTs) / 86400) + 1;

    $buckets = [];
    if ($totalDays <= 31) {
        for ($ts = $startTs; $ts <= $endTs; $ts += 86400) {
            $k = gmdate('Y-m-d', $ts);
            $buckets[$k] = ['label' => date('d/m', $ts), 'value' => 0];
        }
        foreach ($dateValuePairs as [$dk, $val]) {
            if (isset($buckets[$dk])) {
                $buckets[$dk]['value'] += $val;
            }
        }
    } else {
        // Regroupement par tranches de 7 jours pour garder un graphe lisible sur les longues périodes
        $stepDays = $totalDays > 120 ? 14 : 7;
        $bucketMeta = [];
        for ($ts = $startTs; $ts <= $endTs; $ts += $stepDays * 86400) {
            $bEnd = min($endTs, $ts + ($stepDays - 1) * 86400);
            $k = gmdate('Y-m-d', $ts);
            $buckets[$k] = ['label' => date('d/m', $ts), 'value' => 0];
            $bucketMeta[] = [$k, gmdate('Y-m-d', $ts), gmdate('Y-m-d', $bEnd)];
        }
        foreach ($dateValuePairs as [$dk, $val]) {
            if ($dk < $range['from'] || $dk > $range['to']) continue;
            foreach ($bucketMeta as [$bk, $bStart, $bEnd]) {
                if ($dk >= $bStart && $dk <= $bEnd) {
                    $buckets[$bk]['value'] += $val;
                    break;
                }
            }
        }
    }
    return array_values($buckets);
}

$signupRange = resolve_chart_range(
    trim((string)($_GET['s_preset'] ?? '14d')),
    trim((string)($_GET['s_from'] ?? '')),
    trim((string)($_GET['s_to'] ?? ''))
);
$revRange = resolve_chart_range(
    trim((string)($_GET['r_preset'] ?? '14d')),
    trim((string)($_GET['r_from'] ?? '')),
    trim((string)($_GET['r_to'] ?? ''))
);

$signupPairs = [];
foreach ($members as $m) {
    $dk = substr((string)($m['created_at'] ?? ''), 0, 10);
    if ($dk !== '') $signupPairs[] = [$dk, 1];
}
$signupSeries = build_chart_series($signupRange, $signupPairs);
$maxSignups = max(1, max(array_column($signupSeries, 'value')));
$hasSignupData = array_sum(array_column($signupSeries, 'value')) > 0;

$revSeries = [];
$maxRev = 1;
$hasRevData = false;
if ($canSeeRevenue) {
    $revPairs = [];
    foreach ($paidRows as $pr) {
        $dk = substr((string)($pr['date_paiement'] ?? ''), 0, 10);
        if ($dk !== '') $revPairs[] = [$dk, (int)$pr['montant_cents']];
    }
    $revSeries = build_chart_series($revRange, $revPairs);
    $maxRev = max(1, max(array_column($revSeries, 'value')));
    $hasRevData = array_sum(array_column($revSeries, 'value')) > 0;
}

$signupFilterActive = isset($_GET['s_preset']) || isset($_GET['s_from']);
$revFilterActive = isset($_GET['r_preset']) || isset($_GET['r_from']);
?>

<style>
  .chart-head-row { display:flex; justify-content:space-between; align-items:flex-start; gap:0.65rem; flex-wrap:wrap; margin-bottom:0.65rem; }
  .chart-period-btn { display:inline-flex; align-items:center; gap:0.35rem; background:#f8fafc; border:1px solid #cbd5e1; border-radius:9px; padding:0.36rem 0.7rem; font-family:inherit; font-size:0.76rem; font-weight:700; color:#0f172a; cursor:pointer; transition:all 0.15s ease; }
  .chart-period-btn:hover { background:#f1f5f9; border-color:#94a3b8; }
  .period-modal-backdrop { display:none; position:fixed; inset:0; z-index:400; background:rgba(15,23,42,0.45); backdrop-filter:blur(2px); align-items:center; justify-content:center; padding:1rem; }
  .period-modal-backdrop.open { display:flex; }
  .period-modal-card { background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; box-shadow:0 20px 50px rgba(15,23,42,0.22); width:100%; max-width:400px; padding:1.2rem 1.25rem; }
  .period-modal-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem; }
  .period-modal-title { font-size:0.98rem; font-weight:800; color:#0f172a; margin:0; }
  .period-modal-close { background:#f1f5f9; border:none; width:30px; height:30px; border-radius:8px; font-size:1rem; color:#475569; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; }
  .period-modal-close:hover { background:#e2e8f0; color:#0f172a; }
  .chart-period-presets { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0.45rem; margin-bottom:0.95rem; }
  .chart-preset-chip { padding:0.48rem 0.65rem; border-radius:10px; border:1px solid #cbd5e1; background:#ffffff; color:#334155; font-size:0.8rem; font-weight:700; text-decoration:none; text-align:center; }
  .chart-preset-chip:hover { border-color:#0f172a; color:#0f172a; background:#f8fafc; }
  .chart-preset-chip.active { background:#0f172a; border-color:#0f172a; color:#ffffff; }
  .chart-custom-dates { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:0.65rem; border-top:1px solid #f1f5f9; padding-top:0.85rem; }
  .chart-custom-dates label { display:flex; flex-direction:column; gap:0.25rem; font-size:0.75rem; font-weight:700; color:#475569; }
  .chart-custom-dates input[type="date"] { padding:0.45rem 0.55rem; border:1px solid #cbd5e1; border-radius:9px; font-family:inherit; font-size:0.82rem; background:#ffffff; color:#0f172a; width:100%; box-sizing:border-box; }
  .chart-bars-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; padding-bottom:0.25rem; }
  .chart-bars-track { display:flex; align-items:flex-end; gap:6px; height:150px; padding-top:1rem; min-width:100%; }
</style>

<div class="admin-section-head">
  <div>
    <h1 class="admin-section-title">Tableau de bord</h1>
    <p class="admin-section-desc">Vue en temps réel de la communauté One Vision (formule unique Membre, données réelles uniquement).</p>
  </div>
</div>

<!-- CARTES KPI MEMBRES -->
<div class="admin-grid-4" style="margin-bottom:1.25rem;">
  <div class="admin-card">
    <div class="admin-kpi-label">Total inscrits</div>
    <div class="admin-kpi-value"><?= $totalInscrits ?></div>
  </div>
  <div class="admin-card">
    <div class="admin-kpi-label">Abonnés actifs</div>
    <div class="admin-kpi-value" style="color:#15803d;"><?= $nbAbonnesActifs ?></div>
  </div>
  <div class="admin-card">
    <div class="admin-kpi-label">Non abonnés</div>
    <div class="admin-kpi-value" style="color:#475569;"><?= $nbNonAbonnes ?></div>
  </div>
  <div class="admin-card">
    <div class="admin-kpi-label">Désinscrits</div>
    <div class="admin-kpi-value" style="color:#b91c1c;"><?= $nbDesinscrits ?></div>
  </div>
</div>

<!-- SECTION REVENUS (3 CARTES : SEMAINE, MOIS, ANNUEL — INVISIBLE AUX MODÉRATEURS) -->
<?php if ($canSeeRevenue): ?>
  <div class="admin-grid-3" style="margin-bottom:1.5rem;">
    <div class="admin-card" style="border-left:4px solid #2563eb;">
      <div class="admin-kpi-label">Revenus de la semaine</div>
      <div class="admin-kpi-value"><?= htmlspecialchars(format_minor_amount($revSemaineCents, $currency)) ?></div>
    </div>
    <div class="admin-card" style="border-left:4px solid #059669;">
      <div class="admin-kpi-label">Revenus du mois</div>
      <div class="admin-kpi-value"><?= htmlspecialchars(format_minor_amount($revMoisCents, $currency)) ?></div>
    </div>
    <div class="admin-card" style="border-left:4px solid #0f172a;">
      <div class="admin-kpi-label">Revenus annuels</div>
      <div class="admin-kpi-value"><?= htmlspecialchars(format_minor_amount($revAnneeCents, $currency)) ?></div>
    </div>
  </div>
<?php endif; ?>

<!-- COURBES D'ÉVOLUTION AVEC POP-UP DE PÉRIODE PERSONNALISÉE -->
<div class="<?= $canSeeRevenue ? 'admin-grid-2' : '' ?>" style="margin-bottom:1.5rem;">
  <div class="admin-card">
    <div class="chart-head-row">
      <div>
        <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.2rem;">Évolution des inscriptions</h2>
        <p style="font-size:0.78rem; color:#64748b; margin:0;"><?= htmlspecialchars($signupRange['label']) ?></p>
      </div>
      <button type="button" class="chart-period-btn" onclick="openPeriodModal('signupPeriodModal')" aria-haspopup="dialog">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        <span>Période</span>
      </button>
    </div>

    <?php if (!$hasSignupData): ?>
      <div class="admin-empty">
        <strong>Aucune inscription enregistrée sur cette période</strong>
        La courbe s'affichera automatiquement dès qu'un membre s'inscrit sur la période sélectionnée.
      </div>
    <?php else: ?>
      <div class="chart-bars-scroll">
        <div class="chart-bars-track" style="min-width:<?= max(100, count($signupSeries) * 32) ?>px;">
          <?php foreach ($signupSeries as $day): ?>
            <?php $h = (int)round(($day['value'] / $maxSignups) * 110); ?>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:4px; min-width:24px;">
              <span style="font-size:0.68rem; color:#475569; font-weight:700;"><?= $day['value'] > 0 ? $day['value'] : '' ?></span>
              <div style="width:100%; max-width:22px; height:<?= max(3, $h) ?>px; background:<?= $day['value'] > 0 ? '#2563eb' : '#e2e8f0' ?>; border-radius:4px 4px 0 0;"></div>
              <span style="font-size:0.64rem; color:#94a3b8;"><?= htmlspecialchars($day['label']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($canSeeRevenue): ?>
    <div class="admin-card">
      <div class="chart-head-row">
        <div>
          <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.2rem;">Évolution des revenus</h2>
          <p style="font-size:0.78rem; color:#64748b; margin:0;"><?= htmlspecialchars($revRange['label']) ?></p>
        </div>
        <button type="button" class="chart-period-btn" onclick="openPeriodModal('revPeriodModal')" aria-haspopup="dialog">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
          <span>Période</span>
        </button>
      </div>

      <?php if (!$hasRevData): ?>
        <div class="admin-empty">
          <strong>Aucun revenu encaissé sur cette période</strong>
          Les revenus apparaîtront ici dès la première transaction confirmée par SasPay.
        </div>
      <?php else: ?>
        <div class="chart-bars-scroll">
          <div class="chart-bars-track" style="min-width:<?= max(100, count($revSeries) * 32) ?>px;">
            <?php foreach ($revSeries as $day): ?>
              <?php $h = (int)round(($day['value'] / $maxRev) * 110); ?>
              <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:4px; min-width:24px;">
                <span style="font-size:0.64rem; color:#059669; font-weight:700;"><?= $day['value'] > 0 ? htmlspecialchars(format_minor_amount($day['value'], $currency, true)) : '' ?></span>
                <div style="width:100%; max-width:22px; height:<?= max(3, $h) ?>px; background:<?= $day['value'] > 0 ? '#059669' : '#e2e8f0' ?>; border-radius:4px 4px 0 0;"></div>
                <span style="font-size:0.64rem; color:#94a3b8;"><?= htmlspecialchars($day['label']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<!-- POP-UP PÉRIODE : ÉVOLUTION DES INSCRIPTIONS -->
<div class="period-modal-backdrop" id="signupPeriodModal" role="dialog" aria-modal="true" aria-labelledby="signupPeriodModalTitle" onclick="if(event.target===this) closePeriodModal('signupPeriodModal')">
  <div class="period-modal-card">
    <div class="period-modal-head">
      <h3 class="period-modal-title" id="signupPeriodModalTitle">Période — Évolution des inscriptions</h3>
      <button type="button" class="period-modal-close" onclick="closePeriodModal('signupPeriodModal')" aria-label="Fermer">✕</button>
    </div>
    <div class="chart-period-presets">
      <?php foreach (['7d' => '7 jours', '14d' => '14 jours', '30d' => '30 jours', '90d' => '90 jours'] as $pKey => $pLbl): ?>
        <?php $qs = http_build_query(['s_preset' => $pKey, 'r_preset' => $revRange['preset'], 'r_from' => $revRange['from'], 'r_to' => $revRange['to']]); ?>
        <a href="?<?= htmlspecialchars($qs) ?>" class="chart-preset-chip <?= $signupRange['preset'] === $pKey ? 'active' : '' ?>"><?= $pLbl ?></a>
      <?php endforeach; ?>
    </div>
    <form method="GET" action="index.php">
      <input type="hidden" name="s_preset" value="custom">
      <input type="hidden" name="r_preset" value="<?= htmlspecialchars($revRange['preset']) ?>">
      <input type="hidden" name="r_from" value="<?= htmlspecialchars($revRange['from']) ?>">
      <input type="hidden" name="r_to" value="<?= htmlspecialchars($revRange['to']) ?>">
      <div class="chart-custom-dates">
        <label>Date de début <input type="date" name="s_from" value="<?= htmlspecialchars($signupRange['from']) ?>" required></label>
        <label>Date de fin <input type="date" name="s_to" value="<?= htmlspecialchars($signupRange['to']) ?>" required></label>
      </div>
      <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1rem;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closePeriodModal('signupPeriodModal')">Annuler</button>
        <button type="submit" class="btn btn-primary btn-sm">Appliquer</button>
      </div>
    </form>
  </div>
</div>

<?php if ($canSeeRevenue): ?>
<!-- POP-UP PÉRIODE : ÉVOLUTION DES REVENUS -->
<div class="period-modal-backdrop" id="revPeriodModal" role="dialog" aria-modal="true" aria-labelledby="revPeriodModalTitle" onclick="if(event.target===this) closePeriodModal('revPeriodModal')">
  <div class="period-modal-card">
    <div class="period-modal-head">
      <h3 class="period-modal-title" id="revPeriodModalTitle">Période — Évolution des revenus</h3>
      <button type="button" class="period-modal-close" onclick="closePeriodModal('revPeriodModal')" aria-label="Fermer">✕</button>
    </div>
    <div class="chart-period-presets">
      <?php foreach (['7d' => '7 jours', '14d' => '14 jours', '30d' => '30 jours', '90d' => '90 jours'] as $pKey => $pLbl): ?>
        <?php $qs = http_build_query(['r_preset' => $pKey, 's_preset' => $signupRange['preset'], 's_from' => $signupRange['from'], 's_to' => $signupRange['to']]); ?>
        <a href="?<?= htmlspecialchars($qs) ?>" class="chart-preset-chip <?= $revRange['preset'] === $pKey ? 'active' : '' ?>"><?= $pLbl ?></a>
      <?php endforeach; ?>
    </div>
    <form method="GET" action="index.php">
      <input type="hidden" name="r_preset" value="custom">
      <input type="hidden" name="s_preset" value="<?= htmlspecialchars($signupRange['preset']) ?>">
      <input type="hidden" name="s_from" value="<?= htmlspecialchars($signupRange['from']) ?>">
      <input type="hidden" name="s_to" value="<?= htmlspecialchars($signupRange['to']) ?>">
      <div class="chart-custom-dates">
        <label>Date de début <input type="date" name="r_from" value="<?= htmlspecialchars($revRange['from']) ?>" required></label>
        <label>Date de fin <input type="date" name="r_to" value="<?= htmlspecialchars($revRange['to']) ?>" required></label>
      </div>
      <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1rem;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closePeriodModal('revPeriodModal')">Annuler</button>
        <button type="submit" class="btn btn-primary btn-sm">Appliquer</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  function openPeriodModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('open');
  }
  function closePeriodModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('open');
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.period-modal-backdrop.open').forEach(function(m) {
        m.classList.remove('open');
      });
    }
  });
</script>

<!-- LISTES ACTIONNABLES : À RENOUVELER CETTE SEMAINE ET PAIEMENTS ÉCHOUÉS -->
<div class="<?= $canSeeRevenue ? 'admin-grid-2' : '' ?>">
  <div class="admin-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
      <h2 style="font-size:1rem; font-weight:800; margin:0;">À renouveler cette semaine</h2>
      <span class="admin-badge" style="background:#fef3c7;color:#b45309;"><?= count($toRenewList) ?></span>
    </div>
    <?php if (empty($toRenewList)): ?>
      <div class="admin-empty">
        <strong>Aucun abonnement proche de l'échéance</strong>
        Les membres dont l'abonnement arrive à échéance apparaîtront ici.
      </div>
    <?php else: ?>
      <div class="admin-table-wrap">
        <table class="admin-table" style="min-width:420px;">
          <thead><tr><th>Membre</th><th>Échéance</th><th>Reste</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach (array_slice($toRenewList, 0, 10) as $rm): ?>
              <tr>
                <td><strong><?= htmlspecialchars($rm['full_name']) ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($rm['email']) ?></small></td>
                <td><?= $rm['date_fin_effective'] ? date('d/m/Y', strtotime($rm['date_fin_effective'])) : '—' ?></td>
                <td><span class="admin-badge" style="background:#fef3c7;color:#b45309;"><?= (int)$rm['days_left'] ?> j</span></td>
                <td><a href="user_detail.php?id=<?= (int)$rm['id'] ?>" class="btn btn-secondary btn-sm" style="text-decoration:none;">Fiche</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($canSeeRevenue): ?>
    <div class="admin-card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
        <h2 style="font-size:1rem; font-weight:800; margin:0;">Paiements échoués</h2>
        <span class="admin-badge" style="background:#fee2e2;color:#b91c1c;"><?= count($failedPayments) ?></span>
      </div>
      <?php if (empty($failedPayments)): ?>
        <div class="admin-empty">
          <strong>Aucun paiement échoué</strong>
          Les tentatives refusées ou annulées sur SasPay s'afficheront ici pour suivi.
        </div>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table" style="min-width:420px;">
            <thead><tr><th>Membre</th><th>Montant</th><th>Date</th><th>Référence</th></tr></thead>
            <tbody>
              <?php foreach ($failedPayments as $fp): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($fp['full_name'] ?: 'Compte supprimé') ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($fp['email'] ?: '—') ?></small></td>
                  <td><?= htmlspecialchars(format_minor_amount((int)$fp['montant_cents'], $fp['devise'] ?: $currency)) ?></td>
                  <td><?= date('d/m/Y H:i', strtotime($fp['date_paiement'])) ?></td>
                  <td><code style="font-size:0.75rem;"><?= htmlspecialchars($fp['reference_externe'] ?: '—') ?></code></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
