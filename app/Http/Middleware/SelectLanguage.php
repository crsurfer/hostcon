<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SelectLanguage
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $choice = $request->cookie('hostino_language');
        $locale = in_array($choice, ['es', 'en'], true) ? $choice : $this->detect($request);
        app()->setLocale($locale);
        $response = $next($request);
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Content-Language', $locale);
            $response->setVary(['CF-IPCountry', 'Accept-Language', 'Cookie'], false);
            $response->setPrivate();
        }

        return $response;
    }

    private function detect(Request $request): string
    {
        $country = strtoupper((string) $request->header('CF-IPCountry'));
        if (! preg_match('/^[A-Z]{2}$/', $country) || $country === 'XX') {
            return $request->getPreferredLanguage(['es', 'en']) ?? 'es';
        }

        return in_array($country, [
            'AR', 'BO', 'CL', 'CO', 'CR', 'CU', 'DO', 'EC', 'ES', 'GQ', 'GT',
            'HN', 'MX', 'NI', 'PA', 'PE', 'PR', 'PY', 'SV', 'UY', 'VE',
        ], true) ? 'es' : 'en';
    }
}
