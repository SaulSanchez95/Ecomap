
@extends('ecomap.layout')

@section('title', 'Reporte de campañas - EcoMap')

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
        display: flex;
        flex-wrap: wrap;
        gap: 35px;
        background: white;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .reporte-resumen strong {
        display: block;
        color: #237a43;
        font-size: 25px;
        margin-top: 5px;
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
        min-width: 1050px;
    }

    .tabla-reporte th,
    .tabla-reporte td {
        padding: 13px;
        border-bottom: 1px solid #eee;
        text-align: left;
        font-size: 14px;
        vertical-align: top;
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

    .lista-materiales {
        margin: 0;
        padding-left: 18px;
    }

    .lista-materiales li {
        margin-bottom: 5px;
    }

    .estado-campania {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        background: #eaf4ed;
        color: #237a43;
        font-weight: bold;
        font-size: 12px;
    }

    .filtros-subtitulo {
        width: 100%;
        color: #237a43;
        margin: 5px 0;
        font-size: 16px;
    }
</style>

<div class="reporte-panel">

    <h1>Reporte de campañas</h1>

    <p class="reporte-descripcion">
        Consulta las campañas registradas en los centros de acopio,
        sus periodos de realización y los materiales que tienen previstos solicitar.
    </p>

    {{-- Filtros del reporte --}}
    <form method="GET"
          action="{{ route('admin.reportes.campanias') }}"
          class="filtros-reporte">

        <h3 class="filtros-subtitulo">Fecha de inicio de la campaña</h3>

        <div class="filtro-grupo">
            <label for="fecha_inicio_desde">Fecha inicial</label>

            <input type="date"
                   name="fecha_inicio_desde"
                   id="fecha_inicio_desde"
                   value="{{ $filtros['fecha_inicio_desde'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="fecha_inicio_hasta">Fecha final</label>

            <input type="date"
                   name="fecha_inicio_hasta"
                   id="fecha_inicio_hasta"
                   value="{{ $filtros['fecha_inicio_hasta'] ?? '' }}">
        </div>

        <h3 class="filtros-subtitulo">Fecha de finalización de la campaña</h3>

        <div class="filtro-grupo">
            <label for="fecha_fin_desde">Fecha inicial</label>

            <input type="date"
                   name="fecha_fin_desde"
                   id="fecha_fin_desde"
                   value="{{ $filtros['fecha_fin_desde'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="fecha_fin_hasta">Fecha final</label>

            <input type="date"
                   name="fecha_fin_hasta"
                   id="fecha_fin_hasta"
                   value="{{ $filtros['fecha_fin_hasta'] ?? '' }}">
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
            <label for="estado">Estado</label>

            <select name="estado" id="estado">
                <option value="">Todos los estados</option>

                <option value="borrador"
                    @selected(($filtros['estado'] ?? '') === 'borrador')>
                    Borrador
                </option>
            </select>
        </div>

        <button type="submit" class="btn-reporte btn-filtrar">
            Aplicar filtros
        </button>

        <a href="{{ route('admin.reportes.campanias') }}"
           class="btn-reporte btn-limpiar">
            Limpiar
        </a>

        <a href="{{ route('admin.reportes.campanias.pdf', request()->query()) }}"
           class="btn-reporte btn-pdf">
            Descargar PDF
        </a>

    </form>

    {{-- Resumen de campañas --}}
    <div class="reporte-resumen">

        <div>
            Total de campañas encontradas:
            <strong>{{ $total }}</strong>
        </div>

        <div>
            Materiales diferentes solicitados:
            <strong>{{ $totalMaterialesDiferentes }}</strong>
        </div>

    </div>

    {{-- Historial de campañas --}}
    <h2 class="resumen-titulo">Historial de campañas</h2>

    <div class="tabla-contenedor">

        <table class="tabla-reporte">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Centro de acopio</th>
                    <th>Título</th>
                    <th>Descripción</th>
                    <th>Fecha de inicio</th>
                    <th>Fecha de finalización</th>
                    <th>Materiales y cantidades solicitadas</th>
                    <th>Estado</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($campanias as $campania)

                    <tr>
                        <td>{{ $campania->id }}</td>

                        <td>{{ $campania->centro }}</td>

                        <td>{{ $campania->titulo }}</td>

                        <td>
                            {{ $campania->descripcion ?: 'Sin descripción' }}
                        </td>

                        <td>
                            {{ $campania->fecha_inicio
                                ? \Carbon\Carbon::parse($campania->fecha_inicio)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>

                        <td>
                            {{ $campania->fecha_fin
                                ? \Carbon\Carbon::parse($campania->fecha_fin)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>

                        <td>
                            @if ($campania->materiales->isNotEmpty())

                                <ul class="lista-materiales">

                                    @foreach ($campania->materiales as $material)

                                        <li>
                                            <strong>{{ $material->material }}</strong>:

                                            <span class="cantidad">
                                                {{ $material->cantidad_solicitada !== null
                                                    ? number_format((float) $material->cantidad_solicitada, 3) . ' ' . $material->unidad_medida
                                                    : 'Cantidad no especificada' }}
                                            </span>
                                        </li>

                                    @endforeach

                                </ul>

                            @else
                                Sin materiales registrados
                            @endif
                        </td>

                        <td>
                            <span class="estado-campania">
                                {{ ucfirst($campania->estado) }}
                            </span>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="8" class="sin-registros">
                            No se encontraron campañas con los filtros seleccionados.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="paginacion">
        {{ $campanias->links() }}
    </div>

    <div style="margin-top:25px;">
        <a href="{{ route('admin.dashboard') }}"
           class="btn-reporte btn-limpiar">
            Regresar al panel administrativo
        </a>
    </div>

</div>

@endsection