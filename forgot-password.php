<?php
/**
 * ONE VISION COMMUNITY — DEMANDE DE RÉINITIALISATION DE MOT DE PASSE
 * Génère un lien à usage unique valable 30 minutes (token hashé SHA-256 en base).
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

if (is_logged_in()) {
    require_once __DIR__ . '/includes/permissions.php';
    header('Location: ' . (is_admin_user(current_user()) ? 'admin/index.php' : 'dashboard.php'));
    exit;
}

$error = '';
$sent = false;
$emailVal = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Session expirée. Veuillez actualiser la page et réessayer.";
    } elseif (!check_route_rate_limit('password_reset', 5, 900)) {
        $error = "Trop de demandes de réinitialisation. Veuillez patienter 15 minutes.";
    } else {
        $botCheck = verify_antibot_challenge('forgot', $_POST['antibot_answer'] ?? '', $_POST['website_hp'] ?? '');
        if (!$botCheck['valid']) {
            $error = $botCheck['error'];
        } else {
            $emailVal = trim(strtolower($_POST['email'] ?? ''));
            if (!filter_var($emailVal, FILTER_VALIDATE_EMAIL)) {
                $error = "Veuillez saisir une adresse email valide.";
            } else {
                $db = get_db();
                $st = $db->prepare("SELECT id, full_name, email, statut FROM users WHERE LOWER(email) = ? LIMIT 1");
                $st->execute([$emailVal]);
                $u = $st->fetch(PDO::FETCH_ASSOC);

                if ($u && !in_array($u['statut'] ?? 'actif', ['banni', 'desinscrit'], true)) {
                    $rawToken = create_password_reset_token((int)$u['id']);
                    $resetUrl = rtrim(APP_URL, '/') . '/reset-password.php?token=' . urlencode($rawToken);
                    $subject = "Réinitialisation de votre mot de passe — One Vision Community";
                    $body = "Bonjour {$u['full_name']},\n\n"
                          . "Vous avez demandé la réinitialisation de votre mot de passe sur One Vision Community.\n"
                          . "Cliquez sur ce lien à usage unique (valable 30 minutes) :\n{$resetUrl}\n\n"
                          . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet email.\n";
                    @mail($u['email'], $subject, $body, "From: One Vision Community <noreply@onevisioncommunity.fr>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
                    log_security_event('password_reset_requested', 'info', $u['email'], (int)$u['id'], 'Jeton unique 30 min généré');
                } else {
                    log_security_event('password_reset_unknown_email', 'low', $emailVal, null, 'Demande sur email inconnu ou inactif');
                }
                // Message volontairement identique dans tous les cas (anti-énumération d'emails)
                $sent = true;
            }
        }
    }
}

$captchaQuestion = generate_antibot_challenge('forgot');
$pageTitle = "Mot de passe oublié — One Vision Community";
$hideHeaderNav = true;
require_once __DIR__ . '/includes/header.php';
?>
<main class="section auth-section" style="min-height: calc(100vh - 140px); display:flex; align-items:center; justify-content:center; padding: 2.5rem 1rem; background: #0f172a08;">
  <div class="auth-card">
    <a href="login.php" class="modal-close-btn" aria-label="Retour à la connexion">✕</a>
    <div style="margin-bottom:1.25rem;">
      <h1 style="font-size:1.45rem; font-weight:800; color:#0f172a; margin:0 0 0.35rem;">Mot de passe oublié</h1>
      <p style="font-size:0.88rem; color:#64748b; margin:0; line-height:1.5;">
        Recevez un lien sécurisé à usage unique (valable 30 minutes) pour définir un nouveau mot de passe.
      </p>
    </div>

    <?php if ($sent): ?>
      <div style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:0.95rem 1rem; border-radius:12px; font-size:0.88rem; line-height:1.5; margin-bottom:1.15rem;">
        Si un compte correspond à <strong><?= htmlspecialchars($emailVal) ?></strong>, un email contenant votre lien de réinitialisation vient d'être envoyé (valable 30 minutes, usage unique).
      </div>
      <a href="login.php" class="btn btn-primary modal-submit-btn" style="text-decoration:none; justify-content:center;">Retour à la connexion</a>
    <?php else: ?>
      <?php if ($error !== ''): ?>
        <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:0.75rem 1rem; border-radius:12px; margin-bottom:1rem; font-size:0.86rem;">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="forgot-password.php">
        <?= csrf_field() ?>
        <div style="position:absolute; left:-9999px; opacity:0; height:0; overflow:hidden;" aria-hidden="true">
          <input type="text" name="website_hp" tabindex="-1" autocomplete="off">
        </div>
        <div class="form-group">
          <label for="email" class="form-label">Votre adresse email</label>
          <input type="email" id="email" name="email" required value="<?= htmlspecialchars($emailVal) ?>" placeholder="vous@exemple.com" class="form-input" autocomplete="email">
        </div>
        <div class="form-group">
          <label for="antibot_answer" class="form-label">Vérification anti-bot : <?= htmlspecialchars($captchaQuestion) ?></label>
          <input type="text" id="antibot_answer" name="antibot_answer" inputmode="numeric" required placeholder="Votre réponse" class="form-input" autocomplete="off">
        </div>
        <button type="submit" class="btn btn-primary modal-submit-btn">Envoyer le lien de réinitialisation</button>
      </form>
      <div style="margin-top:1rem; text-align:center;">
        <a href="login.php" style="font-size:0.84rem; color:#475569; text-decoration:underline;">← Retour à la connexion</a>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
