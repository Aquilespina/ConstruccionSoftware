<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'producto';

    protected $primaryKey = 'id_producto';

    protected $fillable = ['nombre', 'categoria', 'stock', 'stock_minimo', 'precio', 'activo'];

    protected $casts = ['stock' => 'integer', 'stock_minimo' => 'integer', 'precio' => 'float', 'activo' => 'boolean'];

    public function scopeStockBajo(Builder $query): void
    {
        $query->where('activo', 1)->whereColumn('stock', '<=', 'stock_minimo');
    }
}
