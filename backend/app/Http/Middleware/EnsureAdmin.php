<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Bloque les actions réservées à l'administrateur pour un chef de département.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role === 'chef_departement') {
            return response()->json(['message' => "Action réservée à l'administrateur."], 403);
        }

        return $next($request);
    }
}
