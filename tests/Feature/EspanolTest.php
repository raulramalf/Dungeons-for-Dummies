<?php

namespace Tests\Feature;

use App\Models\Clase;
use App\Models\Conjuro;
use App\Models\Raza;
use App\Support\Espanol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EspanolTest extends TestCase
{
    use RefreshDatabase;

    public function test_convierte_pies_a_metros_y_traduce_sin_repetir_la_conversion(): void
    {
        $raza = Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Medium', 'idiomas' => ['Common', 'Dwarvish'], 'rasgos' => ['Darkvision']]);
        $clase = Clase::create(['nombre' => 'Pícaro', 'dado_golpe' => 'd8', 'puntos_golpe_nivel_1' => 8, 'habilidad_principal' => 'DEX',
            'competencias_armadura' => [['name' => 'Light Armor'], ['name' => "Thieves' Tools"], ['name' => 'Saving Throw: DEX']]]);

        Espanol::aplicar();
        Espanol::aplicar();

        $raza->refresh();
        $this->assertSame(7.5, $raza->velocidad);
        $this->assertSame('Mediano', $raza->{'tamaño'});
        $this->assertSame(['Común', 'Enano'], $raza->idiomas);
        $this->assertSame(['Visión en la oscuridad'], $raza->rasgos);

        $clase->refresh();
        $this->assertSame('Destreza', $clase->habilidad_principal);
        $this->assertSame(['Ligeras'], $clase->competencias_armadura);
        $this->assertSame(['Herramientas de ladrón'], $clase->competencias_herramientas);
        $this->assertSame(['Destreza'], $clase->tiradas_salvacion);
    }
}
