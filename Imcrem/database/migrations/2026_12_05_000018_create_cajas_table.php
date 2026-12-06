<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('usuario_apertura_id');
            $table->unsignedBigInteger('usuario_cierre_id')->nullable();
            $table->dateTime('fecha_apertura');
            $table->dateTime('fecha_cierre')->nullable();
            $table->decimal('efectivo_inicial', 14, 2)->default(0);
            $table->decimal('efectivo_esperado', 14, 2)->nullable();
            $table->decimal('efectivo_contado', 14, 2)->nullable();
            $table->decimal('diferencia', 14, 2)->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado', 30)->default('abierta');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
