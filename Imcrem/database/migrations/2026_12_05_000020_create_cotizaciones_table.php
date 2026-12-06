<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('numero_cotizacion', 30);
            $table->string('nombre_cliente', 150);
            $table->string('telefono_cliente', 20)->nullable();
            $table->string('rtn_cliente', 14)->nullable();
            $table->dateTime('fecha');
            $table->date('fecha_vencimiento');
            $table->decimal('subtotal', 14, 2);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->string('token_publico', 255);
            $table->dateTime('fecha_aceptacion')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado', 30)->default('pendiente');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizaciones');
    }
};
