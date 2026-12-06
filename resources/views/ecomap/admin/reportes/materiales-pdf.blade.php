
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <title>Reporte de materiales recibidos - EcoMap</title>

    <style>
        @page {
            margin: 35px 30px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #333;
        }

        .encabezado {
            text-align: center;
            border-bottom: 3px solid #237a43;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .encabezado h1 {
            color: #237a43;
            font-size: 22px;
            margin: 0 0 7px;
        }

        .encabezado p {
            margin: 4px 0;
            color: #666;
        }

        .informacion {
            margin-bottom: 20px;
            padding: 12px;
            background-color: #f2f7f3;
            border-left: 4px solid #237a43;
        }

        .informacion p {
            margin: 4px 0;
        }

        h2 {
            color: #237a43;
            font-size: 14px;
            margin-top: 22px;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th {
            background-color: #237a43;
            color: white;
            padding: 9px 6px;
            text-align: left;
            font-size: 9px;
        }

        td {
            padding: 8px 6px;
            border-bottom: 1px solid #ddd;
            font-size: 9px;
        }

        tr:nth-child(even) {
            background-color: #f7f7f7;
        }

        .cantidad {
            font-weight: bold;
            color: #237a43;
        }

        .sin-registros {
            text-align: center;
            padding: 15px;
            color: #777;
        }

        .pie {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 1px solid #ccc;
            text-align: center;
            font-size: 8px;
            color: #777;
        }
    </style>
</head>

<body>

    {{-- Encabezado --}}
    <div class="encabezado">

        <h1>EcoMap</h1>

        <p><strong>Reporte de materiales recibidos</strong></p>

        <p>Registro de recepciones de los centros de acopio</p>

    </div>

    {{-- Información del reporte --}}
    <div class="informacion">

        <p>
            <strong>Fecha de generación:</strong>
            {{ $fechaGeneracion->format('d/m/Y H:i:s') }}
        </p>

        <p>
            <strong>Periodo consultado:</strong>

            {{ !empty($filtros['fecha_inicio'])
                ? \Carbon\Carbon::parse($filtros['fecha_inicio'])->format('d/m/Y')
                : 'Sin fecha inicial' }}

            al

            {{ !empty($filtros['fecha_fin'])
                ? \Carbon\Carbon::parse($filtros['fecha_fin'])->format('d/m/Y')
                : 'Sin fecha final' }}
        </p>

        <p>
            <strong>Material:</strong>
            {{ !empty($filtros['material_id'])
                ? ($resumen->first()->material ?? 'Material seleccionado')
                : 'Todos los materiales' }}
        </p>

        <p>
            <strong>Centro de acopio:</strong>
            {{ !empty($filtros['centro_id'])
                ? ($registros->first()->centro ?? 'Centro seleccionado')
                : 'Todos los centros' }}
        </p>

        <p>
            <strong>Total de recepciones:</strong>
            {{ $registros->count() }}
        </p>

    </div>

    {{-- Resumen por material --}}
    <h2>1. Resumen de materiales recibidos</h2>

    <table>

        <thead>
            <tr>
                <th>Material</th>
                <th>Unidad de medida</th>
                <th>Cantidad total recibida</th>
                <th>Número de recepciones</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($resumen as $item)

                <tr>
                    <td>{{ $item->material }}</td>

                    <td>{{ $item->unidad_medida }}</td>

                    <td class="cantidad">
                        {{ number_format((float) $item->cantidad_total, 3) }}
                        {{ $item->unidad_medida }}
                    </td>

                    <td>{{ $item->total_registros }}</td>
                </tr>

            @empty

                <tr>
                    <td colspan="4" class="sin-registros">
                        No existen recepciones para los filtros seleccionados.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    {{-- Detalle de recepciones --}}
    <h2>2. Detalle de recepciones</h2>

    <table>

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
                        No existen registros de recepción.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    {{-- Pie del documento --}}
    <div class="pie">
        Documento generado automáticamente por el sistema EcoMap.
        Información basada en los registros diarios de recepción de materiales.
    </div>

</body>
</html>