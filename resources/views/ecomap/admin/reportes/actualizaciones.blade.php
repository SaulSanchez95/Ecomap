
@extends('ecomap.layout')

@section('title', 'Historial de actualizaciones - EcoMap')

@section('content')

<style>
    .reporte-panel {
        max-width: 1300px;
        margin: 40px auto;
        padding: 25px;
    }

    .reporte-panel h1 {
        color: #237a43;
        margin-bottom: 10px;
    }

    .descripcion {
        color: #666;
        margin-bottom: 25px;
    }

    .filtros {
        display: flex;
        flex-wrap: wrap;
        align-items: end;
        gap: 15px;
        padding: 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,.08);
        margin-bottom: 25px;
    }

    .filtro-grupo {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 180px;
    }

    .filtro-grupo label {
        font-weight: bold;
        color: #444;
    }

    .filtro-grupo input,
    .filtro-grupo select {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 7px;
    }

    .btn-reporte {
        display: inline-block;
        padding: 11px 17px;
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

    .resumen {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 18px;
        margin-bottom: 25px;
    }

    .tarjeta {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,.08);
    }

    .tarjeta p {
        color: #555;
        margin: 0 0 10px;
    }

    .tarjeta strong {
        font-size: 25px;
        color: #237a43;
    }

    .titulo-seccion {
        color: #237a43;
        margin: 30px 0 15px;
    }

    .tabla-contenedor {
        overflow-x: auto;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,.08);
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
        vertical-align: top;
        font-size: 14px;
    }

    .tabla-reporte th {
        background: #237a43;
        color: white;
    }

    .sin-registros {
        text-align: center;
        padding: 25px;
        color: #777;
    }

    .estado {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        white-space: nowrap;
    }

    .estado-pendiente {
        background: #fff3cd;
        color: #856404;
    }

    .estado-aprobada {
        background: #d4edda;
        color: #155724;
    }

    .estado-rechazada {
        background: #f8d7da;
        color: #721c24;
    }

    .datos-propuestos {
        min-width: 230px;
        line-height: 1.6;
    }

    .datos-propuestos p {
        margin: 3px 0;
    }

    .materiales-lista {
        margin: 5px 0 0;
        padding-left: 18px;
    }

    .observaciones {
        min-width: 180px;
        white-space: normal;
    }

    .paginacion {
        margin-top: 20px;
    }

    .nota-reporte {
        margin-top: 20px;
        padding: 15px;
        background: #f2f7f3;
        border-left: 4px solid #237a43;
        color: #555;
        border-radius: 5px;
    }
</style>

