
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <title>Reporte de actividad de centros - EcoMap</title>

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

        .indicadores {
            width: 100%;
            margin-bottom: 20px;
        }

        .indicadores td {
            width: 33.33%;
            text-align: center;
            padding: 12px 6px;
            background-color: #f2f7f3;
            border: 1px solid #ddd;
        }

        .indicadores strong {
            display: block;
            color: #237a43;
            font-size: 17px;
            margin-top: 5px;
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

    <div class="encabezado">

        <h1>EcoMap</h1>

        <p><strong>Reporte de actividad de centros</strong></p>

        <p>Historial de recepciones registradas por los centros de acopio</p>

    </div>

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
            <strong>Centro de acopio:</strong>
            {{ !empty($filtros['centro_id'])
                ? 'ID ' . $filtros['centro_id']
                : 'Todos los centros' }}
        </p>

        <p>
            <strong>Material:</strong>
            {{ !empty($filtros['material_id'])
                ? 'ID ' . $filtros['material_id']
                : 'Todos los materiales' }}
        </p>

    </div>

    <h2>1. Indicadores generales</h2>

    <table class="indicadores">

        <tr>
            <td>
                Total de recepciones registradas
                <strong>{{ $totalRecepciones }}</strong>
            </td>

            <td>
                Centros con actividad
                <strong>{{ $totalCentrosConActividad }}</strong>
            </td>

            <td>
                Materiales diferentes recibidos
                <strong>{{ $totalMaterialesDiferentes }}</strong>
            </td>
        </tr>

    </table>

    <h2>2. Actividad por centro de acopio</h2>

    <table>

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

    <h2>3. Cantidades recibidas por material</h2>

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

    <h2>4. Historial de actividad</h2>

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
                        No existen registros de actividad para los filtros seleccionados.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="pie">
        Documento generado automáticamente por el sistema EcoMap.
        Información basada en los registros diarios de recepción de materiales.
    </div>

</body>
</html>
