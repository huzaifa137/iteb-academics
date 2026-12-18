<?php

namespace App\Http\Middleware;

use App\Helpers\PermissionHelper;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marking center access.
 * Access is granted by the same module rights assigned to each system user.
 */
class MarkingAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('LoggedStudent') && !session()->has('LoggedAdmin')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your session expired. Sign in again.'], 401);
            }
            session()->put('url.intended', $request->url());
            return redirect('/users/login')->with('fail', 'You must be logged in');
        }

        $userId = session('LoggedStudent') ?? session('LoggedAdmin');
        $user = User::query()->find($userId);

        if ($user && $user->user_role === 'admin' && $user->must_change_password) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Change your password before continuing.',
                    'redirect' => route('users.first-login-password'),
                ], 403);
            }

            return redirect()->route('users.first-login-password');
        }

        if (
            !$user
            || $user->user_role !== 'admin'
            || (!$user->is_super_admin && !PermissionHelper::canAccessRequest($user->id, $request))
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'You do not have permission to access this module.',
                ], 403);
            }

            abort(403, 'You do not have permission to access this module.');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');

        return $response;
    }
}
