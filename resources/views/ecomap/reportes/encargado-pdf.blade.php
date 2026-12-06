<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <title>{{ $titulo }}</title>

    <style>
        @page {
            margin: 24px 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #222;
        }

        h1 {
            color: #237a43;
            font-size: 18px;
            margin: 0 0 6px;
        }

        h2 {
            color: #237a43;
            font-size: 12px;
            margin: 18px 0 8px;
        }

        p {
            margin: 4px 0 10px;
        }

        .meta {
            color: #555;
            font-size: 8px;
            margin-bottom: 10px;
        }

        .nota {
            background: #f1f5f2;
            border-left: 3px solid #237a43;
            padding: 8px;
            margin: 10px 0;
        }

        .tarjetas {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
        }

        .tarjetas td {
            border: 1px solid #d7e0d9;
            padding: 8px;
            width: 25%;
        }

        .valor {
            font-size: 16px;
            font-weight: bold;
            color: #237a43;
        }

        table.detalle {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        table.detalle th,
        table.detalle td {
            border: 1px solid #cfd8d1;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }

        table.detalle th {
            background: #eaf2ec;
            color: #245f39;
        }

        .vacio {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        .pie {
            margin-top: 18px;
            color: #666;
            font-size: 8px;
        }
    </style>
</head>

<body>

    <h1>{{ $titulo }}</h1>

    <p>{{ $descripcion }}</p>

    <div class="meta">
        Generado: {{ $fechaGeneracion->format('d/m/Y H:i') }} |
        Periodo:
        {{ $filtros['fecha_inicio'] ?: 'Sin inicio' }}
        a
        {{ $filtros['fecha_fin'] ?: 'Sin fin' }} |
        Centro:
        {{ $centros->firstWhere('id', $filtros['centro_id'])?->nombre ?? 'Todos mis centros' }}
    </div>

    {{-- Tarjetas de resumen --}}
    <table class="tarjetas">
        <tr>

            @foreach($tarjetas as $tarjeta)

                <td>
                    <div>{{ $tarjeta['titulo'] }}</div>
                    <div class="valor">{{ $tarjeta['valor'] }}</div>
                </td>

            @endforeach

        </tr>
    </table>

    @if(!empty($nota))
        <div class="nota">
            {{ $nota }}
        </div>
    @endif

    {{-- Tabla principal --}}
    <h2>Detalle del reporte</h2>

    @if(count($filas))

        <table class="detalle">

            <thead>
                <tr>
                    @foreach($columnas as $columna)
                        <th>{{ $columna['titulo'] }}</th>
                    @endforeach
                </tr>
            </thead>

            <tbody>

                @foreach($filas as $fila)

                    <tr>
                        @foreach($columnas as $columna)
                            <td>
                                {{ $fila[$columna['campo']] ?? '—' }}
                            </td>
                        @endforeach
                    </tr>

                @endforeach

            </tbody>

        </table>

    @else

        <div class="vacio">
            No se encontraron registros con los filtros seleccionados.
        </div>

    @endif

    {{-- Resumen adicional --}}
    @if(!empty($resumenExtraTitulo) && count($resumenExtraFilas))

        <h2>{{ $resumenExtraTitulo }}</h2>

        <table class="detalle">

            <thead>
                <tr>
                    @foreach($resumenExtraColumnas as $columna)
                        <th>{{ $columna['titulo'] }}</th>
                    @endforeach
                </tr>
            </thead>

            <tbody>

                @foreach($resumenExtraFilas as $fila)

                    <tr>
                        @foreach($resumenExtraColumnas as $columna)
                            <td>
                                {{ $fila[$columna['campo']] ?? '—' }}
                            </td>
                        @endforeach
                    </tr>

                @endforeach

            </tbody>

        </table>

    @endif

    <div class="pie">
        EcoMap | Reporte generado para el propietario de los centros incluidos.
    </div>

</body>
</html>