<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Los importes se guardan en pesos enteros, sin centavos.
return new class extends Migration
{
    public function up(): void
    {
        // Una sola fila: los datos y las reglas del salón
        Schema::create('salones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('direccion')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->unsignedInteger('capacidad')->default(150);
            $table->unsignedInteger('minutos_entre_eventos')->default(120);
            $table->unsignedTinyInteger('porcentaje_senia')->default(30);
            $table->unsignedSmallInteger('dias_validez_presupuesto')->default(15);
            $table->unsignedBigInteger('alquiler_base')->default(0);
            $table->timestamps();
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->index('nombre');
        });

        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->string('modalidad'); // fijo | por_persona
            $table->unsignedBigInteger('precio');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->string('nombre');
            $table->string('tipo');
            $table->string('estado')->default('consulta');
            $table->dateTime('inicio');
            $table->dateTime('fin');
            $table->unsignedInteger('invitados');
            $table->unsignedBigInteger('alquiler')->default(0);
            $table->unsignedBigInteger('descuento')->default(0);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->index(['estado', 'inicio']);
        });

        // Copia el nombre y el precio del servicio: si después cambia la lista
        // de precios, los presupuestos ya hechos no se modifican
        Schema::create('renglones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('servicio_id')->nullable()->constrained('servicios')->nullOnDelete();
            $table->string('nombre');
            $table->string('modalidad');
            $table->unsignedBigInteger('precio');
            $table->unsignedInteger('cantidad')->default(1);
            $table->timestamps();
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->unsignedBigInteger('importe');
            $table->string('medio');
            $table->string('detalle')->nullable();
            $table->timestamps();
            $table->softDeletes(); // Un pago anulado queda registrado
            $table->index('fecha');
        });

        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->string('nombre');
            $table->unsignedSmallInteger('lugares');
            $table->timestamps();
            $table->unique(['evento_id', 'nombre']);
        });

        Schema::create('invitados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('mesa_id')->nullable()->constrained('mesas')->nullOnDelete();
            $table->string('nombre');
            $table->string('asistencia')->default('pendiente');
            $table->string('menu')->default('clasico');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['invitados', 'mesas', 'pagos', 'renglones', 'eventos', 'servicios', 'clientes', 'salones'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
