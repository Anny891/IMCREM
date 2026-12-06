<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_cotizaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cotizacion_id');
            $table->unsignedBigInteger('producto_id');
            $table->unsignedBigInteger('presentacion_id')->nullable();
            $table->string('nombre_producto', 150);
            $table->string('nombre_presentacion', 100);
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('unidades_equivalentes')->default(1);
            $table->unsignedInteger('cantidad_base');
            $table->decimal('precio_unitario', 14, 2);
            $table->decimal('costo_unitario_estimado', 14, 4);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_cotizaciones');
    }
};
