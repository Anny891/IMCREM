<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('razon_social', 150)->nullable();
            $table->string('rtn', 14)->nullable();
            $table->string('rubro', 100);
            $table->string('departamento', 100);
            $table->string('municipio', 100);
            $table->string('direccion', 255)->nullable();
            $table->string('telefono', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('slug', 150);
            $table->boolean('catalogo_activo')->default(false);
            $table->boolean('control_caja')->default(false);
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
        Schema::dropIfExists('empresas');
    }
};
