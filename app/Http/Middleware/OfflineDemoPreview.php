<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Temporary opt-in for the current browser-only demo. REMOVE from real account/payment routes before backend integration. */
class OfflineDemoPreview
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (!$request->isMethod('GET') || $request->user() || $request->getQueryString() || $response->getStatusCode() !== 200) return $response;
        if (!$response->headers->contains('Content-Type', 'text/html; charset=UTF-8') && !str_contains(strtolower($response->headers->get('Content-Type', '')), 'text/html')) return $response;
        $html = $response->getContent();
        if (!is_string($html) || !preg_match('/id=["\']dkPwa["\']/', $html)) return $response;
        // Never persist form tokens or an authenticated server response.
        if (preg_match('/(?:name=["\'](?:_token|csrf-token)["\']|name=["\']password["\'][^>]*value=["\'][^"\']+)/i', $html)) return $response;
        $response->headers->set('X-DK-Offline-Preview', 'browser-demo-v8');
        return $response;
    }
}
