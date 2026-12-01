
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Redirect guests to login page
        $middleware->redirectGuestsTo(
            fn () => route('sazeh.login')
        );

        // Redirect authenticated users
        $middleware->redirectUsersTo(
            fn () => route('sazeh.home')
        );

        // Append session authentication middleware
        $middleware->web(append: [
            AuthenticateSession::class,
        ]);

        // CSRF token validation exceptions
        $middleware->validateCsrfTokens(
            except: [
                'logout',
            ]
        );

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
