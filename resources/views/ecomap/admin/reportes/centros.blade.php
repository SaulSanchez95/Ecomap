
@extends('ecomap.layout')

@section('title', 'Reporte de centros - EcoMap')

@section('content')

<style>
    .reporte-panel {
        max-width: 1250px;
        margin: 40px auto;
        padding: 25px;
    }

    .reporte-panel h1 {
        color: #237a43;
        margin-bottom: 10px;
    }

    .reporte-descripcion {
        color: #666;
        margin-bottom: 25px;
    }

    .filtros-reporte {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: 15px;
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        margin-bottom: 25px;
    }

    .filtro-grupo {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 200px;
    }

    .filtro-grupo label {
        font-weight: bold;
        color: #444;
    }

    .filtro-grupo select {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 7px;
    }

    .btn-reporte {
        display: inline-block;
        padding: 11px 18px;
        border: none;
        border-radius: 7px;
        text-decoration: none;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-filtrar {
        background: #237a43;
        color: white;
    }

    .btn-pdf {
        background: #a52a2a;
        color: white;
    }

    .btn-limpiar {
        background: #e5e5e5;
        color: #333;
    }

    .reporte-resumen {
        background: white;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .reporte-resumen strong {
        color: #237a43;
        font-size: 25px;
    }

    .tabla-contenedor {
        overflow-x: auto;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .tabla-reporte {
        width: 100%;
        border-collapse: collapse;
        min-width: 1000px;
    }

    .tabla-reporte th,
    .tabla-reporte td {
        padding: 13px;
        border-bottom: 1px solid #eee;
        text-align: left;
        font-size: 14px;
    }

    .tabla-reporte th {
        background: #237a43;
        color: white;
    }

    .estado {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
    }

    .pendiente {
        background: #fff0c2;
        color: #856404;
    }

    .validado {
        background: #d4edda;
        color: #155724;
    }

    .rechazado {
        background: #f8d7da;
        color: #721c24;
    }

    .sin-registros {
        text-align: center;
        padding: 30px;
        color: #777;
    }

    .paginacion {
        margin-top: 20px;
    }
</style>

<div class="reporte-panel">

    <h1>Reporte de centros de acopio</h1>

    <p class="reporte-descripcion">
        Consulta los centros registrados en EcoMap y revisa
        su estado de validación y situación actual.
    </p>

    <form method="GET"
          action="{{ route('admin.reportes.centros') }}"
          class="filtros-reporte">

        <div class="filtro-grupo">
            <label for="estado_validacion">
                Estado de validación
            </label>

            <select name="estado_validacion" id="estado_validacion">
                <option value="">Todos</option>

                <option value="pendiente"
                    @selected(($filtros['estado_validacion'] ?? '') === 'pendiente')>
                    Pendiente
                </option>

                <option value="validado"
                    @selected(($filtros['estado_validacion'] ?? '') === 'validado')>
                    Validado
                </option>

                <option value="rechazado"
                    @selected(($filtros['estado_validacion'] ?? '') === 'rechazado')>
                    Rechazado
                </option>
            </select>
        </div>

        <div class="filtro-grupo">
            <label for="situacion">
                Situación del centro
            </label>

            <select name="situacion" id="situacion">
                <option value="">Todas</option>

                <option value="activo"
                    @selected(($filtros['situacion'] ?? '') === 'activo')>
                    Activo
                </option>

                <option value="inactivo"
                    @selected(($filtros['situacion'] ?? '') === 'inactivo')>
                    Inactivo
                </option>

                <option value="baja"
                    @selected(($filtros['situacion'] ?? '') === 'baja')>
                    Dado de baja
                </option>
            </select>
        </div>

        <button type="submit" class="btn-reporte btn-filtrar">
            Aplicar filtros
        </button>

        <a href="{{ route('admin.reportes.centros') }}"
           class="btn-reporte btn-limpiar">
            Limpiar
        </a>

        <a href="{{ route('admin.reportes.centros.pdf', request()->query()) }}"
           class="btn-reporte btn-pdf">
            Descargar PDF
        </a>

    </form>

    <div class="reporte-resumen">
        Total de centros encontrados:
        <strong>{{ $total }}</strong>
    </div>

    <div class="tabla-contenedor">

        <table class="tabla-reporte">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Centro</th>
                    <th>Encargado</th>
                    <th>Ubicación</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Validación</th>
                    <th>Situación</th>
                    <th>Fecha de registro</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($centros as $centro)

                    <tr>
                        <td>{{ $centro->id }}</td>

                        <td>{{ $centro->nombre }}</td>

                        <td>
                            {{ $centro->nombre_encargado ?? 'Sin encargado' }}
                        </td>

                        <td>
                            {{ $centro->direccion }},
                            {{ $centro->colonia ? $centro->colonia . ', ' : '' }}
                            {{ $centro->municipio }},
                            {{ $centro->estado }}
                        </td>

                        <td>{{ $centro->telefono ?? 'No registrado' }}</td>

                        <td>{{ $centro->correo ?? 'No registrado' }}</td>

                        <td>
                            <span class="estado {{ $centro->estado_validacion }}">
                                {{ ucfirst($centro->estado_validacion) }}
                            </span>
                        </td>

                        <td>
                            @if ($centro->deleted_at || $centro->fecha_baja)
                                Dado de baja
                            @elseif ($centro->activo)
                                Activo
                            @else
                                Inactivo
                            @endif
                        </td>

                        <td>
                            {{ $centro->created_at
                                ? \Carbon\Carbon::parse($centro->created_at)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="9" class="sin-registros">
                            No se encontraron centros con los filtros seleccionados.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="paginacion">
        {{ $centros->links() }}
    </div>

    <div style="margin-top:25px;">
        <a href="{{ route('admin.dashboard') }}"
           class="btn-reporte btn-limpiar">
            Regresar al panel administrativo
        </a>
    </div>

</div>

@endsection
