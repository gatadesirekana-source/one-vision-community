<?php
/**
 * ONE VISION COMMUNITY — VÉRIFICATION 2FA (TOTP) ESPACE ADMIN
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/totp.php';

require_auth('../login.php');
$user = current_user();
if (!$user || !is_admin_user($user)) {
    header('Location: ../dashboard.php');
    exit;
}

if (empty($user['totp_enabled']) || empty($user['totp_secret'])) {
    $_SESSION['admin_2fa_verified'] = true;
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Session expirée. Veuillez réessayer.";
    } else {
        $code = trim($_POST['totp_code'] ?? '');
        if (TotpAuth::verifyCode($user['totp_secret'], $code)) {
            $_SESSION['admin_2fa_verified'] = true;
            $_SESSION['last_activity_ts'] = time();
            log_admin_action((int)$user['id'], 'admin_2fa_ok', 'Espace Admin', 'Double authentification validée.');
            header('Location: index.php');
            exit;
        } else {
            $error = "Code de vérification invalide ou expiré. Vérifiez l'heure de votre appareil et réessayez.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vérification 2FA — Administration One Vision</title>
  <link rel="stylesheet" href="../css/style.css?v=25">
</head>
<body style="background:#f8fafc; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1rem; font-family:'Plus Jakarta Sans',sans-serif;">
  <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:18px; max-width:420px; width:100%; padding:2rem; box-shadow:0 12px 32px rgba(15,23,42,0.08);">
    <div style="text-align:center; margin-bottom:1.25rem;">
      <div style="display:inline-flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:12px; background:#eff6ff; color:#1d4ed8; margin-bottom:0.75rem;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
      </div>
      <h1 style="font-size:1.3rem; font-weight:800; color:#0f172a; margin:0 0 0.35rem 0;">Double authentification (2FA)</h1>
      <p style="font-size:0.86rem; color:#64748b; margin:0;">Saisissez le code à 6 chiffres généré par votre application d'authentification.</p>
    </div>

    <?php if ($error): ?>
      <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px; padding:0.75rem 0.9rem; font-size:0.84rem; margin-bottom:1rem; font-weight:600;">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="verify_2fa.php">
      <?= csrf_field() ?>
      <div class="form-group" style="margin-bottom:1rem;">
        <label for="totp_code" class="form-label">Code à 6 chiffres</label>
        <input type="text" id="totp_code" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" class="form-input" placeholder="000000" required autofocus style="text-align:center; font-size:1.4rem; letter-spacing:0.35em; font-weight:800;">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:0.75rem;">
        Valider et accéder à l'admin
      </button>
    </form>

    <div style="text-align:center; margin-top:1.1rem;">
      <a href="../logout.php?token=<?= urlencode(csrf_token()) ?>" style="font-size:0.82rem; color:#64748b; text-decoration:none; font-weight:600;">Se déconnecter</a>
    </div>
  </div>
</body>
</html>
