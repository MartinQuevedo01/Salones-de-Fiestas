<?php

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('salon:duenio {nombre} {email}', function (string $nombre, string $email) {
    $clave = $this->secret('Contraseña (ocho caracteres o más)');

    $validador = Validator::make(
        ['name' => $nombre, 'email' => $email, 'password' => $clave],
        ['name' => ['required', 'max:80'], 'email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', Password::min(8)]],
    );

    if ($validador->fails()) {
        foreach ($validador->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    User::query()->create([...$validador->validated(), 'rol' => Rol::Duenio]);
    $this->info("Listo. {$nombre} ya puede ingresar con {$email}.");

    return 0;
})->purpose('Crea un usuario con rol de dueño');
