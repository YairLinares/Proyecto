<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\ImagenProducto;

class Producto extends Model
{
    protected $fillable = [
        'categoria_id',
        'nombre',
        'descripcion',
        'precio_venta',
        'costo_produccion',
        'imagen',
        'stock_disponible',
        'stock_minimo',
        'tiempo_preparacion_dias',
        'unidad_medida',
        'estado',
    ];

    public function getImagenUrlAttribute(): ?string
    {
        $imagenGuardada = ImagenProducto::url($this->imagen);
        if ($imagenGuardada) {
            return $imagenGuardada;
        }

        $nombre = mb_strtolower($this->nombre ?? '');
        if (str_contains($nombre, 'zanahoria')) {
            return asset('images/Zanahoria.png');
        }
        if (str_contains($nombre, 'chocolate')) {
            return asset('images/Chocolate.png');
        }

        return null;
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function insumos()
    {
        return $this->belongsToMany(Insumo::class, 'insumo_producto')
            ->withPivot('cantidad_necesaria')
            ->withTimestamps();
    }

    public function detallesPedido()
    {
        return $this->hasMany(DetallePedido::class);
    }

    /**
     * Verificar si el stock es bajo
     */
    public function isStockBajo()
    {
        return $this->stock_disponible <= $this->stock_minimo;
    }

    /**
     * Calcular ganancia (precio venta - costo producción)
     */
    public function calcularGanancia()
    {
        return $this->precio_venta - $this->costo_produccion;
    }
}
