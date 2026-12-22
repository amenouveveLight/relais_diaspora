<?php

namespace App\Modules\Payment\Infrastructure\Services;

final class PspSignatureService
{
    public function __construct(
        private readonly string $webhookSecret,
    ) {}

    /**
     * Génère la signature HMAC-SHA256 pour un webhook.
     *
     * @param  string  $timestamp  Horodatage UNIX
     * @param  string  $body  Corps de la requête JSON
     * @return string Signature hexadécimale
     */
    public function genererSignature(string $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $this->webhookSecret);
    }

    /**
     * Génère un horodatage actuel.
     */
    public function genererTimestamp(): string
    {
        return (string) time();
    }
}
