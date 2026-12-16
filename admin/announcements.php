<?php
/**
 * ONE VISION COMMUNITY — RELANCES ET ANNONCES (/admin/announcements.php)
 * Envoi d'emails et notifications par segment + rappels automatiques avant expiration.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/member_status.php';
require_once __DIR__ . '/../cron/subscription_reminders.php';

require_admin_access('../dashboard.php');
require_permission('gerer_annonces', 'index.php');

$db = get_db();
$currentUser = current_user();
$members = fetch_members_with_computed_status(false);

$segmentLabels = [
    'tous'         => 'Toute la communauté',
    'a_renouveler' => 'À renouveler (proches de l\'expiration)',
    'expire'       => 'Abonnements expirés',
    'non_abonne'   => 'Inscrits non abonnés',
    'abonne_actif' => 'Abonnés actifs'
];

// Calculer la taille réelle de chaque segment
$segmentCounts = array_fill_keys(array_keys($segmentLabels), 0);
foreach ($members as $m) {
    if ($m['computed_status'] !== 'desinscrit' && ($m['statut'] ?? 'actif') === 'actif') {
        $segmentCounts['tous']++;
    }
    if (isset($segmentCounts[$m['computed_status']])) {
        $segmentCounts[$m['computed_status']]++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', "Session expirée.");
        header('Location: announcements.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    if ($action === 'run_auto_reminders') {
        $res = run_expiration_reminders((int)$currentUser['id']);
        log_admin_action((int)$currentUser['id'], 'rappels_expiration', 'Segment a_renouveler', "Envoyés : {$res['sent']}");
        set_flash('success', "Rappels d'expiration exécutés : {$res['sent']} membre(s) notifié(s).");
        header('Location: announcements.php');
        exit;
    }

    if ($action === 'send_announcement') {
        $segment = array_key_exists($_POST['segment'] ?? '', $segmentLabels) ? $_POST['segment'] : 'tous';
        $channel = in_array($_POST['channel'] ?? 'both', ['notification', 'email', 'both'], true) ? $_POST['channel'] : 'both';
        $subject = trim($_POST['subject'] ?? '');
        $body    = trim($_POST['body'] ?? '');

        if ($subject === '' || $body === '') {
            set_flash('error', "Veuillez renseigner l'objet et le contenu du message.");
            header('Location: announcements.php');
            exit;
        }

        $targets = array_values(array_filter($members, function ($m) use ($segment) {
            if (($m['statut'] ?? 'actif') !== 'actif') return false;
            if ($segment === 'tous') return $m['computed_status'] !== 'desinscrit';
            return $m['computed_status'] === $segment;
        }));

        $db->beginTransaction();
        try {
            $db->prepare("
                INSERT INTO announcements (admin_id, segment, channel, subject, body, recipients_count, created_at)
                VALUES (?, ?, ?, ?, ?, ?, datetime('now'))
            ")->execute([(int)$currentUser['id'], $segment, $channel, $subject, $body, count($targets)]);
            $annId = (int)$db->lastInsertId();

            $stmtNotif = $db->prepare("
                INSERT INTO user_notifications (user_id, announcement_id, title, message, type, is_read, created_at)
                VALUES (?, ?, ?, ?, 'announcement', 0, datetime('now'))
            ");

            foreach ($targets as $t) {
                $personalized = str_replace(
                    ['{nom}', '{date_fin}'],
                    [$t['full_name'], !empty($t['date_fin_effective']) ? date('d/m/Y', strtotime($t['date_fin_effective'])) : '—'],
                    $body
                );
                if ($channel === 'notification' || $channel === 'both') {
                    $stmtNotif->execute([(int)$t['id'], $annId, $subject, $personalized]);
                }
                if ($channel === 'email' || $channel === 'both') {
                    @mail($t['email'], $subject, $personalized, "From: One Vision Community <noreply@onevisioncommunity.fr>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
                }
            }

            $db->commit();
            log_admin_action((int)$currentUser['id'], 'envoi_annonce', "Segment: {$segment} ({$channel})", "{$subject} — " . count($targets) . " destinataire(s)");
            set_flash('success', "Annonce enregistrée et envoyée à " . count($targets) . " destinataire(s).");
        } catch (Exception $e) {
            $db->rollBack();
            set_flash('error', "Erreur lors de l'envoi : " . $e->getMessage());
        }
        header('Location: announcements.php');
        exit;
    }
}

$history = $db->query("
    SELECT a.*, u.full_name AS admin_name
    FROM announcements a
    LEFT JOIN users u ON u.id = a.admin_id
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Relances et annonces — Administration One Vision";
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head">
  <div>
    <h1 class="admin-section-title">Relances et annonces</h1>
    <p class="admin-section-desc">Diffusez une annonce ou une relance ciblée par segment et déclenchez les rappels avant expiration.</p>
  </div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="run_auto_reminders">
    <button type="submit" class="btn btn-secondary btn-sm">Lancer les rappels d'expiration (<?= $segmentCounts['a_renouveler'] ?>)</button>
  </form>
</div>

<div class="admin-grid-2">
  <div class="admin-card">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.85rem;">Nouvelle annonce / relance</h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send_announcement">

      <div class="form-group" style="margin-bottom:0.85rem;">
        <label class="form-label" for="segment">Segment cible</label>
        <select id="segment" name="segment" class="form-input">
          <?php foreach ($segmentLabels as $code => $lbl): ?>
            <option value="<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($lbl) ?> (<?= $segmentCounts[$code] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:0.85rem;">
        <label class="form-label" for="channel">Canal d'envoi</label>
        <select id="channel" name="channel" class="form-input">
          <option value="both">Notification interne + Email</option>
          <option value="notification">Notification interne uniquement</option>
          <option value="email">Email uniquement</option>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:0.85rem;">
        <label class="form-label" for="subject">Objet</label>
        <input type="text" id="subject" name="subject" class="form-input" placeholder="Ex : Rappel renouvellement ou nouvelle session" required>
      </div>

      <div class="form-group" style="margin-bottom:1rem;">
        <label class="form-label" for="body">Message (variables : <code>{nom}</code>, <code>{date_fin}</code>)</label>
        <textarea id="body" name="body" class="form-input" rows="5" placeholder="Bonjour {nom}, ..." required></textarea>
      </div>

      <button type="submit" class="btn btn-primary btn-sm">Envoyer la campagne</button>
    </form>
  </div>

  <div class="admin-card">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.85rem;">Historique des envois</h2>
    <?php if (empty($history)): ?>
      <div class="admin-empty">
        <strong>Aucune relance ni annonce envoyée</strong>
        Vos campagnes envoyées apparaîtront ici avec leur nombre exact de destinataires.
      </div>
    <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:0.7rem;">
        <?php foreach ($history as $h): ?>
          <div style="border:1px solid #e2e8f0; border-radius:11px; padding:0.8rem 0.9rem; background:#f8fafc;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.4rem; margin-bottom:0.3rem;">
              <strong style="font-size:0.88rem; color:#0f172a;"><?= htmlspecialchars($h['subject']) ?></strong>
              <span class="admin-badge" style="background:#eff6ff;color:#1d4ed8;"><?= (int)$h['recipients_count'] ?> dest.</span>
            </div>
            <div style="font-size:0.75rem; color:#64748b; margin-bottom:0.35rem;">
              <?= date('d/m/Y H:i', strtotime($h['created_at'])) ?> · Segment : <strong><?= htmlspecialchars($segmentLabels[$h['segment']] ?? $h['segment']) ?></strong> · Par <?= htmlspecialchars($h['admin_name'] ?: 'Admin') ?>
            </div>
            <div style="font-size:0.82rem; color:#334155;"><?= nl2br(htmlspecialchars(mb_strimwidth($h['body'], 0, 180, '…'))) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
