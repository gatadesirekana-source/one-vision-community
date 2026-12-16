<?php
/**
 * ONE VISION COMMUNITY — PARAMÈTRES GLOBAUX & FORMATAGE MONÉTAIRE (ENTIERS)
 *
 * Tous les montants sont stockés en nombres entiers (plus petite unité de la devise, ex. centimes).
 * Zéro flottant utilisé pour le stockage ou les calculs financiers.
 */

require_once __DIR__ . '/db.php';

/**
 * Nombre de décimales selon la devise (0 pour XOF/XAF, 2 pour EUR/USD).
 */
function currency_decimals(string $currency): int {
    $c = strtoupper(trim($currency));
    if (in_array($c, ['XOF', 'XAF', 'GNF', 'RWF', 'JPY'], true)) {
        return 0;
    }
    return 2;
}

/**
 * Symbole d'affichage d'une devise.
 */
function currency_symbol(string $currency): string {
    $c = strtoupper(trim($currency));
    switch ($c) {
        case 'EUR': return '€';
        case 'USD': return '$';
        case 'XOF': return 'FCFA';
        case 'XAF': return 'FCFA';
        case 'GBP': return '£';
        default:    return $c;
    }
}

/**
 * Convertit un montant entier (plus petite unité) en chaîne décimale API (ex: 900 -> "9.00", 2500 XOF -> "2500.00").
 */
function cents_to_api_decimal(int $amountMinor, string $currency = 'EUR'): string {
    $dec = currency_decimals($currency);
    if ($dec === 0) {
        return number_format($amountMinor, 2, '.', '');
    }
    $sign = $amountMinor < 0 ? '-' : '';
    $abs = abs($amountMinor);
    $major = intdiv($abs, 100);
    $minor = $abs % 100;
    return sprintf('%s%d.%02d', $sign, $major, $minor);
}

/**
 * Convertit une saisie utilisateur ou réponse API décimale ("9.00", "9,50") en entier (plus petite unité).
 */
function decimal_to_minor_units($value, string $currency = 'EUR'): int {
    if (is_int($value)) {
        return $value;
    }
    $clean = str_replace([' ', ','], ['', '.'], trim((string)$value));
    if ($clean === '' || !is_numeric($clean)) {
        return 0;
    }
    $dec = currency_decimals($currency);
    if ($dec === 0) {
        return (int)round((float)$clean);
    }
    $parts = explode('.', $clean, 2);
    $sign = (strpos($clean, '-') === 0) ? -1 : 1;
    $major = abs((int)$parts[0]);
    $minorStr = isset($parts[1]) ? substr(str_pad(preg_replace('/\D/', '', $parts[1]), 2, '0'), 0, 2) : '00';
    return $sign * (($major * 100) + (int)$minorStr);
}

/**
 * Formate un montant entier pour l'affichage humain en français (ex: 900 EUR -> "9,00 €").
 */
function format_minor_amount(int $amountMinor, string $currency = 'EUR', bool $stripZeroDecimals = false): string {
    $dec = currency_decimals($currency);
    $sym = currency_symbol($currency);
    if ($dec === 0) {
        return number_format($amountMinor, 0, ',', ' ') . ' ' . $sym;
    }
    $sign = $amountMinor < 0 ? '-' : '';
    $abs = abs($amountMinor);
    $major = intdiv($abs, 100);
    $minor = $abs % 100;
    $majorFormatted = number_format($major, 0, ',', ' ');
    if ($stripZeroDecimals && $minor === 0) {
        return "{$sign}{$majorFormatted} {$sym}";
    }
    return sprintf('%s%s,%02d %s', $sign, $majorFormatted, $minor, $sym);
}

/**
 * Récupère un paramètre applicatif depuis app_settings.
 */
function get_app_setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $db = get_db();
            $rows = $db->query("SELECT setting_key, setting_value FROM app_settings")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $cache[$r['setting_key']] = (string)$r['setting_value'];
            }
        } catch (Exception $e) {}
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

/**
 * Enregistre un paramètre applicatif dans app_settings.
 */
function set_app_setting(string $key, string $value): void {
    $db = get_db();
    $stmt = $db->prepare("
        INSERT INTO app_settings (setting_key, setting_value, updated_at)
        VALUES (?, ?, datetime('now'))
        ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = datetime('now')
    ");
    $stmt->execute([$key, $value]);
}

/**
 * Récupère tous les paramètres applicatifs sous forme de tableau associatif.
 */
function get_all_app_settings(): array {
    $db = get_db();
    $out = [];
    try {
        $rows = $db->query("SELECT setting_key, setting_value FROM app_settings")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $out[$r['setting_key']] = (string)$r['setting_value'];
        }
    } catch (Exception $e) {}
    return $out;
}
