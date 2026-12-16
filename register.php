<?php
/**
 * ONE VISION COMMUNITY — INSCRIPTION MEMBRE
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

if (is_logged_in()) {
    require_once __DIR__ . '/includes/permissions.php';
    if (is_admin_user(current_user())) {
        header('Location: admin/index.php');
        exit;
    }
    header('Location: questionnaire.php');
    exit;
}

$error = '';
$fullNameVal = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = "Session de formulaire expirée. Veuillez actualiser la page et réessayer.";
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $error]);
            exit;
        }
    } elseif (!check_route_rate_limit('register_post', 10, 600)) {
        $error = "Trop de tentatives d'inscription. Veuillez patienter quelques minutes.";
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(429);
            echo json_encode(['success' => false, 'error' => $error]);
            exit;
        }
    } else {
        $fullNameVal = trim($_POST['full_name'] ?? '');
        $emailVal = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $acceptedCgu = !empty($_POST['accept_cgu_moderation']);

        $botValid = true;
        if (!$isAjax || isset($_POST['antibot_answer']) || trim((string)($_POST['website_hp'] ?? '')) !== '') {
            $botCheck = verify_antibot_challenge('register', $_POST['antibot_answer'] ?? '', $_POST['website_hp'] ?? '');
            if (!$botCheck['valid']) {
                $botValid = false;
                $error = $botCheck['error'];
            }
        }

        if (!$botValid) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $error]);
                exit;
            }
        } elseif (!$acceptedCgu) {
            $error = "Vous devez accepter les conditions d'utilisation et les règles de modération des échanges du groupe pour vous inscrire.";
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $error]);
                exit;
            }
        } else {
        require_once __DIR__ . '/includes/onboarding.php';

        $result = register_user($fullNameVal, $emailVal, $password, [
            'company' => '',
            'job_title' => 'Entrepreneur et Membre One Vision',
            'subscription_status' => 'none',
            'cgu_moderation_accepted' => true
        ]);

        if ($result['success']) {
            $userId = (int)$result['user_id'];
            $isNewOwner = (($result['role'] ?? 'membre') === 'proprietaire');
            ensure_user_onboarding_profile($userId);

            $redirectUrl = $isNewOwner ? 'admin/index.php' : 'questionnaire.php';
            set_flash('success', $isNewOwner
                ? "👑 Compte administrateur initialisé ! Bienvenue dans votre espace d'administration."
                : "✨ Inscription réussie ! Bienvenue dans la communauté."
            );
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'redirect' => $redirectUrl]);
                exit;
            }
            header("Location: {$redirectUrl}");
            exit;
        } else {
            $error = $result['error'];
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $error]);
                exit;
            }
        }
        }
    }
}

$pageTitle = "Inscription Membre — One Vision Community";
$pageDescription = "Créez votre compte membre et rejoignez la communauté d'entrepreneurs.";
$hideHeaderNav = true;
require_once __DIR__ . '/includes/header.php';
?>

<main class="section auth-section" style="min-height: calc(100vh - 140px); display:flex; align-items:center; justify-content:center; padding: 2.5rem 1rem; background: #0f172a08;">
  <div class="auth-card">
    
    <!-- Bouton Fermer ✕ -->
    <a href="index.php" class="modal-close-btn" aria-label="Fermer et retourner à l'accueil">✕</a>

    <!-- En-tête de la carte -->
    <div style="margin-bottom: 1.25rem; text-align: left;">
      <h1 style="font-size: 1.55rem; font-weight: 800; color: #0f172a; margin: 0 0 0.35rem 0; letter-spacing: -0.02em;">
        Inscription Membre
      </h1>
      <p style="font-size: 0.9rem; color: #64748b; margin: 0; line-height: 1.45;">
        Rejoignez le réseau One Vision et accédez à tous vos espaces.
      </p>
    </div>

    <!-- Onglets Connexion / Inscription -->
    <div class="auth-tabs" role="tablist">
      <a href="login.php" class="auth-tab-btn" role="tab">Connexion</a>
      <a href="register.php" class="auth-tab-btn active" role="tab">Inscription</a>
    </div>

    <!-- Bouton Google / Gmail avec choix de compte -->
    <button type="button" class="btn-google-auth google-auth-btn" id="googleRegisterBtn" onclick="showGoogleAccountPicker({ isRegister: true, redirectTarget: 'questionnaire.php' })">
      <svg width="18" height="18" viewBox="0 0 24 24">
        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.8-2.4 3.66v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.15z"/>
        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.34 24 12 24z"/>
        <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.98 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.34 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
      </svg>
      <span>S'inscrire avec Google</span>
    </button>

    <div class="auth-divider">
      <span>ou avec votre email</span>
    </div>

    <?php if (!empty($error)): ?>
      <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:0.75rem 1rem; border-radius:12px; margin-bottom:1.15rem; font-size:0.875rem; display:flex; align-items:center; gap:0.5rem;">
        <span>⚠️</span>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php" id="registerForm">
      <?= csrf_field() ?>
      <div style="position:absolute; left:-9999px; opacity:0; height:0; overflow:hidden;" aria-hidden="true">
        <input type="text" name="website_hp" tabindex="-1" autocomplete="off">
      </div>

      <div class="form-group">
        <label for="full_name" class="form-label">Nom complet</label>
        <input 
          type="text" 
          id="full_name" 
          name="full_name" 
          required 
          value="<?= htmlspecialchars($fullNameVal) ?>" 
          placeholder="Votre nom complet"
          class="form-input"
          autocomplete="name"
        >
      </div>

      <div class="form-group">
        <label for="email" class="form-label">Adresse email</label>
        <input 
          type="email" 
          id="email" 
          name="email" 
          required 
          value="<?= htmlspecialchars($emailVal) ?>" 
          placeholder="vous@exemple.com"
          class="form-input"
          autocomplete="email"
        >
        <div id="registerEmailFeedback" class="email-feedback"></div>
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Mot de passe</label>
        <div class="password-input-wrapper">
          <input 
            type="password" 
            id="password" 
            name="password" 
            required 
            placeholder="Au moins 6 caractères"
            class="form-input"
            autocomplete="new-password"
          >
          <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)" aria-label="Afficher le mot de passe" title="Afficher le mot de passe">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>

      <?php $registerCaptchaQ = generate_antibot_challenge('register'); ?>
      <div class="form-group">
        <label for="antibot_answer" class="form-label">Vérification anti-bot : <?= htmlspecialchars($registerCaptchaQ) ?></label>
        <input
          type="text"
          id="antibot_answer"
          name="antibot_answer"
          inputmode="numeric"
          required
          placeholder="Votre réponse"
          class="form-input"
          autocomplete="off"
        >
      </div>

      <div class="form-group" style="margin-bottom:1rem;">
        <label style="display:flex; align-items:flex-start; gap:0.55rem; font-size:0.8rem; color:#475569; line-height:1.45; cursor:pointer;">
          <input type="checkbox" id="accept_cgu_moderation" name="accept_cgu_moderation" value="1" required style="margin-top:0.2rem; accent-color:#2563eb; flex-shrink:0;">
          <span>
            J'accepte les <a href="conditions-generales.php" target="_blank" style="color:#2563eb; font-weight:700;">Conditions d'utilisation</a> et je suis informé(e) que les administrateurs et modérateurs peuvent consulter et modérer les échanges publics du groupe (les messages privés restent confidentiels).
          </span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary modal-submit-btn">
        S'inscrire
      </button>
    </form>

  </div>
</main>

<script src="./js/auth-utils.js?v=3"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  attachLiveEmailValidation('email', 'registerEmailFeedback');

  const form = document.getElementById('registerForm');
  if (form) {
    form.addEventListener('submit', function(e) {
      const emailInput = document.getElementById('email');
      const val = emailInput ? emailInput.value.trim() : '';
      const check = checkEmailAuthenticity(val);
      if (!check.valid) {
        e.preventDefault();
        const feedback = document.getElementById('registerEmailFeedback');
        if (feedback) {
          feedback.className = 'email-feedback error';
          feedback.innerHTML = `⚠️ ${check.message}`;
          feedback.style.display = 'block';
        }
        if (emailInput) emailInput.focus();
      }
    });
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
