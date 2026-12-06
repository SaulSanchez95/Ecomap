
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <title>Historial de actualizaciones - EcoMap</title>

    <style>
        @page {
            margin: 30px 25px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #333;
        }

        .encabezado {
            text-align: center;
            border-bottom: 3px solid #237a43;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .encabezado h1 {
            color: #237a43;
            font-size: 21px;
            margin: 0 0 6px;
        }

        .encabezado p {
            color: #666;
            margin: 4px 0;
        }

        .informacion {
            padding: 10px;
            margin-bottom: 15px;
            background: #f2f7f3;
            border-left: 4px solid #237a43;
        }

        .informacion p {
            margin: 4px 0;
        }

        h2 {
            color: #237a43;
            font-size: 13px;
            margin-top: 18px;
            margin-bottom: 9px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th {
            background: #237a43;
            color: white;
            padding: 7px 5px;
            text-align: left;
            font-size: 8px;
        }

        td {
            padding: 7px 5px;
            border-bottom: 1px solid #ddd;
            vertical-align: top;
            font-size: 8px;
        }

        tr:nth-child(even) {
            background: #f7f7f7;
        }

        .indicadores td {
            width: 25%;
            text-align: center;
            padding: 10px 5px;
            background: #f2f7f3;
            border: 1px solid #ddd;
        }

        .indicadores strong {
            display: block;
            color: #237a43;
            font-size: 16px;
            margin-top: 5px;
        }

        .estado {
            font-weight: bold;
        }

        .pendiente {
            color: #856404;
        }

        .aprobada {
            color: #155724;
        }

        .rechazada {
            color: #721c24;
        }

        .sin-registros {
            text-align: center;
            padding: 15px;
            color: #777;
        }

        .datos {
            line-height: 1.5;
        }

        .datos p {
            margin: 2px 0;
        }

        .pie {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #ccc;
            text-align: center;
            font-size: 8px;
            color: #777;
        }
    </style>

</head>

<body>

    <div class="encabezado">

        <h1>EcoMap</h1>

        <p><strong>Historial de actualizaciones de centros de acopio</strong></p>

        <p>Registro histórico de solicitudes y revisiones administrativas</p>

    </div>

    {{-- Información de filtros --}}
    <div class="informacion">

        <p>
            <strong>Fecha de generación:</strong>
            {{ $fechaGeneracion->format('d/m/Y H:i:s') }}
        </p>

        <p>
            <strong>Periodo de solicitudes:</strong>

            {{ !empty($filtros['fecha_inicio'])
                ? \Carbon\Carbon::parse($filtros['fecha_inicio'])->format('d/m/Y')
                : 'Sin fecha inicial' }}

            al

            {{ !empty($filtros['fecha_fin'])
                ? \Carbon\Carbon::parse($filtros['fecha_fin'])->format('d/m/Y')
                : 'Sin fecha final' }}
        </p>

        <p>
            <strong>Centro de acopio:</strong>
            {{ $centroSeleccionado ?? 'Todos los centros' }}
        </p>

        <p>
            <strong>Estado:</strong>
            {{ !empty($filtros['estado'])
                ? ucfirst($filtros['estado'])
                : 'Todos los estados' }}
        </p>

        <p>
            <strong>Solicitante:</strong>
            {{ !empty($filtros['solicitante_id'])
                ? 'ID ' . $filtros['solicitante_id']
                : 'Todos los solicitantes' }}
        </p>

    </div>

    {{-- Indicadores --}}
    <h2>1. Resumen general</h2>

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

    <table class="indicadores">

        <tr>

            <td>
                Total de solicitudes
                <strong>{{ $total }}</strong>
            </td>

            <td>
                Pendientes
                <strong>{{ $totalPendientes }}</strong>
            </td>

            <td>
                Aprobadas
                <strong>{{ $totalAprobadas }}</strong>
            </td>

            <td>
                Rechazadas
                <strong>{{ $totalRechazadas }}</strong>
            </td>

        </tr>

    </table>

    {{-- Historial detallado --}}
    <h2>2. Historial de solicitudes de actualización</h2>

    <table>

        <thead>
            <tr>
                <th>ID</th>
                <th>Centro</th>
                <th>Solicitante</th>
                <th>Fecha solicitud</th>
                <th>Estado</th>
                <th>Revisor</th>
                <th>Fecha revisión</th>
                <th>Observaciones administrativas</th>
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
                            <span class="estado pendiente">Pendiente</span>
                        @elseif ($solicitud->estado === 'aprobada')
                            <span class="estado aprobada">Aprobada</span>
                        @elseif ($solicitud->estado === 'rechazada')
                            <span class="estado rechazada">Rechazada</span>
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

                    <td>
                        {{ $solicitud->observaciones_admin ?: 'Sin observaciones' }}
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="8" class="sin-registros">
                        No se encontraron solicitudes para los filtros seleccionados.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    {{-- Datos propuestos --}}
    <h2>3. Datos propuestos en las solicitudes</h2>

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

    <table>

        <thead>
            <tr>
                <th>ID solicitud</th>
                <th>Centro</th>
                <th>Datos propuestos</th>
                <th>Materiales propuestos</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($solicitudes as $solicitud)

                <tr>

                    <td>{{ $solicitud->id }}</td>

                    <td>{{ $solicitud->centro }}</td>

                    <td class="datos">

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

                            @foreach ($solicitud->materiales_propuestos as $material)

                                <p>
                                    {{ $material->material }}
                                    ({{ $material->unidad_medida }})
                                </p>

                            @endforeach

                        @else

                            Sin materiales propuestos.

                        @endif

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="4" class="sin-registros">
                        No existen datos para mostrar.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="pie">
        Documento generado automáticamente por EcoMap.
        Los datos mostrados corresponden al historial de solicitudes de actualización de centros.
    </div>

</body>

</html>