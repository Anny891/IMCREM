<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('caja_id')->nullable();
            $table->unsignedBigInteger('cotizacion_id')->nullable();
            $table->string('numero_venta', 30);
            $table->dateTime('fecha');
            $table->string('nombre_cliente', 150)->nullable();
            $table->string('rtn_cliente', 14)->nullable();
            $table->string('telefono_cliente', 20)->nullable();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->string('metodo_pago', 20);
            $table->decimal('efectivo_recibido', 14, 2)->nullable();
            $table->decimal('cambio', 14, 2)->nullable();
            $table->json('datos_emisor');
            $table->string('estado', 30);
            $table->text('motivo_anulacion')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
