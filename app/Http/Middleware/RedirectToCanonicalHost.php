<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Collapses the www and apex copies of the site onto the one canonical host.
 *
 * Without this both ris.edu.bd and www.ris.edu.bd answer 200, each declaring
 * itself canonical, so Google splits the homepage's ranking between two URLs
 * and cannot settle on a site name. A 301 from the variant host is the signal
 * that merges them.
 *
 * Opt-in via SEO_CANONICAL_HOST_REDIRECT=true: the redirect only ever fires
 * for the www/apex pair of the configured canonical host, never for an
 * unrelated host (a preview deployment, a tunnel), and never for a
 * non-GET/HEAD request, whose body a redirect would silently drop.
 */
class RedirectToCanonicalHost
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('seo.canonical_host_redirect') || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $canonical = parse_url((string) config('seo.url'));
        $canonicalHost = $canonical['host'] ?? null;
        $host = $request->getHost();

        if ($canonicalHost === null || $host === $canonicalHost) {
            return $next($request);
        }

        $apex = str_starts_with($canonicalHost, 'www.') ? substr($canonicalHost, 4) : $canonicalHost;
        $variants = [$apex, 'www.'.$apex];

        if (! in_array($host, $variants, true)) {
            return $next($request);
        }

        $scheme = $canonical['scheme'] ?? $request->getScheme();
        $port = isset($canonical['port']) ? ':'.$canonical['port'] : '';
        $target = $scheme.'://'.$canonicalHost.$port.$request->getRequestUri();

        return redirect()->to($target, 301);
    }
}
