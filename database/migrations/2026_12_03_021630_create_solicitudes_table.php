<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{


    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nombre')->nullable();
            $table->string('apellido')->nullable();
            $table->string('ciudad')->nullable();
            $table->string('usuario');
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('precio_unitario')->default(2000);
            $table->unsignedInteger('total');
            $table->string('comprobante')->nullable();
            $table->json('numeros')->nullable();
            $table->string('estado')->default('pendiente');
            $table->timestamp('fecha_revision')->nullable();
            $table->timestamps();
        });
    }



    public function down(): void
    {
        Schema::dropIfExists('solicitudes');
    }
};
