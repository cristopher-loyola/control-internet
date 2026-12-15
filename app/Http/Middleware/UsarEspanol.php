<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pone la app en español solo para las rutas que lo usan (hoy: Contrataciones),
 * para que textos del framework como la paginación ("Anterior" / "Siguiente")
 * salgan en español sin cambiar el idioma de los demás perfiles.
 * Lo que no tenga traducción en resources/lang/es sigue saliendo como antes (fallback en).
 */
class UsarEspanol
{
    public function handle(Request $request, Closure $next): Response
    {
        $anterior = app()->getLocale();
        app()->setLocale('es');

        try {
            // La vista se dibuja dentro de $next, así que ya sale en español
            return $next($request);
        } finally {
            // Regresar el idioma para que no se quede en español si la app atiende otra petición
            app()->setLocale($anterior);
        }
    }
}
