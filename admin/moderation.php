<?php
/**
 * ONE VISION COMMUNITY — MESSAGERIE & MODÉRATION EN DIRECT (/admin/moderation.php)
 *
 * Affiche en temps réel uniquement les échanges publics de la communauté.
 * Aucune messagerie privée entre membres n'est visible par l'admin.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';

require_admin_access('../dashboard.php');
require_permission('moderer_contenu', 'index.php');

$db = get_db();
$currentUser = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', "Session expirée.");
        header('Location: moderation.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');
    $msgId = (int)($_POST['message_id'] ?? 0);
    $targetUserId = (int)($_POST['target_user_id'] ?? 0);

    if ($action === 'toggle_hide' && $msgId > 0) {
        $row = $db->prepare("SELECT is_hidden, channel_id FROM messages WHERE id = ?");
        $row->execute([$msgId]);
        $m = $row->fetch(PDO::FETCH_ASSOC);
        if ($m) {
            $next = !empty($m['is_hidden']) ? 0 : 1;
            $db->prepare("UPDATE messages SET is_hidden = ?, moderated_by = ?, moderated_at = datetime('now') WHERE id = ?")
               ->execute([$next, (int)$currentUser['id'], $msgId]);
            log_admin_action((int)$currentUser['id'], $next ? 'masquer_message' : 'afficher_message', "Message #{$msgId} (#{$m['channel_id']})");
            set_flash('success', $next ? "Message masqué aux membres." : "Message rendu de nouveau visible.");
        }
    } elseif ($action === 'toggle_pin' && $msgId > 0) {
        $row = $db->prepare("SELECT is_pinned, channel_id FROM messages WHERE id = ?");
        $row->execute([$msgId]);
        $m = $row->fetch(PDO::FETCH_ASSOC);
        if ($m) {
            $next = !empty($m['is_pinned']) ? 0 : 1;
            $db->prepare("UPDATE messages SET is_pinned = ?, moderated_by = ?, moderated_at = datetime('now') WHERE id = ?")
               ->execute([$next, (int)$currentUser['id'], $msgId]);
            log_admin_action((int)$currentUser['id'], $next ? 'epingler_message' : 'desepingler_message', "Message #{$msgId} (#{$m['channel_id']})");
            set_flash('success', $next ? "Message épinglé en haut du salon." : "Message désépinglé.");
        }
    } elseif ($action === 'delete_message' && $msgId > 0) {
        $db->prepare("DELETE FROM messages WHERE id = ?")->execute([$msgId]);
        log_admin_action((int)$currentUser['id'], 'supprimer_message', "Message #{$msgId}");
        set_flash('success', "Message supprimé définitivement.");
    } elseif ($action === 'resolve_report' && $msgId > 0) {
        $db->prepare("UPDATE messages SET is_reported = 0, report_reason = '' WHERE id = ?")->execute([$msgId]);
        $db->prepare("UPDATE message_reports SET status = 'resolved', resolved_by = ?, resolved_at = datetime('now') WHERE message_id = ?")
           ->execute([(int)$currentUser['id'], $msgId]);
        log_admin_action((int)$currentUser['id'], 'resoudre_signalement', "Message #{$msgId}");
        set_flash('success', "Signalement traité.");
    } elseif ($action === 'ban_member' && $targetUserId > 0) {
        $stU = $db->prepare("SELECT id, email, role FROM users WHERE id = ?");
        $stU->execute([$targetUserId]);
        $u = $stU->fetch(PDO::FETCH_ASSOC);
        if ($u && !in_array($u['role'], ['proprietaire', 'admin'], true)) {
            $db->prepare("UPDATE users SET statut = 'banni', subscription_status = 'cancelled' WHERE id = ?")->execute([$targetUserId]);
            $db->prepare("UPDATE subscriptions SET statut = 'annule', date_resiliation = datetime('now'), renouvellement_auto = 0 WHERE user_id = ? AND statut = 'actif'")->execute([$targetUserId]);
            log_admin_action((int)$currentUser['id'], 'bannir_membre', $u['email'], "Banni depuis la modération en direct.");
            set_flash('success', "Le membre {$u['email']} a été banni et son accès a été coupé.");
        }
    }

    header('Location: moderation.php?' . http_build_query(['filter' => $_GET['filter'] ?? 'all', 'channel' => $_GET['channel'] ?? 'all']));
    exit;
}

$filter = trim($_GET['filter'] ?? 'all');
$channel = trim($_GET['channel'] ?? 'all');

$reportedCount = (int)$db->query("SELECT COUNT(*) FROM messages WHERE is_reported = 1")->fetchColumn();
$pinnedCount   = (int)$db->query("SELECT COUNT(*) FROM messages WHERE is_pinned = 1")->fetchColumn();
$hiddenCount   = (int)$db->query("SELECT COUNT(*) FROM messages WHERE is_hidden = 1")->fetchColumn();
$totalCount    = (int)$db->query("SELECT COUNT(*) FROM messages")->fetchColumn();

$pageTitle = "Messagerie et modération en direct — Administration One Vision";
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head">
  <div>
    <h1 class="admin-section-title">Messagerie et échanges en direct</h1>
    <p class="admin-section-desc">Vue en temps réel des salons communautaires uniquement (actualisation automatique toutes les 5 s). Aucun message privé entre membres n'est visible ici.</p>
  </div>
  <span class="admin-badge" id="liveSyncStatus" style="background:#dcfce7;color:#15803d;">Flux en direct actif</span>
</div>

<div class="admin-card">
  <?php
    $filterLabels = [
      'all'      => "Tous ({$totalCount})",
      'reported' => "Signalés ({$reportedCount})",
      'pinned'   => "Épinglés ({$pinnedCount})",
      'hidden'   => "Masqués ({$hiddenCount})",
    ];
    $activeFilterLabel = $filterLabels[$filter] ?? $filterLabels['all'];
  ?>
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.1rem;">
    <div class="admin-dd" id="moderationFilterMenu">
      <button type="button" class="admin-dd-btn primary" onclick="toggleAdminDropdown('moderationFilterMenu', event)">
        <span><?= htmlspecialchars($activeFilterLabel) ?></span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="admin-dd-menu align-left" role="menu">
        <a href="?filter=all&channel=<?= urlencode($channel) ?>" class="admin-dd-item <?= $filter === 'all' ? 'active' : '' ?>" role="menuitem">
          <span>Tous</span><span><?= $totalCount ?></span>
        </a>
        <a href="?filter=reported&channel=<?= urlencode($channel) ?>" class="admin-dd-item <?= $filter === 'reported' ? 'active' : '' ?>" role="menuitem">
          <span>Signalés</span><span><?= $reportedCount ?></span>
        </a>
        <a href="?filter=pinned&channel=<?= urlencode($channel) ?>" class="admin-dd-item <?= $filter === 'pinned' ? 'active' : '' ?>" role="menuitem">
          <span>Épinglés</span><span><?= $pinnedCount ?></span>
        </a>
        <a href="?filter=hidden&channel=<?= urlencode($channel) ?>" class="admin-dd-item <?= $filter === 'hidden' ? 'active' : '' ?>" role="menuitem">
          <span>Masqués</span><span><?= $hiddenCount ?></span>
        </a>
      </div>
    </div>

    <form method="GET" style="display:flex; gap:0.45rem; align-items:center;">
      <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
      <select name="channel" class="form-input" onchange="this.form.submit()" style="width:auto;">
        <option value="all" <?= $channel === 'all' ? 'selected' : '' ?>>Tous les salons</option>
        <option value="general" <?= $channel === 'general' ? 'selected' : '' ?>>#général</option>
        <option value="entraide" <?= $channel === 'entraide' ? 'selected' : '' ?>>#entraide</option>
        <option value="feedback" <?= $channel === 'feedback' ? 'selected' : '' ?>>#feedback-projets</option>
        <option value="partenariats" <?= $channel === 'partenariats' ? 'selected' : '' ?>>#partenariats</option>
        <option value="coworking" <?= $channel === 'coworking' ? 'selected' : '' ?>>#co-working</option>
        <option value="victoires" <?= $channel === 'victoires' ? 'selected' : '' ?>>#victoires</option>
      </select>
    </form>
  </div>

  <div id="liveModerationFeed">
    <div class="admin-empty">
      <strong>Chargement des échanges en direct...</strong>
    </div>
  </div>
</div>

<script>
(function() {
  const csrf = <?= json_encode(csrf_token()) ?>;
  const filter = <?= json_encode($filter) ?>;
  const channel = <?= json_encode($channel) ?>;
  const container = document.getElementById('liveModerationFeed');
  const syncBadge = document.getElementById('liveSyncStatus');

  function esc(str) {
    return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  function renderMessages(list) {
    if (!list || list.length === 0) {
      container.innerHTML = '<div class="admin-empty"><strong>Aucun message dans cet espace</strong>Les discussions publiées par les membres dans les salons communautaires apparaîtront ici en temps réel.</div>';
      return;
    }

    container.innerHTML = '<div style="display:flex;flex-direction:column;gap:0.75rem;">' + list.map(m => {
      const badges = [];
      if (Number(m.is_pinned) === 1) badges.push('<span class="admin-badge" style="background:#dbeafe;color:#1d4ed8;">Épinglé</span>');
      if (Number(m.is_hidden) === 1) badges.push('<span class="admin-badge" style="background:#e2e8f0;color:#475569;">Masqué</span>');
      if (Number(m.is_reported) === 1) badges.push('<span class="admin-badge" style="background:#fee2e2;color:#b91c1c;">Signalé' + (m.report_reason ? ' : ' + esc(m.report_reason) : '') + '</span>');
      if (m.user_statut === 'banni') badges.push('<span class="admin-badge" style="background:#7f1d1d;color:#ffffff;">Membre banni</span>');

      const banForm = (m.user_id && m.user_statut !== 'banni') ? `
        <form method="POST" style="display:inline;" onsubmit="return confirm('Bannir définitivement ce membre ?');">
          <input type="hidden" name="csrf_token" value="${esc(csrf)}">
          <input type="hidden" name="action" value="ban_member">
          <input type="hidden" name="target_user_id" value="${Number(m.user_id)}">
          <button type="submit" class="btn btn-outline btn-sm" style="color:#b91c1c;border-color:#fecaca;font-size:0.74rem;padding:0.28rem 0.55rem;">Bannir le membre</button>
        </form>
      ` : '';

      const resolveForm = Number(m.is_reported) === 1 ? `
        <form method="POST" style="display:inline;">
          <input type="hidden" name="csrf_token" value="${esc(csrf)}">
          <input type="hidden" name="action" value="resolve_report">
          <input type="hidden" name="message_id" value="${Number(m.id)}">
          <button type="submit" class="btn btn-secondary btn-sm" style="font-size:0.74rem;padding:0.28rem 0.55rem;">Valider signalement</button>
        </form>
      ` : '';

      return `
        <div style="border:1px solid ${Number(m.is_reported) === 1 ? '#fca5a5' : '#e2e8f0'}; background:${Number(m.is_hidden) === 1 ? '#f8fafc' : '#ffffff'}; border-radius:12px; padding:0.9rem 1rem;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.45rem;">
            <div style="font-size:0.82rem;">
              <strong>${esc(m.user_name)}</strong>
              <span style="color:#64748b;"> · Salon #${esc(m.channel_id)} · ${esc(m.created_at)}</span>
            </div>
            <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">${badges.join('')}</div>
          </div>
          <div style="font-size:0.88rem; color:#1e293b; line-height:1.5; margin-bottom:0.7rem; white-space:pre-wrap;">${esc(m.content)}</div>
          <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="${esc(csrf)}">
              <input type="hidden" name="action" value="toggle_pin">
              <input type="hidden" name="message_id" value="${Number(m.id)}">
              <button type="submit" class="btn btn-secondary btn-sm" style="font-size:0.74rem;padding:0.28rem 0.55rem;">${Number(m.is_pinned) === 1 ? 'Désépingler' : 'Épingler'}</button>
            </form>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="csrf_token" value="${esc(csrf)}">
              <input type="hidden" name="action" value="toggle_hide">
              <input type="hidden" name="message_id" value="${Number(m.id)}">
              <button type="submit" class="btn btn-secondary btn-sm" style="font-size:0.74rem;padding:0.28rem 0.55rem;">${Number(m.is_hidden) === 1 ? 'Réafficher' : 'Masquer'}</button>
            </form>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer définitivement ce message ?');">
              <input type="hidden" name="csrf_token" value="${esc(csrf)}">
              <input type="hidden" name="action" value="delete_message">
              <input type="hidden" name="message_id" value="${Number(m.id)}">
              <button type="submit" class="btn btn-outline btn-sm" style="color:#dc2626;border-color:#fecaca;font-size:0.74rem;padding:0.28rem 0.55rem;">Supprimer</button>
            </form>
            ${resolveForm}
            ${banForm}
          </div>
        </div>
      `;
    }).join('') + '</div>';
  }

  function pollMessages() {
    fetch('../api/admin_messages.php?filter=' + encodeURIComponent(filter) + '&channel=' + encodeURIComponent(channel), { cache: 'no-store' })
      .then(r => r.json())
      .then(data => {
        if (data && data.success) {
          renderMessages(data.messages);
          if (syncBadge) syncBadge.textContent = 'En direct · ' + (data.server_time || '');
        }
      })
      .catch(() => {});
  }

  pollMessages();
  setInterval(pollMessages, 5000);
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
