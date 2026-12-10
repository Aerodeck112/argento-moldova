<?php

if (! function_exists('u')) {
    /** URL absolut care păstrează bara finală (generatorul Laravel o elimină). */
    function u(string $path = '/'): string
    {
        return rtrim(url('/'), '/').'/'.ltrim($path, '/');
    }
}

if (! function_exists('go')) {
    /** Redirecționare către o cale internă, fără pierderea barei finale. */
    function go(string $path, int $status = 302): \Illuminate\Http\RedirectResponse
    {
        return redirect()->away(u($path), $status);
    }
}
