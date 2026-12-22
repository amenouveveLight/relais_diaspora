<?php

namespace App\Modules\Payment\Http\Controllers;

use App\Modules\Payment\Application\ConfirmerFonds;
use App\Modules\Payment\Application\RefuserFonds;
use App\Modules\Payment\Application\TraiterVersementConfirme;
use App\Modules\Payment\Infrastructure\Models\EvenementPsp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WebhookPspController
{
    public function __construct(
        private readonly ConfirmerFonds $confirmerFonds,
        private readonly RefuserFonds $refuserFonds,
        private readonly TraiterVersementConfirme $traiterVersementConfirme,
    ) {}

    public function traiter(Request $request): JsonResponse
    {
        $secret = config('parametres.psp_webhook_secret');
        $tolerance = (int) config('parametres.tolerance_webhook_secondes', 300);

        // Vérifier la signature HMAC-SHA256
        $signature = $request->header('X-PSP-Signature');
        $timestamp = $request->header('X-PSP-Timestamp');
        $body = $request->getContent();

        if (! $signature || ! $timestamp) {
            return response()->json(['error' => 'Missing signature headers'], 401);
        }

        // Vérifier l'horodatage (tolérance)
        $timestampInt = (int) $timestamp;
        if (abs(time() - $timestampInt) > $tolerance) {
            return response()->json(['error' => 'Timestamp too old'], 401);
        }

        // Vérifier la signature
        $expectedSignature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);
        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $payload = $request->json()->all();
        $eventId = $payload['event_id'] ?? null;
        $eventType = $payload['type'] ?? null;

        if (! $eventId || ! $eventType) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        // Vérifier idempotence de l'événement
        $evenementExistant = EvenementPsp::where('event_id', $eventId)->first();
        if ($evenementExistant) {
            return response()->json(['message' => 'Event already processed'], 200);
        }

        // Enregistrer l'événement
        EvenementPsp::query()->create([
            'event_id' => $eventId,
            'type_evenement' => $eventType,
            'payload' => $payload,
        ]);

        // Traiter selon le type d'événement
        $pspTransactionId = $payload['psp_transaction_id'] ?? null;

        // Traitement du webhook (erreurs loggées mais retourne 200 pour éviter rejeu)
        try {
            match ($eventType) {
                'FONDS_CONFIRMES' => $this->confirmerFonds->executer($pspTransactionId),
                'FONDS_REFUSES' => $this->refuserFonds->executer($pspTransactionId),
                'VERSEMENT_CONFIRME' => $this->traiterVersementConfirme->executer($pspTransactionId),
                default => null,
            };
        } catch (\Exception $e) {
            // On log l'erreur mais on retourne 200 pour ne pas rejouer le webhook
            \Log::error('Webhook processing error', [
                'event_id' => $eventId,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json(['message' => 'Event processed'], 200);
    }
}
