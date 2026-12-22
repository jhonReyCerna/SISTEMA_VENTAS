<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CrearAdmin extends Command
{
    protected $signature = 'usuario:crear-admin';

    protected $description = 'Crea un usuario con el rol Admin';

    public function handle(): int
    {
        $datos = [
            'nombre' => $this->ask('Nombre'),
            'email' => $this->ask('Correo electrónico'),
            'password' => $this->secret('Contraseña (mínimo 8 caracteres)'),
            'password_confirmation' => $this->secret('Repite la contraseña'),
        ];

        $validador = Validator::make($datos, [
            'nombre' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:usuarios,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $rol = Role::firstOrCreate(
            ['nombre' => 'Admin'],
            ['descripcion' => 'Administrador del sistema']
        );

        User::create([
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => $datos['password'],
            'id_rol' => $rol->id_rol,
            'estado' => 'ACTIVO',
        ]);

        $this->info('Administrador creado. Ya puedes iniciar sesión.');

        return self::SUCCESS;
    }
}
