<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Domain\StatutUtilisateur;
use BackedEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExigerRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $utilisateur = $request->user();
        $role = $utilisateur?->role;
        $valeur = $role instanceof BackedEnum ? $role->value : $role;

        abort_unless(in_array($valeur, $roles, true), 403, 'Accès refusé.');
        abort_if($utilisateur?->statut === StatutUtilisateur::Restreint, 403, 'Votre compte est restreint.');

        return $next($request);
    }
}
