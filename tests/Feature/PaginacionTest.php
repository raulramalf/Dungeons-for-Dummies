<?php

namespace Tests\Feature;

use Illuminate\Pagination\Paginator;
use Tests\TestCase;

/** La paginación del Tablón usa los botones de la web, no la vista de Tailwind por defecto. */
class PaginacionTest extends TestCase
{
    private function html(int $pagina, int $total): string
    {
        return view('partials.paginacion', ['paginator' => new Paginator(range(1, $total), 12, $pagina, ['path' => '/tablon'])])->render();
    }

    public function test_muestra_anterior_y_siguiente_con_la_pagina(): void
    {
        $h = $this->html(2, 13);
        $this->assertStringContainsString('class="paginacion"', $h);
        $this->assertStringContainsString('rel="prev"', $h);
        $this->assertStringContainsString('rel="next"', $h);
        $this->assertStringContainsString('Página 2', $h);
    }

    public function test_en_la_primera_pagina_anterior_esta_desactivado(): void
    {
        $h = $this->html(1, 13);
        $this->assertStringNotContainsString('rel="prev"', $h);
        $this->assertStringContainsString('aria-disabled="true"', $h);
    }

    public function test_sin_mas_paginas_no_se_muestra(): void
    {
        $this->assertSame('', trim($this->html(1, 5)));
    }
}
