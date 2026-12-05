<?php

namespace Tests\Feature;

use App\Models\Insumo;
use App\Models\Producto;
use Database\Seeders\DatosPruebaQuequesClasicosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosPruebaQuequesClasicosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_carga_queques_con_recetas_e_inventario_suficiente_sin_duplicarlos(): void
    {
        $this->seed(DatosPruebaQuequesClasicosSeeder::class);
        $this->seed(DatosPruebaQuequesClasicosSeeder::class);

        $sabores = ['Chocolate', 'Vainilla', 'Naranja', 'Limón', 'Zanahoria', 'Coco'];
        $productos = collect($sabores)->map(fn (string $sabor) => Producto::where('nombre', 'Queque clásico de '.$sabor)->firstOrFail());

        $this->assertCount(6, $productos);
        $this->assertSame(12, Insumo::count());
        $this->assertSame(6, Producto::count());

        $requerido = [];
        foreach ($productos as $producto) {
            $this->assertTrue($producto->insumos()->exists());
            foreach ($producto->insumos as $insumo) {
                $requerido[$insumo->id] = ($requerido[$insumo->id] ?? 0) + (float) $insumo->pivot->cantidad_necesaria;
            }
        }

        foreach ($requerido as $insumoId => $cantidad) {
            $insumo = Insumo::findOrFail($insumoId);
            $this->assertGreaterThanOrEqual($cantidad * 10, $insumo->stockLibre());
            $this->assertGreaterThan(0, $insumo->stockLibreParaFecha(today()->addWeek()->toDateString()));
        }
    }
}
