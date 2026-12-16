<?php
/**
 * ONE VISION COMMUNITY — INTERFACE ADAPTATEUR PASSERELLE DE PAIEMENT
 *
 * Couche d'abstraction isolée permettant de remplacer la passerelle de paiement
 * (SasPay aujourd'hui, autre prestataire demain) sans réécrire le reste du site.
 */

interface PaymentGatewayInterface {
    public function getProviderName(): string;

    public function isSandbox(): bool;

    /**
     * Crée une session de paiement hébergée auprès de la passerelle.
     *
     * @param array $params [
     *   'amount_cents'   => int,
     *   'currency'       => string,
     *   'description'    => string,
     *   'customer_email' => string,
     *   'customer_name'  => string,
     *   'customer_phone' => string,
     *   'return_url'     => string,
     *   'reference'      => string,
     *   'metadata'       => array,
     * ]
     * @return array ['success' => bool, 'session_id' => ?string, 'checkout_url' => ?string, 'error' => ?string]
     */
    public function createCheckout(array $params): array;

    /**
     * Vérifie le statut réel d'un paiement ou d'une session côté serveur auprès de la passerelle.
     *
     * @return array [
     *   'success'               => bool,
     *   'status'                => 'reussi'|'echoue'|'en_attente'|'rembourse',
     *   'provider_payment_id'   => ?string,
     *   'payment_method_detail' => string,
     *   'frais_cents'           => int,
     *   'net_cents'             => int,
     *   'raw'                   => array,
     *   'error'                 => ?string,
     * ]
     */
    public function verifyPayment(string $sessionOrPaymentId, ?string $providerPaymentId = null, string $currency = 'EUR'): array;

    /**
     * Vérifie la signature cryptographique et la fraîcheur d'un webhook entrant.
     *
     * @return array ['valid' => bool, 'error' => ?string, 'timestamp' => ?int]
     */
    public function verifyWebhookSignature(string $rawBody, array $headers): array;
}
