<?php
/**
 * ONE VISION COMMUNITY — PAGE D'ERREUR 404 (PAGE INTROUVABLE)
 */
http_response_code(404);
require_once __DIR__ . '/includes/config.php';
$pageTitle = "Page introuvable (404) — One Vision Community";
$hideHeaderNav = true;
require_once __DIR__ . '/includes/header.php';
?>
<main class="section" style="min-height:calc(100vh - 180px); display:flex; align-items:center; justify-content:center; padding:2rem 1rem; background:#f8fafc;">
  <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:20px; max-width:480px; width:100%; padding:2.25rem 1.75rem; text-align:center; box-shadow:0 12px 30px rgba(15,23,42,0.06);">
    <div style="font-size:3rem; font-weight:900; color:#2563eb; line-height:1; margin-bottom:0.65rem;">404</div>
    <h1 style="font-size:1.35rem; font-weight:800; color:#0f172a; margin:0 0 0.5rem;">Page introuvable</h1>
    <p style="font-size:0.9rem; color:#64748b; line-height:1.55; margin:0 0 1.4rem;">
      La page que vous recherchez n'existe pas ou a été déplacée.
    </p>
    <div style="display:flex; gap:0.6rem; justify-content:center; flex-wrap:wrap;">
      <a href="index.php" class="btn btn-primary" style="text-decoration:none;">Retour à l'accueil</a>
      <a href="login.php" class="btn btn-secondary" style="text-decoration:none;">Connexion</a>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
