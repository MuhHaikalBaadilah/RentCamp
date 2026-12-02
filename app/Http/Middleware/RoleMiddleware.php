<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    // Pemakaian: ->middleware('role:admin,petugas'). Belum login ditolak 401 oleh auth:sanctum sebelum sampai sini.
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array($request->user()?->role, $roles, true), 403, 'Anda tidak memiliki akses ke sumber daya ini.');

        return $next($request);
    }
}
