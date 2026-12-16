<?php
/**
 * ONE VISION COMMUNITY — FICHE MEMBRE (/admin/user_detail.php)
 * Infos, réponses questionnaires d'accueil, historique paiements, activité,
 * et actions journalisées : suspendre, supprimer, prolonger, changer rôle, envoyer un message.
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

$db = get_db();
$currentUser = current_user();
$isOwner = is_owner($currentUser);
$canSeeRevenue = user_has_permission($currentUser, 'voir_revenus') || user_has_permission($currentUser, 'gerer_paiements');
$currency = strtoupper(get_app_setting('currency', 'EUR'));

$targetId = (int)($_GET['id'] ?? $_POST['user_id'] ?? 0);
if ($targetId <= 0) {
    set_flash('error', "Membre introuvable.");
    header('Location: users.php');
    exit;
}

$stmtU = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmtU->execute([$targetId]);
$member = $stmtU->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    set_flash('error', "Compte membre introuvable.");
    header('Location: users.php');
    exit;
}

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', "Session expirée. Veuillez réessayer.");
        header("Location: user_detail.php?id={$targetId}");
        exit;
    }

    $action = trim($_POST['action'] ?? '');
    $targetRole = get_user_role($member);

    if ($targetRole === 'proprietaire' && !$isOwner) {
        set_flash('error', "Action interdite sur le compte propriétaire.");
        header("Location: user_detail.php?id={$targetId}");
        exit;
    }

    if ($action === 'toggle_suspend' && (user_has_permission($currentUser, 'moderer_contenu') || user_has_permission($currentUser, 'gerer_abonnements'))) {
        if ($targetRole === 'proprietaire') {
            set_flash('error', "Impossible de suspendre le compte propriétaire.");
        } else {
            $newStatut = (($member['statut'] ?? 'actif') === 'suspendu') ? 'actif' : 'suspendu';
            $db->prepare("UPDATE users SET statut = ? WHERE id = ?")->execute([$newStatut, $targetId]);
            log_admin_action((int)$currentUser['id'], $newStatut === 'suspendu' ? 'suspension_membre' : 'reactivation_membre', $member['email'], "Nouveau statut: {$newStatut}");
            set_flash('success', $newStatut === 'suspendu' ? "Le membre a été suspendu." : "Le membre a été réactivé.");
        }
    } elseif ($action === 'extend_subscription' && user_has_permission($currentUser, 'gerer_abonnements')) {
        $days = max(1, min(730, (int)($_POST['extend_days'] ?? 30)));
        $plan = $db->query("SELECT * FROM plans WHERE code = 'membre' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        $curSub = $db->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND statut = 'actif' ORDER BY id DESC LIMIT 1");
        $curSub->execute([$targetId]);
        $activeSub = $curSub->fetch(PDO::FETCH_ASSOC);

        if ($activeSub) {
            $base = ($activeSub['date_fin'] > $nowUtc) ? $activeSub['date_fin'] : $nowUtc;
            $newEnd = gmdate('Y-m-d H:i:s', strtotime("+{$days} days", strtotime($base)));
            $db->prepare("UPDATE subscriptions SET date_fin = ?, statut = 'actif', renouvellement_auto = 1, updated_at = datetime('now') WHERE id = ?")
               ->execute([$newEnd, (int)$activeSub['id']]);
        } else {
            $newEnd = gmdate('Y-m-d H:i:s', strtotime("+{$days} days"));
            $db->prepare("
                INSERT INTO subscriptions (user_id, plan_id, periodicite, prix_paye, prix_paye_cents, statut, date_debut, date_fin, renouvellement_auto, reference_paiement)
                VALUES (?, ?, 'mensuel', 0, 0, 'actif', ?, ?, 1, ?)
            ")->execute([$targetId, (int)($plan['id'] ?? 1), $nowUtc, $newEnd, 'ADMIN-EXT-' . date('YmdHis')]);
        }
        $db->prepare("UPDATE users SET subscription_status = 'active', subscription_expires_at = ?, statut = 'actif' WHERE id = ?")
           ->execute([$newEnd, $targetId]);
        log_admin_action((int)$currentUser['id'], 'prolongation_abonnement', $member['email'], "+{$days} jours (nouvelle échéance : {$newEnd})");
        set_flash('success', "Abonnement prolongé de {$days} jours.");
    } elseif ($action === 'change_role' && (user_has_permission($currentUser, 'gerer_roles') || $isOwner)) {
        $newRole = trim($_POST['new_role'] ?? 'membre');
        $allowedRoles = $isOwner ? ['membre', 'animateur', 'moderateur', 'admin_delegue'] : ['membre', 'animateur'];
        if ($targetRole === 'proprietaire') {
            set_flash('error', "Le rôle propriétaire ne peut pas être modifié ici.");
        } elseif (!in_array($newRole, $allowedRoles, true)) {
            set_flash('error', "Rôle non autorisé.");
        } else {
            $db->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$newRole, $targetId]);
            log_admin_action((int)$currentUser['id'], 'changement_role', $member['email'], "{$targetRole} -> {$newRole}");
            set_flash('success', "Rôle mis à jour vers « {$newRole} ».");
        }
    } elseif ($action === 'send_message') {
        $title = trim($_POST['msg_title'] ?? 'Message de l\'équipe One Vision');
        $body = trim($_POST['msg_body'] ?? '');
        if ($body === '') {
            set_flash('error', "Veuillez saisir un message.");
        } else {
            $db->prepare("
                INSERT INTO user_notifications (user_id, title, message, type, is_read, created_at)
                VALUES (?, ?, ?, 'admin_message', 0, datetime('now'))
            ")->execute([$targetId, $title, $body]);
            @mail($member['email'], $title, $body, "From: One Vision Community <noreply@onevisioncommunity.fr>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
            log_admin_action((int)$currentUser['id'], 'message_membre', $member['email'], $title);
            set_flash('success', "Message envoyé au membre (notification interne + email).");
        }
    } elseif ($action === 'delete_member' && ($isOwner || user_has_permission($currentUser, 'gerer_abonnements'))) {
        if ($targetRole === 'proprietaire') {
            set_flash('error', "Impossible de supprimer le compte propriétaire.");
        } else {
            $emailDeleted = $member['email'];
            $res = delete_user_account($targetId);
            if ($res['success']) {
                log_admin_action((int)$currentUser['id'], 'suppression_membre', $emailDeleted, "Compte supprimé définitivement par l'administration.");
                set_flash('success', "Le compte {$emailDeleted} a été supprimé définitivement.");
                header('Location: users.php');
                exit;
            } else {
                set_flash('error', $res['error'] ?? "Erreur lors de la suppression.");
            }
        }
    }

    header("Location: user_detail.php?id={$targetId}");
    exit;
}

// Recharger données complètes du membre
$allMembers = fetch_members_with_computed_status(true);
$memberData = null;
foreach ($allMembers as $m) {
    if ((int)$m['id'] === $targetId) {
        $memberData = $m;
        break;
    }
}
$statusMeta = member_status_labels();
$stInfo = $statusMeta[$memberData['computed_status'] ?? 'non_abonne'] ?? ['label' => 'Inscrit', 'bg' => '#f1f5f9', 'color' => '#334155'];

// Questionnaires d'accueil
$onboardingProfile = $db->prepare("SELECT * FROM profils_onboarding WHERE user_id = ? LIMIT 1");
$onboardingProfile->execute([$targetId]);
$onb = $onboardingProfile->fetch(PDO::FETCH_ASSOC);

$stmtRep = $db->prepare("SELECT question_id, reponse, date FROM reponses_questionnaire WHERE user_id = ? ORDER BY id ASC");
$stmtRep->execute([$targetId]);
$reponses = $stmtRep->fetchAll(PDO::FETCH_ASSOC);

// Paiements (uniquement si autorisé Finance)
$payments = [];
if ($canSeeRevenue) {
    $stmtPay = $db->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY date_paiement DESC");
    $stmtPay->execute([$targetId]);
    $payments = $stmtPay->fetchAll(PDO::FETCH_ASSOC);
}

// Activité publique du membre (messages de groupe uniquement — JAMAIS de MP privés)
$stmtMsg = $db->prepare("SELECT id, channel_id, content, created_at, is_hidden FROM messages WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmtMsg->execute([$targetId]);
$recentMsgs = $stmtMsg->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Fiche membre — " . $member['full_name'];
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head">
  <div>
    <a href="users.php" style="font-size:0.82rem; color:#2563eb; text-decoration:none; font-weight:700;">← Retour à la liste des membres</a>
    <h1 class="admin-section-title" style="margin-top:0.35rem;"><?= htmlspecialchars($member['full_name']) ?></h1>
    <p class="admin-section-desc"><?= htmlspecialchars($member['email']) ?> · Inscrit le <?= date('d/m/Y H:i', strtotime($member['created_at'])) ?></p>
  </div>
  <div style="display:flex; gap:0.45rem; align-items:center; flex-wrap:wrap;">
    <span class="admin-badge" style="background:<?= $stInfo['bg'] ?>;color:<?= $stInfo['color'] ?>;"><?= htmlspecialchars($stInfo['label']) ?></span>
    <span class="admin-badge" style="background:#eff6ff;color:#1d4ed8;">Rôle : <?= htmlspecialchars(ucfirst($member['role'])) ?></span>
    <?php if (($member['statut'] ?? 'actif') !== 'actif'): ?>
      <span class="admin-badge" style="background:#fee2e2;color:#b91c1c;">Compte : <?= htmlspecialchars($member['statut']) ?></span>
    <?php endif; ?>
  </div>
</div>

<div class="admin-grid-2" style="margin-bottom:1.25rem;">
  <!-- INFOS & ACTIONS -->
  <div class="admin-card">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.85rem;">Informations et Abonnement</h2>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.65rem; font-size:0.85rem; margin-bottom:1.15rem;">
      <div><span style="color:#64748b; display:block; font-size:0.74rem;">Téléphone</span><strong><?= htmlspecialchars($member['phone'] ?: '—') ?></strong></div>
      <div><span style="color:#64748b; display:block; font-size:0.74rem;">Activité</span><strong><?= htmlspecialchars($member['job_title'] ?: '—') ?></strong></div>
      <div><span style="color:#64748b; display:block; font-size:0.74rem;">Formule</span><strong><?= htmlspecialchars($memberData['plan_label'] ?? 'Aucun plan') ?></strong></div>
      <div><span style="color:#64748b; display:block; font-size:0.74rem;">Échéance</span><strong><?= !empty($memberData['date_fin_effective']) ? date('d/m/Y', strtotime($memberData['date_fin_effective'])) : '—' ?></strong></div>
      <div><span style="color:#64748b; display:block; font-size:0.74rem;">Dernière activité</span><strong><?= !empty($member['last_activity_at']) ? date('d/m/Y H:i', strtotime($member['last_activity_at'])) : '—' ?></strong></div>
      <div><span style="color:#64748b; display:block; font-size:0.74rem;">CGU Modération</span><strong><?= !empty($member['cgu_moderation_accepted_at']) ? 'Acceptées (' . date('d/m/Y', strtotime($member['cgu_moderation_accepted_at'])) . ')' : 'Non enregistré' ?></strong></div>
    </div>

    <?php if (get_user_role($member) !== 'proprietaire'): ?>
      <div style="border-top:1px solid #e2e8f0; padding-top:1rem; display:flex; flex-direction:column; gap:0.85rem;">
        <?php if (user_has_permission($currentUser, 'gerer_abonnements')): ?>
          <form method="POST" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="extend_subscription">
            <select name="extend_days" class="form-input" style="width:auto; min-width:150px;">
              <option value="7">+ 7 jours</option>
              <option value="30" selected>+ 30 jours (1 mois)</option>
              <option value="90">+ 90 jours (3 mois)</option>
              <option value="365">+ 365 jours (1 an)</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Prolonger l'abonnement</button>
          </form>
        <?php endif; ?>

        <?php if (user_has_permission($currentUser, 'gerer_roles') || $isOwner): ?>
          <form method="POST" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_role">
            <select name="new_role" class="form-input" style="width:auto; min-width:170px;">
              <option value="membre" <?= $member['role'] === 'membre' ? 'selected' : '' ?>>Membre</option>
              <option value="animateur" <?= $member['role'] === 'animateur' ? 'selected' : '' ?>>Animateur</option>
              <?php if ($isOwner): ?>
                <option value="moderateur" <?= $member['role'] === 'moderateur' ? 'selected' : '' ?>>Modérateur</option>
                <option value="admin_delegue" <?= $member['role'] === 'admin_delegue' ? 'selected' : '' ?>>Admin délégué</option>
              <?php endif; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Changer le rôle</button>
          </form>
        <?php endif; ?>

        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
          <?php if (user_has_permission($currentUser, 'moderer_contenu') || user_has_permission($currentUser, 'gerer_abonnements')): ?>
            <form method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_suspend">
              <button type="submit" class="btn btn-secondary btn-sm" style="color:#b45309; border-color:#fde68a; background:#fffbeb;">
                <?= ($member['statut'] ?? 'actif') === 'suspendu' ? 'Réactiver le compte' : 'Suspendre le compte' ?>
              </button>
            </form>
          <?php endif; ?>

          <?php if ($isOwner || user_has_permission($currentUser, 'gerer_abonnements')): ?>
            <form method="POST" onsubmit="return confirm('Supprimer définitivement ce membre et toutes ses données ?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_member">
              <button type="submit" class="btn btn-outline btn-sm" style="color:#dc2626; border-color:#fecaca;">Supprimer définitivement</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- ENVOYER UN MESSAGE AU MEMBRE -->
  <div class="admin-card">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.75rem;">Envoyer un message / notification</h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send_message">
      <div class="form-group" style="margin-bottom:0.75rem;">
        <label class="form-label">Objet</label>
        <input type="text" name="msg_title" class="form-input" value="Message de l'équipe One Vision" required>
      </div>
      <div class="form-group" style="margin-bottom:0.85rem;">
        <label class="form-label">Message</label>
        <textarea name="msg_body" class="form-input" rows="4" placeholder="Écrivez votre message au membre..." required></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Envoyer au membre</button>
    </form>
  </div>
</div>

<!-- RÉPONSES AUX QUESTIONNAIRES D'ACCUEIL -->
<div class="admin-card" style="margin-bottom:1.25rem;">
  <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.75rem;">Réponses aux questionnaires d'accueil</h2>
  <?php if (empty($reponses) && !$onb): ?>
    <div class="admin-empty">
      <strong>Aucune réponse enregistrée</strong>
      Ce membre n'a pas encore complété le questionnaire d'accueil.
    </div>
  <?php else: ?>
    <?php if ($onb): ?>
      <p style="font-size:0.83rem; color:#475569; margin:0 0 0.85rem;">
        Statut : <strong><?= htmlspecialchars($onb['statut']) ?></strong> ·
        Tranche d'âge : <strong><?= htmlspecialchars($onb['tranche_age'] ?: '—') ?></strong> ·
        Situation : <strong><?= htmlspecialchars($onb['situation'] ?: '—') ?></strong> ·
        Source : <strong><?= htmlspecialchars($onb['source_decouverte'] ?: '—') ?></strong>
      </p>
    <?php endif; ?>
    <?php if (!empty($reponses)): ?>
      <div class="admin-table-wrap">
        <table class="admin-table" style="min-width:450px;">
          <thead><tr><th>Question</th><th>Réponse</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($reponses as $rep): ?>
              <tr>
                <td><strong><?= htmlspecialchars($rep['question_id']) ?></strong></td>
                <td><?= htmlspecialchars($rep['reponse']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($rep['date'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<!-- HISTORIQUE DES PAIEMENTS (MASQUÉ SI NON AUTORISÉ FINANCE) -->
<?php if ($canSeeRevenue): ?>
  <div class="admin-card" style="margin-bottom:1.25rem;">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.75rem;">Historique des paiements</h2>
    <?php if (empty($payments)): ?>
      <div class="admin-empty">
        <strong>Aucun paiement enregistré</strong>
        Ce membre n'a pas encore effectué de transaction.
      </div>
    <?php else: ?>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Date</th><th>Montant</th><th>Méthode</th><th>Référence SasPay</th><th>Statut</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><?= date('d/m/Y H:i', strtotime($p['date_paiement'])) ?></td>
                <td><strong><?= htmlspecialchars(format_minor_amount((int)$p['montant_cents'], $p['devise'] ?: $currency)) ?></strong></td>
                <td><?= htmlspecialchars($p['payment_method_detail'] ?: $p['methode']) ?></td>
                <td><code><?= htmlspecialchars($p['reference_externe'] ?: '—') ?></code> <?= !empty($p['is_sandbox']) ? '<span class="admin-badge" style="background:#fef9c3;color:#854d0e;">Sandbox</span>' : '' ?></td>
                <td><span class="admin-badge" style="background:#f1f5f9;color:#0f172a;"><?= htmlspecialchars($p['statut']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- ACTIVITÉ PUBLIQUE DANS LES SALONS -->
<div class="admin-card">
  <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.75rem;">Activité dans les échanges du groupe</h2>
  <?php if (empty($recentMsgs)): ?>
    <div class="admin-empty">
      <strong>Aucune activité publique</strong>
      Ce membre n'a pas encore publié de message dans les salons de groupe.
    </div>
  <?php else: ?>
    <div style="display:flex; flex-direction:column; gap:0.65rem;">
      <?php foreach ($recentMsgs as $msg): ?>
        <div style="padding:0.75rem 0.9rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
          <div style="font-size:0.75rem; color:#64748b; margin-bottom:0.25rem;">
            Salon <strong>#<?= htmlspecialchars($msg['channel_id']) ?></strong> · <?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?>
            <?= !empty($msg['is_hidden']) ? ' · <span style="color:#b91c1c;font-weight:700;">Masqué</span>' : '' ?>
          </div>
          <div style="font-size:0.86rem; color:#1e293b;"><?= nl2br(htmlspecialchars($msg['content'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
