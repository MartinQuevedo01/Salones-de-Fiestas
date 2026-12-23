<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\IngresosController;
use App\Http\Controllers\InvitadoController;
use App\Http\Controllers\MesaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\RenglonController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/agenda');

Route::middleware('guest')->group(function () {
    Route::get('ingresar', [SesionController::class, 'create'])->name('ingresar');
    Route::post('ingresar', [SesionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('salir', [SesionController::class, 'destroy'])->name('salir');

    Route::get('agenda', AgendaController::class)->name('agenda');

    Route::resource('eventos', EventoController::class)->except('destroy')->parameters(['eventos' => 'evento']);
    Route::controller(EventoController::class)->prefix('eventos/{evento}')->name('eventos.')->group(function () {
        Route::post('presupuestar', 'presupuestar')->name('presupuestar');
        Route::post('cancelar', 'cancelar')->name('cancelar');
        Route::post('reabrir', 'reabrir')->name('reabrir');
        Route::get('presupuesto.pdf', 'pdf')->name('pdf');
    });

    Route::post('eventos/{evento}/renglones', [RenglonController::class, 'store'])->name('renglones.store');
    Route::delete('renglones/{renglon}', [RenglonController::class, 'destroy'])->name('renglones.destroy');

    Route::post('eventos/{evento}/pagos', [PagoController::class, 'store'])->name('pagos.store');

    Route::get('eventos/{evento}/mesas', [MesaController::class, 'index'])->name('mesas.index');
    Route::post('eventos/{evento}/mesas', [MesaController::class, 'store'])->name('mesas.store');
    Route::delete('mesas/{mesa}', [MesaController::class, 'destroy'])->name('mesas.destroy');

    Route::post('eventos/{evento}/invitados', [InvitadoController::class, 'store'])->name('invitados.store');
    Route::patch('invitados/{invitado}', [InvitadoController::class, 'update'])->name('invitados.update');
    Route::delete('invitados/{invitado}', [InvitadoController::class, 'destroy'])->name('invitados.destroy');

    Route::resource('clientes', ClienteController::class)->parameters(['clientes' => 'cliente']);
    Route::get('servicios', [ServicioController::class, 'index'])->name('servicios.index');

    Route::middleware('can:administrar')->group(function () {
        Route::resource('servicios', ServicioController::class)->only('create', 'store', 'edit', 'update')->parameters(['servicios' => 'servicio']);
        Route::delete('pagos/{pago}', [PagoController::class, 'destroy'])->name('pagos.destroy');
        Route::get('ingresos', IngresosController::class)->name('ingresos');

        Route::controller(ConfiguracionController::class)->prefix('configuracion')->name('configuracion.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
            Route::post('usuarios', 'agregarUsuario')->name('usuarios.store');
            Route::delete('usuarios/{usuario}', 'quitarUsuario')->name('usuarios.destroy');
        });
    });
});
