<?php

namespace App\Console\Commands;

use App\Services\GestionRolesService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Las demás cuentas se crean en la plataforma; la primera solo se puede crear desde el servidor.
 */
#[Signature('usuarios:crear-direccion')]
#[Description('Crea la cuenta de Dirección cuando no hay ninguna activa')]
class CrearCuentaDireccion extends Command
{
    public function handle(GestionRolesService $gestionRoles): int
    {
        if ($gestionRoles->hayDireccionActiva()) {
            $this->error('Ya hay una cuenta de Dirección activa. Las demás se crean en la plataforma, en Usuarios.');

            return self::FAILURE;
        }

        $datos = [
            'name' => $this->ask('Nombre de la persona'),
            'email' => $this->ask('Correo electrónico'),
            // No se recibe como argumento: quedaría en el historial de la terminal
            'password' => $this->secret('Contraseña provisoria (mínimo 12 caracteres, con letras y números)'),
            'password_confirmation' => $this->secret('Repita la contraseña provisoria'),
        ];

        try {
            $validos = Validator::make($datos, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ])->validate();

            $gestionRoles->crearDireccion($validos);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $mensaje) {
                $this->error($mensaje);
            }

            return self::FAILURE;
        }

        $this->info('La cuenta de Dirección fue creada. La plataforma pedirá cambiar la contraseña en el primer ingreso.');

        return self::SUCCESS;
    }
}
