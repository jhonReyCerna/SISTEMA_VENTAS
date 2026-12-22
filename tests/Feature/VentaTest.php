<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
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

    private function crearProducto(float $precio, int $stock): Producto
    {
        return Producto::create([
            'id_categoria' => Categoria::factory()->create()->id_categoria,
            'nombre' => 'Producto ' . $precio,
            'precio_compra' => 1,
            'precio_venta' => $precio,
            'stock' => $stock,
            'stock_minimo' => 1,
            'estado' => 'ACTIVO',
        ]);
    }

    private function registrarVenta(User $user, array $productos)
    {
        return $this->actingAs($user)->post('/ventas', [
            'id_cliente' => $this->crearCliente('99999999')->id_cliente,
            'tipo_comprobante' => 'BOLETA',
            'productos' => $productos,
            'total' => 1, // el servidor debe ignorarlo
        ]);
    }

    public function test_registrar_venta_guarda_productos_y_descuenta_stock(): void
    {
        $a = $this->crearProducto(10.50, 5);
        $b = $this->crearProducto(20, 8);

        $this->registrarVenta(User::factory()->create(), [
            ['id_producto' => $a->id_producto, 'cantidad' => 2],
            ['id_producto' => $b->id_producto, 'cantidad' => 3],
        ])->assertRedirect('/ventas');

        $venta = Venta::sole();
        $this->assertEquals(81, $venta->total);
        $this->assertCount(2, $venta->detalles);
        $this->assertSame(3, $a->fresh()->stock);
        $this->assertSame(5, $b->fresh()->stock);
        $this->assertDatabaseHas('movimientos_stock', [
            'id_producto' => $a->id_producto,
            'tipo_movimiento' => 'SALIDA',
            'cantidad' => 2,
            'motivo' => "Venta #{$venta->id_venta}",
        ]);
    }

    public function test_sin_stock_suficiente_no_se_guarda_nada(): void
    {
        $a = $this->crearProducto(10, 5);
        $b = $this->crearProducto(20, 1);

        $this->registrarVenta(User::factory()->create(), [
            ['id_producto' => $a->id_producto, 'cantidad' => 2],
            ['id_producto' => $b->id_producto, 'cantidad' => 3],
        ])->assertSessionHasErrors('productos.1.cantidad');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('movimientos_stock', 0);
        $this->assertSame(5, $a->fresh()->stock);
    }

    public function test_no_acepta_venta_vacia_repetida_o_con_cantidad_negativa(): void
    {
        $user = User::factory()->create();
        $fila = ['id_producto' => $this->crearProducto(10, 5)->id_producto, 'cantidad' => 1];

        $this->registrarVenta($user, [])->assertSessionHasErrors('productos');
        Cliente::query()->delete();
        $this->registrarVenta($user, [$fila, $fila])->assertSessionHasErrors('productos.0.id_producto');
        Cliente::query()->delete();
        $this->registrarVenta($user, [['cantidad' => -1] + $fila])->assertSessionHasErrors('productos.0.cantidad');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_eliminar_venta_devuelve_el_stock(): void
    {
        $user = User::factory()->create();
        $producto = $this->crearProducto(10, 5);
        $this->registrarVenta($user, [['id_producto' => $producto->id_producto, 'cantidad' => 2]]);

        $this->actingAs($user)->delete('/ventas/' . Venta::sole()->id_venta)->assertRedirect('/ventas');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('detalle_ventas', 0);
        $this->assertSame(5, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_stock', ['tipo_movimiento' => 'ENTRADA', 'cantidad' => 2]);
    }

    public function test_el_total_de_una_venta_con_productos_no_se_edita(): void
    {
        $user = User::factory()->create();
        $this->registrarVenta($user, [['id_producto' => $this->crearProducto(10, 5)->id_producto, 'cantidad' => 2]]);
        $venta = Venta::sole();

        $this->actingAs($user)->put("/ventas/{$venta->id_venta}", [
            'id_cliente' => $venta->id_cliente,
            'tipo_comprobante' => 'FACTURA',
            'total' => 1,
        ])->assertRedirect('/ventas');

        $this->assertEquals(20, $venta->fresh()->total);
        $this->assertSame('FACTURA', $venta->fresh()->tipo_comprobante);
    }

    public function test_eliminar_un_producto_vendido_muestra_un_aviso(): void
    {
        $user = User::factory()->admin()->create();
        $producto = $this->crearProducto(10, 5);
        $this->registrarVenta($user, [['id_producto' => $producto->id_producto, 'cantidad' => 1]]);

        $this->actingAs($user)->delete("/productos/{$producto->id_producto}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotNull($producto->fresh());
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
