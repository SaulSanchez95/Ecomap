
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <title>Reporte de campañas</title>

    <style>
        @page {
            margin: 25px 30px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #333;
        }

        .encabezado {
            text-align: center;
            margin-bottom: 18px;
            border-bottom: 3px solid #237a43;
            padding-bottom: 12px;
        }

        .encabezado h1 {
            color: #237a43;
            font-size: 19px;
            margin: 0 0 5px;
        }

        .encabezado p {
            margin: 3px 0;
            color: #666;
        }

        .informacion {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }

        .informacion td {
            padding: 5px;
            border: 1px solid #ddd;
        }

        .informacion strong {
            color: #237a43;
        }

        .resumen {
            background-color: #eaf5ed;
            border: 1px solid #c5dfcb;
            padding: 9px;
            margin-bottom: 15px;
            font-size: 11px;
        }

        .resumen strong {
            color: #237a43;
        }

        table.detalle {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .detalle th {
            background-color: #237a43;
            color: white;
            padding: 7px 4px;
            text-align: center;
            font-size: 8px;
        }

        .detalle td {
            border: 1px solid #ddd;
            padding: 6px 4px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .detalle tr:nth-child(even) {
            background-color: #f5f8f5;
        }

        .materiales {
            margin: 0;
            padding-left: 12px;
        }

        .materiales li {
            margin-bottom: 3px;
        }

        .estado {
            text-align: center;
            font-weight: bold;
            color: #237a43;
        }

        .sin-resultados {
            text-align: center;
            padding: 20px;
            border: 1px solid #ddd;
            color: #666;
            background-color: #f8f8f8;
        }

        .nota {
            margin-top: 15px;
            padding: 8px;
            background-color: #fff8e6;
            border: 1px solid #ead9a7;
            font-size: 8px;
        }

        .pie {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 8px;
        }
    </style>
</head>

<body>

    <div class="encabezado">
        <h1>EcoMap</h1>
        <p>Reporte administrativo de campañas</p>
        <p>Información de campañas registradas en los centros de acopio</p>
    </div>

    <table class="informacion">
        <tr>
            <td>
                <strong>Fecha de generación:</strong>
                {{ $fechaGeneracion->format('d/m/Y H:i') }}
            </td>

            <td>
                <strong>Centro de acopio:</strong>
                @if (!empty($filtros['centro_id']))
                    {{ $centroSeleccionado ?? 'Centro seleccionado' }}
                @else
                    Todos los centros
                @endif
            </td>
        </tr>

        <tr>
            <td>
                <strong>Inicio desde:</strong>
                {{ !empty($filtros['fecha_inicio_desde'])
                    ? \Carbon\Carbon::parse($filtros['fecha_inicio_desde'])->format('d/m/Y')
                    : 'Sin límite' }}
            </td>

            <td>
                <strong>Inicio hasta:</strong>
                {{ !empty($filtros['fecha_inicio_hasta'])
                    ? \Carbon\Carbon::parse($filtros['fecha_inicio_hasta'])->format('d/m/Y')
                    : 'Sin límite' }}
            </td>
        </tr>

        <tr>
            <td>
                <strong>Finalización desde:</strong>
                {{ !empty($filtros['fecha_fin_desde'])
                    ? \Carbon\Carbon::parse($filtros['fecha_fin_desde'])->format('d/m/Y')
                    : 'Sin límite' }}
            </td>

            <td>
                <strong>Finalización hasta:</strong>
                {{ !empty($filtros['fecha_fin_hasta'])
                    ? \Carbon\Carbon::parse($filtros['fecha_fin_hasta'])->format('d/m/Y')
                    : 'Sin límite' }}
            </td>
        </tr>

        <tr>
            <td colspan="2">
                <strong>Estado:</strong>
                {{ !empty($filtros['estado'])
                    ? ucfirst($filtros['estado'])
                    : 'Todos los estados' }}
            </td>
        </tr>
    </table>

    <div class="resumen">
        <strong>Total de campañas encontradas:</strong>
        {{ $total }}

        &nbsp;&nbsp; | &nbsp;&nbsp;

        <strong>Materiales diferentes solicitados:</strong>
        {{ $totalMaterialesDiferentes }}
    </div>

    @if ($campanias->isEmpty())

        <div class="sin-resultados">
            No se encontraron campañas con los filtros seleccionados.
        </div>

    @else

        <table class="detalle">
            <thead>
                <tr>
                    <th style="width: 4%;">ID</th>
                    <th style="width: 12%;">Centro de acopio</th>
                    <th style="width: 13%;">Título</th>
                    <th style="width: 15%;">Descripción</th>
                    <th style="width: 9%;">Fecha de inicio</th>
                    <th style="width: 9%;">Fecha de finalización</th>
                    <th style="width: 28%;">Materiales y cantidades solicitadas</th>
                    <th style="width: 10%;">Estado</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($campanias as $campania)
                    <tr>
                        <td style="text-align: center;">
                            {{ $campania->id }}
                        </td>

                        <td>
                            {{ $campania->centro }}
                        </td>

                        <td>
                            {{ $campania->titulo }}
                        </td>

                        <td>
                            {{ $campania->descripcion ?: 'Sin descripción' }}
                        </td>

                        <td style="text-align: center;">
                            {{ $campania->fecha_inicio
                                ? \Carbon\Carbon::parse($campania->fecha_inicio)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>

                        <td style="text-align: center;">
                            {{ $campania->fecha_fin
                                ? \Carbon\Carbon::parse($campania->fecha_fin)->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>

                        <td>
                            @if ($campania->materiales->isNotEmpty())
                                <ul class="materiales">
                                    @foreach ($campania->materiales as $material)
                                        <li>
                                            {{ $material->material }}:
                                            {{ $material->cantidad_solicitada !== null
                                                ? number_format((float) $material->cantidad_solicitada, 3) . ' ' . $material->unidad_medida
                                                : 'Cantidad no especificada' }}
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                Sin materiales registrados
                            @endif
                        </td>

                        <td class="estado">
                            {{ ucfirst($campania->estado) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @endif

    <div class="nota">
        <strong>Nota:</strong>
        Las cantidades mostradas corresponden a los materiales solicitados
        en cada campaña. No representan cantidades efectivamente recibidas
        por los centros de acopio. Los materiales se presentan individualmente
        con su unidad de medida para evitar sumar cantidades de unidades diferentes.
    </div>

    <div class="pie">
        EcoMap | Sistema de gestión de centros de acopio
        <br>
        Reporte generado el {{ $fechaGeneracion->format('d/m/Y H:i:s') }}
    </div>

</body>
</html>