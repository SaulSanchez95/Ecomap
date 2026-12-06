
@extends('ecomap.layout')

@section('title', 'Reporte de solicitudes de acopio - EcoMap')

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

    .seccion-detalle {
        margin-top: 35px;
    }

    .lista-materiales {
        margin: 0;
        padding-left: 18px;
    }

    .lista-materiales li {
        margin-bottom: 5px;
    }

    .estado-solicitud {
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

    <h1>Reporte de solicitudes de acopio</h1>

    <p class="reporte-descripcion">
        Consulta las solicitudes informativas registradas por los ciudadanos,
        los centros seleccionados y los materiales que tienen previsto entregar.
    </p>

    {{-- Filtros del reporte --}}
    <form method="GET"
          action="{{ route('admin.reportes.solicitudes') }}"
          class="filtros-reporte">

        <h3 class="filtros-subtitulo">Fecha de registro de la solicitud</h3>

        <div class="filtro-grupo">
            <label for="fecha_registro_inicio">Fecha inicial</label>

            <input type="date"
                   name="fecha_registro_inicio"
                   id="fecha_registro_inicio"
                   value="{{ $filtros['fecha_registro_inicio'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="fecha_registro_fin">Fecha final</label>

            <input type="date"
                   name="fecha_registro_fin"
                   id="fecha_registro_fin"
                   value="{{ $filtros['fecha_registro_fin'] ?? '' }}">
        </div>

        <h3 class="filtros-subtitulo">Fecha estimada de entrega</h3>

        <div class="filtro-grupo">
            <label for="fecha_entrega_inicio">Fecha inicial</label>

            <input type="date"
                   name="fecha_entrega_inicio"
                   id="fecha_entrega_inicio"
                   value="{{ $filtros['fecha_entrega_inicio'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="fecha_entrega_fin">Fecha final</label>

            <input type="date"
                   name="fecha_entrega_fin"
                   id="fecha_entrega_fin"
                   value="{{ $filtros['fecha_entrega_fin'] ?? '' }}">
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

                <option value="notificada"
                    @selected(($filtros['estado'] ?? '') === 'notificada')>
                    Notificada
                </option>
            </select>
        </div>

        <button type="submit" class="btn-reporte btn-filtrar">
            Aplicar filtros
        </button>

        <a href="{{ route('admin.reportes.solicitudes') }}"
           class="btn-reporte btn-limpiar">
            Limpiar
        </a>

        <a href="{{ route('admin.reportes.solicitudes.pdf', request()->query()) }}"
           class="btn-reporte btn-pdf">
            Descargar PDF
        </a>

    </form>

    {{-- Total de solicitudes --}}
    <div class="reporte-resumen">
        Total de solicitudes encontradas:
        <strong>{{ $total }}</strong>
    </div>

    {{-- Historial de solicitudes --}}
    <h2 class="resumen-titulo">Historial de solicitudes</h2>

    <div class="tabla-contenedor">

        <table class="tabla-reporte">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ciudadano</th>
                    <th>Centro de acopio</th>
                    <th>Fecha de registro</th>
                    <th>Entrega estimada</th>
                    <th>Materiales y cantidades estimadas</th>
                    <th>Comentarios</th>
                    <th>Estado</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($solicitudes as $solicitud)

                    <tr>
                        <td>{{ $solicitud->id }}</td>

                        <td>
                            {{ $solicitud->ciudadano ?? 'Usuario no disponible' }}
                        </td>

                        <td>{{ $solicitud->centro }}</td>

                        <td>
                            {{ $solicitud->created_at
                                ? \Carbon\Carbon::parse($solicitud->created_at)->format('d/m/Y H:i')
                                : 'Sin fecha' }}
                        </td>

                        <td>
                            {{ $solicitud->fecha_entrega_estimada
                                ? \Carbon\Carbon::parse($solicitud->fecha_entrega_estimada)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>

                        <td>
                            @if ($solicitud->materiales->isNotEmpty())

                                <ul class="lista-materiales">

                                    @foreach ($solicitud->materiales as $material)

                                        <li>
                                            <strong>{{ $material->material }}</strong>:
                                            <span class="cantidad">
                                                {{ number_format((float) $material->cantidad_estimada, 3) }}
                                                {{ $material->unidad_medida }}
                                            </span>
                                        </li>

                                    @endforeach

                                </ul>

                            @else
                                Sin materiales registrados
                            @endif
                        </td>

                        <td>
                            {{ $solicitud->comentarios ?: 'Sin comentarios' }}
                        </td>

                        <td>
                            <span class="estado-solicitud">
                                {{ ucfirst($solicitud->estado) }}
                            </span>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="8" class="sin-registros">
                            No se encontraron solicitudes con los filtros seleccionados.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="paginacion">
        {{ $solicitudes->links() }}
    </div>

    <div style="margin-top:25px;">
        <a href="{{ route('admin.dashboard') }}"
           class="btn-reporte btn-limpiar">
            Regresar al panel administrativo
        </a>
    </div>

</div>

@endsection