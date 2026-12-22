<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarOrigenLaboratorio
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $origen = $this->origenDeLaPeticion($request);

        if ($origen !== null && ! in_array($origen, config('cors.allowed_origins'), true)) {
            return response()->json([
                'message' => 'Origen no permitido.',
            ], 403);
        }

        return $next($request);
    }

    private function origenDeLaPeticion(Request $request): ?string
    {
        $origin = $request->headers->get('Origin');

        if (is_string($origin) && $origin !== '') {
            return $origin;
        }

        $referer = $request->headers->get('Referer');

        if (! is_string($referer) || $referer === '') {
            return null;
        }

        $partes = parse_url($referer);

        if (! is_array($partes) || ! isset($partes['scheme'], $partes['host'])) {
            return null;
        }

        $origen = $partes['scheme'].'://'.$partes['host'];

        if (isset($partes['port'])) {
            $origen .= ':'.$partes['port'];
        }

        return $origen;
    }
}
