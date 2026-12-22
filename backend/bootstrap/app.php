<?php

use App\Modules\Identity\Domain\CodeOtpInvalide;
use App\Modules\Identity\Domain\PlafondTentativesAtteint;
use App\Modules\Identity\Http\Middleware\ExigerRole;
use App\Modules\Payment\Domain\LitigeDejaOuvertException;
use App\Modules\Payment\Domain\LitigeTropTardException;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Domain\UtilisateurNonAutoriseException;
use App\Modules\Requests\Domain\ActeurMissionNonAutorise;
use App\Modules\Requests\Domain\CodeRemiseInvalide;
use App\Modules\Requests\Domain\TransitionMissionInvalide;
use App\Modules\Shared\Http\Middleware\ForcerReponseJson;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [ForcerReponseJson::class]);
        $middleware->alias(['role' => ExigerRole::class]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Authentication → 401
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Unauthenticated',
                    'message' => 'Unauthenticated.',
                ], 401);
            }
        });

        // Transition invalide (mission ou paiement) → 409
        $exceptions->render(function (TransitionMissionInvalide|TransitionPaiementInterdite|LitigeTropTardException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 409);
            }
        });

        // Litige déjà ouvert → 400
        $exceptions->render(function (LitigeDejaOuvertException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 400);
            }
        });

        // Code invalide ou expiré → 422
        $exceptions->render(function (CodeOtpInvalide|CodeRemiseInvalide $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 422);
            }
        });

        // Plafond de tentatives → 429
        $exceptions->render(function (PlafondTentativesAtteint $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => $e->getMessage()], 429);
            }
        });

        // Ressource d'un autre / non trouvée → 404
        $exceptions->render(function (ActeurMissionNonAutorise|ModelNotFoundException|UtilisateurNonAutoriseException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => 'Ressource non trouvée'], 404);
            }
        });

        // ValidationException → 422 (déjà géré par Laravel, mais on s'assure du format)
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'Erreur de validation',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        // Toute autre exception → 500 générique sans message interne
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof AuthorizationException) {
                return response()->json(['error' => 'Accès refusé'], 403);
            }

            if ($e instanceof HttpExceptionInterface) {
                $message = match ($e->getStatusCode()) {
                    403 => 'Accès refusé',
                    404 => 'Ressource non trouvée',
                    default => $e->getMessage() ?: 'Erreur HTTP',
                };

                return response()->json(
                    ['error' => $message, 'message' => $message],
                    $e->getStatusCode(),
                    $e->getHeaders(),
                );
            }

            Log::error('Exception non gérée', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Erreur serveur'], 500);
        });
    })->create();
