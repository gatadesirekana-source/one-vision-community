<?php
/**
 * ONE VISION COMMUNITY — GESTION DES MEMBRES (/admin/users.php)
 * Filtres par 7 statuts + périodicité/plan, recherche, tri, pagination et export CSV.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/member_status.php';

require_admin_access('../dashboard.php');
require_permission('voir_utilisateurs', 'index.php');

$statusFilter = trim($_GET['status'] ?? 'all');
$periodFilter = trim($_GET['plan'] ?? 'all');
$search = trim($_GET['q'] ?? '');
$sort = trim($_GET['sort'] ?? 'date_desc');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$allMembers = fetch_members_with_computed_status(false);
$statusMeta = member_status_labels();

$filtered = array_values(array_filter($allMembers, function ($m) use ($statusFilter, $periodFilter, $search) {
    if ($statusFilter !== 'all' && $statusFilter !== 'inscrit' && $m['computed_status'] !== $statusFilter) {
        return false;
    }
    if ($periodFilter !== 'all') {
        if ($periodFilter === 'aucun' && $m['periodicite'] !== 'aucune') return false;
        if ($periodFilter === 'mensuel' && $m['periodicite'] !== 'mensuel') return false;
        if ($periodFilter === 'annuel' && $m['periodicite'] !== 'annuel') return false;
    }
    if ($search !== '') {
        $haystack = mb_strtolower(($m['full_name'] ?? '') . ' ' . ($m['email'] ?? '') . ' ' . ($m['role'] ?? ''));
        if (mb_strpos($haystack, mb_strtolower($search)) === false) {
            return false;
        }
    }
    return true;
}));

usort($filtered, function ($a, $b) use ($sort) {
    switch ($sort) {
        case 'name_asc':   return strcasecmp($a['full_name'] ?? '', $b['full_name'] ?? '');
        case 'name_desc':  return strcasecmp($b['full_name'] ?? '', $a['full_name'] ?? '');
        case 'status_asc': return strcasecmp($a['computed_status_label'] ?? '', $b['computed_status_label'] ?? '');
        case 'end_asc':    return strcmp((string)($a['date_fin_effective'] ?? '9999'), (string)($b['date_fin_effective'] ?? '9999'));
        case 'date_asc':   return strcmp((string)($a['created_at'] ?? ''), (string)($b['created_at'] ?? ''));
        default:           return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    }
});

// Export CSV sécurisé
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="membres_one_vision_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Nom', 'Email', 'Rôle', 'Date inscription', 'Plan', 'Statut', 'Fin abonnement'], ';');
    foreach ($filtered as $m) {
        fputcsv($out, [
            $m['id'],
            $m['full_name'],
            $m['email'],
            $m['role'],
            $m['created_at'],
            $m['plan_label'],
            $m['computed_status_label'],
            $m['date_fin_effective'] ?: '—'
        ], ';');
    }
    fclose($out);
    exit;
}

$totalFiltered = count($filtered);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$page = min($page, $totalPages);
$pagedMembers = array_slice($filtered, ($page - 1) * $perPage, $perPage);

$pageTitle = "Membres — Administration One Vision";
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head">
  <div>
    <h1 class="admin-section-title">Membres (<?= $totalFiltered ?>)</h1>
    <p class="admin-section-desc">Liste complète des inscrits, statuts calculés automatiquement, filtres et export CSV.</p>
  </div>
</div>

<div class="admin-card" style="margin-bottom:1.25rem;">
  <form method="GET" action="users.php" id="membersFilterForm" class="admin-filters">
    <div class="form-group">
      <label class="form-label" for="q">Recherche</label>
      <input type="text" id="q" name="q" class="form-input" value="<?= htmlspecialchars($search) ?>" placeholder="Nom, email...">
    </div>
    <div class="form-group">
      <label class="form-label" for="status">Statut</label>
      <select id="status" name="status" class="form-input">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
        <?php foreach ($statusMeta as $code => $meta): ?>
          <option value="<?= htmlspecialchars($code) ?>" <?= $statusFilter === $code ? 'selected' : '' ?>><?= htmlspecialchars($meta['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="plan">Formule / Périodicité</label>
      <select id="plan" name="plan" class="form-input">
        <option value="all" <?= $periodFilter === 'all' ? 'selected' : '' ?>>Toutes</option>
        <option value="mensuel" <?= $periodFilter === 'mensuel' ? 'selected' : '' ?>>Membre — Mensuel</option>
        <option value="annuel" <?= $periodFilter === 'annuel' ? 'selected' : '' ?>>Membre — Annuel</option>
        <option value="aucun" <?= $periodFilter === 'aucun' ? 'selected' : '' ?>>Aucun plan</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="sort">Trier par</label>
      <select id="sort" name="sort" class="form-input" onchange="this.form.submit()">
        <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Plus récents</option>
        <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Plus anciens</option>
        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Nom (A à Z)</option>
        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Nom (Z à A)</option>
        <option value="status_asc" <?= $sort === 'status_asc' ? 'selected' : '' ?>>Statut</option>
        <option value="end_asc" <?= $sort === 'end_asc' ? 'selected' : '' ?>>Échéance proche</option>
      </select>
    </div>
    <div class="admin-dd" id="membersActionsMenu">
      <button type="button" class="admin-dd-btn primary" onclick="toggleAdminDropdown('membersActionsMenu', event)">
        <span>Actions</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="admin-dd-menu" role="menu">
        <button type="submit" class="admin-dd-item" role="menuitem">Filtrer</button>
        <a href="users.php" class="admin-dd-item" role="menuitem">Réinitialiser</a>
        <?php if (!empty($pagedMembers)): ?>
          <a href="user_detail.php?id=<?= (int)$pagedMembers[0]['id'] ?>" class="admin-dd-item" role="menuitem">Ouvrir la fiche</a>
        <?php endif; ?>
        <div class="admin-dd-sep"></div>
        <a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>" class="admin-dd-item" role="menuitem">Exporter CSV</a>
      </div>
    </div>
  </form>

  <?php if (empty($pagedMembers)): ?>
    <div class="admin-empty">
      <strong>Aucun membre à afficher</strong>
      La plateforme est vierge ou aucun compte ne correspond à ces filtres.
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Email</th>
            <th>Inscription</th>
            <th>Rôle</th>
            <th>Plan</th>
            <th>Statut</th>
            <th>Fin d'abonnement</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pagedMembers as $m): ?>
            <?php $stInfo = $statusMeta[$m['computed_status']] ?? ['label' => $m['computed_status_label'], 'bg' => '#f1f5f9', 'color' => '#334155']; ?>
            <tr>
              <td><strong><?= htmlspecialchars($m['full_name']) ?></strong></td>
              <td><?= htmlspecialchars($m['email']) ?></td>
              <td><?= $m['created_at'] ? date('d/m/Y', strtotime($m['created_at'])) : '—' ?></td>
              <td><span class="admin-badge" style="background:#eff6ff;color:#1d4ed8;"><?= htmlspecialchars(ucfirst($m['role'])) ?></span></td>
              <td><?= htmlspecialchars($m['plan_label']) ?></td>
              <td><span class="admin-badge" style="background:<?= $stInfo['bg'] ?>;color:<?= $stInfo['color'] ?>;"><?= htmlspecialchars($stInfo['label']) ?></span></td>
              <td><?= $m['date_fin_effective'] ? date('d/m/Y', strtotime($m['date_fin_effective'])) : '—' ?></td>
              <td><a href="user_detail.php?id=<?= (int)$m['id'] ?>" class="btn btn-secondary btn-sm" style="text-decoration:none;">Ouvrir la fiche</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1rem; flex-wrap:wrap; gap:0.5rem; font-size:0.84rem;">
        <span style="color:#64748b;">Page <?= $page ?> / <?= $totalPages ?> (<?= $totalFiltered ?> résultats)</span>
        <div style="display:flex; gap:0.4rem;">
          <?php if ($page > 1): ?>
            <a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>" class="btn btn-secondary btn-sm" style="text-decoration:none;">← Précédent</a>
          <?php endif; ?>
          <?php if ($page < $totalPages): ?>
            <a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>" class="btn btn-secondary btn-sm" style="text-decoration:none;">Suivant →</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
