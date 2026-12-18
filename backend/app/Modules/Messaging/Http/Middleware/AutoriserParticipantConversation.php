<?php

namespace App\Modules\Messaging\Http\Middleware;

use App\Modules\Messaging\Application\AccesConversation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AutoriserParticipantConversation
{
    public function __construct(private readonly AccesConversation $acces) {}

    public function handle(Request $request, Closure $next): Response
    {
        $demandeId = filter_var($request->route('demande'), FILTER_VALIDATE_INT);
        abort_if($demandeId === false, 404);

        $this->acces->trouverPourParticipant(
            (int) $demandeId,
            (int) $request->user()->getAuthIdentifier(),
        );

        return $next($request);
    }
}
