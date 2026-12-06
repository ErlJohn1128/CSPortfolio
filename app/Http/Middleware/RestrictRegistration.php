<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RestrictRegistration
{

    /**
     * Summary of handle
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     * 
     * Ensures that no one can register if registration is closed
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('register')) {
            $open =
                DB::table('site_settings')->where('id', 1)->value('registration_open');

            abort_if($open === null, 500, 'Registration settings are missing.');

            if (! $open) {
                return response()->view('auth.auth', ['page' => 'register', 'registrationClosed' => true]);
            }
        }

        if ($request->routeIs('register.store')) {
            return app(ThrottleRequests::class)->handle($request, function (Request $request) use ($next): Response {
                $open = DB::table('site_settings')->where('id', 1)->value('registration_open');

                abort_if($open === null, 500, 'Registration settings are missing.');

                abort_unless($open, 403, 'Registration is currently closed.');

                return $next($request);
            }, 'registration');
        }

        return $next($request);
    }
}
