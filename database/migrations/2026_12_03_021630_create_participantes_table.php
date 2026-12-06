<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{


    public function up(): void
    {
        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('solicitud_id')->nullable()->constrained('solicitudes')->nullOnDelete();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('ciudad');
            $table->string('usuario')->nullable();
            $table->unsignedInteger('numero_rifa')->nullable();
            $table->string('categoria')->default('comprador');
            $table->timestamps();
        });
    }



    public function down(): void
    {
        Schema::dropIfExists('participantes');
    }
};
