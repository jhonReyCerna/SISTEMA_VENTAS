<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentaTest extends TestCase
{
    use RefreshDatabase;

    private function crearCliente(string $documento, string $estado = 'ACTIVO'): Cliente
    {
        return Cliente::create([
            'tipo_documento' => 'DNI',
            'numero_documento' => $documento,
            'nombre' => 'Cliente ' . $documento,
            'estado' => $estado,
        ]);
    }

    public function test_usuario_puede_editar_una_venta(): void
    {
        $user = User::factory()->create();
        $nuevoCliente = $this->crearCliente('22222222');
        $venta = Venta::create([
            'id_cliente' => $this->crearCliente('11111111')->id_cliente,
            'id_usuario' => $user->id_usuario,
            'total' => 50,
            'tipo_comprobante' => 'BOLETA',
        ]);

        $this->actingAs($user)->get("/ventas/{$venta->id_venta}/edit")
            ->assertOk()
            ->assertSee('Cliente 11111111');

        $this->actingAs($user)->put("/ventas/{$venta->id_venta}", [
            'id_cliente' => $nuevoCliente->id_cliente,
            'tipo_comprobante' => 'FACTURA',
            'total' => 80.5,
        ])->assertRedirect('/ventas');

        $this->assertDatabaseHas('ventas', [
            'id_venta' => $venta->id_venta,
            'id_cliente' => $nuevoCliente->id_cliente,
            'tipo_comprobante' => 'FACTURA',
            'total' => 80.5,
        ]);
    }

    public function test_editar_conserva_al_cliente_aunque_este_inactivo(): void
    {
        $user = User::factory()->create();
        $venta = Venta::create([
            'id_cliente' => $this->crearCliente('33333333', 'INACTIVO')->id_cliente,
            'id_usuario' => $user->id_usuario,
            'total' => 50,
            'tipo_comprobante' => 'BOLETA',
        ]);

        $this->actingAs($user)->get("/ventas/{$venta->id_venta}/edit")
            ->assertOk()
            ->assertSee('Cliente 33333333');
    }
}
