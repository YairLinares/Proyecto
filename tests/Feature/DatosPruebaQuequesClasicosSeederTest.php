<?php

namespace Tests\Feature;

use App\Models\Insumo;
use App\Models\MovimientoInsumo;
use App\Models\Producto;
use App\Models\User;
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

        $insumo = Insumo::where('nombre', 'Esencia de vainilla')->firstOrFail();
        MovimientoInsumo::registrar($insumo, 'Salida', 1, 'Consumo de prueba');
        $this->travelTo(now()->addDay());
        $this->seed(DatosPruebaQuequesClasicosSeeder::class);
        $this->travelBack();

        $sabores = ['Chocolate', 'Zanahoria'];
        $productos = collect($sabores)->map(fn (string $sabor) => Producto::where('nombre', 'Queque clásico de '.$sabor)->firstOrFail());

        $this->assertCount(2, $productos);
        $this->assertSame(12, Insumo::count());
        $this->assertSame(2, Producto::count());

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

        $categoriaInactiva = \App\Models\Categoria::create(['nombre' => 'Vainilla', 'slug' => 'vainilla']);
        Producto::create([
            'categoria_id' => $categoriaInactiva->id,
            'nombre' => 'Queque clásico de Vainilla',
            'precio_venta' => 48,
            'costo_produccion' => 20,
            'estado' => 'inactivo',
        ]);
        $this->actingAs(User::factory()->create(['cargo' => 'Administrador']))
            ->get(route('productos.index'))
            ->assertOk()
            ->assertSee('Queque clásico de Chocolate')
            ->assertSee('Queque clásico de Zanahoria')
            ->assertDontSee('Queque clásico de Vainilla');
    }
}
