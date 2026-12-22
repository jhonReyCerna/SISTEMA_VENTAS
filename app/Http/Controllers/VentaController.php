<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Models\Cliente;
use App\Models\MovimientoStock;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\VentasExport;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VentaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = Venta::with(['cliente', 'usuario'])->orderBy('fecha_venta', 'desc');
        if (request()->filled('fecha')) {
            $query->whereDate('fecha_venta', request('fecha'));
        }
        if (request()->filled('cliente')) {
            $query->whereHas('cliente', function($q) {
                $q->where('nombre', 'like', '%' . request('cliente') . '%');
            });
        }
        if (request()->filled('usuario')) {
            $query->whereHas('usuario', function($q) {
                $q->where('nombre', 'like', '%' . request('usuario') . '%');
            });
        }
        if (request()->filled('comprobante')) {
            $query->where('tipo_comprobante', request('comprobante'));
        }
        $ventas = $query->paginate(10)->appends(request()->query());
        return view('ventas.index', compact('ventas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $clientes = Cliente::where('estado', 'ACTIVO')->get();
        $productos = Producto::where('estado', 'ACTIVO')->where('stock', '>', 0)->get();
        return view('ventas.create', compact('clientes', 'productos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cliente' => 'required|exists:clientes,id_cliente',
            'tipo_comprobante' => 'required|in:BOLETA,FACTURA',
            'productos' => 'required|array|min:1',
            'productos.*.id_producto' => 'required|integer|distinct',
            'productos.*.cantidad' => 'required|integer|min:1',
        ], [
            'productos.required' => 'Agrega al menos un producto.',
            'productos.*.id_producto.required' => 'Selecciona un producto en cada fila.',
            'productos.*.id_producto.distinct' => 'Un producto está repetido. Usa una sola fila y cambia la cantidad.',
            'productos.*.cantidad.*' => 'La cantidad debe ser un número entero mayor que cero.',
        ]);

        // La transacción guarda todo o nada: si algo falla, no queda una venta a medias
        DB::transaction(function () use ($validated) {
            // lockForUpdate evita que dos ventas simultáneas usen el mismo stock
            $productos = Producto::where('estado', 'ACTIVO')
                ->whereIn('id_producto', array_column($validated['productos'], 'id_producto'))
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            $detalles = [];
            foreach ($validated['productos'] as $i => $fila) {
                $producto = $productos->get($fila['id_producto']);

                if (!$producto) {
                    throw ValidationException::withMessages([
                        "productos.$i.id_producto" => 'El producto seleccionado no está disponible.',
                    ]);
                }
                if ($producto->stock < $fila['cantidad']) {
                    throw ValidationException::withMessages([
                        "productos.$i.cantidad" => "Stock insuficiente de {$producto->nombre}. Stock actual: {$producto->stock}",
                    ]);
                }

                // El precio sale de la base de datos, no del formulario
                $detalles[] = [
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $fila['cantidad'],
                    'precio_unitario' => $producto->precio_venta,
                    'subtotal' => round($producto->precio_venta * $fila['cantidad'], 2),
                ];
            }

            $venta = Venta::create([
                'id_cliente' => $validated['id_cliente'],
                'id_usuario' => Auth::id(),
                'tipo_comprobante' => $validated['tipo_comprobante'],
                'total' => array_sum(array_column($detalles, 'subtotal')),
            ]);
            $venta->detalles()->createMany($detalles);

            foreach ($detalles as $detalle) {
                $productos[$detalle['id_producto']]->decrement('stock', $detalle['cantidad']);

                MovimientoStock::create([
                    'id_producto' => $detalle['id_producto'],
                    'tipo_movimiento' => 'SALIDA',
                    'cantidad' => $detalle['cantidad'],
                    'motivo' => "Venta #{$venta->id_venta}",
                ]);
            }
        });

        return redirect()->route('ventas.index')->with('success', 'Venta registrada exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(Venta $venta)
    {
        $venta->load(['cliente', 'usuario', 'detalles.producto']);
        return view('ventas.show', compact('venta'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Venta $venta)
    {
        // Incluye al cliente de la venta aunque ahora esté inactivo
        $clientes = Cliente::where('estado', 'ACTIVO')
            ->orWhere('id_cliente', $venta->id_cliente)
            ->get();
        return view('ventas.edit', compact('venta', 'clientes'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Venta $venta)
    {
        $validated = $request->validate([
            'id_cliente' => 'required|exists:clientes,id_cliente',
            'tipo_comprobante' => 'required|in:BOLETA,FACTURA',
            'total' => 'required|numeric|min:0',
        ]);

        // Si la venta tiene productos, su total es la suma de ellos y no se edita a mano
        if ($venta->detalles()->exists()) {
            unset($validated['total']);
        }

        $venta->update($validated);

        return redirect()->route('ventas.index')->with('success', 'Venta actualizada exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Venta $venta)
    {
        DB::transaction(function () use ($venta) {
            // Bloquea la venta para que no se devuelva el stock dos veces
            $venta = Venta::lockForUpdate()->findOrFail($venta->id_venta);

            foreach ($venta->detalles()->orderBy('id_producto')->get() as $detalle) {
                Producto::where('id_producto', $detalle->id_producto)->increment('stock', $detalle->cantidad);

                MovimientoStock::create([
                    'id_producto' => $detalle->id_producto,
                    'tipo_movimiento' => 'ENTRADA',
                    'cantidad' => $detalle->cantidad,
                    'motivo' => "Venta #{$venta->id_venta} eliminada",
                ]);
            }

            $venta->detalles()->delete();
            $venta->delete();
        });

        return redirect()->route('ventas.index')->with('success', 'Venta eliminada exitosamente');
    }

    /**
     * Generar PDF de la factura
     */
    public function generarPDF(Venta $venta)
    {
        $venta->load(['cliente', 'usuario', 'detalles.producto']);
        
        $pdf = Pdf::loadView('ventas.factura_pdf', compact('venta'));
        
        return $pdf->download('factura_' . str_pad($venta->id_venta, 8, '0', STR_PAD_LEFT) . '.pdf');
    }

    /**
     * Mostrar ticket de venta para imprimir
     */
    public function ticket(Venta $venta)
    {
        $venta->load(['cliente', 'usuario', 'detalles.producto']);
        
        return view('ventas.ticket', compact('venta'));
    }

    /**
     * Exportar ventas a Excel
     */
    public function exportarExcel(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio');
        $fecha_fin = $request->input('fecha_fin');
        
        $export = new VentasExport($fecha_inicio, $fecha_fin);
        $data = $export->toArray();
        
        $nombreArchivo = 'ventas_' . date('Y-m-d_H-i-s') . '.csv';
        
        $response = new StreamedResponse(function() use ($data) {
            $handle = fopen('php://output', 'w');
            
            // BOM para UTF-8
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            
            foreach ($data as $row) {
                fputcsv($handle, $row, ';');
            }
            
            fclose($handle);
        });
        
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"');
        
        return $response;
    }
}
