<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => route('front.account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Render browser error responses directly, independently of Blade view discovery.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $code = $response->getStatusCode();
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));

            if (! in_array($code, [403, 404, 500], true)
                || $request->expectsJson()
                || $request->is('api/*')
                || str_contains($contentType, 'json')
                || $request->isMethod('HEAD')) {
                return $response;
            }

            // Keep local debugging for unexpected server exceptions; never expose it on production.
            if ($code === 500 && app()->environment('local') && config('app.debug')
                && ! ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface)) {
                return $response;
            }

            $template = resource_path('errors/royal-http.php');
            if (! is_file($template) || ! is_readable($template)) {
                return $response;
            }

            $level = ob_get_level();
            try {
                ob_start();
                require $template;
                $html = ob_get_clean();
                $response->setContent($html);
                $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
                $response->headers->set('Cache-Control', 'no-store, private');
                $response->headers->set('X-DK-Error-Theme', 'royal-direct-v1');
                $response->headers->remove('Content-Length');
                return $response;
            } catch (Throwable $renderError) {
                while (ob_get_level() > $level) {
                    ob_end_clean();
                }
                // Preserve the original status and response if the theme itself fails.
                return $response;
            }
        });
    })->create();
