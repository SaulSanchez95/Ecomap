
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de centros de acopio</title>

    <style>
        @page {
            margin: 25px;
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
            font-size: 20px;
            margin-bottom: 5px;
        }

        .encabezado p {
            margin: 4px;
            color: #666;
        }

        .informacion {
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .resumen {
            background: #eaf4ed;
            padding: 10px;
            margin-bottom: 15px;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #237a43;
            color: white;
            padding: 8px 5px;
            text-align: left;
        }

        td {
            border-bottom: 1px solid #ddd;
            padding: 7px 5px;
            vertical-align: top;
        }

        tr:nth-child(even) {
            background: #f5f5f5;
        }

        .sin-registros {
            text-align: center;
            padding: 20px;
        }

        .pie {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #777;
        }
    </style>
</head>

<body>

    <div class="encabezado">
        <h1>EcoMap</h1>
        <h2>Reporte de centros de acopio</h2>
        <p>Informe administrativo de centros registrados en la plataforma</p>
    </div>

    <div class="informacion">
        <strong>Fecha de generación:</strong>
        {{ $fechaGeneracion->format('d/m/Y H:i:s') }}
        <br>

        <strong>Estado de validación:</strong>
        {{ ucfirst($filtros['estado_validacion'] ?? 'Todos') }}
        <br>

        <strong>Situación:</strong>
        {{ ucfirst($filtros['situacion'] ?? 'Todas') }}
    </div>

    <div class="resumen">
        <strong>Total de centros encontrados:</strong>
        {{ $centros->count() }}
    </div>

    <table>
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
                <th>Registro</th>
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

                    <td>{{ ucfirst($centro->estado_validacion) }}</td>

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
                        No se encontraron centros registrados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pie">
        EcoMap | Reporte generado automáticamente por el sistema administrativo.
    </div>

</body>
</html>