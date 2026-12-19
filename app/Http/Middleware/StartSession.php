<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Http\Request;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;

class StartSession extends \Illuminate\Session\Middleware\StartSession
{
    public function __construct(SessionManager $manager, ?callable $cacheFactoryResolver = null)
    {
        parent::__construct($manager, $cacheFactoryResolver ?? fn () => app(Factory::class));
    }

    protected function handleStatefulRequest(Request $request, $session, Closure $next)
    {
        if (! $request->routeIs('notifications.poll', 'cashier.notifications.poll')) {
            return parent::handleStatefulRequest($request, $session, $next);
        }

        $request->setLaravelSession($this->startSession($request, $session));
        $this->collectGarbage($session);

        // Polling must not restart idle time by restoring remembered authentication.
        $rememberName = Auth::guard()->getRecallerName();
        $rememberCookie = $request->cookies->get($rememberName);
        $request->cookies->remove($rememberName);
        if ($request->user() && $rememberCookie !== null) {
            // An established login keeps normal logout cookie cleanup.
            $request->cookies->set($rememberName, $rememberCookie);
        }

        // Polls must not age flash, overwrite a newer session, or renew its cookie.
        // Security middleware still runs and invalidation destroys the stored session.
        return $next($request);
    }
}
