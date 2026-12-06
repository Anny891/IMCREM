<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nominas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('user_id');
            $table->string('numero_nomina', 30);
            $table->date('periodo_inicio');
            $table->date('periodo_fin');
            $table->dateTime('fecha_pago')->nullable();
            $table->decimal('total_salarios', 14, 2)->default(0);
            $table->decimal('total_bonificaciones', 14, 2)->default(0);
            $table->decimal('total_deducciones', 14, 2)->default(0);
            $table->decimal('total_pagar', 14, 2)->default(0);
            $table->string('metodo_pago', 20)->nullable();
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
        Schema::dropIfExists('nominas');
    }
};
