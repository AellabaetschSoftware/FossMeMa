<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the security headers of every page (clickjacking, MIME sniffing, referrer, browser features)
 * and a Content-Security-Policy that only allows the application's own scripts and styles.
 *
 * Scripts: our bundle (`'self'`) and inline scripts that carry the request's nonce. Inline event
 * handlers (`onclick=...`) are not allowed, use data attributes (see resources/js/ui-actions.js).
 * `'unsafe-eval'` is needed because Alpine.js evaluates its expressions with `new Function`.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // The nonce is created now so Vite tags and our own inline scripts can use it
        Vite::useCspNonce();

        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        // Only sent over HTTPS (behind a proxy the trusted proxies must be configured)
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $nonce = Vite::cspNonce();
        $dev = $this->devServer();

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-{$nonce}'", "'unsafe-eval'", ...$dev['http']],
            'style-src' => ["'self'", ...$dev['http']],
            // style="..." attributes (hidden elements, formatted letter text); no inline <style> elements
            'style-src-attr' => ["'unsafe-inline'"],
            'img-src' => ["'self'", 'data:'],
            'font-src' => ["'self'", ...$dev['http']],
            'connect-src' => ["'self'", ...$dev['http'], ...$dev['ws']],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        return collect($directives)
            ->map(fn (array $sources, string $name) => $name.' '.implode(' ', $sources))
            ->implode('; ');
    }

    /**
     * While the Vite dev server runs (`npm run dev`, file public/hot) its origin must be allowed.
     *
     * @return array{http: array<int, string>, ws: array<int, string>}
     */
    private function devServer(): array
    {
        if (! Vite::isRunningHot()) {
            return ['http' => [], 'ws' => []];
        }

        $origin = trim((string) file_get_contents(public_path('hot')));

        return ['http' => [$origin], 'ws' => [(string) preg_replace('#^http#', 'ws', $origin)]];
    }
}
