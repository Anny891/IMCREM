<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('dni', 13);
            $table->string('nombre', 150);
            $table->string('telefono', 20);
            $table->string('email', 150)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('cargo', 100);
            $table->date('fecha_contratacion');
            $table->decimal('salario_base', 14, 2);
            $table->string('frecuencia_pago', 20);
            $table->boolean('estado')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
