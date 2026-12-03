<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // post_max_size を超えた送信はセッション開始前に拒否されるため、リダイレクトでなく専用の画面で伝える。
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            if ($request->is('studio/*') && ! $request->expectsJson()) {
                return response()->view('studio.upload-too-large', [
                    'back' => $request->headers->get('referer'),
                ], 413);
            }
        });
    })->create();
