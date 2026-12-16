<?php
/**
 * Redirection propre vers la gestion unifiée de l'équipe et des rôles.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

require_admin_access('../dashboard.php');
require_owner('index.php');
header('Location: settings.php?tab=roles');
exit;