<div class="reporte-panel">

    <h1>Historial de actualizaciones de centros</h1>

    <p class="descripcion">
        Consulta las solicitudes de modificación realizadas por los encargados
        de los centros de acopio, incluyendo su estado, revisión administrativa
        y los datos que fueron propuestos.
    </p>

    {{-- Filtros --}}
    <form method="GET"
          action="{{ route('admin.reportes.actualizaciones') }}"
          class="filtros">

        <div class="filtro-grupo">
            <label for="fecha_inicio">Fecha inicial de solicitud</label>

            <input type="date"
                   name="fecha_inicio"
                   id="fecha_inicio"
                   value="{{ $filtros['fecha_inicio'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="fecha_fin">Fecha final de solicitud</label>

            <input type="date"
                   name="fecha_fin"
                   id="fecha_fin"
                   value="{{ $filtros['fecha_fin'] ?? '' }}">
        </div>

        <div class="filtro-grupo">
            <label for="estado">Estado de solicitud</label>

            <select name="estado" id="estado">
                <option value="">Todos los estados</option>

                <option value="pendiente"
                    @selected(($filtros['estado'] ?? '') === 'pendiente')>
                    Pendiente
                </option>

                <option value="aprobada"
                    @selected(($filtros['estado'] ?? '') === 'aprobada')>
                    Aprobada
                </option>

                <option value="rechazada"
                    @selected(($filtros['estado'] ?? '') === 'rechazada')>
                    Rechazada
                </option>
            </select>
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
            <label for="solicitante_id">Solicitante</label>

            <select name="solicitante_id" id="solicitante_id">
                <option value="">Todos los solicitantes</option>

                @foreach ($solicitantes as $solicitante)
                    <option value="{{ $solicitante->id }}"
                        @selected((string) ($filtros['solicitante_id'] ?? '') === (string) $solicitante->id)>
                        {{ $solicitante->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn-reporte btn-filtrar">
            Aplicar filtros
        </button>

        <a href="{{ route('admin.reportes.actualizaciones') }}"
           class="btn-reporte btn-limpiar">
            Limpiar
        </a>

        <a href="{{ route('admin.reportes.actualizaciones.pdf', request()->query()) }}"
           class="btn-reporte btn-pdf">
            Descargar PDF
        </a>

    </form>

    {{-- Resumen general --}}
    <div class="resumen">

        <div class="tarjeta">
            <p>Total de solicitudes encontradas</p>
            <strong>{{ $total }}</strong>
        </div>

        @php
            $totalPendientes = $resumenEstados
                ->where('estado', 'pendiente')
                ->sum('total');

            $totalAprobadas = $resumenEstados
                ->where('estado', 'aprobada')
                ->sum('total');

            $totalRechazadas = $resumenEstados
                ->where('estado', 'rechazada')
                ->sum('total');
        @endphp

        <div class="tarjeta">
            <p>Solicitudes pendientes</p>
            <strong>{{ $totalPendientes }}</strong>
        </div>

        <div class="tarjeta">
            <p>Solicitudes aprobadas</p>
            <strong>{{ $totalAprobadas }}</strong>
        </div>

        <div class="tarjeta">
            <p>Solicitudes rechazadas</p>
            <strong>{{ $totalRechazadas }}</strong>
        </div>

    </div>

    {{-- Historial --}}
    <h2 class="titulo-seccion">Historial de solicitudes</h2>

    <div class="tabla-contenedor">

        <table class="tabla-reporte">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Centro de acopio</th>
                    <th>Solicitante</th>
                    <th>Fecha de solicitud</th>
                    <th>Estado</th>
                    <th>Revisor</th>
                    <th>Fecha de revisión</th>
                    <th>Observaciones administrativas</th>
                    <th>Datos propuestos</th>
                    <th>Materiales propuestos</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($solicitudes as $solicitud)

                    <tr>
                        <td>{{ $solicitud->id }}</td>

                        <td>{{ $solicitud->centro }}</td>

                        <td>
                            {{ $solicitud->solicitante ?? 'Usuario no disponible' }}
                        </td>

                        <td>
                            {{ $solicitud->created_at
                                ? \Carbon\Carbon::parse($solicitud->created_at)->format('d/m/Y H:i')
                                : 'No disponible' }}
                        </td>

                        <td>
                            @if ($solicitud->estado === 'pendiente')
                                <span class="estado estado-pendiente">
                                    Pendiente
                                </span>
                            @elseif ($solicitud->estado === 'aprobada')
                                <span class="estado estado-aprobada">
                                    Aprobada
                                </span>
                            @elseif ($solicitud->estado === 'rechazada')
                                <span class="estado estado-rechazada">
                                    Rechazada
                                </span>
                            @else
                                {{ $solicitud->estado }}
                            @endif
                        </td>

                        <td>
                            {{ $solicitud->revisor ?? 'Sin revisor registrado' }}
                        </td>

                        <td>
                            {{ $solicitud->fecha_revision
                                ? \Carbon\Carbon::parse($solicitud->fecha_revision)->format('d/m/Y H:i')
                                : 'Sin revisar' }}
                        </td>

                        <td class="observaciones">
                            {{ $solicitud->observaciones_admin ?: 'Sin observaciones' }}
                        </td>

                        <td class="datos-propuestos">

                            @php
                                $etiquetas = [
                                    'nombre' => 'Nombre',
                                    'descripcion' => 'Descripción',
                                    'direccion' => 'Dirección',
                                    'colonia' => 'Colonia',
                                    'municipio' => 'Municipio',
                                    'estado' => 'Estado',
                                    'codigo_postal' => 'Código postal',
                                    'telefono' => 'Teléfono',
                                    'correo' => 'Correo',
                                    'horario' => 'Horario',
                                    'latitud' => 'Latitud',
                                    'longitud' => 'Longitud',
                                ];
                            @endphp

                            @if (!empty($solicitud->datos_propuestos))

                                @foreach ($etiquetas as $campo => $etiqueta)

                                    @if (array_key_exists($campo, $solicitud->datos_propuestos))
                                        <p>
                                            <strong>{{ $etiqueta }}:</strong>

                                            {{ $solicitud->datos_propuestos[$campo] !== null &&
                                               $solicitud->datos_propuestos[$campo] !== ''
                                                ? $solicitud->datos_propuestos[$campo]
                                                : 'Sin valor' }}
                                        </p>
                                    @endif

                                @endforeach

                            @else

                                Sin datos propuestos.

                            @endif

                        </td>

                        <td>

                            @if ($solicitud->materiales_propuestos->isNotEmpty())

                                <ul class="materiales-lista">

                                    @foreach ($solicitud->materiales_propuestos as $material)

                                        <li>
                                            {{ $material->material }}
                                            ({{ $material->unidad_medida }})
                                        </li>

                                    @endforeach

                                </ul>

                            @else

                                Sin materiales propuestos.

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="10" class="sin-registros">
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

    <div class="nota-reporte">
        <strong>Nota:</strong>
        Este reporte conserva el historial de solicitudes de actualización.
        Los datos propuestos corresponden a la información enviada por el encargado.
        Los materiales mostrados son los asociados a cada propuesta y no representan
        necesariamente los materiales que actualmente acepta el centro.
    </div>

    <div style="margin-top:25px;">
        <a href="{{ route('admin.dashboard') }}"
           class="btn-reporte btn-limpiar">
            Regresar al panel administrativo
        </a>
    </div>

</div>

@endsection