@extends('ecomap.layout')

@section('title', $titulo . ' | EcoMap')

@section('content')
<style>
    .reporte-panel {
        max-width: 1400px;
        margin: 35px auto;
        padding: 0 22px;
    }

    .reporte-panel h1 {
        color: #237a43;
        margin-bottom: 8px;
    }

    .reporte-descripcion {
        color: #666;
        margin-bottom: 22px;
    }

    .reporte-filtros,
    .reporte-card,
    .reporte-tabla {
        background: #fff;
        border-radius: 12px;
        padding: 22px;
        box-shadow: 0 3px 12px rgba(0,0,0,.07);
        margin-bottom: 22px;
    }

    .reporte-filtros-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 14px;
        align-items: end;
    }

    .reporte-filtros label {
        display: block;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .reporte-filtros input,
    .reporte-filtros select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 7px;
    }

    .reporte-botones {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 16px;
    }

    .reporte-boton {
        display: inline-block;
        padding: 10px 17px;
        border-radius: 7px;
        background: #237a43;
        color: white;
        text-decoration: none;
        border: 0;
        cursor: pointer;
        font-weight: 600;
    }

    .reporte-boton.secundario {
        background: #666;
    }

    .reporte-tarjetas {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
        margin-bottom: 22px;
    }

    .reporte-tarjeta {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(0,0,0,.07);
    }

    .reporte-tarjeta span {
        display: block;
        color: #666;
        font-size: 14px;
    }

    .reporte-tarjeta strong {
        display: block;
        color: #237a43;
        font-size: 28px;
        margin-top: 5px;
    }

    .reporte-nota {
        background: #f4f8f5;
        border-left: 4px solid #237a43;
        padding: 13px 16px;
        margin-bottom: 22px;
        color: #444;
    }

    .reporte-tabla {
        overflow-x: auto;
    }

    .reporte-tabla h2 {
        margin-top: 0;
        color: #237a43;
    }

    .reporte-tabla table {
        width: 100%;
        border-collapse: collapse;
        min-width: 850px;
    }

    .reporte-tabla th,
    .reporte-tabla td {
        text-align: left;
        padding: 10px;
        border-bottom: 1px solid #e5e5e5;
        vertical-align: top;
    }

    .reporte-tabla th {
        background: #eef5f0;
        color: #245f39;
    }

    .reporte-vacio {
        padding: 20px;
        text-align: center;
        color: #666;
    }
</style>

<section class="reporte-panel">

    <h1>{{ $titulo }}</h1>

    <p class="reporte-descripcion">
        {{ $descripcion }}
    </p>

    <div class="reporte-filtros">

        <form method="GET" action="{{ route($rutaWeb) }}">

            <div class="reporte-filtros-grid">

                <div>
                    <label for="fecha_inicio">Fecha desde</label>
                    <input
                        type="date"
                        id="fecha_inicio"
                        name="fecha_inicio"
                        value="{{ $filtros['fecha_inicio'] }}"
                    >
                </div>

                <div>
                    <label for="fecha_fin">Fecha hasta</label>
                    <input
                        type="date"
                        id="fecha_fin"
                        name="fecha_fin"
                        value="{{ $filtros['fecha_fin'] }}"
                    >
                </div>

                <div>
                    <label for="centro_id">Centro de acopio</label>

                    <select id="centro_id" name="centro_id">
                        <option value="">Todos mis centros</option>

                        @foreach($centros as $centro)
                            <option
                                value="{{ $centro->id }}"
                                {{ (string) $filtros['centro_id'] === (string) $centro->id ? 'selected' : '' }}
                            >
                                {{ $centro->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="material_id">Material</label>

                    <select id="material_id" name="material_id">
                        <option value="">Todos los materiales</option>

                        @foreach($materiales as $material)
                            <option
                                value="{{ $material->id }}"
                                {{ (string) $filtros['material_id'] === (string) $material->id ? 'selected' : '' }}
                            >
                                {{ $material->nombre }}
                                ({{ $material->unidad_medida }})
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            <div class="reporte-botones">

                <button type="submit" class="reporte-boton">
                    Aplicar filtros
                </button>

                <a
                    href="{{ route($rutaWeb) }}"
                    class="reporte-boton secundario"
                >
                    Limpiar filtros
                </a>

                <a
                    href="{{ route($rutaPdf, array_filter($filtros, fn ($valor) => $valor !== null && $valor !== '')) }}"
                    class="reporte-boton"
                >
                    Descargar PDF
                </a>

            </div>

        </form>

    </div>

    {{-- Tarjetas de resumen --}}
    <div class="reporte-tarjetas">

        @foreach($tarjetas as $tarjeta)

            <div class="reporte-tarjeta">

                <span>{{ $tarjeta['titulo'] }}</span>

                <strong>{{ $tarjeta['valor'] }}</strong>

            </div>

        @endforeach

    </div>

    @if(!empty($nota))
        <div class="reporte-nota">
            {{ $nota }}
        </div>
    @endif

    {{-- Detalle del reporte --}}
    <div class="reporte-tabla">

        <h2>Detalle del reporte</h2>

        @if(count($filas))

            <table>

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

            <div class="reporte-vacio">
                No se encontraron registros con los filtros seleccionados.
            </div>

        @endif

    </div>

    {{-- Resumen adicional, utilizado por recepción y rendimiento --}}
    @if(!empty($resumenExtraTitulo) && count($resumenExtraFilas))

        <div class="reporte-tabla">

            <h2>{{ $resumenExtraTitulo }}</h2>

            <table>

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

        </div>

    @endif

    <a
        href="{{ route('encargado') }}"
        class="reporte-boton secundario"
    >
        Volver al panel del encargado
    </a>

</section>
@endsection