<?php
/**
 * ONE VISION COMMUNITY — PARAMÈTRES, TARIFS, 2FA & RÔLES ADMIN (/admin/settings.php)
 *
 * - Formule unique Membre (prix mensuel/annuel stockés en entiers, devise modifiable sans toucher au code)
 * - Délai "À renouveler", timeout d'inactivité admin, textes et modèles d'emails automatiques
 * - Mot de passe fort & Double authentification (2FA TOTP)
 * - Délégation des rôles (Modérateur / Admin délégué) et permissions limitées (Propriétaire uniquement)
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/totp.php';

require_admin_access('../dashboard.php');
$currentUser = current_user();
$isOwner = is_owner($currentUser);

if (!user_has_permission($currentUser, 'modifier_tarifs') && !$isOwner) {
    set_flash('error', "Accès refusé aux paramètres du site.");
    header('Location: index.php');
    exit;
}

$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', "Session expirée.");
        header('Location: settings.php');
        exit;
    }

    $action = trim($_POST['action'] ?? '');

    if ($action === 'save_pricing_and_settings') {
        $currency = strtoupper(trim($_POST['currency'] ?? 'EUR'));
        if (!in_array($currency, ['EUR', 'XOF', 'XAF', 'USD', 'GBP'], true)) {
            $currency = 'EUR';
        }
        $monthlyCents = decimal_to_minor_units($_POST['prix_mensuel'] ?? '9.00', $currency);
        $annualCents  = decimal_to_minor_units($_POST['prix_annuel'] ?? '89.00', $currency);

        if ($monthlyCents <= 0 || $annualCents <= 0) {
            set_flash('error', "Les tarifs doivent être strictement supérieurs à 0.");
            header('Location: settings.php');
            exit;
        }

        $monthlyDec = (float)cents_to_api_decimal($monthlyCents, $currency);
        $annualDec  = (float)cents_to_api_decimal($annualCents, $currency);

        $db->prepare("
            UPDATE plans
            SET nom = ?, prix_mensuel = ?, prix_annuel = ?, prix_mensuel_cents = ?, prix_annuel_cents = ?, devise = ?, updated_at = datetime('now')
            WHERE code = 'membre'
        ")->execute([
            trim($_POST['plan_nom'] ?? 'Formule Membre') ?: 'Formule Membre',
            $monthlyDec, $annualDec, $monthlyCents, $annualCents, $currency
        ]);

        $warnDays = max(1, min(60, (int)($_POST['renewal_warning_days'] ?? 7)));
        $idleMin  = max(5, min(240, (int)($_POST['admin_idle_minutes'] ?? 30)));

        set_app_setting('currency', $currency);
        set_app_setting('renewal_warning_days', (string)$warnDays);
        set_app_setting('admin_idle_timeout_seconds', (string)($idleMin * 60));
        set_app_setting('auto_reminder_enabled', !empty($_POST['auto_reminder_enabled']) ? '1' : '0');
        set_app_setting('welcome_text', trim($_POST['welcome_text'] ?? ''));
        set_app_setting('email_reminder_subject', trim($_POST['email_reminder_subject'] ?? ''));
        set_app_setting('email_reminder_body', trim($_POST['email_reminder_body'] ?? ''));
        set_app_setting('email_welcome_subject', trim($_POST['email_welcome_subject'] ?? ''));
        set_app_setting('email_welcome_body', trim($_POST['email_welcome_body'] ?? ''));

        log_admin_action(
            (int)$currentUser['id'],
            'modification_parametres',
            'Tarifs et paramètres globaux',
            "Membre: {$monthlyCents}/{$annualCents} ({$currency}), délai renouvellement: {$warnDays}j, timeout: {$idleMin}min"
        );
        set_flash('success', "Tarifs et paramètres enregistrés (montants stockés en entiers : {$monthlyCents} / {$annualCents} {$currency}).");
        header('Location: settings.php?tab=tarifs');
        exit;
    }

    if ($action === 'change_admin_password') {
        $old = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($old, $currentUser['password'])) {
            set_flash('error', "Mot de passe actuel incorrect.");
        } elseif ($new !== $confirm) {
            set_flash('error', "Les deux nouveaux mots de passe ne correspondent pas.");
        } else {
            $check = validate_strong_password($new);
            if (!$check['valid']) {
                set_flash('error', $check['error']);
            } else {
                $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), (int)$currentUser['id']]);
                log_admin_action((int)$currentUser['id'], 'changement_mot_de_passe_admin', $currentUser['email'], 'Mot de passe fort mis à jour.');
                set_flash('success', "Votre mot de passe administrateur a été mis à jour.");
            }
        }
        header('Location: settings.php?tab=securite');
        exit;
    }

    if ($action === 'init_2fa') {
        $secret = TotpAuth::generateSecret(16);
        $_SESSION['pending_totp_secret'] = $secret;
        set_flash('info', "Scannez ou copiez la clé secrète ci-dessous dans Google Authenticator / Authy puis confirmez avec le code à 6 chiffres.");
        header('Location: settings.php?tab=securite');
        exit;
    }

    if ($action === 'enable_2fa') {
        $secret = (string)($_SESSION['pending_totp_secret'] ?? '');
        $code = trim($_POST['totp_code'] ?? '');
        if ($secret === '' || !TotpAuth::verifyCode($secret, $code)) {
            set_flash('error', "Code 2FA invalide. Veuillez vérifier le code à 6 chiffres dans votre application.");
        } else {
            $db->prepare("UPDATE users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?")->execute([$secret, (int)$currentUser['id']]);
            unset($_SESSION['pending_totp_secret']);
            $_SESSION['admin_2fa_verified'] = true;
            log_admin_action((int)$currentUser['id'], 'activation_2fa', $currentUser['email'], 'Double authentification TOTP activée.');
            set_flash('success', "Double authentification (2FA) activée avec succès.");
        }
        header('Location: settings.php?tab=securite');
        exit;
    }

    if ($action === 'disable_2fa') {
        $db->prepare("UPDATE users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?")->execute([(int)$currentUser['id']]);
        log_admin_action((int)$currentUser['id'], 'desactivation_2fa', $currentUser['email'], '2FA désactivée.');
        set_flash('info', "Double authentification désactivée.");
        header('Location: settings.php?tab=securite');
        exit;
    }

    if ($action === 'assign_staff_role' && $isOwner) {
        $staffEmail = trim(strtolower($_POST['staff_email'] ?? ''));
        $staffRole  = in_array($_POST['staff_role'] ?? '', ['moderateur', 'admin_delegue', 'membre'], true) ? $_POST['staff_role'] : 'moderateur';
        $perms      = is_array($_POST['perms'] ?? null) ? $_POST['perms'] : [];

        $st = $db->prepare("SELECT id, email, role FROM users WHERE LOWER(email) = ?");
        $st->execute([$staffEmail]);
        $target = $st->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            set_flash('error', "Aucun compte trouvé pour l'email {$staffEmail}.");
        } elseif (get_user_role($target) === 'proprietaire') {
            set_flash('error', "Impossible de modifier le rôle du propriétaire.");
        } else {
            $db->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$staffRole, (int)$target['id']]);
            if ($staffRole === 'admin_delegue') {
                set_user_permissions((int)$target['id'], $perms, (int)$currentUser['id']);
            } else {
                set_user_permissions((int)$target['id'], [], (int)$currentUser['id']);
            }
            log_admin_action((int)$currentUser['id'], 'attribution_role_equipe', $target['email'], "Rôle: {$staffRole}");
            set_flash('success', "Rôle « {$staffRole} » attribué à {$target['email']}.");
        }
        header('Location: settings.php?tab=roles');
        exit;
    }

    // === ACTIONS ESPACE MODÉRATEUR (PROPRIÉTAIRE UNIQUEMENT) ===
    if ($action === 'create_moderator' && $isOwner) {
        $modName = trim($_POST['mod_name'] ?? '');
        $modEmail = trim(strtolower($_POST['mod_email'] ?? ''));
        $modPass = $_POST['mod_password'] ?? '';

        $emailCheck = validate_authentic_email($modEmail);
        $passCheck = validate_strong_password($modPass);

        if ($modName === '' || mb_strlen($modName) > 100) {
            set_flash('error', "Veuillez renseigner un nom valide pour le modérateur.");
        } elseif (!$emailCheck['valid']) {
            set_flash('error', $emailCheck['error']);
        } elseif (!$passCheck['valid']) {
            set_flash('error', $passCheck['error']);
        } else {
            $stEx = $db->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
            $stEx->execute([$emailCheck['email']]);
            if ($stEx->fetch()) {
                set_flash('error', "Un compte existe déjà pour {$emailCheck['email']}. Utilisez la section « Gestion des rôles » ci-dessous pour le nommer Modérateur.");
            } else {
                $db->prepare("
                    INSERT INTO users (full_name, email, password, job_title, role, statut, subscription_status, cgu_moderation_accepted_at, created_at)
                    VALUES (?, ?, ?, 'Modérateur One Vision', 'moderateur', 'actif', 'active', datetime('now'), datetime('now'))
                ")->execute([$modName, $emailCheck['email'], password_hash($modPass, PASSWORD_DEFAULT)]);
                log_admin_action((int)$currentUser['id'], 'creation_moderateur', $emailCheck['email'], "Compte modérateur créé ({$modName})");
                set_flash('success', "Compte Modérateur créé pour {$modName} ({$emailCheck['email']}). Il peut se connecter dès maintenant sur /login.php.");
            }
        }
        header('Location: settings.php?tab=moderateur');
        exit;
    }

    if ($action === 'save_moderator_permissions' && $isOwner) {
        $allowedModPerms = ['moderer_contenu', 'voir_utilisateurs', 'voir_profils_membres', 'gerer_annonces', 'voir_journal', 'gerer_lives'];
        $requested = is_array($_POST['mod_perms'] ?? null) ? $_POST['mod_perms'] : [];
        $filtered = array_values(array_intersect($requested, $allowedModPerms));

        $roleId = (int)$db->query("SELECT id FROM roles WHERE code = 'moderateur' LIMIT 1")->fetchColumn();
        if ($roleId > 0) {
            $db->beginTransaction();
            try {
                $db->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
                if (!empty($filtered)) {
                    $placeholders = implode(',', array_fill(0, count($filtered), '?'));
                    $stP = $db->prepare("SELECT id FROM permissions WHERE code IN ({$placeholders})");
                    $stP->execute($filtered);
                    $ins = $db->prepare("INSERT OR IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                    foreach ($stP->fetchAll(PDO::FETCH_COLUMN) as $pid) {
                        $ins->execute([$roleId, (int)$pid]);
                    }
                }
                $db->commit();
                log_admin_action((int)$currentUser['id'], 'modification_espace_moderateur', 'Rôle moderateur', 'Permissions: ' . implode(', ', $filtered));
                set_flash('success', "Permissions de l'Espace Modérateur enregistrées.");
            } catch (Exception $e) {
                $db->rollBack();
                set_flash('error', "Erreur lors de la mise à jour des permissions modérateur.");
            }
        }
        header('Location: settings.php?tab=moderateur');
        exit;
    }

    if ($action === 'toggle_moderator_status' && $isOwner) {
        $modId = (int)($_POST['mod_id'] ?? 0);
        $stM = $db->prepare("SELECT id, email, role, statut FROM users WHERE id = ? AND role = 'moderateur'");
        $stM->execute([$modId]);
        $mod = $stM->fetch(PDO::FETCH_ASSOC);
        if ($mod) {
            $newStatut = ($mod['statut'] === 'suspendu') ? 'actif' : 'suspendu';
            $db->prepare("UPDATE users SET statut = ? WHERE id = ?")->execute([$newStatut, $modId]);
            log_admin_action((int)$currentUser['id'], 'statut_moderateur', $mod['email'], "Statut changé en : {$newStatut}");
            set_flash('success', "Modérateur {$mod['email']} passé au statut « {$newStatut} ».");
        }
        header('Location: settings.php?tab=moderateur');
        exit;
    }

    if ($action === 'revoke_moderator' && $isOwner) {
        $modId = (int)($_POST['mod_id'] ?? 0);
        $stM = $db->prepare("SELECT id, email FROM users WHERE id = ? AND role = 'moderateur'");
        $stM->execute([$modId]);
        $mod = $stM->fetch(PDO::FETCH_ASSOC);
        if ($mod) {
            $db->prepare("UPDATE users SET role = 'membre' WHERE id = ?")->execute([$modId]);
            set_user_permissions($modId, [], (int)$currentUser['id']);
            log_admin_action((int)$currentUser['id'], 'revocation_moderateur', $mod['email'], 'Rôle Modérateur révoqué (redevient membre)');
            set_flash('info', "Accès Modérateur révoqué pour {$mod['email']}.");
        }
        header('Location: settings.php?tab=moderateur');
        exit;
    }

    if ($action === 'reset_moderator_password' && $isOwner) {
        $modId = (int)($_POST['mod_id'] ?? 0);
        $newModPass = $_POST['mod_new_password'] ?? '';
        $stM = $db->prepare("SELECT id, email FROM users WHERE id = ? AND role = 'moderateur'");
        $stM->execute([$modId]);
        $mod = $stM->fetch(PDO::FETCH_ASSOC);
        if (!$mod) {
            set_flash('error', "Modérateur introuvable.");
        } else {
            $check = validate_strong_password($newModPass);
            if (!$check['valid']) {
                set_flash('error', $check['error']);
            } else {
                $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($newModPass, PASSWORD_DEFAULT), $modId]);
                log_admin_action((int)$currentUser['id'], 'reset_mot_de_passe_moderateur', $mod['email'], 'Mot de passe modérateur réinitialisé par le propriétaire');
                set_flash('success', "Nouveau mot de passe défini pour le modérateur {$mod['email']}.");
            }
        }
        header('Location: settings.php?tab=moderateur');
        exit;
    }
}

$planMembre = $db->query("SELECT * FROM plans WHERE code = 'membre' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$settings = get_all_app_settings();
$currency = strtoupper($planMembre['devise'] ?? ($settings['currency'] ?? 'EUR'));
$monthlyDisplay = cents_to_api_decimal((int)($planMembre['prix_mensuel_cents'] ?? 900), $currency);
$annualDisplay  = cents_to_api_decimal((int)($planMembre['prix_annuel_cents'] ?? 8900), $currency);
$idleMinutes = max(5, (int)round(((int)($settings['admin_idle_timeout_seconds'] ?? ADMIN_IDLE_TIMEOUT_SECONDS)) / 60));

$pendingSecret = $_SESSION['pending_totp_secret'] ?? '';
$totpUri = $pendingSecret ? TotpAuth::getProvisioningUri($currentUser['email'], $pendingSecret) : '';

$staffList = $db->query("SELECT id, full_name, email, role, statut FROM users WHERE role IN ('proprietaire', 'admin', 'admin_delegue', 'moderateur') ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$allPerms = $db->query("SELECT * FROM permissions WHERE code != 'gerer_administrateurs' ORDER BY categorie, nom")->fetchAll(PDO::FETCH_ASSOC);

// Données dédiées à l'Espace Modérateur
$moderatorsList = $db->query("
    SELECT u.id, u.full_name, u.email, u.statut, u.last_activity_at, u.created_at,
           (SELECT COUNT(*) FROM journal_actions j WHERE j.admin_id = u.id) AS actions_count
    FROM users u
    WHERE u.role = 'moderateur'
    ORDER BY u.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$modAllowedPermCodes = ['moderer_contenu', 'voir_utilisateurs', 'voir_profils_membres', 'gerer_annonces', 'voir_journal', 'gerer_lives'];
$modActivePermCodes = $db->query("
    SELECT p.code
    FROM role_permissions rp
    JOIN roles r ON rp.role_id = r.id
    JOIN permissions p ON rp.permission_id = p.id
    WHERE r.code = 'moderateur'
")->fetchAll(PDO::FETCH_COLUMN);
$modPermsMeta = array_values(array_filter($allPerms, static function ($p) use ($modAllowedPermCodes) {
    return in_array($p['code'], $modAllowedPermCodes, true);
}));

$allowedTabs = $isOwner ? ['tarifs', 'securite', 'moderateur', 'roles'] : ['tarifs', 'securite'];
$activeTab = trim((string)($_GET['tab'] ?? 'tarifs'));
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'tarifs';
}

$pageTitle = "Paramètres — Administration One Vision";
require_once __DIR__ . '/header.php';
?>

<div class="admin-section-head" style="margin-bottom:0.85rem;">
  <div>
    <h1 class="admin-section-title">Paramètres</h1>
  </div>
</div>

<!-- ONGLETS DE PARAMÈTRES (1 SECTION AFFICHÉE À LA FOIS) -->
<div class="admin-nav-tabs" role="tablist" aria-label="Sections des paramètres" style="margin-bottom:1.25rem;">
  <a href="settings.php?tab=tarifs" role="tab" aria-selected="<?= $activeTab === 'tarifs' ? 'true' : 'false' ?>" class="admin-nav-link <?= $activeTab === 'tarifs' ? 'active' : '' ?>">Tarifs</a>
  <a href="settings.php?tab=securite" role="tab" aria-selected="<?= $activeTab === 'securite' ? 'true' : 'false' ?>" class="admin-nav-link <?= $activeTab === 'securite' ? 'active' : '' ?>">Sécurité et 2FA</a>
  <?php if ($isOwner): ?>
    <a href="settings.php?tab=moderateur" role="tab" aria-selected="<?= $activeTab === 'moderateur' ? 'true' : 'false' ?>" class="admin-nav-link <?= $activeTab === 'moderateur' ? 'active' : '' ?>">Espace Modérateur</a>
    <a href="settings.php?tab=roles" role="tab" aria-selected="<?= $activeTab === 'roles' ? 'true' : 'false' ?>" class="admin-nav-link <?= $activeTab === 'roles' ? 'active' : '' ?>">Équipe et Rôles</a>
  <?php endif; ?>
</div>

<?php if ($activeTab === 'tarifs'): ?>
<!-- 1. TARIFS, DEVISE, DÉLAI ET EMAILS AUTOMATIQUES -->
<div class="admin-card" id="sec-tarifs" style="margin-bottom:1.25rem;">
  <h2 style="font-size:1.05rem; font-weight:800; margin:0 0 0.9rem;">Tarification (Formule unique Membre), textes et emails automatiques</h2>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_pricing_and_settings">

    <div class="admin-grid-4" style="margin-bottom:1rem;">
      <div class="form-group">
        <label class="form-label">Nom de la formule</label>
        <input type="text" name="plan_nom" class="form-input" value="<?= htmlspecialchars($planMembre['nom'] ?? 'Formule Membre') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Tarif mensuel</label>
        <input type="text" name="prix_mensuel" class="form-input" value="<?= htmlspecialchars($monthlyDisplay) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Tarif annuel</label>
        <input type="text" name="prix_annuel" class="form-input" value="<?= htmlspecialchars($annualDisplay) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Devise</label>
        <select name="currency" class="form-input">
          <?php foreach (['EUR' => 'EUR (€)', 'XOF' => 'XOF (FCFA)', 'XAF' => 'XAF (FCFA)', 'USD' => 'USD ($)', 'GBP' => 'GBP (£)'] as $code => $lbl): ?>
            <option value="<?= $code ?>" <?= $currency === $code ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="admin-grid-3" style="margin-bottom:1rem;">
      <div class="form-group">
        <label class="form-label">Délai statut « À renouveler » (jours)</label>
        <input type="number" name="renewal_warning_days" min="1" max="60" class="form-input" value="<?= (int)($settings['renewal_warning_days'] ?? 7) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Déconnexion auto admin après inactivité (min)</label>
        <input type="number" name="admin_idle_minutes" min="5" max="240" class="form-input" value="<?= $idleMinutes ?>" required>
      </div>
      <div class="form-group" style="display:flex; align-items:center; padding-top:1.4rem;">
        <label style="display:inline-flex; align-items:center; gap:0.5rem; font-size:0.85rem; font-weight:700; cursor:pointer;">
          <input type="checkbox" name="auto_reminder_enabled" value="1" <?= ($settings['auto_reminder_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
          <span>Activer les rappels automatiques avant expiration</span>
        </label>
      </div>
    </div>

    <div class="form-group" style="margin-bottom:0.85rem;">
      <label class="form-label">Texte d'accueil de la communauté</label>
      <input type="text" name="welcome_text" class="form-input" value="<?= htmlspecialchars($settings['welcome_text'] ?? '') ?>">
    </div>

    <div class="admin-grid-2" style="margin-bottom:1rem;">
      <div>
        <div class="form-group" style="margin-bottom:0.65rem;">
          <label class="form-label">Objet — Email de rappel avant expiration</label>
          <input type="text" name="email_reminder_subject" class="form-input" value="<?= htmlspecialchars($settings['email_reminder_subject'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Corps — Email de rappel (<code>{nom}</code>, <code>{date_fin}</code>)</label>
          <textarea name="email_reminder_body" class="form-input" rows="4"><?= htmlspecialchars($settings['email_reminder_body'] ?? '') ?></textarea>
        </div>
      </div>
      <div>
        <div class="form-group" style="margin-bottom:0.65rem;">
          <label class="form-label">Objet — Email de bienvenue</label>
          <input type="text" name="email_welcome_subject" class="form-input" value="<?= htmlspecialchars($settings['email_welcome_subject'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Corps — Email de bienvenue (<code>{nom}</code>)</label>
          <textarea name="email_welcome_body" class="form-input" rows="4"><?= htmlspecialchars($settings['email_welcome_body'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-sm">Enregistrer les paramètres</button>
  </form>
</div>
<?php endif; ?>

<?php if ($activeTab === 'securite'): ?>
<!-- 2. SÉCURITÉ : MOT DE PASSE FORT ET 2FA TOTP -->
<div class="admin-grid-2" id="sec-2fa" style="margin-bottom:1.25rem;">
  <div class="admin-card">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.75rem;">Mot de passe administrateur fort</h2>
    <p style="font-size:0.8rem; color:#64748b; margin:0 0 0.85rem;">Minimum 12 caractères avec majuscule, minuscule, chiffre et caractère spécial.</p>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_admin_password">
      <div class="form-group" style="margin-bottom:0.65rem;"><label class="form-label">Mot de passe actuel</label><input type="password" name="current_password" class="form-input" required></div>
      <div class="form-group" style="margin-bottom:0.65rem;"><label class="form-label">Nouveau mot de passe fort</label><input type="password" name="new_password" class="form-input" minlength="12" required></div>
      <div class="form-group" style="margin-bottom:0.85rem;"><label class="form-label">Confirmer</label><input type="password" name="confirm_password" class="form-input" minlength="12" required></div>
      <button type="submit" class="btn btn-secondary btn-sm">Mettre à jour le mot de passe</button>
    </form>
  </div>

  <div class="admin-card">
    <h2 style="font-size:1.02rem; font-weight:800; margin:0 0 0.75rem;">Double authentification (2FA TOTP)</h2>
    <?php if (!empty($currentUser['totp_enabled'])): ?>
      <div class="admin-alert admin-alert-success">La double authentification (2FA) est active sur votre compte.</div>
      <form method="POST" onsubmit="return confirm('Désactiver la 2FA sur votre compte ?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="disable_2fa">
        <button type="submit" class="btn btn-outline btn-sm" style="color:#dc2626; border-color:#fecaca;">Désactiver la 2FA</button>
      </form>
    <?php elseif ($pendingSecret): ?>
      <p style="font-size:0.82rem; color:#334155;">Ajoutez cette clé secrète dans Google Authenticator ou Authy :</p>
      <div style="background:#f1f5f9; border:1px solid #cbd5e1; border-radius:10px; padding:0.75rem; font-family:monospace; font-size:1.05rem; font-weight:800; letter-spacing:0.15em; text-align:center; margin-bottom:0.65rem;">
        <?= htmlspecialchars($pendingSecret) ?>
      </div>
      <p style="font-size:0.74rem; color:#64748b; word-break:break-all; margin:0 0 0.85rem;">URI : <code><?= htmlspecialchars($totpUri) ?></code></p>
      <form method="POST" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="enable_2fa">
        <input type="text" name="totp_code" class="form-input" placeholder="Code à 6 chiffres" maxlength="6" pattern="[0-9]{6}" required style="width:170px;">
        <button type="submit" class="btn btn-primary btn-sm">Confirmer l'activation</button>
      </form>
    <?php else: ?>
      <p style="font-size:0.82rem; color:#64748b; margin:0 0 0.9rem;">Protégez l'accès à <code>/admin</code> par un code temporaire à 6 chiffres (compatible Google Authenticator, Authy, 1Password).</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="init_2fa">
        <button type="submit" class="btn btn-primary btn-sm">Configurer la 2FA</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- 3. ESPACE MODÉRATEUR (PROPRIÉTAIRE UNIQUEMENT) -->
<?php if ($isOwner && $activeTab === 'moderateur'): ?>
  <div class="admin-card" id="sec-moderateur" style="margin-bottom:1.25rem; border-color:#ddd6fe;">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
      <div>
        <div style="display:flex; align-items:center; gap:0.55rem; flex-wrap:wrap; margin-bottom:0.25rem;">
          <h2 style="font-size:1.08rem; font-weight:800; margin:0;">Espace Modérateur</h2>
          <span class="admin-badge" style="background:#ede9fe; color:#5b21b6;">Modération communautaire</span>
          <span class="admin-badge" style="background:#f1f5f9; color:#334155;"><?= count($moderatorsList) ?> modérateur<?= count($moderatorsList) > 1 ? 's' : '' ?></span>
        </div>
        <p style="font-size:0.82rem; color:#64748b; margin:0;">
          Créez et gérez vos comptes modérateurs ainsi que leurs droits d'accès. Un modérateur se connecte sur <code>/login.php</code> et accède directement à son espace modérateur sans passer par le questionnaire ni par SasPay.
        </p>
      </div>
      <a href="moderation.php" class="btn btn-primary btn-sm" style="text-decoration:none; background:#6d28d9; border-color:#6d28d9;">
        Ouvrir la modération en direct
      </a>
    </div>

    <div style="background:#f5f3ff; border:1px solid #ddd6fe; border-radius:12px; padding:0.8rem 1rem; margin-bottom:1.15rem; font-size:0.8rem; color:#4c1d95; line-height:1.5;">
      <strong>Isolation de sécurité garantie :</strong> les modérateurs n'ont <u>jamais</u> accès aux revenus, aux paiements SasPay, aux tarifs, aux paramètres globaux ni à la gestion de l'équipe. Ils ne voient que les espaces communautaires publics (aucune messagerie privée entre membres).
    </div>

    <!-- Formulaire de création directe d'un compte Modérateur -->
    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:1rem; margin-bottom:1.15rem;">
      <h3 style="font-size:0.92rem; font-weight:800; margin:0 0 0.65rem; color:#0f172a;">Créer un nouveau compte Modérateur</h3>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_moderator">
        <div class="admin-grid-3" style="margin-bottom:0.75rem;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Nom complet</label>
            <input type="text" name="mod_name" class="form-input" placeholder="Ex : Nadia Laurent" maxlength="100" required>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Adresse email</label>
            <input type="email" name="mod_email" class="form-input" placeholder="moderateur@domaine.com" required>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Mot de passe fort (12+ car.)</label>
            <input type="password" name="mod_password" class="form-input" placeholder="Maj, min, chiffre, spécial" minlength="12" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Créer le compte Modérateur</button>
      </form>
    </div>

    <!-- Liste des Modérateurs -->
    <div style="margin-bottom:1.15rem;">
      <h3 style="font-size:0.92rem; font-weight:800; margin:0 0 0.65rem; color:#0f172a;">Modérateurs enregistrés</h3>
      <?php if (empty($moderatorsList)): ?>
        <div class="admin-empty">
          <strong>Aucun modérateur configuré</strong>
          Créez un compte modérateur ci-dessus pour déléguer la surveillance des échanges communautaires.
        </div>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table" style="min-width:640px;">
            <thead>
              <tr>
                <th>Modérateur</th>
                <th>Email</th>
                <th>Statut</th>
                <th>Actions audit</th>
                <th>Dernière activité</th>
                <th>Gestion</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($moderatorsList as $mod): ?>
                <?php $isModSuspended = ($mod['statut'] ?? 'actif') === 'suspendu'; ?>
                <tr>
                  <td><strong><?= htmlspecialchars($mod['full_name']) ?></strong></td>
                  <td><?= htmlspecialchars($mod['email']) ?></td>
                  <td>
                    <span class="admin-badge" style="<?= $isModSuspended ? 'background:#fef2f2;color:#b91c1c;' : 'background:#ecfdf5;color:#047857;' ?>">
                      <?= $isModSuspended ? 'Suspendu' : 'Actif' ?>
                    </span>
                  </td>
                  <td><?= (int)$mod['actions_count'] ?></td>
                  <td style="font-size:0.78rem; color:#64748b;"><?= $mod['last_activity_at'] ? htmlspecialchars($mod['last_activity_at']) : 'Jamais connecté' ?></td>
                  <td>
                    <div style="display:flex; gap:0.35rem; flex-wrap:wrap; align-items:center;">
                      <form method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_moderator_status">
                        <input type="hidden" name="mod_id" value="<?= (int)$mod['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="padding:0.25rem 0.55rem; font-size:0.74rem;">
                          <?= $isModSuspended ? 'Réactiver' : 'Suspendre' ?>
                        </button>
                      </form>
                      <form method="POST" style="display:inline;" onsubmit="return confirm('Révoquer le rôle Modérateur pour <?= htmlspecialchars($mod['email'], ENT_QUOTES) ?> ?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="revoke_moderator">
                        <input type="hidden" name="mod_id" value="<?= (int)$mod['id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="padding:0.25rem 0.55rem; font-size:0.74rem; color:#dc2626; border-color:#fecaca;">
                          Révoquer
                        </button>
                      </form>
                      <details style="display:inline-block;">
                        <summary style="cursor:pointer; font-size:0.74rem; font-weight:700; color:#475569; padding:0.25rem 0.45rem; border:1px solid #cbd5e1; border-radius:8px; list-style:none;">Mot de passe</summary>
                        <form method="POST" style="display:flex; gap:0.3rem; margin-top:0.4rem;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="reset_moderator_password">
                          <input type="hidden" name="mod_id" value="<?= (int)$mod['id'] ?>">
                          <input type="password" name="mod_new_password" class="form-input" placeholder="Nouveau (12+ car.)" minlength="12" required style="width:150px; padding:0.28rem 0.5rem; font-size:0.76rem;">
                          <button type="submit" class="btn btn-primary btn-sm" style="padding:0.28rem 0.55rem; font-size:0.74rem;">OK</button>
                        </form>
                      </details>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- Droits accordés au rôle Modérateur -->
    <form method="POST" style="border-top:1px solid #e2e8f0; padding-top:1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_moderator_permissions">
      <div class="form-label" style="margin-bottom:0.5rem;">Permissions actives de l'Espace Modérateur :</div>
      <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:0.45rem; margin-bottom:0.9rem;">
        <?php foreach ($modPermsMeta as $mp): ?>
          <label style="display:flex; align-items:center; gap:0.45rem; font-size:0.8rem; background:#f8fafc; border:1px solid #e2e8f0; padding:0.5rem 0.7rem; border-radius:8px; cursor:pointer;">
            <input type="checkbox" name="mod_perms[]" value="<?= htmlspecialchars($mp['code']) ?>" <?= in_array($mp['code'], $modActivePermCodes, true) ? 'checked' : '' ?>>
            <span><strong><?= htmlspecialchars($mp['nom']) ?></strong></span>
          </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="btn btn-secondary btn-sm">Enregistrer les droits Modérateur</button>
    </form>
  </div>
<?php endif; ?>

<!-- 4. GESTION DES RÔLES ET DÉLÉGATION (PROPRIÉTAIRE UNIQUEMENT) -->
<?php if ($isOwner && $activeTab === 'roles'): ?>
  <div class="admin-card" id="sec-roles">
    <h2 style="font-size:1.05rem; font-weight:800; margin:0 0 0.35rem;">Gestion des rôles et de l'équipe d'administration</h2>
    <p style="font-size:0.82rem; color:#64748b; margin:0 0 1rem;">Un <strong>Modérateur</strong> peut modérer les échanges et voir les membres, mais n'a jamais accès aux revenus, paiements ni paramètres. Un <strong>Admin délégué</strong> reçoit uniquement les permissions cochées ci-dessous.</p>

    <div class="admin-table-wrap" style="margin-bottom:1.25rem;">
      <table class="admin-table" style="min-width:500px;">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach ($staffList as $s): ?>
            <tr>
              <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
              <td><?= htmlspecialchars($s['email']) ?></td>
              <td><span class="admin-badge" style="background:#eff6ff;color:#1d4ed8;"><?= htmlspecialchars($s['role']) ?></span></td>
              <td><?= htmlspecialchars($s['statut'] ?: 'actif') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form method="POST" style="border-top:1px solid #e2e8f0; padding-top:1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="assign_staff_role">
      <div class="admin-grid-2" style="margin-bottom:0.85rem;">
        <div class="form-group">
          <label class="form-label">Email du compte existant à nommer / modifier</label>
          <input type="email" name="staff_email" class="form-input" placeholder="membre@domaine.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Rôle attribué</label>
          <select name="staff_role" class="form-input">
            <option value="moderateur">Modérateur (modération + membres, sans revenus)</option>
            <option value="admin_delegue">Admin délégué (permissions sur mesure ci-dessous)</option>
            <option value="membre">Révoquer (redevient Membre)</option>
          </select>
        </div>
      </div>

      <div style="margin-bottom:0.9rem;">
        <div class="form-label" style="margin-bottom:0.45rem;">Permissions déléguées (pour le rôle Admin délégué) :</div>
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:0.45rem;">
          <?php foreach ($allPerms as $perm): ?>
            <label style="display:flex; align-items:center; gap:0.45rem; font-size:0.8rem; background:#f8fafc; border:1px solid #e2e8f0; padding:0.45rem 0.65rem; border-radius:8px; cursor:pointer;">
              <input type="checkbox" name="perms[]" value="<?= htmlspecialchars($perm['code']) ?>">
              <span><strong><?= htmlspecialchars($perm['nom']) ?></strong></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-sm">Appliquer le rôle</button>
    </form>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
