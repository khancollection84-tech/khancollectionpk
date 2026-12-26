<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'no-store' => \App\Http\Middleware\PreventBackHistory::class,
            'no-admin' => \App\Http\Middleware\KeepAdminsOut::class,
        ]);

        // The role gate must run BEFORE route-model binding, otherwise non-admins could tell real order codes
        // (403) from fake ones (404) on admin URLs.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\EnsureAdmin::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\KeepAdminsOut::class,
        );

        // Guests hitting an authenticated storefront route are sent to the sign-in page.
        $middleware->redirectGuestsTo(fn () => route('store.account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A product form bigger than PHP's post_max_size arrives empty and before the session starts, so the message travels
        // as a fixed flag in the URL (see admin/products/form.blade.php) instead of a flash.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            if (! $request->is('admin/products', 'admin/products/*')) {
                return null;
            }

            $id = (int) $request->segment(3);

            return redirect()->to($id > 0
                ? route('admin.products.edit', ['product' => $id, 'upload' => 'too-large'])
                : route('admin.products.create', ['upload' => 'too-large']));
        });
    })->create();
