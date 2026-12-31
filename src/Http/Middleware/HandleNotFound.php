<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineSeo\Models\NotFound;
use SchilinskiAlexander\MoonShineSeo\Models\Redirect;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Bei 404: passende Weiterleitung ausführen, sonst die Adresse protokollieren.
 * Läuft als globale Middleware, damit auch Adressen ohne Route erfasst werden.
 */
final class HandleNotFound
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $response;
        }

        try {
            $redirect = Redirect::findForPath($request->path());

            if ($redirect !== null) {
                $redirect->forceFill(['hits' => $redirect->hits + 1, 'last_hit_at' => now()])->saveQuietly();

                if ($redirect->status === 410) {
                    return response('', 410);
                }

                $query = $request->getQueryString();

                return redirect()->to($redirect->targetUrl().($query !== null ? '?'.$query : ''), $redirect->status);
            }

            if (config('moonshine-seo.log_not_found', true) && ! $this->ignored($request->path())) {
                NotFound::record($request->path(), $request->headers->get('referer'));
            }
        } catch (Throwable $exception) {
            // Fehler hier dürfen die 404-Seite nicht verhindern (z. B. Tabelle fehlt noch).
            report($exception);
        }

        return $response;
    }

    private function ignored(string $path): bool
    {
        // Admin-Adressen (MoonShine) sind für Besucher und Suchmaschinen ohne Bedeutung.
        $admin = trim((string) config('moonshine.prefix', 'admin'), '/');

        if ($admin !== '' && ($path === $admin || str_starts_with($path, $admin.'/'))) {
            return true;
        }

        foreach ((array) config('moonshine-seo.not_found_ignore', []) as $pattern) {
            if (is_string($pattern) && preg_match($pattern, $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
