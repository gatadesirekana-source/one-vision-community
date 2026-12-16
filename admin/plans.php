<?php
/**
 * Redirection propre vers la gestion unifiée des tarifs (entiers centimes).
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

require_admin_access('../dashboard.php');
require_permission('modifier_tarifs', 'index.php');
header('Location: settings.php?tab=tarifs');
exit;
