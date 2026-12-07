<?php

namespace App\Modules\Identity\Http\Middleware;

use BackedEnum;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExigerRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;
        $valeur = $role instanceof BackedEnum ? $role->value : $role;

        abort_unless(in_array($valeur, $roles, true), 403, 'Accès refusé.');

        return $next($request);
    }
}
