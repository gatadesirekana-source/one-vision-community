<?php
/**
 * ONE VISION COMMUNITY — RÉINITIALISATION DU MOT DE PASSE (LIEN UNIQUE 30 MIN)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

ensure_security_tables();
$db = get_db();

$rawToken = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$done = false;
$validRow = null;

if ($rawToken !== '' && preg_match('/^[a-f0-9]{64}$/i', $rawToken)) {
    $tokenHash = hash('sha256', $rawToken);
    $st = $db->prepare("
        SELECT pr.*, u.email, u.full_name, u.role
        FROM password_resets pr
        JOIN users u ON u.id = pr.user_id
        WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at >= datetime('now')
        LIMIT 1
    ");
    $st->execute([$tokenHash]);
    $validRow = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Session expirée. Veuillez actualiser et réessayer.";
    } elseif (!check_route_rate_limit('password_reset_confirm', 8, 900)) {
        $error = "Trop de tentatives. Veuillez patienter.";
    } elseif (!$validRow) {
        $error = "Ce lien de réinitialisation est invalide, déjà utilisé ou expiré.";
    } else {
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($newPass !== $confirm) {
            $error = "Les deux mots de passe ne correspondent pas.";
        } else {
            require_once __DIR__ . '/includes/permissions.php';
            $isAdm = is_admin_user($validRow);
            if ($isAdm) {
                $pCheck = validate_strong_password($newPass);
                if (!$pCheck['valid']) $error = $pCheck['error'];
            } elseif (strlen($newPass) < 8) {
                $error = "Le mot de passe doit contenir au moins 8 caractères.";
            }

            if ($error === '') {
                $db->beginTransaction();
                try {
                    // Consommation atomique à usage unique
                    $upd = $db->prepare("UPDATE password_resets SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL");
                    $upd->execute([(int)$validRow['id']]);
                    if ($upd->rowCount() !== 1) {
                        throw new RuntimeException("Ce lien a déjà été utilisé.");
                    }
                    $db->prepare("UPDATE users SET password = ? WHERE id = ?")
                       ->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$validRow['user_id']]);
                    $db->commit();

                    log_security_event('password_reset_completed', 'info', $validRow['email'], (int)$validRow['user_id'], 'Mot de passe réinitialisé via lien unique');
                    $done = true;
                } catch (Exception $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    $error = "Impossible de valider ce lien : il a peut-être déjà été utilisé.";
                }
            }
        }
    }
}

$pageTitle = "Nouveau mot de passe — One Vision Community";
$hideHeaderNav = true;
require_once __DIR__ . '/includes/header.php';
?>
<main class="section auth-section" style="min-height: calc(100vh - 140px); display:flex; align-items:center; justify-content:center; padding: 2.5rem 1rem; background: #0f172a08;">
  <div class="auth-card">
    <h1 style="font-size:1.45rem; font-weight:800; color:#0f172a; margin:0 0 0.5rem;">Définir un nouveau mot de passe</h1>

    <?php if ($done): ?>
      <div style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:0.9rem 1rem; border-radius:12px; font-size:0.88rem; margin-bottom:1.15rem;">
        Votre mot de passe a été mis à jour avec succès. Ce lien a été définitivement invalidé.
      </div>
      <a href="login.php" class="btn btn-primary modal-submit-btn" style="text-decoration:none; justify-content:center;">Se connecter</a>
    <?php elseif (!$validRow): ?>
      <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:0.9rem 1rem; border-radius:12px; font-size:0.88rem; margin-bottom:1.15rem;">
        Ce lien de réinitialisation est invalide, expiré (durée max : 30 minutes) ou a déjà été utilisé.
      </div>
      <a href="forgot-password.php" class="btn btn-primary modal-submit-btn" style="text-decoration:none; justify-content:center;">Demander un nouveau lien</a>
    <?php else: ?>
      <?php if ($error !== ''): ?>
        <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:0.75rem 1rem; border-radius:12px; margin-bottom:1rem; font-size:0.86rem;">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>
      <form method="POST" action="reset-password.php">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= htmlspecialchars($rawToken) ?>">
        <div class="form-group">
          <label for="new_password" class="form-label">Nouveau mot de passe</label>
          <input type="password" id="new_password" name="new_password" required minlength="8" class="form-input" autocomplete="new-password" placeholder="Au moins 8 caractères (12+ pour admin)">
        </div>
        <div class="form-group">
          <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
          <input type="password" id="confirm_password" name="confirm_password" required minlength="8" class="form-input" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary modal-submit-btn">Enregistrer le nouveau mot de passe</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
