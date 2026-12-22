<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Ejecutar RoleSeeder primero
        $this->call(RoleSeeder::class);

        User::factory(15)->create([
            'id_rol' => Role::where('nombre', 'Vendedor')->value('id_rol'),
        ]);

        // Ejecutar ClienteSeeder
        $this->call(ClienteSeeder::class);

        // Ejecutar CategoriaSeeder
        $this->call(CategoriaSeeder::class);

        // Ejecutar ProductoSeeder
        $this->call(ProductoSeeder::class);

        // Ejecutar VentaSeeder
        $this->call(VentaSeeder::class);

        // Ejecutar DetalleVentaSeeder
        $this->call(DetalleVentaSeeder::class);

        // Ejecutar MovimientoStockSeeder
        $this->call(MovimientoStockSeeder::class);
    }
}
