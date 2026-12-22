@extends('layouts.admin')

@section('title', 'Nueva Venta')
@section('page_title', 'Nueva Venta')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ventas.index') }}">Ventas</a></li>
    <li class="breadcrumb-item active">Crear</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-10 offset-md-1">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Registrar Nueva Venta</h3>
            </div>
            <form action="{{ route('ventas.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_cliente">Cliente</label>
                                <select class="form-control @error('id_cliente') is-invalid @enderror" id="id_cliente" name="id_cliente" required>
                                    <option value="">Selecciona un cliente</option>
                                    @foreach($clientes as $cliente)
                                        <option value="{{ $cliente->id_cliente }}" {{ old('id_cliente') == $cliente->id_cliente ? 'selected' : '' }}>
                                            {{ $cliente->nombre }} - {{ $cliente->numero_documento }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_cliente')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tipo_comprobante">Tipo Comprobante</label>
                                <select class="form-control @error('tipo_comprobante') is-invalid @enderror" id="tipo_comprobante" name="tipo_comprobante" required>
                                    <option value="">Selecciona tipo</option>
                                    <option value="BOLETA" {{ old('tipo_comprobante') == 'BOLETA' ? 'selected' : '' }}>BOLETA</option>
                                    <option value="FACTURA" {{ old('tipo_comprobante') == 'FACTURA' ? 'selected' : '' }}>FACTURA</option>
                                </select>
                                @error('tipo_comprobante')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <label>Productos</label>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th style="width: 120px;">Cantidad</th>
                                <th style="width: 130px;" class="text-right">Subtotal</th>
                                <th style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="filas">
                            @foreach(old('productos', [['cantidad' => 1]]) as $i => $fila)
                                @include('ventas._fila_producto', ['i' => $i, 'fila' => $fila])
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-right">Total</th>
                                <th class="text-right">S/ <span id="total">0.00</span></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                    <button type="button" class="btn btn-success btn-sm" id="agregar">
                        <i class="fas fa-plus"></i> Agregar producto
                    </button>

                    <template id="plantilla-fila">
                        @include('ventas._fila_producto', ['i' => '__i__', 'fila' => ['cantidad' => 1]])
                    </template>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Registrar Venta
                    </button>
                    <a href="{{ route('ventas.index') }}" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('extra_js')
<script>
    (function () {
        const filas = document.getElementById('filas');
        const plantilla = document.getElementById('plantilla-fila').innerHTML;
        let siguiente = {{ count(old('productos', [[]])) }} + 1000;

        // Solo muestra el total; el servidor lo vuelve a calcular al guardar
        function calcular() {
            let total = 0;
            filas.querySelectorAll('tr').forEach(function (fila) {
                const opcion = fila.querySelector('select').selectedOptions[0];
                const subtotal = (opcion.dataset.precio || 0) * (fila.querySelector('input').value || 0);
                fila.querySelector('.subtotal').textContent = subtotal.toFixed(2);
                total += subtotal;
            });
            document.getElementById('total').textContent = total.toFixed(2);
        }

        document.getElementById('agregar').addEventListener('click', function () {
            filas.insertAdjacentHTML('beforeend', plantilla.replaceAll('__i__', siguiente++));
            calcular();
        });
        filas.addEventListener('click', function (e) {
            if (e.target.closest('.quitar') && filas.children.length > 1) {
                e.target.closest('tr').remove();
                calcular();
            }
        });
        filas.addEventListener('input', calcular);
        calcular();
    })();
</script>
@endsection
