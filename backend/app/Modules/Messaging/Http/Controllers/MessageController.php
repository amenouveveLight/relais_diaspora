<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Domain\GestionUtilisateurModeration;
use App\Modules\Messaging\Application\AccesConversation;
use App\Modules\Messaging\Infrastructure\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MessageController extends Controller
{
    public function __construct(private readonly GestionUtilisateurModeration $utilisateurs) {}

    public function index(Request $request, int $demande, AccesConversation $acces): JsonResponse
    {
        $acces->trouverPourParticipant($demande, (int) $request->user()->getAuthIdentifier());

        $messages = Message::query()
            ->where('demande_id', $demande)
            ->orderBy('date_creation')
            ->orderBy('id_message')
            ->paginate(50);

        $pseudonymes = $this->utilisateurs->pseudonymes(
            $messages->getCollection()->pluck('auteur_id')->map(fn ($id): int => (int) $id)->all()
        );

        return response()->json([
            'data' => $messages->getCollection()->map(fn (Message $message): array => [
                'id' => $message->id_message,
                'texte' => $message->texte,
                'date_creation' => $message->date_creation,
                'auteur' => [
                    'id' => (int) $message->auteur_id,
                    'pseudonyme' => $pseudonymes[(int) $message->auteur_id] ?? null,
                ],
            ]),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, int $demande, AccesConversation $acces): JsonResponse
    {
        $acces->trouverPourParticipant($demande, (int) $request->user()->getAuthIdentifier());
        $donnees = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:5000'],
        ]);

        $message = Message::query()->create([
            'demande_id' => $demande,
            'auteur_id' => (int) $request->user()->getAuthIdentifier(),
            'texte' => $donnees['message'],
        ]);

        return response()->json([
            'data' => [
                'id' => $message->id_message,
                'texte' => $message->texte,
                'date_creation' => $message->date_creation,
                'auteur' => [
                    'id' => (int) $request->user()->getAuthIdentifier(),
                    'pseudonyme' => $request->user()->pseudonyme,
                ],
            ],
        ], 201);
    }
}
