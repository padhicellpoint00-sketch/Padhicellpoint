<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AntiSpamMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Reject automated bots that populate the hidden honeypot field
        if ($request->filled('website_hp')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Automated spam submission rejected.',
                ], 422);
            }

            return back()
                ->withErrors(['spam' => 'Submission could not be verified. Please try again.'])
                ->withInput($request->except(['password', 'password_confirmation', 'website_hp']));
        }

        return $next($request);
    }
}
