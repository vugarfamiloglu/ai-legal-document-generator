<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every workspace route: the request must be authenticated and the
 * user must belong to a company.
 */
class EnsureCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! Auth::user()->company_id) {
            Auth::logout();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your account is not attached to a workspace.']);
        }

        return $next($request);
    }
}
