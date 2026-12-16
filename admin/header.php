<?php
/**
 * ONE VISION COMMUNITY — HEADER ESPACE ADMINISTRATION (/admin)
 * Protégé côté serveur : invisible et inaccessible hors rôles admin / admin délégué / modérateur.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/member_status.php';

// Contrôle strict côté serveur (rôle, statut, timeout d'inactivité, 2FA)
require_admin_access('../dashboard.php');

$currentUser = current_user();
$isOwner = is_owner($currentUser);
$currentRole = get_user_role($currentUser);
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

$roleBadgeText = $isOwner
    ? 'Propriétaire'
    : ($currentRole === 'moderateur' ? 'Modérateur' : 'Admin délégué');
$roleBadgeStyle = $isOwner
    ? 'background:#fef3c7;color:#92400e;'
    : ($currentRole === 'moderateur' ? 'background:#ede9fe;color:#5b21b6;' : 'background:#e0f2fe;color:#0369a1;');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Administration — One Vision Community') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css?v=25">
  <style>
    body.admin-body { background:#f8fafc; color:#0f172a; margin:0; font-family:'Plus Jakarta Sans',system-ui,sans-serif; }
    .admin-topbar { position:sticky; top:0; z-index:100; background:#ffffff; border-bottom:1px solid #e2e8f0; padding:0.7rem 1.25rem; display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap; }
    .admin-topbar-left, .admin-topbar-right { display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; }
    .admin-user-menu { position:relative; }
    .admin-user-trigger { display:inline-flex; align-items:center; gap:0.45rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:999px; padding:0.4rem 0.8rem 0.4rem 0.9rem; font-family:inherit; font-size:0.84rem; font-weight:700; color:#0f172a; cursor:pointer; transition:all 0.15s ease; }
    .admin-user-trigger:hover { background:#f1f5f9; border-color:#cbd5e1; }
    .admin-user-trigger svg { transition:transform 0.18s ease; color:#475569; }
    .admin-user-menu.open .admin-user-trigger svg { transform:rotate(180deg); }
    .admin-user-dropdown { display:none; position:absolute; right:0; top:calc(100% + 8px); min-width:210px; background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; box-shadow:0 12px 30px rgba(15,23,42,0.12); padding:0.45rem; z-index:200; }
    .admin-user-menu.open .admin-user-dropdown { display:block; }
    .admin-user-dropdown a { display:flex; align-items:center; gap:0.55rem; padding:0.58rem 0.75rem; border-radius:9px; font-size:0.84rem; font-weight:700; color:#1e293b; text-decoration:none; transition:background 0.14s ease; }
    .admin-user-dropdown a:hover { background:#f1f5f9; color:#0f172a; }
    .admin-user-dropdown a.active-item { background:#eff6ff; color:#1d4ed8; }
    .admin-user-dropdown .dropdown-sep { height:1px; background:#f1f5f9; margin:0.35rem 0.4rem; }
    .admin-user-dropdown a.logout-item { color:#dc2626; }
    .admin-user-dropdown a.logout-item:hover { background:#fef2f2; color:#b91c1c; }
    .admin-dd { position:relative; display:inline-block; }
    .admin-dd-btn { display:inline-flex; align-items:center; gap:0.45rem; background:#ffffff; border:1px solid #cbd5e1; border-radius:10px; padding:0.46rem 0.82rem; font-family:inherit; font-size:0.82rem; font-weight:700; color:#0f172a; cursor:pointer; transition:all 0.15s ease; white-space:nowrap; }
    .admin-dd-btn:hover { background:#f8fafc; border-color:#94a3b8; }
    .admin-dd-btn.primary { background:#0f172a; border-color:#0f172a; color:#ffffff; }
    .admin-dd-btn.primary:hover { background:#1e293b; }
    .admin-dd-btn svg { transition:transform 0.16s ease; }
    .admin-dd.open .admin-dd-btn svg { transform:rotate(180deg); }
    .admin-dd-menu { display:none; position:absolute; right:0; top:calc(100% + 6px); min-width:205px; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 12px 28px rgba(15,23,42,0.12); padding:0.4rem; z-index:220; }
    .admin-dd-menu.align-left { right:auto; left:0; }
    .admin-dd.open .admin-dd-menu { display:block; }
    .admin-dd-item { display:flex; align-items:center; justify-content:space-between; gap:0.5rem; width:100%; text-align:left; background:none; border:none; padding:0.55rem 0.72rem; border-radius:8px; font-family:inherit; font-size:0.82rem; font-weight:700; color:#1e293b; text-decoration:none; cursor:pointer; box-sizing:border-box; }
    .admin-dd-item:hover { background:#f1f5f9; color:#0f172a; }
    .admin-dd-item.active { background:#eff6ff; color:#1d4ed8; }
    .admin-dd-sep { height:1px; background:#f1f5f9; margin:0.3rem 0.35rem; }
    .admin-role-pill { font-size:0.72rem; font-weight:800; padding:0.24rem 0.65rem; border-radius:999px; text-transform:uppercase; letter-spacing:0.03em; }
    .admin-shell { max-width:1280px; margin:1.25rem auto 3rem; padding:0 1rem; }
    .admin-nav-tabs { display:flex; gap:0.4rem; background:#ffffff; padding:0.45rem; border-radius:14px; border:1px solid #e2e8f0; margin-bottom:1.5rem; overflow-x:auto; -webkit-overflow-scrolling:touch; scrollbar-width:none; }
    .admin-nav-tabs::-webkit-scrollbar { display:none; }
    .admin-nav-link { padding:0.55rem 0.95rem; font-size:0.84rem; font-weight:700; color:#475569; text-decoration:none; border-radius:9px; display:inline-flex; align-items:center; gap:0.45rem; white-space:nowrap; transition:all 0.16s ease; }
    .admin-nav-link:hover { color:#0f172a; background:#f1f5f9; }
    .admin-nav-link.active { color:#ffffff; background:#0f172a; }
    .admin-grid-4 { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:1rem; }
    .admin-grid-3 { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:1rem; }
    .admin-grid-2 { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:1.25rem; }
    .admin-card { background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:1.25rem 1.35rem; box-shadow:0 3px 12px rgba(15,23,42,0.03); min-width:0; }
    .admin-kpi-label { font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:#64748b; margin-bottom:0.35rem; }
    .admin-kpi-value { font-size:1.7rem; font-weight:800; color:#0f172a; line-height:1.15; letter-spacing:-0.02em; }
    .admin-kpi-sub { font-size:0.78rem; color:#64748b; margin-top:0.35rem; }
    .admin-section-head { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem; }
    .admin-section-title { font-size:1.4rem; font-weight:800; color:#0f172a; margin:0 0 0.25rem; letter-spacing:-0.02em; }
    .admin-section-desc { font-size:0.88rem; color:#64748b; margin:0; }
    .admin-table-wrap { width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
    .admin-table { width:100%; border-collapse:collapse; font-size:0.85rem; text-align:left; min-width:680px; }
    .admin-table th { padding:0.7rem 0.65rem; border-bottom:1px solid #e2e8f0; color:#64748b; font-size:0.73rem; font-weight:800; text-transform:uppercase; letter-spacing:0.04em; white-space:nowrap; }
    .admin-table td { padding:0.78rem 0.65rem; border-bottom:1px solid #f1f5f9; color:#1e293b; vertical-align:middle; }
    .admin-table tr:hover td { background:#f8fafc; }
    .admin-badge { display:inline-flex; align-items:center; gap:0.25rem; font-size:0.72rem; font-weight:700; padding:0.2rem 0.55rem; border-radius:999px; white-space:nowrap; }
    .admin-empty { text-align:center; padding:2.25rem 1.25rem; color:#64748b; font-size:0.9rem; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:12px; }
    .admin-empty strong { display:block; color:#334155; font-size:0.98rem; margin-bottom:0.3rem; }
    .admin-filters { display:flex; flex-wrap:wrap; gap:0.65rem; align-items:flex-end; margin-bottom:1.15rem; }
    .admin-filters .form-group { margin:0; min-width:150px; flex:1 1 160px; }
    .admin-alert { padding:0.85rem 1.1rem; border-radius:12px; font-size:0.86rem; font-weight:600; margin-bottom:1rem; }
    .admin-alert-success { background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; }
    .admin-alert-error { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
    .admin-alert-info { background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; }
    @media (max-width: 1024px) {
      .admin-grid-4 { grid-template-columns:repeat(2, minmax(0, 1fr)); }
      .admin-grid-3 { grid-template-columns:repeat(2, minmax(0, 1fr)); }
      .admin-grid-2 { grid-template-columns:1fr; }
    }
    @media (max-width: 640px) {
      .admin-topbar { padding:0.6rem 0.75rem; }
      .admin-shell { padding:0 0.7rem; margin-top:0.85rem; }
      .admin-grid-4, .admin-grid-3 { grid-template-columns:1fr; }
      .admin-card { padding:1rem 0.9rem; border-radius:13px; }
      .admin-section-title { font-size:1.15rem; }
      .admin-kpi-value { font-size:1.38rem; }
      .admin-nav-link { font-size:0.78rem; padding:0.46rem 0.75rem; }
    }
  </style>
</head>
<body class="admin-body">
  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <a href="index.php" class="logo" style="text-decoration:none;">
        <div class="logo-text">
          <span class="logo-brand"><span class="logo-one-script">One</span> Vision</span>
          <span class="logo-sub" style="color:#1d4ed8; font-weight:800;">Administration</span>
        </div>
      </a>
      <span class="admin-role-pill" style="<?= $roleBadgeStyle ?>"><?= htmlspecialchars($roleBadgeText) ?></span>
      <?php if (SASPAY_ENV === 'sandbox'): ?>
        <span class="admin-role-pill" style="background:#fef9c3;color:#854d0e;">SasPay Sandbox</span>
      <?php endif; ?>
    </div>

    <div class="admin-topbar-right">
      <div class="admin-user-menu" id="adminUserMenu">
        <button type="button" class="admin-user-trigger" id="adminUserMenuBtn" aria-expanded="false" aria-haspopup="true">
          <span><?= htmlspecialchars($currentUser['full_name']) ?></span>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <div class="admin-user-dropdown" role="menu" aria-label="Menu compte administrateur">
          <a href="../dashboard.php" role="menuitem">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            <span>Espace Membre</span>
          </a>
          <?php if (user_has_permission($currentUser, 'modifier_tarifs') || $isOwner): ?>
            <a href="settings.php" role="menuitem" class="<?= in_array($currentPage, ['settings.php', 'plans.php', 'team.php'], true) ? 'active-item' : '' ?>">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
              <span>Paramètres</span>
            </a>
          <?php endif; ?>
          <div class="dropdown-sep"></div>
          <a href="../logout.php?token=<?= urlencode(csrf_token()) ?>" role="menuitem" class="logout-item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
            <span>Déconnexion</span>
          </a>
        </div>
      </div>
    </div>
  </header>

  <script>
    (function() {
      var menu = document.getElementById('adminUserMenu');
      var btn = document.getElementById('adminUserMenuBtn');
      if (!menu || !btn) return;
      btn.addEventListener('click', function(e) {
        e.stopPropagation();
        var isOpen = menu.classList.toggle('open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
      document.addEventListener('click', function(e) {
        if (!menu.contains(e.target)) {
          menu.classList.remove('open');
          btn.setAttribute('aria-expanded', 'false');
        }
        document.querySelectorAll('.admin-dd.open').forEach(function(dd) {
          if (!dd.contains(e.target)) dd.classList.remove('open');
        });
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          menu.classList.remove('open');
          btn.setAttribute('aria-expanded', 'false');
          document.querySelectorAll('.admin-dd.open').forEach(function(dd) {
            dd.classList.remove('open');
          });
        }
      });
      window.toggleAdminDropdown = function(id, ev) {
        if (ev) ev.stopPropagation();
        var target = document.getElementById(id);
        if (!target) return;
        var willOpen = !target.classList.contains('open');
        document.querySelectorAll('.admin-dd.open').forEach(function(dd) {
          dd.classList.remove('open');
        });
        if (willOpen) target.classList.add('open');
      };
    })();
  </script>

  <div class="admin-shell">
    <nav class="admin-nav-tabs" aria-label="Navigation administration">
      <a href="index.php" class="admin-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Tableau de bord</a>

      <?php if (user_has_permission($currentUser, 'voir_utilisateurs')): ?>
        <a href="users.php" class="admin-nav-link <?= in_array($currentPage, ['users.php', 'user_detail.php'], true) ? 'active' : '' ?>">Membres</a>
      <?php endif; ?>

      <?php if (user_has_permission($currentUser, 'gerer_paiements') || user_has_permission($currentUser, 'voir_revenus')): ?>
        <a href="payments.php" class="admin-nav-link <?= $currentPage === 'payments.php' ? 'active' : '' ?>">Paiements</a>
      <?php endif; ?>

      <?php if (user_has_permission($currentUser, 'moderer_contenu')): ?>
        <a href="moderation.php" class="admin-nav-link <?= $currentPage === 'moderation.php' ? 'active' : '' ?>">Messagerie en direct</a>
      <?php endif; ?>

      <?php if (user_has_permission($currentUser, 'gerer_annonces')): ?>
        <a href="announcements.php" class="admin-nav-link <?= $currentPage === 'announcements.php' ? 'active' : '' ?>">Relances et annonces</a>
      <?php endif; ?>

      <?php if (user_has_permission($currentUser, 'voir_journal')): ?>
        <a href="logs.php" class="admin-nav-link <?= $currentPage === 'logs.php' ? 'active' : '' ?>">Journal d'activité</a>
      <?php endif; ?>
    </nav>

    <?php foreach (get_flash() as $fl): ?>
      <?php
        $cls = ($fl['type'] === 'error' || $fl['type'] === 'danger')
            ? 'admin-alert-error'
            : ($fl['type'] === 'info' ? 'admin-alert-info' : 'admin-alert-success');
      ?>
      <div class="admin-alert <?= $cls ?>"><?= htmlspecialchars($fl['message']) ?></div>
    <?php endforeach; ?>
