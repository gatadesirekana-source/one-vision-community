<?php
/**
 * ONE VISION COMMUNITY — ADAPTATEUR OFFICIEL SASPAY (basé strictement sur docs.saspay.me)
 *
 * Documentation officielle : https://docs.saspay.me/
 * - Base URL Production : https://api.saspay.me/api/v1       (clé sk_live_...)
 * - Base URL Sandbox    : https://sandbox-api.saspay.me/api/v1 (clé sk_test_...)
 * - Création Checkout   : POST /checkout-sessions/
 * - Statut Session      : GET  /checkout-sessions/{id}/status/
 * - Vérification Payin  : GET  /payments/{payment_id}/verify/
 * - Webhooks HMAC       : X-Webhook-Signature + X-Webhook-Timestamp (tolérance <= 300s)
 *                         signed = "{timestamp}.{raw_body}" avec SASPAY_WEBHOOK_SECRET
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/PaymentGatewayInterface.php';

class SasPayGateway implements PaymentGatewayInterface {
    private string $apiKey;
    private string $webhookSecret;
    private string $baseUrl;
    private bool $sandbox;

    public function __construct(?string $apiKey = null, ?string $webhookSecret = null, ?string $baseUrl = null) {
        $this->apiKey = trim($apiKey ?? (defined('SASPAY_API_KEY') ? SASPAY_API_KEY : (getenv('SASPAY_API_KEY') ?: '')));
        $this->webhookSecret = trim($webhookSecret ?? (defined('SASPAY_WEBHOOK_SECRET') ? SASPAY_WEBHOOK_SECRET : (getenv('SASPAY_WEBHOOK_SECRET') ?: '')));
        $this->baseUrl = rtrim(trim($baseUrl ?? (defined('SASPAY_BASE_URL') ? SASPAY_BASE_URL : (getenv('SASPAY_BASE_URL') ?: 'https://sandbox-api.saspay.me/api/v1'))), '/');
        $this->sandbox = (defined('SASPAY_ENV') && SASPAY_ENV === 'sandbox')
            || strpos($this->apiKey, 'sk_test_') === 0
            || stripos($this->baseUrl, 'sandbox') !== false;
    }

    public function getProviderName(): string {
        return 'saspay';
    }

    public function isSandbox(): bool {
        return $this->sandbox;
    }

    public function isConfigured(): bool {
        return $this->apiKey !== '' && $this->baseUrl !== '';
    }

    private function request(string $method, string $endpoint, ?array $body = null, array $extraHeaders = []): array {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'code'    => 500,
                'error'   => "La variable d'environnement SASPAY_API_KEY n'est pas configurée côté serveur."
            ];
        }

        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        $ch = curl_init($url);

        $headers = array_merge([
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ], $extraHeaders);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $caFile = dirname(__DIR__) . '/cacert.pem';
        if (file_exists($caFile)) {
            curl_setopt($ch, CURLOPT_CAINFO, $caFile);
        }

        $method = strtoupper($method);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            }
        }

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return [
                'success' => false,
                'code'    => 0,
                'error'   => "Erreur réseau SasPay : " . $curlErr
            ];
        }

        $decoded = json_decode($raw, true);
        if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded)) {
            return [
                'success' => true,
                'code'    => $httpCode,
                'data'    => $decoded['data'] ?? $decoded
            ];
        }

        $errMsg = "Erreur SasPay (HTTP {$httpCode})";
        if (is_array($decoded)) {
            if (!empty($decoded['error']['message'])) {
                $errMsg = (string)$decoded['error']['message'];
            } elseif (!empty($decoded['message'])) {
                $errMsg = (string)$decoded['message'];
            } elseif (!empty($decoded['detail'])) {
                $errMsg = (string)$decoded['detail'];
            }
        }

        return [
            'success' => false,
            'code'    => $httpCode,
            'error'   => $errMsg,
            'raw'     => $decoded
        ];
    }

    public function createCheckout(array $params): array {
        $amountCents = (int)($params['amount_cents'] ?? 0);
        $currency = strtoupper(trim((string)($params['currency'] ?? 'EUR')));
        if ($amountCents <= 0) {
            return ['success' => false, 'error' => 'Montant de paiement invalide.'];
        }

        $payload = [
            'amount'         => cents_to_api_decimal($amountCents, $currency),
            'currency'       => $currency,
            'description'    => (string)($params['description'] ?? 'Abonnement One Vision Community'),
            'customer_email' => (string)($params['customer_email'] ?? ''),
            'customer_name'  => (string)($params['customer_name'] ?? 'Membre One Vision'),
            'return_url'     => (string)($params['return_url'] ?? (rtrim(APP_URL, '/') . '/paiement-retour.php')),
            'metadata'       => (array)($params['metadata'] ?? []),
        ];
        if (!empty($params['customer_phone'])) {
            $payload['customer_phone'] = (string)$params['customer_phone'];
        }

        $res = $this->request('POST', '/checkout-sessions/', $payload);
        if (!$res['success']) {
            return $res;
        }

        $data = $res['data'] ?? [];
        $sessionId = $data['id'] ?? $data['session_id'] ?? null;
        $checkoutUrl = $data['checkout_url'] ?? null;

        if (empty($checkoutUrl)) {
            return [
                'success' => false,
                'error'   => "SasPay n'a pas renvoyé d'URL de paiement (checkout_url).",
                'raw'     => $data
            ];
        }

        return [
            'success'      => true,
            'session_id'   => $sessionId,
            'checkout_url' => $checkoutUrl,
            'slug'         => $data['slug'] ?? null,
            'status'       => $data['status'] ?? 'PENDING',
            'is_sandbox'   => $this->sandbox,
            'raw'          => $data
        ];
    }

    public function verifyPayment(string $sessionOrPaymentId, ?string $providerPaymentId = null, string $currency = 'EUR'): array {
        $data = [];
        $res = null;

        // 1. Si on dispose de l'ID de paiement SasPay, interroger GET /payments/{id}/verify/
        if (!empty($providerPaymentId)) {
            $res = $this->request('GET', '/payments/' . rawurlencode($providerPaymentId) . '/verify/');
            if ($res['success']) {
                $data = $res['data'] ?? [];
            }
        }

        // 2. Sinon interroger GET /checkout-sessions/{id}/status/
        if (empty($data) && !empty($sessionOrPaymentId)) {
            $res = $this->request('GET', '/checkout-sessions/' . rawurlencode($sessionOrPaymentId) . '/status/');
            if ($res['success']) {
                $data = $res['data'] ?? [];
            }
        }

        if (empty($data)) {
            return [
                'success' => false,
                'status'  => 'en_attente',
                'error'   => $res['error'] ?? "Impossible de vérifier le statut auprès de SasPay."
            ];
        }

        $sStatus = strtoupper((string)($data['status'] ?? ''));
        $tStatus = strtoupper((string)($data['transaction_status'] ?? ($data['payment']['status'] ?? '')));

        $normalized = 'en_attente';
        if (in_array($sStatus, ['SUCCESS', 'PAID', 'COMPLETED'], true) || in_array($tStatus, ['SUCCESS', 'PAID', 'COMPLETED'], true)) {
            $normalized = 'reussi';
        } elseif (in_array($sStatus, ['REFUNDED'], true) || in_array($tStatus, ['REFUNDED'], true)) {
            $normalized = 'rembourse';
        } elseif (in_array($sStatus, ['FAILED', 'CANCELLED', 'EXPIRED', 'REJECTED'], true) || in_array($tStatus, ['FAILED', 'CANCELLED', 'EXPIRED', 'REJECTED'], true)) {
            $normalized = 'echoue';
        }

        $methodRaw = strtolower((string)($data['payment_method'] ?? $data['method'] ?? $data['network'] ?? ($data['payment']['method'] ?? '')));
        $methodDetail = self::classifyPaymentMethod($methodRaw);

        $netCents = isset($data['net_amount']) ? decimal_to_minor_units($data['net_amount'], $currency) : 0;
        $feeCents = isset($data['fee']) ? decimal_to_minor_units($data['fee'], $currency) : 0;
        $txnId = $data['payment_id'] ?? $data['transaction_id'] ?? ($data['payment']['id'] ?? null);

        return [
            'success'               => true,
            'status'                => $normalized,
            'provider_payment_id'   => $txnId ?: $providerPaymentId,
            'payment_method_detail' => $methodDetail,
            'frais_cents'           => $feeCents,
            'net_cents'             => $netCents,
            'raw'                   => $data
        ];
    }

    public static function classifyPaymentMethod(string $raw): string {
        $raw = strtolower(trim($raw));
        if ($raw === '') {
            return 'SasPay (Carte / Mobile Money)';
        }
        if (strpos($raw, 'card') !== false || strpos($raw, 'visa') !== false || strpos($raw, 'master') !== false || strpos($raw, 'stripe') !== false) {
            return 'Carte bancaire';
        }
        if (preg_match('/mtn|orange|moov|wave|celtiis|airtel|vodacom|togocel|free|wizall|djamo|mobile|momo/', $raw)) {
            return 'Mobile Money (' . strtoupper($raw) . ')';
        }
        return ucfirst($raw);
    }

    /**
     * Vérifie la signature HMAC-SHA256 et la tolérance temporelle (<= 300s) selon docs.saspay.me.
     * Supporte les deux formats documentés : hex brut dans X-Webhook-Signature ou "t=...,v1=...".
     */
    public function verifyWebhookSignature(string $rawBody, array $headers): array {
        if ($this->webhookSecret === '') {
            return ['valid' => false, 'error' => 'SASPAY_WEBHOOK_SECRET non configuré côté serveur.', 'timestamp' => null];
        }

        $normHeaders = [];
        foreach ($headers as $k => $v) {
            $normHeaders[strtolower((string)$k)] = trim((string)$v);
        }

        $sigHeader = $normHeaders['x-webhook-signature'] ?? $normHeaders['x-saspay-signature'] ?? '';
        $tsHeader  = $normHeaders['x-webhook-timestamp'] ?? $normHeaders['x-saspay-timestamp'] ?? '';

        if ($sigHeader === '') {
            return ['valid' => false, 'error' => 'En-tête X-Webhook-Signature manquant.', 'timestamp' => null];
        }

        $timestamp = is_numeric($tsHeader) ? (int)$tsHeader : 0;
        $signature = $sigHeader;

        if (strpos($sigHeader, 't=') !== false && strpos($sigHeader, 'v1=') !== false) {
            foreach (explode(',', $sigHeader) as $part) {
                $kv = explode('=', trim($part), 2);
                if (count($kv) === 2) {
                    if ($kv[0] === 't' && is_numeric($kv[1])) {
                        $timestamp = (int)$kv[1];
                    } elseif ($kv[0] === 'v1') {
                        $signature = trim($kv[1]);
                    }
                }
            }
        }

        if ($timestamp <= 0 || $signature === '') {
            return ['valid' => false, 'error' => 'Horodatage ou signature webhook invalide.', 'timestamp' => null];
        }

        if (abs(time() - $timestamp) > 300) {
            return ['valid' => false, 'error' => 'Requête webhook trop ancienne ou hors fenêtre (> 300s).', 'timestamp' => $timestamp];
        }

        $signedPayload = $timestamp . '.' . $rawBody;
        $expected = hash_hmac('sha256', $signedPayload, $this->webhookSecret);

        if (!hash_equals(strtolower($expected), strtolower($signature))) {
            return ['valid' => false, 'error' => 'Signature cryptographique HMAC-SHA256 invalide.', 'timestamp' => $timestamp];
        }

        return ['valid' => true, 'error' => null, 'timestamp' => $timestamp];
    }

    public static function logEvent(string $message, array $context = []): void {
        $logFile = dirname(__DIR__, 2) . '/database/webhooks.log';
        $line = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $message;
        if (!empty($context)) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        @file_put_contents($logFile, $line . "\n", FILE_APPEND);
    }
}
