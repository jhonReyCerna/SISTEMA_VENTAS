@extends('layouts.admin')

@section('title', 'Editar Venta')
@section('page_title', 'Editar Venta')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ventas.index') }}">Ventas</a></li>
    <li class="breadcrumb-item active">Editar</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-10 offset-md-1">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Editar Venta #{{ $venta->id_venta }}</h3>
            </div>
            <form action="{{ route('ventas.update', $venta->id_venta) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_cliente">Cliente</label>
                                <select class="form-control @error('id_cliente') is-invalid @enderror" id="id_cliente" name="id_cliente" required>
                                    <option value="">Selecciona un cliente</option>
                                    @foreach($clientes as $cliente)
                                        <option value="{{ $cliente->id_cliente }}" {{ old('id_cliente', $venta->id_cliente) == $cliente->id_cliente ? 'selected' : '' }}>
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
                                    <option value="BOLETA" {{ old('tipo_comprobante', $venta->tipo_comprobante) == 'BOLETA' ? 'selected' : '' }}>BOLETA</option>
                                    <option value="FACTURA" {{ old('tipo_comprobante', $venta->tipo_comprobante) == 'FACTURA' ? 'selected' : '' }}>FACTURA</option>
                                </select>
                                @error('tipo_comprobante')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="total">Total (S/)</label>
                        <input type="number" step="0.01" class="form-control @error('total') is-invalid @enderror" id="total" name="total" value="{{ old('total', $venta->total) }}" required {{ $venta->detalles->isNotEmpty() ? 'readonly' : '' }}>
                        @if($venta->detalles->isNotEmpty())
                            <small class="form-text text-muted">El total es la suma de los productos de la venta.</small>
                        @endif
                        @error('total')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar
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
