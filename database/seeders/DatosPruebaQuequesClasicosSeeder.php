<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Insumo;
use App\Models\MovimientoInsumo;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga productos de prueba para trabajar con pedidos de queques clásicos.
 *
 * La carga se puede ejecutar más de una vez: conserva los registros ya
 * existentes y solo completa el inventario utilizable hasta la cantidad indicada.
 */
class DatosPruebaQuequesClasicosSeeder extends Seeder
{
    private const INSUMOS = [
        'Harina de trigo' => ['unidad' => 'Kg', 'cantidad' => 40, 'minimo' => 5, 'precio' => 8.50, 'vencimiento' => 180],
        'Azúcar blanca' => ['unidad' => 'Kg', 'cantidad' => 35, 'minimo' => 5, 'precio' => 7.50, 'vencimiento' => 180],
        'Huevos' => ['unidad' => 'Unidad', 'cantidad' => 300, 'minimo' => 30, 'precio' => 1.20, 'vencimiento' => 30],
        'Mantequilla' => ['unidad' => 'Kg', 'cantidad' => 15, 'minimo' => 2, 'precio' => 42.00, 'vencimiento' => 90],
        'Leche' => ['unidad' => 'Litros', 'cantidad' => 30, 'minimo' => 4, 'precio' => 9.00, 'vencimiento' => 30],
        'Polvo de hornear' => ['unidad' => 'Gramos', 'cantidad' => 2000, 'minimo' => 200, 'precio' => 0.04, 'vencimiento' => 180],
        'Cacao en polvo' => ['unidad' => 'Kg', 'cantidad' => 8, 'minimo' => 1, 'precio' => 55.00, 'vencimiento' => 180],
        'Esencia de vainilla' => ['unidad' => 'Mililitros', 'cantidad' => 1000, 'minimo' => 100, 'precio' => 0.12, 'vencimiento' => 180],
        'Naranja' => ['unidad' => 'Unidad', 'cantidad' => 60, 'minimo' => 8, 'precio' => 1.50, 'vencimiento' => 30],
        'Limón' => ['unidad' => 'Unidad', 'cantidad' => 60, 'minimo' => 8, 'precio' => 1.00, 'vencimiento' => 30],
        'Zanahoria' => ['unidad' => 'Kg', 'cantidad' => 25, 'minimo' => 3, 'precio' => 7.00, 'vencimiento' => 30],
        'Coco rallado' => ['unidad' => 'Kg', 'cantidad' => 10, 'minimo' => 1, 'precio' => 38.00, 'vencimiento' => 180],
    ];

    private const QUEQUES = [
        'Chocolate' => ['precio' => 65, 'extras' => ['Cacao en polvo' => 0.12]],
        'Zanahoria' => ['precio' => 55, 'extras' => ['Zanahoria' => 0.40]],
    ];

    private const PRODUCTOS_RETIRADOS = [
        'Queque clásico de Vainilla',
        'Queque clásico de Naranja',
        'Queque clásico de Limón',
        'Queque clásico de Coco',
    ];

    private const RECETA_BASE = [
        'Harina de trigo' => 0.45,
        'Azúcar blanca' => 0.25,
        'Huevos' => 3,
        'Mantequilla' => 0.15,
        'Leche' => 0.20,
        'Polvo de hornear' => 12,
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->retirarProductosNoUtilizados();
            $insumos = collect();

            foreach (self::INSUMOS as $nombre => $datos) {
                $insumo = Insumo::firstOrCreate(['nombre' => $nombre], [
                    'descripcion' => 'Insumo para preparar queques clásicos.',
                    'unidad' => $datos['unidad'],
                    'stock_actual' => 0,
                    'stock_minimo' => $datos['minimo'],
                    'precio_unitario' => $datos['precio'],
                    'estado' => 'Agotado',
                ]);

                // Se completa el stock libre para que las reservas existentes no causen faltantes.
                $faltante = round($datos['cantidad'] - $insumo->stockLibre(), 2);
                if ($faltante > 0) {
                    MovimientoInsumo::registrar(
                        $insumo,
                        'Entrada',
                        $faltante,
                        'Carga inicial para pruebas de queques clásicos',
                        codigoLote: 'PRUEBA-QUEQUE-'.$insumo->id.'-'.today()->format('Ymd'),
                        fechaVencimiento: today()->addDays($datos['vencimiento'])->toDateString(),
                    );
                }

                $insumos[$nombre] = $insumo->fresh();
            }

            foreach (self::QUEQUES as $sabor => $datosQueque) {
                $categoria = Categoria::firstOrCreate(['slug' => Str::slug($sabor)], [
                    'nombre' => $sabor,
                    'descripcion' => 'Sabor de queque clásico: '.$sabor.'.',
                ]);

                $receta = array_merge(self::RECETA_BASE, $datosQueque['extras']);
                $ingredientes = [];
                $costo = 0;
                foreach ($receta as $nombreInsumo => $cantidad) {
                    $insumo = $insumos[$nombreInsumo];
                    $ingredientes[$insumo->id] = ['cantidad_necesaria' => $cantidad];
                    $costo += (float) $insumo->precio_unitario * $cantidad;
                }

                $producto = Producto::firstOrCreate(['nombre' => 'Queque clásico de '.$sabor], [
                    'categoria_id' => $categoria->id,
                    'descripcion' => 'Queque clásico de '.$sabor.' para 12 porciones.',
                    'precio_venta' => $datosQueque['precio'],
                    'costo_produccion' => round($costo, 2),
                    'stock_disponible' => 0,
                    'stock_minimo' => 0,
                    'tiempo_preparacion_dias' => 1,
                    'unidad_medida' => 'Unidad',
                    'estado' => 'activo',
                ]);

                // Esta receta define los insumos requeridos para el producto de prueba.
                $producto->insumos()->sync($ingredientes);
            }
        });

        $this->command?->info('Productos, sabores, recetas e insumos para queques clásicos cargados correctamente.');
    }

    private function retirarProductosNoUtilizados(): void
    {
        foreach (self::PRODUCTOS_RETIRADOS as $nombre) {
            $producto = Producto::where('nombre', $nombre)->first();
            if (! $producto) {
                continue;
            }

            // Los productos de pedidos guardados se conservan para no alterar el historial.
            if ($producto->detallesPedido()->exists()) {
                $producto->update(['estado' => 'inactivo']);
                continue;
            }

            $categoriaId = $producto->categoria_id;
            $producto->insumos()->detach();
            $producto->delete();

            $categoria = Categoria::find($categoriaId);
            if ($categoria && ! $categoria->productos()->exists()) {
                $categoria->delete();
            }
        }
    }
}
