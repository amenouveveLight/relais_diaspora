<?php

namespace App\Modules\Payment\Infrastructure\Services;

use App\Modules\Payment\Application\Ports\PspClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PspClientSimulator implements PspClient
{
    private readonly ?string $baseUrl;

    private readonly ?string $secret;

    public function __construct()
    {
        $this->baseUrl = config('services.psp_simulator.url');
        $this->secret = config('services.psp_simulator.secret');

        if (! $this->baseUrl || ! $this->secret) {
            throw new RuntimeException('PSP simulator configuration is missing.');
        }
    }

    public function initialiserPaiement(int $montant, string $reference): array
    {
        $response = $this->httpClient()->post('/api/v1/payment/init', [
            'reference' => $reference,
            'amount' => $montant,
            'currency' => 'XOF',
            'callback_url' => config('app.url').'/api/v1/webhooks/psp',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('PSP simulator payment initialization failed: '.$response->body());
        }

        $data = $response->json();

        return [
            'psp_transaction_id' => $data['psp_transaction_id'],
            'redirect_url' => $data['redirect_url'],
        ];
    }

    private function httpClient(): PendingRequest
    {
        $timestamp = time();

        return Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'X-PSP-Secret' => hash_hmac('sha256', $timestamp.'.', $this->secret),
            ])
            ->timeout(10);
    }
}
