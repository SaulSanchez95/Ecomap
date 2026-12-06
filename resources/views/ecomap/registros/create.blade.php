@extends('ecomap.layout')

@section('title', 'Registrar recepción de material | EcoMap')

@section('content')

<section class="page-banner">
    <div class="container">

        <h1>Registrar recepción de material</h1>

        <p>
            Registra las cantidades reales de materiales recibidos
            en tus centros de acopio.
        </p>

    </div>
</section>

<section class="section">
    <div class="container">

        <div class="form-card">

            @if(session('success'))
                <div class="status">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="status">

                    <strong>No fue posible guardar el registro:</strong>

                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                </div>
            @endif

            @if($centros->isEmpty())

                <p>
                    No tienes centros de acopio validados y activos
                    para registrar recepciones.
                </p>

                <a
                    href="{{ route('registros.index') }}"
                    class="btn-secondary"
                >
                    Volver al historial
                </a>

            @else

                <form
                    action="{{ route('registros.store') }}"
                    method="POST"
                >

                    @csrf

                    <div class="form-group">

                        <label for="fk_id_centro">
                            Centro de acopio
                        </label>

                        <select
                            name="fk_id_centro"
                            id="fk_id_centro"
                            required
                        >

                            <option value="">
                                Selecciona un centro
                            </option>

                            @foreach($centros as $centro)

                                <option
                                    value="{{ $centro->id }}"
                                    data-materiales="{{ $centro->materiales->pluck('id')->implode(',') }}"
                                    {{ old('fk_id_centro') == $centro->id ? 'selected' : '' }}
                                >
                                    {{ $centro->nombre }} - {{ $centro->municipio }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="fk_id_solicitud">
                            Solicitud ciudadana relacionada (opcional)
                        </label>

                        <select
                            name="fk_id_solicitud"
                            id="fk_id_solicitud"
                            disabled
                        >

                            <option value="">
                                Sin solicitud asociada
                            </option>

                            @foreach($solicitudes as $solicitud)

                                <option
                                    value="{{ $solicitud->id }}"
                                    data-centro="{{ $solicitud->fk_id_centro }}"
                                    {{ old('fk_id_solicitud') == $solicitud->id ? 'selected' : '' }}
                                >
                                    Solicitud #{{ $solicitud->id }}
                                    |
                                    {{ $solicitud->ciudadano }}
                                    |
                                    Entrega estimada:

                                    {{ $solicitud->fecha_entrega_estimada
                                        ? \Illuminate\Support\Carbon::parse($solicitud->fecha_entrega_estimada)->format('d/m/Y')
                                        : 'Sin fecha'
                                    }}
                                </option>

                            @endforeach

                        </select>

                        <small>
                            Selecciona la solicitud del ciudadano para que la recepción
                            aparezca en sus reportes de entregas. Si no corresponde
                            a una solicitud registrada, déjala sin asociar.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="fk_id_material">
                            Material recibido
                        </label>

                        <select
                            name="fk_id_material"
                            id="fk_id_material"
                            required
                            disabled
                        >
                            <option value="">
                                Primero selecciona un centro
                            </option>
                        </select>

                    </div>

                    <div class="form-group">

                        <label
                            for="cantidad_recibida"
                            id="cantidad_label"
                        >
                            Cantidad recibida
                        </label>

                        <input
                            type="number"
                            name="cantidad_recibida"
                            id="cantidad_recibida"
                            step="0.001"
                            min="0.001"
                            value="{{ old('cantidad_recibida') }}"
                            placeholder="Ejemplo: 25.500"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="fecha">
                            Fecha de recepción
                        </label>

                        <input
                            type="date"
                            name="fecha"
                            id="fecha"
                            max="{{ date('Y-m-d') }}"
                            value="{{ old('fecha', date('Y-m-d')) }}"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="observaciones">
                            Observaciones
                        </label>

                        <textarea
                            name="observaciones"
                            id="observaciones"
                            rows="3"
                            maxlength="1000"
                            placeholder="Agrega información adicional si es necesario."
                        >{{ old('observaciones') }}</textarea>

                    </div>

                    <br>

                    <button type="submit" class="btn-primary">
                        Guardar registro
                    </button>

                    <a
                        href="{{ route('registros.index') }}"
                        class="btn-secondary"
                    >
                        Cancelar
                    </a>

                </form>

            @endif

        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const centroSelect = document.getElementById('fk_id_centro');
    const solicitudSelect = document.getElementById('fk_id_solicitud');
    const materialSelect = document.getElementById('fk_id_material');
    const cantidadLabel = document.getElementById('cantidad_label');

    if (!centroSelect || !solicitudSelect || !materialSelect) {
        return;
    }

    const materiales = @json($materiales);
    const solicitudAnterior = @json(old('fk_id_solicitud'));
    const materialAnterior = @json(old('fk_id_material'));

    function actualizarSolicitudes() {

        const centroId = centroSelect.value;
        let solicitudesDisponibles = 0;

        Array.from(solicitudSelect.options).forEach(function (opcion, indice) {

            if (indice === 0) {
                return;
            }

            const coincide =
                centroId !== '' &&
                opcion.dataset.centro === centroId;

            opcion.hidden = !coincide;
            opcion.disabled = !coincide;

            if (coincide) {
                solicitudesDisponibles++;
            }

        });

        solicitudSelect.disabled = centroId === '';

        if (!centroId) {

            solicitudSelect.value = '';

        } else if (
            solicitudAnterior &&
            Array.from(solicitudSelect.options).some(function (opcion) {
                return opcion.value === String(solicitudAnterior)
                    && !opcion.disabled;
            })
        ) {

            solicitudSelect.value = String(solicitudAnterior);

        } else if (
            solicitudSelect.value !== '' &&
            solicitudSelect.selectedOptions[0]?.disabled
        ) {

            solicitudSelect.value = '';

        }

        const opcionInicial = solicitudSelect.options[0];

        opcionInicial.textContent = solicitudesDisponibles > 0
            ? 'Sin solicitud asociada'
            : 'No hay solicitudes para este centro';
    }

    function actualizarMateriales() {

        const opcionCentro =
            centroSelect.options[centroSelect.selectedIndex];

        const aceptados =
            opcionCentro && opcionCentro.dataset.materiales
                ? opcionCentro.dataset.materiales.split(',')
                : [];

        materialSelect.innerHTML = '';

        const opcionInicial = document.createElement('option');

        opcionInicial.value = '';
        opcionInicial.textContent = 'Selecciona un material';

        materialSelect.appendChild(opcionInicial);

        materiales.forEach(function (material) {

            if (aceptados.includes(String(material.id))) {

                const opcion = document.createElement('option');

                opcion.value = material.id;

                opcion.textContent =
                    material.nombre + ' (' + material.unidad_medida + ')';

                opcion.dataset.unidad = material.unidad_medida;

                if (String(materialAnterior) === String(material.id)) {
                    opcion.selected = true;
                }

                materialSelect.appendChild(opcion);
            }

        });

        materialSelect.disabled = aceptados.length === 0;

        if (aceptados.length === 0) {

            opcionInicial.textContent = centroSelect.value
                ? 'Este centro no tiene materiales configurados'
                : 'Primero selecciona un centro';

        }

        actualizarUnidad();
    }

    function actualizarUnidad() {

        if (!cantidadLabel) {
            return;
        }

        const opcion =
            materialSelect.options[materialSelect.selectedIndex];

        const unidad =
            opcion && opcion.dataset.unidad
                ? opcion.dataset.unidad
                : '';

        cantidadLabel.textContent = unidad
            ? 'Cantidad recibida (' + unidad + ')'
            : 'Cantidad recibida';
    }

    centroSelect.addEventListener('change', function () {

        actualizarSolicitudes();
        actualizarMateriales();

    });

    materialSelect.addEventListener(
        'change',
        actualizarUnidad
    );

    actualizarSolicitudes();
    actualizarMateriales();

});
</script>

@endsection