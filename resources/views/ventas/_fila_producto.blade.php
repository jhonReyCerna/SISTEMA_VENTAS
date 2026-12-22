<tr>
    <td>
        <select class="form-control" name="productos[{{ $i }}][id_producto]" aria-label="Producto" required>
            <option value="">Selecciona un producto</option>
            @foreach($productos as $producto)
                <option value="{{ $producto->id_producto }}" data-precio="{{ $producto->precio_venta }}" {{ ($fila['id_producto'] ?? null) == $producto->id_producto ? 'selected' : '' }}>
                    {{ $producto->nombre }} - S/ {{ $producto->precio_venta }} (stock: {{ $producto->stock }})
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="number" class="form-control" name="productos[{{ $i }}][cantidad]" value="{{ $fila['cantidad'] ?? 1 }}" min="1" step="1" aria-label="Cantidad" required>
    </td>
    <td class="text-right align-middle">S/ <span class="subtotal">0.00</span></td>
    <td>
        <button type="button" class="btn btn-danger btn-sm quitar" title="Quitar">
            <i class="fas fa-trash"></i>
        </button>
    </td>
</tr>
