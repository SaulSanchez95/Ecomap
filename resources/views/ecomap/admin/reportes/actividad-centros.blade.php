
@extends('ecomap.layout')

@section('title', 'Reporte de actividad de centros - EcoMap')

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
        min-width: 190px;
    }

    .filtro-grupo label {
        font-weight: bold;
        color: #444;
    }

    .filtro-grupo select,
    .filtro-grupo input {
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
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 18px;
        margin-bottom: 25px;
    }

    .resumen-tarjeta {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .resumen-tarjeta p {
        color: #555;
        margin: 0 0 10px;
    }

    .resumen-tarjeta strong {
        color: #237a43;
        font-size: 25px;
    }

    .resumen-titulo {
        color: #237a43;
        margin-top: 30px;
        margin-bottom: 15px;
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
        min-width: 850px;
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

    .sin-registros {
        text-align: center;
        padding: 30px;
        color: #777;
    }

    .paginacion {
        margin-top: 20px;
    }

    .cantidad {
        font-weight: bold;
        color: #237a43;
    }

    .seccion-detalle {
        margin-top: 35px;
    }
</style>

<div class="reporte-panel">

    <h1>Reporte de actividad de centros</h1>

    <p class="reporte-descripcion">
        Consulta la actividad registrada por los centros de acopio,
        las recepciones realizadas y los materiales que han recibido.
        La información se obtiene de los registros diarios de acopio.
    </p>

    {{-- Filtros del reporte --}}
    <form method="GET"
          action="{{ route('admin.reportes.actividad-centros') }}"
          class="filtros-reporte">

        <div class="filtro-grupo">
            <label for="fecha_inicio">Fecha inicial</label>

            <input type="date"
                   name="fecha_inicio"
                   id="fecha_inicio"
                   value="{{ $filtros['fecha_inicio'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="fecha_fin">Fecha final</label>

            <input type="date"
                   name="fecha_fin"
                   id="fecha_fin"
                   value="{{ $filtros['fecha_fin'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="centro_id">Centro de acopio</label>

            <select name="centro_id" id="centro_id">
                <option value="">Todos los centros</option>

                @foreach ($centros as $centro)
                    <option value="{{ $centro->id }}"
                        @selected((string) ($filtros['centro_id'] ?? '') === (string) $centro->id)>
                        {{ $centro->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filtro-grupo">
            <label for="material_id">Material</label>

            <select name="material_id" id="material_id">
                <option value="">Todos los materiales</option>

                @foreach ($materiales as $material)
                    <option value="{{ $material->id }}"
                        @selected((string) ($filtros['material_id'] ?? '') === (string) $material->id)>
                        {{ $material->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn-reporte btn-filtrar">
            Aplicar filtros
        </button>

        <a href="{{ route('admin.reportes.actividad-centros') }}"
           class="btn-reporte btn-limpiar">
            Limpiar
        </a>

        <a href="{{ route('admin.reportes.actividad-centros.pdf', request()->query()) }}"
           class="btn-reporte btn-pdf">
            Descargar PDF
        </a>

    </form>

    {{-- Indicadores generales --}}
    <div class="reporte-resumen">

        <div class="resumen-tarjeta">
            <p>Total de recepciones registradas</p>
            <strong>{{ $totalRecepciones }}</strong>
        </div>

        <div class="resumen-tarjeta">
            <p>Centros con actividad</p>
            <strong>{{ $totalCentrosConActividad }}</strong>
        </div>

        <div class="resumen-tarjeta">
            <p>Materiales diferentes recibidos</p>
            <strong>{{ $totalMaterialesDiferentes }}</strong>
        </div>

    </div>

    {{-- Resumen de actividad por centro --}}
    <h2 class="resumen-titulo">Actividad por centro de acopio</h2>

    <div class="tabla-contenedor">

        <table class="tabla-reporte">

            <thead>
                <tr>
                    <th>Centro de acopio</th>
                    <th>Total de recepciones</th>
                    <th>Materiales diferentes recibidos</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($resumenCentros as $item)

                    <tr>
                        <td>{{ $item->centro }}</td>
                        <td>{{ $item->total_recepciones }}</td>
                        <td>{{ $item->materiales_diferentes }}</td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="3" class="sin-registros">
                            No existe actividad de centros para los filtros seleccionados.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Resumen de cantidades por material --}}
    <h2 class="resumen-titulo">Cantidades recibidas por material</h2>

    <div class="tabla-contenedor">

        <table class="tabla-reporte">

            <thead>
                <tr>
                    <th>Material</th>
                    <th>Unidad de medida</th>
                    <th>Cantidad total recibida</th>
                    <th>Número de recepciones</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($resumenMateriales as $item)

                    <tr>
                        <td>{{ $item->material }}</td>

                        <td>{{ $item->unidad_medida }}</td>

                        <td class="cantidad">
                            {{ number_format((float) $item->cantidad_total, 3) }}
                            {{ $item->unidad_medida }}
                        </td>

                        <td>{{ $item->total_recepciones }}</td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="4" class="sin-registros">
                            No existen materiales recibidos para los filtros seleccionados.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Historial detallado --}}
    <div class="seccion-detalle">

        <h2 class="resumen-titulo">Historial de actividad</h2>

        <div class="tabla-contenedor">

            <table class="tabla-reporte">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Centro de acopio</th>
                        <th>Material</th>
                        <th>Cantidad recibida</th>
                        <th>Registrado por</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($registros as $registro)

                        <tr>
                            <td>{{ $registro->id }}</td>

                            <td>
                                {{ \Carbon\Carbon::parse($registro->fecha)->format('d/m/Y') }}
                            </td>

                            <td>{{ $registro->centro }}</td>

                            <td>{{ $registro->material }}</td>

                            <td class="cantidad">
                                {{ number_format((float) $registro->cantidad_recibida, 3) }}
                                {{ $registro->unidad_medida }}
                            </td>

                            <td>
                                {{ $registro->usuario_registra ?? 'Usuario no disponible' }}
                            </td>

                            <td>
                                {{ $registro->observaciones ?: 'Sin observaciones' }}
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="sin-registros">
                                No se encontraron registros de actividad con los filtros seleccionados.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="paginacion">
            {{ $registros->links() }}
        </div>

    </div>

    <div style="margin-top:25px;">
        <a href="{{ route('admin.dashboard') }}"
           class="btn-reporte btn-limpiar">
            Regresar al panel administrativo
        </a>
    </div>

</div>

@endsection