<?php
/**
 * ONE VISION COMMUNITY — JOURNAL D'ACTIVITÉ ADMIN (/admin/logs.php)
 * Trace qui a fait quoi, sur quelle cible, depuis quelle IP et quand.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';

require_admin_access('../dashboard.php');
require_permission('voir_journal', 'index.php');

$db = get_db();
$actionFilter = trim($_GET['action'] ?? '');
$where = '1=1';
$params = [];
if ($actionFilter !== '') {
    $where = 'j.action = ?';
    $params[] = $actionFilter;
}

$stmt = $db->prepare("
    SELECT j.*, u.full_name AS admin_name, u.email AS admin_email
    FROM journal_actions j
    LEFT JOIN users u ON u.id = j.admin_id
    WHERE {$where}
    ORDER BY j.date DESC, j.id DESC
    LIMIT 200
");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$actionsList = $db->query("SELECT DISTINCT action FROM journal_actions ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

$securityLogs = [];
try {
    ensure_security_tables();
    $securityLogs = $db->query("
        SELECT * FROM security_logs
        ORDER BY created_at DESC, id DESC
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle = "Journal d'activité — Administration One Vision";
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head">
  <div>
    <h1 class="admin-section-title">Journal d'activité</h1>
    <p class="admin-section-desc">Historique horodaté de toutes les actions sensibles (suspension, suppression, rôle, remboursement, modération, paramètres).</p>
  </div>
</div>

<div class="admin-card">
  <?php if (!empty($actionsList)): ?>
    <form method="GET" class="admin-filters">
      <div class="form-group" style="max-width:280px;">
        <label class="form-label" for="action">Filtrer par action</label>
        <select id="action" name="action" class="form-input" onchange="this.form.submit()">
          <option value="">Toutes les actions</option>
          <?php foreach ($actionsList as $act): ?>
            <option value="<?= htmlspecialchars($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= htmlspecialchars($act) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  <?php endif; ?>

  <?php if (empty($logs)): ?>
    <div class="admin-empty">
      <strong>Aucune action enregistrée dans le journal</strong>
      Toutes les opérations d'administration et de modération seront automatiquement tracées ici.
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date (UTC)</th>
            <th>Administrateur</th>
            <th>Action</th>
            <th>Cible</th>
            <th>Détails</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td style="white-space:nowrap;"><?= date('d/m/Y H:i:s', strtotime($l['date'])) ?></td>
              <td><strong><?= htmlspecialchars($l['admin_name'] ?: 'Admin #' . $l['admin_id']) ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($l['admin_email'] ?: '') ?></small></td>
              <td><span class="admin-badge" style="background:#f1f5f9;color:#0f172a;"><?= htmlspecialchars($l['action']) ?></span></td>
              <td><?= htmlspecialchars($l['cible'] ?: '—') ?></td>
              <td style="font-size:0.8rem; color:#475569;"><?= htmlspecialchars($l['details'] ?: '—') ?></td>
              <td><code style="font-size:0.75rem;"><?= htmlspecialchars($l['ip_address'] ?: '—') ?></code></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="admin-card" style="margin-top:1.25rem;">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.85rem;">
    <div>
      <h2 style="font-size:1.05rem; font-weight:800; margin:0 0 0.2rem;">Connexions suspectes et alertes de sécurité</h2>
      <p style="font-size:0.8rem; color:#64748b; margin:0;">Tentatives échouées, blocages brute force, accès admin refusés, webhooks rejetés et réinitialisations.</p>
    </div>
    <span class="admin-badge" style="background:#fef2f2;color:#b91c1c;"><?= count($securityLogs) ?> événement<?= count($securityLogs) > 1 ? 's' : '' ?></span>
  </div>

  <?php if (empty($securityLogs)): ?>
    <div class="admin-empty">
      <strong>Aucune alerte de sécurité enregistrée</strong>
      Les connexions suspectes et tentatives bloquées apparaîtront ici automatiquement.
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date (UTC)</th>
            <th>Gravité</th>
            <th>Événement</th>
            <th>Email</th>
            <th>Détails</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($securityLogs as $sl): ?>
            <?php
              $sev = $sl['severity'] ?? 'warning';
              $sevStyle = $sev === 'high' ? 'background:#fee2e2;color:#b91c1c;' : ($sev === 'info' ? 'background:#eff6ff;color:#1d4ed8;' : 'background:#fef3c7;color:#b45309;');
            ?>
            <tr>
              <td style="white-space:nowrap;"><?= date('d/m/Y H:i:s', strtotime($sl['created_at'])) ?></td>
              <td><span class="admin-badge" style="<?= $sevStyle ?>"><?= htmlspecialchars(strtoupper($sev)) ?></span></td>
              <td><code style="font-size:0.78rem;"><?= htmlspecialchars($sl['event_type']) ?></code></td>
              <td><?= htmlspecialchars($sl['email'] ?: '—') ?></td>
              <td style="font-size:0.8rem; color:#475569;"><?= htmlspecialchars($sl['details'] ?: '—') ?></td>
              <td><code style="font-size:0.75rem;"><?= htmlspecialchars($sl['ip_address'] ?: '—') ?></code></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
