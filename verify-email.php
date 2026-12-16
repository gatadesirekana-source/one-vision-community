<?php
/**
 * ONE VISION COMMUNITY — VÉRIFICATION DE L'ADRESSE EMAIL À L'INSCRIPTION
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

ensure_security_tables();
$db = get_db();

$rawToken = trim((string)($_GET['token'] ?? ''));
$status = 'invalid';
$msg = "Ce lien de confirmation est invalide ou expiré.";

// Renvoi d'un nouveau lien de vérification pour l'utilisateur connecté
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'resend') {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', "Session expirée.");
    } elseif (!check_route_rate_limit('email_verify_resend', 3, 900)) {
        set_flash('error', "Trop de demandes de renvoi. Veuillez patienter quelques minutes.");
    } else {
        $u = current_user();
        if ($u && empty($u['email_verified_at'])) {
            $tok = create_email_verification_token((int)$u['id']);
            $verifyUrl = rtrim(APP_URL, '/') . '/verify-email.php?token=' . urlencode($tok);
            $subject = "Confirmez votre adresse email — One Vision Community";
            $body = "Bonjour {$u['full_name']},\n\nConfirmez votre adresse email en cliquant sur ce lien (valable 24 heures) :\n{$verifyUrl}\n";
            @mail($u['email'], $subject, $body, "From: One Vision Community <noreply@onevisioncommunity.fr>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
            set_flash('success', "Un nouveau lien de vérification a été envoyé à {$u['email']}.");
        }
    }
    header('Location: verify-email.php');
    exit;
}

if ($rawToken !== '' && preg_match('/^[a-f0-9]{64}$/i', $rawToken)) {
    $tokenHash = hash('sha256', $rawToken);
    $st = $db->prepare("
        SELECT ev.*, u.email
        FROM email_verifications ev
        JOIN users u ON u.id = ev.user_id
        WHERE ev.token_hash = ? AND ev.used_at IS NULL AND ev.expires_at >= datetime('now')
        LIMIT 1
    ");
    $st->execute([$tokenHash]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $db->beginTransaction();
        try {
            $upd = $db->prepare("UPDATE email_verifications SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL");
            $upd->execute([(int)$row['id']]);
            if ($upd->rowCount() === 1) {
                $db->prepare("UPDATE users SET email_verified_at = datetime('now') WHERE id = ?")->execute([(int)$row['user_id']]);
                $db->commit();
                log_security_event('email_verified', 'info', $row['email'], (int)$row['user_id'], 'Email confirmé par jeton unique');
                $status = 'verified';
                $msg = "Votre adresse email a été confirmée avec succès.";
            } else {
                $db->rollBack();
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
        }
    }
} elseif (is_logged_in()) {
    $u = current_user();
    if ($u && !empty($u['email_verified_at'])) {
        $status = 'verified';
        $msg = "Votre adresse email est déjà vérifiée.";
    } else {
        $status = 'pending';
        $msg = "Un lien de confirmation vous a été envoyé par email. Vérifiez votre boîte de réception pour activer définitivement votre compte.";
    }
}

$pageTitle = "Vérification de l'email — One Vision Community";
$hideHeaderNav = true;
require_once __DIR__ . '/includes/header.php';
?>
<main class="section auth-section" style="min-height: calc(100vh - 140px); display:flex; align-items:center; justify-content:center; padding: 2.5rem 1rem; background: #0f172a08;">
  <div class="auth-card" style="text-align:center;">
    <h1 style="font-size:1.45rem; font-weight:800; color:#0f172a; margin:0 0 0.65rem;">
      <?= $status === 'verified' ? 'Adresse email confirmée' : ($status === 'pending' ? 'Confirmez votre adresse email' : 'Lien de confirmation invalide') ?>
    </h1>
    <p style="font-size:0.9rem; color:#475569; line-height:1.55; margin:0 0 1.25rem;"><?= htmlspecialchars($msg) ?></p>

    <?php if ($status === 'verified'): ?>
      <a href="<?= is_logged_in() ? 'questionnaire.php' : 'login.php' ?>" class="btn btn-primary modal-submit-btn" style="text-decoration:none; justify-content:center;">
        <?= is_logged_in() ? 'Continuer vers mon espace' : 'Se connecter' ?>
      </a>
    <?php elseif ($status === 'pending' && is_logged_in()): ?>
      <form method="POST" style="margin-bottom:0.85rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <button type="submit" class="btn btn-secondary modal-submit-btn">Renvoyer l'email de confirmation</button>
      </form>
      <a href="questionnaire.php" style="font-size:0.84rem; color:#2563eb; text-decoration:underline;">Poursuivre mon inscription →</a>
    <?php else: ?>
      <a href="login.php" class="btn btn-primary modal-submit-btn" style="text-decoration:none; justify-content:center;">Retour à la connexion</a>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
