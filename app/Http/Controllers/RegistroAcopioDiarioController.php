<?php

namespace App\Http\Controllers;

use App\Models\CentroAcopio;
use App\Models\Material;
use App\Models\RegistroAcopioDiario;
use App\Models\SolicitudAcopio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegistroAcopioDiarioController extends Controller
{
    private function verificarDueno(Request $request): void
    {
        abort_unless(
            $request->user() &&
            $request->user()->rol === 'dueno',
            403,
            'No tienes permiso para realizar esta operación.'
        );
    }

    // Muestra el historial de registros de los centros del dueño.
    public function index(Request $request)
    {
        $this->verificarDueno($request);

        $registros = RegistroAcopioDiario::whereHas(
            'centro',
            function ($query) use ($request) {
                $query->where(
                    'fk_id_usuario',
                    $request->user()->id
                );
            }
        )
            ->with([
                'centro',
                'material',
                'usuarioRegistra',
                'solicitud.ciudadano',
            ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return view(
            'ecomap.registros.index',
            compact('registros')
        );
    }

    // Muestra el formulario para registrar material recibido.
    public function create(Request $request)
    {
        $this->verificarDueno($request);

        $centros = $request->user()
            ->centros()
            ->where('estado_validacion', 'validado')
            ->where('activo', true)
            ->with('materiales')
            ->orderBy('nombre')
            ->get();

        // Solicitudes recibidas por los centros que pertenecen al dueño.
        $solicitudes = DB::table('solicitudes_acopio as s')
            ->join(
                'users as u',
                'u.id',
                '=',
                's.fk_id_usuario'
            )
            ->whereIn(
                's.fk_id_centro',
                $centros->pluck('id')
            )
            ->orderByDesc('s.created_at')
            ->get([
                's.id',
                's.fk_id_centro',
                's.fecha_entrega_estimada',
                'u.name as ciudadano',
            ]);

        $materiales = Material::where('activo', true)
            ->orderBy('nombre')
            ->get([
                'id',
                'nombre',
                'unidad_medida',
            ]);

        return view(
            'ecomap.registros.create',
            compact('centros', 'solicitudes', 'materiales')
        );
    }

    // Guarda una recepción real y, opcionalmente, la vincula con una solicitud.
    public function store(Request $request)
    {
        $this->verificarDueno($request);

        $datos = $request->validate([
            'fk_id_centro' => [
                'required',
                'integer',
                Rule::exists('centros_acopio', 'id')
                    ->where('fk_id_usuario', $request->user()->id)
                    ->where('estado_validacion', 'validado')
                    ->where('activo', true),
            ],

            'fk_id_material' => [
                'required',
                'integer',
                Rule::exists('materiales', 'id')
                    ->where('activo', true),
            ],

            'fk_id_solicitud' => [
                'nullable',
                'integer',
                Rule::exists('solicitudes_acopio', 'id')
                    ->where(
                        'fk_id_centro',
                        $request->input('fk_id_centro')
                    ),
            ],

            'cantidad_recibida' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
            ],

            'fecha' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'observaciones' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $centro = CentroAcopio::with('materiales')
            ->where('fk_id_usuario', $request->user()->id)
            ->where('estado_validacion', 'validado')
            ->where('activo', true)
            ->findOrFail($datos['fk_id_centro']);

        // El material debe ser aceptado por el centro.
        abort_unless(
            $centro->materiales->contains(
                'id',
                (int) $datos['fk_id_material']
            ),
            422,
            'Este centro no acepta el material seleccionado.'
        );

        $solicitudId = null;

        if (!empty($datos['fk_id_solicitud'])) {
            $solicitud = SolicitudAcopio::with('materiales')
                ->where('fk_id_centro', $centro->id)
                ->findOrFail($datos['fk_id_solicitud']);

            // El material recibido debe estar incluido en la solicitud.
            abort_unless(
                $solicitud->materiales->contains(
                    'id',
                    (int) $datos['fk_id_material']
                ),
                422,
                'El material recibido no forma parte de la solicitud seleccionada.'
            );

            $solicitudId = $solicitud->id;
        }

        RegistroAcopioDiario::create([
            'fk_id_centro' => $datos['fk_id_centro'],
            'fk_id_material' => $datos['fk_id_material'],
            'fk_id_usuario_registra' => $request->user()->id,
            'fk_id_solicitud' => $solicitudId,
            'cantidad_recibida' => $datos['cantidad_recibida'],
            'fecha' => $datos['fecha'],
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        return redirect()
            ->route('registros.index')
            ->with(
                'success',
                'El registro de acopio se guardó correctamente.'
            );
    }

    // Muestra los detalles de un registro perteneciente a un centro del dueño.
    public function show(Request $request, string $id)
    {
        $this->verificarDueno($request);

        $registro = RegistroAcopioDiario::whereHas(
            'centro',
            function ($query) use ($request) {
                $query->where(
                    'fk_id_usuario',
                    $request->user()->id
                );
            }
        )
            ->with([
                'centro',
                'material',
                'usuarioRegistra',
                'solicitud.ciudadano',
            ])
            ->findOrFail($id);

        return view(
            'ecomap.registros.show',
            compact('registro')
        );
    }
}