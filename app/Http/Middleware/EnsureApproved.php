<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApproved
{
    /**
     * Pending signups cannot use the LMS (C22).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->status !== User::APPROVED) {
            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => $user->status === User::REJECTED
                    ? 'Your account request was not approved. Please contact support.'
                    : 'Your account is awaiting admin approval. You will receive an email once approved.',
            ]);
        }

        return $next($request);
    }
}
