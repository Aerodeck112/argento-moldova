<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * - URL-urile publice au bară finală (compatibil cu adresele WooCommerce deja indexate);
 * - în staging toate răspunsurile sunt marcate noindex.
 */
class PublicUrlPolicy
{
    public function handle(Request $request, Closure $next)
    {
        $path = $request->getPathInfo();
        if (! app()->runningUnitTests() && $request->isMethod('GET') && $path !== '/' && ! str_ends_with($path, '/') && ! str_contains(basename($path), '.')
            && ! preg_match('#^/(admin|livewire|filament|api|up|install|agent/api|storage)(/|$)#', $path)) {
            $qs = $request->getQueryString();

            return redirect()->away($request->getSchemeAndHttpHost().$request->getBaseUrl().$path.'/'.($qs ? '?'.$qs : ''), 301);
        }

        $response = $next($request);
        if (config('argento.staging')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
