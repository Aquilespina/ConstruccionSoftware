<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    protected $table = 'movimiento_financiero';

    protected $primaryKey = 'id_movimiento';

    protected $fillable = ['tipo', 'fecha', 'concepto', 'categoria', 'monto', 'registrado_por'];
}
