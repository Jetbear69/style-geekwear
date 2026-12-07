<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detects AJAX/SPA navigation requests and strips the full page layout
 * from the response, returning only the main content for SPA-like
 * navigation without sidebar/navbar flickering.
 *
 * Controllers that support AJAX form submissions should return the view
 * directly (not redirect) when the request has X-Spa-Navigation header.
 * The middleware then extracts only the <main> content.
 */
class DetectAjaxLayout
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only process on SPA navigation requests
        if (!$request->ajax() && !$request->header('X-Spa-Navigation')) {
            return $response;
        }

        if (!($response instanceof Response)) {
            return $response;
        }

        $content = $response->getContent();

        if (!is_string($content) || !str_contains($content, 'id="app-main-content"')) {
            return $response;
        }

        // Extract content between <main ...> and </main>
        if (preg_match('/<main[^>]*>(.*)<\/main>/s', $content, $matches)) {
            $mainContent = $matches[1];

            // Wrap in a div so the SPA router can find it via getElementById
            $wrappedContent = '<div id="app-main-content" data-page-url="' . e($request->url()) . '">' . $mainContent . '</div>';

            $response->setContent($wrappedContent);
            $response->headers->set('Content-Type', 'text/html');
            $response->headers->set('X-SPA-Content', 'true');
        }

        return $response;
    }
}
