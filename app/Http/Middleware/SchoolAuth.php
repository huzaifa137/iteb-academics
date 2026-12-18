<?php

namespace App\Http\Middleware;

use App\Services\SchoolPortalSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SchoolAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $mode = SchoolPortalSettings::mode();
        $isSchoolRoute = $request->is('school/*');

        if ($mode === SchoolPortalSettings::MODE_CLOSED) {
            session()->forget([
                'LoggedSchool',
                'LoggedSchoolCode',
                'LoggedSchoolName',
                'LoggedSchoolNameAr',
                'LoggedUserRole',
            ]);

            if ($isSchoolRoute) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => SchoolPortalSettings::CLOSED_MESSAGE,
                    ], 423);
                }

                return redirect()->route('users.login')
                    ->with('fail', SchoolPortalSettings::CLOSED_MESSAGE);
            }
        }

        if (!session()->has('LoggedSchool') && $isSchoolRoute) {
            return redirect()->route('users.login')->with('fail', 'You must be logged in');
        }

        if (
            $mode === SchoolPortalSettings::MODE_REVIEW
            && session()->has('LoggedSchool')
            && !$request->routeIs(
                'school.submitted.students',
                'school.submitted.students.data',
                'school.submitted.student.pdf',
                'school.submitted.students.pdf',
                'school.submitted.students.confirm',
                'school.submitted.students.confirm.selected',
                'school.get.registration',
                'school.update.registration'
            )
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The school portal is in review-only mode.',
                    'redirect' => route('school.submitted.students'),
                ], 423);
            }

            return redirect()->route('school.submitted.students')
                ->with('info', 'The school portal is in review-only mode. Please review submitted student information.');
        }

        if (
            session()->has('LoggedSchool')
            && (
                $request->is('users/login')
                || $request->is('users/register')
                || $request->is('users/home-page')
                || $request->routeIs('auth-user-check')
            )
        ) {
            $destination = $mode === SchoolPortalSettings::MODE_REVIEW
                ? route('school.submitted.students')
                : route('school.dashboard');

            return redirect($destination);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');

        return $response;
    }
}
