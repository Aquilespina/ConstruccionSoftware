<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Está en su propia carpeta porque se ejecuta sola al desplegar (docker/start.sh):
// las migraciones antiguas no corresponden con las tablas reales de producción.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mascota', 'registrado_por')) {
            Schema::table('mascota', function (Blueprint $t) {
                $t->unsignedBigInteger('registrado_por')->nullable();
            });
        }

        if (! Schema::hasTable('movimiento_financiero')) {
            Schema::create('movimiento_financiero', function (Blueprint $t) {
                $t->id('id_movimiento');
                $t->string('tipo', 10);
                $t->date('fecha')->index();
                $t->string('concepto', 150);
                $t->string('categoria', 60);
                $t->decimal('monto', 10, 2);
                $t->unsignedBigInteger('registrado_por')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('producto')) {
            Schema::create('producto', function (Blueprint $t) {
                $t->id('id_producto');
                $t->string('nombre', 120)->unique();
                $t->string('categoria', 60);
                $t->integer('stock')->default(0);
                $t->integer('stock_minimo')->default(0);
                $t->decimal('precio', 10, 2)->default(0);
                $t->boolean('activo')->default(true);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('configuracion')) {
            Schema::create('configuracion', function (Blueprint $t) {
                $t->string('clave', 60)->primary();
                $t->text('valor')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion');
        Schema::dropIfExists('producto');
        Schema::dropIfExists('movimiento_financiero');
        Schema::table('mascota', fn (Blueprint $t) => $t->dropColumn('registrado_por'));
    }
};
