<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\ExigirCambioClave;
use App\Http\Middleware\ImpedirInsercionEnMarcos;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class MiddlewareTest extends TestCase
{
    public function test_toda_respuesta_impide_mostrarse_en_un_marco(): void
    {
        $respuesta = (new ImpedirInsercionEnMarcos)->handle(new Request, fn () => new Response('contenido'));

        $this->assertSame('DENY', $respuesta->headers->get('X-Frame-Options'));
        $this->assertSame("frame-ancestors 'none'", $respuesta->headers->get('Content-Security-Policy'));
        $this->assertSame('contenido', $respuesta->getContent());
    }

    public function test_solo_deja_pasar_a_quien_ya_cambio_su_clave(): void
    {
        $solicitud = function (bool $debeCambiar): Request {
            $request = new Request;
            $request->setUserResolver(fn () => (new User)->forceFill(['debe_cambiar_clave' => $debeCambiar]));

            return $request;
        };
        $siguiente = fn () => new Response('contenido');

        $this->assertSame('contenido', (new ExigirCambioClave)->handle($solicitud(false), $siguiente)->getContent());
        $this->assertTrue((new ExigirCambioClave)->handle($solicitud(true), $siguiente)->isRedirect(route('clave.edit')));
    }
}
