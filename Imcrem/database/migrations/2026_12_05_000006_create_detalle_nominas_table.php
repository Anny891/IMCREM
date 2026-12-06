<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_nominas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nomina_id');
            $table->unsignedBigInteger('empleado_id');
            $table->decimal('salario_periodo', 14, 2);
            $table->decimal('bonificaciones', 14, 2)->default(0);
            $table->decimal('deducciones', 14, 2)->default(0);
            $table->decimal('total_neto', 14, 2);
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_nominas');
    }
};
