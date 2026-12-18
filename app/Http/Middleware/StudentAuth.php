<?php

namespace App\Http\Middleware;

use App\Helpers\PermissionHelper;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Session;
use Symfony\Component\HttpFoundation\Response;

class StudentAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    
    public function handle(Request $request, Closure $next): Response
    {

        if (!session()->has('LoggedStudent')) {
            Session::put('url.intended', $request->url());
            return redirect('/users/login')->with('fail', 'You must be logged in');
        }

        $user = User::query()->find(session('LoggedStudent'));
        if (!$user) {
            abort(403, 'Your account could not be verified.');
        }

        if ($user->user_role === 'admin') {
            if ($user->must_change_password) {
                return redirect()->route('users.first-login-password');
            }

            if (
                !$user->is_super_admin
                && !PermissionHelper::canAccessRequest($user->id, $request)
            ) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'You do not have permission to access this module.',
                    ], 403);
                }

                abort(403, 'You do not have permission to access this module.');
            }
        } elseif (
            !in_array($request->path(), [
                'student/profile',
                'student/edit-student-profile',
                'students/timetable',
            ], true)
            && $request->path() !== 'student/dashboard'
            && !str_starts_with($request->path(), 'student/dashboard/')
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'You do not have permission to access this module.',
                ], 403);
            }

            abort(403, 'You do not have permission to access this module.');
        }

        if (session()->has('LoggedStudent') && ($request->path() == 'users/login' || $request->path() == 'users/register' || $request->routeIs('auth-user-check'))) {
            
            return redirect('/student/dashboard');
        }

        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');

        return $response;
    }
}
