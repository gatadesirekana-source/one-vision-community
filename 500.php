<?php
/**
 * ONE VISION COMMUNITY — PAGE D'ERREUR 500 (ERREUR SERVEUR INTERNE)
 * Aucun détail technique ni stack trace n'est exposé à l'utilisateur.
 */
http_response_code(500);
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Erreur technique (500) — One Vision Community</title>
  <style>
    body { margin:0; font-family:system-ui,-apple-system,sans-serif; background:#f8fafc; color:#0f172a; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem; }
    .box { background:#ffffff; border:1px solid #e2e8f0; border-radius:20px; max-width:460px; width:100%; padding:2.25rem 1.75rem; text-align:center; box-shadow:0 12px 30px rgba(15,23,42,0.06); }
    .code { font-size:2.8rem; font-weight:900; color:#dc2626; line-height:1; margin-bottom:0.65rem; }
    h1 { font-size:1.3rem; font-weight:800; margin:0 0 0.5rem; }
    p { font-size:0.9rem; color:#64748b; line-height:1.55; margin:0 0 1.4rem; }
    a { display:inline-block; background:#0f172a; color:#ffffff; text-decoration:none; font-weight:700; font-size:0.88rem; padding:0.65rem 1.25rem; border-radius:10px; }
  </style>
</head>
<body>
  <div class="box">
    <div class="code">500</div>
    <h1>Une erreur technique est survenue</h1>
    <p>Notre équipe a été informée. Veuillez réessayer dans quelques instants ou revenir à l'accueil.</p>
    <a href="index.php">Retour à l'accueil</a>
  </div>
</body>
</html>
