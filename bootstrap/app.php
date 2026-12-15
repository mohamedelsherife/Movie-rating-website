<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The admin panel and the user side each have their own login page and home.
        // Visitors who are not logged in go to the login page of the area they asked for;
        // people who are already logged in skip it.
        $isAdminArea = fn (Request $request) => $request->is('admin', 'admin/*');

        $middleware->redirectGuestsTo(fn (Request $request) => route($isAdminArea($request) ? 'admin.login' : 'login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($isAdminArea($request) ? 'admin.dashboard' : 'home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
